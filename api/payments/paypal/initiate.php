<?php
/**
 * API PayPal Payment Initiation Endpoint
 * File: /api/payments/paypal/initiate.php
 * Initiates PayPal payment process and returns checkout token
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
    // Get JSON data
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        throw new Exception('Invalid input data');
    }

    // Validate required fields
    $requiredFields = ['pay_id', 'order_code', 'customer_id', 'pay_amt'];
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
    $discount_type = $input['discount_type'] ?? 'None';
    $discount_percentage = floatval($input['discount_percentage'] ?? 0);
    $discount_amount = floatval($input['discount_amount'] ?? 0);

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

    // Generate payment code
    $pay_code = 'PAYPAL' . date('YmdHis') . rand(100, 999);

    // Step 1: Get PayPal Access Token
    $accessToken = getPayPalAccessToken();
    
    if (!$accessToken) {
        throw new Exception("Failed to get PayPal access token");
    }

    // Step 2: Create PayPal Order
    $paypalOrderId = createPayPalOrder($accessToken, $order_code, $pay_amt);
    
    if (!$paypalOrderId) {
        throw new Exception("Failed to create PayPal order");
    }

    // Step 3: Store payment record in database
    $insertPayment = "
        INSERT INTO rpos_payment (
            pay_id, pay_code, order_code, customer_id, pay_amt, 
            pay_method, status, paypal_order_id, discount_type, 
            discount_percentage, discount_amount, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ";
    
    $paymentStmt = $DB_con->prepare($insertPayment);
    $paymentStmt->execute([
        $pay_id,
        $pay_code,
        $order_code,
        $customer_id,
        $pay_amt,
        'PayPal',
        'PENDING',
        $paypalOrderId,
        $discount_type,
        $discount_percentage,
        $discount_amount
    ]);

    // Return success with PayPal token
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'PayPal payment initiated. Redirecting to PayPal...',
        'paypal_token' => $paypalOrderId, // TOKEN FOR MOBILE APP
        'payment' => [
            'pay_id' => $pay_id,
            'pay_code' => $pay_code,
            'order_code' => $order_code,
            'pay_amt' => $pay_amt,
            'pay_method' => 'PayPal',
            'paypal_order_id' => $paypalOrderId
        ]
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
?>


