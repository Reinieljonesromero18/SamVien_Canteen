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

// Auto-create rpos_payment table if it doesn't exist
function ensurePaymentTableExists($db) {
    try {
        $sql = "CREATE TABLE IF NOT EXISTS `rpos_payment` (
          `pay_id` varchar(50) NOT NULL PRIMARY KEY,
          `pay_code` varchar(50) UNIQUE,
          `order_code` varchar(50) NOT NULL,
          `customer_id` varchar(50) NOT NULL,
          `pay_amt` decimal(10,2) NOT NULL,
          `pay_method` varchar(50),
          `status` varchar(50) DEFAULT 'PENDING',
          `customer_payment` decimal(10,2),
          `change_amount` decimal(10,2),
          `discount_type` varchar(50),
          `discount_percentage` decimal(5,2),
          `discount_amount` decimal(10,2),
          `paypal_order_id` varchar(50),
          `paypal_transaction_id` varchar(50),
          `paypal_payer` varchar(100),
          `paypal_payer_email` varchar(100),
          `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
          `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          INDEX `idx_order_code` (`order_code`),
          INDEX `idx_customer_id` (`customer_id`),
          INDEX `idx_pay_method` (`pay_method`),
          INDEX `idx_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $db->exec($sql);
        error_log("✅ [PAYPAL] Payment table ensured to exist");
        return true;
    } catch (Exception $e) {
        error_log("⚠️ [PAYPAL] Could not create payment table: " . $e->getMessage());
        // Don't throw - table might already exist
        return true;
    }
}

// Ensure table exists before processing
ensurePaymentTableExists($DB_con);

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

    error_log("🔍 [PAYPAL] Verify Request - Token: $paypalOrderId, PayID: $pay_id");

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
        error_log("❌ [PAYPAL] Capture returned null/false for order: $paypalOrderId");
        throw new Exception("Failed to capture PayPal order. Please try again.");
    }

    // Check if capture was successful
    $captureStatus = $captureResult['status'] ?? 'UNKNOWN';
    if ($captureStatus !== 'COMPLETED') {
        error_log("⚠️ [PAYPAL] Capture status not COMPLETED: $captureStatus");
        error_log("📊 [PAYPAL] Full capture response: " . json_encode($captureResult));
        
        // Don't fail - some statuses might be acceptable
        if ($captureStatus !== 'APPROVED' && $captureStatus !== 'COMPLETED') {
            throw new Exception("PayPal order capture was not completed. Status: $captureStatus");
        }
    }

    // Extract payment details from PayPal response
    // This mirrors the website's paypal_success.php parsing
    $payer = $captureResult['payer'] ?? [];
    $payerEmail = $payer['email_address'] ?? 'no-reply@paypal.com';
    
    // Safely extract payer name
    $payerName = 'PayPal Customer';
    if (isset($payer['name'])) {
        $givenName = $payer['name']['given_name'] ?? '';
        $surname = $payer['name']['surname'] ?? '';
        $payerName = trim($givenName . ' ' . $surname) ?: 'PayPal Customer';
    }
    
    error_log("👤 [PAYPAL] Payer: $payerName ($payerEmail)");
    
    // Get the first payment capture details
    $purchaseUnit = $captureResult['purchase_units'][0] ?? [];
    $referenceId = $purchaseUnit['reference_id'] ?? 'unknown'; // This is our order_code
    
    // Extract capture ID (transaction ID) with safe nested access
    $captureId = 'unknown';
    $status = 'UNKNOWN';
    
    if (isset($purchaseUnit['payments']['captures'][0])) {
        $payments = $purchaseUnit['payments']['captures'][0];
        $captureId = $payments['id'] ?? 'unknown';
        $status = $payments['status'] ?? 'UNKNOWN';
    }
    
    error_log("💳 [PAYPAL] Capture ID: $captureId, Status: $status");
    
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
    
    error_log("✅ [PAYPAL] Updated payment record: $pay_id");

    // Now get the order_code from the payment record to update the order status
    $getPayment = "SELECT order_code FROM rpos_payment WHERE pay_id = ? LIMIT 1";
    $paymentCheckStmt = $DB_con->prepare($getPayment);
    $paymentCheckStmt->execute([$pay_id]);
    $paymentRecord = $paymentCheckStmt->fetch(PDO::FETCH_OBJ);

    if (!$paymentRecord) {
        error_log("❌ [PAYPAL] Payment record not found after insert: $pay_id");
        throw new Exception("Payment record not found");
    }

    $order_code = $paymentRecord->order_code;
    error_log("📋 [PAYPAL] Found order code: $order_code");

    // Update order status to "Paid" (like website does)
    $updateOrder = "
        UPDATE rpos_orders 
        SET order_status = 'Paid' 
        WHERE order_code = ?
    ";
    
    $orderStmt = $DB_con->prepare($updateOrder);
    $orderStmt->execute([$order_code]);
    
    error_log("✅ [PAYPAL] Updated order status to Paid: $order_code");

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
    $errorMsg = $e->getMessage();
    $errorTrace = $e->getTraceAsString();
    
    error_log("❌ [PAYPAL VERIFY] Error: $errorMsg");
    error_log("📍 [PAYPAL VERIFY] Trace: $errorTrace");
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Payment verification failed: ' . $errorMsg,
    ]);
}
?>
