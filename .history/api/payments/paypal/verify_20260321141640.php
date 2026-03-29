<?php
/**
 * PayPal Payment Verification Endpoint
 * File: /api/payments/paypal/verify.php
 * Called when user returns from PayPal approval (via deep link samviencanteen://payment/paypal/return?token=ORDER_ID)
 * Captures the PayPal order and saves payment to database
 * Mirrors the website's /Restro/customer/paypal_success.php
 */

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../../../Restro/admin/config/pdoconfig.php';
require_once __DIR__ . '/../../../Restro/admin/config/paypal_config.php';

// CORS Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get JSON data from mobile app
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        throw new Exception('Invalid input data');
    }

    // Get PayPal Order ID (token from PayPal return)
    $paypalOrderId = $input['paypal_token'] ?? null;
    $pay_id = $input['pay_id'] ?? null;

    if (!$paypalOrderId || !$pay_id) {
        throw new Exception('Missing PayPal token or payment ID');
    }

    // Get PayPal Access Token
    $accessToken = getPayPalAccessToken();
    
    if (!$accessToken) {
        throw new Exception("Failed to get PayPal access token");
    }

    // Get PayPal Order Details first to verify
    $paypalOrder = getPayPalOrder($accessToken, $paypalOrderId);
    
    if (!$paypalOrder) {
        throw new Exception("Failed to retrieve PayPal order details");
    }

    // Capture the PayPal Order
    $captureResult = capturePayPalOrder($accessToken, $paypalOrderId);
    
    if (!$captureResult) {
        throw new Exception("Failed to capture PayPal order");
    }

    // Check if capture was successful
    if ($captureResult['status'] !== 'COMPLETED') {
        throw new Exception("PayPal order capture was not completed. Status: " . $captureResult['status']);
    }

    // Extract payment details from PayPal response
    // This mirrors the website's paypal_success.php parsing
    $payer = $captureResult['payer'] ?? [];
    $payerEmail = $payer['email_address'] ?? '';
    $payerName = $payer['name']['given_name'] . ' ' . $payer['name']['surname'];
    
    // Get the first payment capture
    $purchaseUnit = $captureResult['purchase_units'][0] ?? [];
    $referenceId = $purchaseUnit['reference_id'] ?? ''; // This is our order_code
    $payments = $purchaseUnit['payments']['captures'][0] ?? [];
    $captureId = $payments['id'] ?? '';
    $transaction_fee = $payments['supplement_data']['card_processor_response']['network_transaction_reference']['id'] ?? '';
    $status = $payments['status'] ?? 'PENDING'; // Should be COMPLETED
    
    // Update payment record in database
    $updatePayment = "
        UPDATE rpos_payment 
        SET 
            status = 'COMPLETED',
            customer_payment = ?,
            change_amount = ?,
            paypal_transaction_id = ?,
            paypal_payer = ?,
            paypal_payer_email = ?,
            updated_at = NOW()
        WHERE pay_id = ?
    ";
    
    $paymentStmt = $DB_con->prepare($updatePayment);
    $paymentStmt->execute([
        1, // customer_payment flag
        0, // change_amount (no cash change for PayPal)
        $captureId,
        $payerName,
        $payerEmail,
        $pay_id
    ]);

    // Now get the order_code from the payment record to update the order status
    $getPayment = "SELECT order_code FROM rpos_payment WHERE pay_id = ? LIMIT 1";
    $paymentCheckStmt = $DB_con->prepare($getPayment);
    $paymentCheckStmt->execute([$pay_id]);
    $paymentRecord = $paymentCheckStmt->fetch(PDO::FETCH_OBJ);

    if (!$paymentRecord) {
        throw new Exception("Payment record not found");
    }

    $order_code = $paymentRecord->order_code;

    // Update order status to "Paid" (like website does)
    $updateOrder = "
        UPDATE rpos_orders 
        SET order_status = 'Paid' 
        WHERE order_code = ?
    ";
    
    $orderStmt = $DB_con->prepare($updateOrder);
    $orderStmt->execute([$order_code]);

    // Return success to mobile app
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Payment verified and captured successfully',
        'payment' => [
            'pay_id' => $pay_id,
            'order_code' => $order_code,
            'paypal_transaction_id' => $captureId,
            'paypal_status' => 'COMPLETED',
            'payer' => [
                'name' => $payerName,
                'email' => $payerEmail
            ]
        ]
    ]);

} catch (Exception $e) {
    error_log("❌ [PAYPAL VERIFY] Error: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Payment verification failed: ' . $e->getMessage(),
    ]);
}
?>
