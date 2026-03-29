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

// PayPal Configuration
define('PAYPAL_CLIENT_ID', getenv('PAYPAL_CLIENT_ID') ?: 'YOUR_SANDBOX_CLIENT_ID');
define('PAYPAL_CLIENT_SECRET', getenv('PAYPAL_CLIENT_SECRET') ?: 'YOUR_SANDBOX_CLIENT_SECRET');
define('PAYPAL_MODE', getenv('PAYPAL_MODE') ?: 'sandbox');
define('PAYPAL_BASE_URL', PAYPAL_MODE === 'production' 
    ? 'https://api-m.paypal.com' 
    : 'https://api-m.sandbox.paypal.com'
);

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

/**
 * Get PayPal Access Token
 */
function getPayPalAccessToken() {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => PAYPAL_BASE_URL . '/v1/oauth2/token',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
        CURLOPT_USERPWD => PAYPAL_CLIENT_ID . ':' . PAYPAL_CLIENT_SECRET,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_TIMEOUT => 30,
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        error_log("PayPal Token Error: HTTP $httpCode - $response");
        return null;
    }
    
    $data = json_decode($response, true);
    return $data['access_token'] ?? null;
}

/**
 * Create PayPal Order
 */
function createPayPalOrder($accessToken, $orderCode, $amount) {
    $payload = [
        'intent' => 'CAPTURE',
        'purchase_units' => [
            [
                'reference_id' => $orderCode,
                'amount' => [
                    'currency_code' => 'PHP',
                    'value' => number_format($amount, 2, '.', '')
                ],
                'description' => "SamVien Order #$orderCode"
            ]
        ],
        'return_url' => 'samviencanteen://payment/paypal/return',
        'cancel_url' => 'samviencanteen://payment/paypal/cancel'
    ];
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => PAYPAL_BASE_URL . '/v2/checkout/orders',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken
        ],
        CURLOPT_TIMEOUT => 30,
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 201 && $httpCode !== 200) {
        error_log("PayPal Order Creation Error: HTTP $httpCode - $response");
        return null;
    }
    
    $data = json_decode($response, true);
    return $data['id'] ?? null;
}
?>

