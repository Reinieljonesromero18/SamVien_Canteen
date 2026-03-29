<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../admin/config/pdoconfig.php';

try {
    $order_id = isset($_GET['order_id']) ? $_GET['order_id'] : null;
    
    if (!$order_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Order ID required']);
        exit();
    }

    // Get order details
    $query = "SELECT o.*, c.customer_name, c.customer_email FROM rpos_orders o 
              LEFT JOIN rpos_customers c ON o.customer_id = c.customer_id
              WHERE o.order_id = :order_id";
    $stmt = $dbh->prepare($query);
    $stmt->bindParam(':order_id', $order_id);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit();
    }

    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get order items
    $query = "SELECT oi.*, p.product_name FROM rpos_order_items oi 
              LEFT JOIN rpos_products p ON oi.product_id = p.product_id
              WHERE oi.order_id = :order_id";
    $stmt = $dbh->prepare($query);
    $stmt->bindParam(':order_id', $order_id);
    $stmt->execute();

    $items = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $items[] = [
            'product_id' => $row['product_id'],
            'product_name' => $row['product_name'],
            'quantity' => (int)$row['item_quantity'],
            'price' => (float)$row['item_price']
        ];
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'order' => [
            'order_id' => $order['order_id'],
            'customer_id' => $order['customer_id'],
            'customer_name' => $order['customer_name'],
            'subtotal' => (float)$order['order_subtotal'],
            'discount' => (float)$order['order_discount'],
            'tax' => (float)$order['order_tax'],
            'total' => (float)$order['order_total'],
            'status' => $order['order_status'],
            'payment_method' => $order['payment_method'],
            'items' => $items,
            'created_at' => date('c', strtotime($order['created_at']))
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
