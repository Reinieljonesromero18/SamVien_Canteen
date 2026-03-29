<?php
/**
 * API Payment Processing Endpoint
 * File: /api/payments/process.php
 * Handles cash and cash on delivery payments
 */

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../../Restro/admin/config/pdoconfig.php';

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
    // Get JSON data
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        throw new Exception('Invalid input data');
    }

    // Validate required fields
    $requiredFields = ['pay_id', 'order_code', 'customer_id', 'pay_amt', 'pay_method'];
    foreach ($requiredFields as $field) {
        if (empty($input[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }

    // Extract data
    $pay_id = $input['pay_id'];
    $order_code = $input['order_code'];
    $customer_id = $input['customer_id'];
    $pay_amt = floatval($input['pay_amt']);
    $pay_method = $input['pay_method'];
    $discount_type = $input['discount_type'] ?? 'None';
    $discount_percentage = floatval($input['discount_percentage'] ?? 0);
    $discount_amount = floatval($input['discount_amount'] ?? 0);
    $customer_payment = floatval($input['customer_payment'] ?? 0);
    $change_amount = 0;

    // Calculate change if customer payment is provided
    if ($customer_payment > 0) {
        $change_amount = $customer_payment - $pay_amt;
        if ($change_amount < 0) {
            $change_amount = 0;
        }
    }

    // Check if order exists
    $checkOrder = "SELECT order_status FROM rpos_orders WHERE order_code = ? LIMIT 1";
    $checkStmt = $DB_con->prepare($checkOrder);
    $checkStmt->execute([$order_code]);
    $orderResult = $checkStmt->fetch(PDO::FETCH_OBJ);

    if (!$orderResult) {
        throw new Exception("Order not found");
    }

    if ($orderResult->order_status === 'Paid') {
        throw new Exception("This order has already been paid");
    }

    // Determine order status based on payment method
    $order_status = ($pay_method === 'Cash on Delivery') ? 'Pending' : 'Paid';

    // Generate payment code
    $pay_code = 'PAY' . date('YmdHis') . rand(100, 999);

    // Insert payment record
    $insertPayment = "INSERT INTO rpos_payments (pay_id, pay_code, order_code, customer_id, pay_amt, pay_method, discount_type, discount_percentage, discount_amount, customer_payment, change_amount) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $insertStmt = $DB_con->prepare($insertPayment);
    $insertStmt->execute([
        $pay_id, 
        $pay_code, 
        $order_code, 
        $customer_id, 
        $pay_amt, 
        $pay_method, 
        $discount_type, 
        $discount_percentage, 
        $discount_amount, 
        $customer_payment, 
        $change_amount
    ]);

    // Update order status
    $updateOrder = "UPDATE rpos_orders SET order_status = ? WHERE order_code = ?";
    $updateStmt = $DB_con->prepare($updateOrder);
    $updateStmt->execute([$order_status, $order_code]);

    // Get inserted payment
    $getPayment = "SELECT * FROM rpos_payments WHERE pay_id = ? LIMIT 1";
    $getStmt = $DB_con->prepare($getPayment);
    $getStmt->execute([$pay_id]);
    $payment = $getStmt->fetch(PDO::FETCH_ASSOC);

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => $pay_method === 'Cash on Delivery' ? 'Cash on Delivery scheduled successfully' : 'Payment processed successfully',
        'payment' => $payment,
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
?>
