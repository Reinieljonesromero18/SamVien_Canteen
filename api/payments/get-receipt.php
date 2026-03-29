<?php
/**
 * API Get Receipt Endpoint
 * File: /api/payments/get-receipt.php
 * Retrieves receipt details for a completed order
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

    // Get order details
    $orderQuery = "SELECT o.*, c.customer_name, c.customer_email, c.customer_phoneno 
                   FROM rpos_orders o 
                   LEFT JOIN rpos_customers c ON o.customer_id = c.customer_id 
                   WHERE o.order_code = ? LIMIT 1";
    
    $orderStmt = $DB_con->prepare($orderQuery);
    $orderStmt->execute([$order_code]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        throw new Exception("Order not found");
    }

    // Get payment details
    $paymentQuery = "SELECT * FROM rpos_payments WHERE order_code = ? ORDER BY id DESC LIMIT 1";
    $paymentStmt = $DB_con->prepare($paymentQuery);
    $paymentStmt->execute([$order_code]);
    $payment = $paymentStmt->fetch(PDO::FETCH_ASSOC);

    // Get order items
    $itemsQuery = "SELECT * FROM rpos_orders_items WHERE order_id = ?";
    $itemsStmt = $DB_con->prepare($itemsQuery);
    $itemsStmt->execute([$order['order_id']]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate tax (assuming 5% tax rate - adjust as needed)
    $taxRate = 0.05;
    $subtotal = floatval($order['subtotal']) ?? 0;
    $taxAmount = $subtotal * $taxRate;
    $discountAmount = floatval($payment['discount_amount'] ?? 0);

    // Generate receipt
    $receipt = [
        'id' => $order['order_id'],
        'receipt_number' => 'RCP-' . strtoupper($order['order_code']),
        'order_code' => $order['order_code'],
        'customer_id' => $order['customer_id'],
        'customer_name' => $order['customer_name'] ?? 'Guest Customer',
        'customer_email' => $order['customer_email'] ?? 'N/A',
        'customer_phone' => $order['customer_phoneno'] ?? 'N/A',
        'items' => array_map(function($item) {
            return [
                'id' => $item['items_id'],
                'prod_id' => $item['prod_id'],
                'prod_name' => $item['prod_name'],
                'prod_price' => floatval($item['prod_price']),
                'prod_qty' => intval($item['prod_qty']),
            ];
        }, $items),
        'subtotal' => $subtotal,
        'delivery_fee' => floatval($order['delivery_fee'] ?? 0),
        'discount_amount' => $discountAmount,
        'tax_amount' => $taxAmount,
        'total_amount' => floatval($order['total'] ?? 0),
        'payment_method' => $payment['pay_method'] ?? 'Unknown',
        'transaction_id' => $payment['pay_id'] ?? null,
        'amount_tendered' => floatval($payment['customer_payment'] ?? 0),
        'change_amount' => floatval($payment['change_amount'] ?? 0),
        'status' => $payment['status'] ?? 'Completed',
        'issued_at' => date('c', strtotime($order['created_at'])),
        'store_name' => 'SamVien Canteen',
        'store_address' => '123 Main Street, City',
        'store_phone' => '+63-123-456-7890',
    ];

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Receipt retrieved successfully',
        'receipt' => $receipt,
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
?>
