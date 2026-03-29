<?php
/**
 * API Payment Verification Endpoint
 * File: /api/payments/verify.php
 * Verifies payment status for an order
 */

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../../Restro/admin/config/pdoconfig.php';

// CORS Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get order code from query parameter
    $order_code = $_GET['order_code'] ?? null;

    if (empty($order_code)) {
        throw new Exception('Order code is required');
    }

    // Get payment info from database
    $query = "SELECT p.*, o.order_status FROM rpos_payments p 
              LEFT JOIN rpos_orders o ON p.order_code = o.order_code 
              WHERE p.order_code = ? 
              ORDER BY p.id DESC 
              LIMIT 1";
    
    $stmt = $DB_con->prepare($query);
    $stmt->execute([$order_code]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        throw new Exception("Payment information not found");
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Payment information retrieved',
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
