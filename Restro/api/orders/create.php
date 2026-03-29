<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../admin/config/pdoconfig.php';

$data = json_decode(file_get_contents("php://input"), true);

try {
    // Validate required fields
    if (!isset($data['customer_id']) || !isset($data['items']) || empty($data['items'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid order data']);
        exit();
    }

    $order_id = 'ORD-' . uniqid();
    $customer_id = $data['customer_id'];
    $cashier_id = $data['cashier_id'] ?? null;
    $items = $data['items'];
    $discount = (float)($data['discount'] ?? 0);
    $tax = (float)($data['tax'] ?? 0);
    $payment_method = $data['payment_method'] ?? 'cash';
    
    // Calculate subtotal
    $subtotal = 0;
    foreach ($items as $item) {
        $subtotal += ((float)$item['price'] * (int)$item['quantity']);
    }
    
    $total = $subtotal - ($subtotal * ($discount / 100)) + $tax;

    // Insert order
    $query = "INSERT INTO rpos_orders (order_id, customer_id, cashier_id, order_subtotal, 
              order_discount, order_tax, order_total, order_status, payment_method, created_at) 
              VALUES (:order_id, :customer_id, :cashier_id, :subtotal, :discount, :tax, :total, 'pending', :payment_method, NOW())";
    
    $stmt = $dbh->prepare($query);
    $stmt->bindParam(':order_id', $order_id);
    $stmt->bindParam(':customer_id', $customer_id);
    $stmt->bindParam(':cashier_id', $cashier_id);
    $stmt->bindParam(':subtotal', $subtotal);
    $stmt->bindParam(':discount', $discount);
    $stmt->bindParam(':tax', $tax);
    $stmt->bindParam(':total', $total);
    $stmt->bindParam(':payment_method', $payment_method);
    $stmt->execute();

    // Insert order items
    foreach ($items as $item) {
        $order_item_id = 'ORDITEM-' . uniqid();
        $query = "INSERT INTO rpos_order_items (order_item_id, order_id, product_id, item_quantity, item_price) 
                  VALUES (:order_item_id, :order_id, :product_id, :quantity, :price)";
        
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(':order_item_id', $order_item_id);
        $stmt->bindParam(':order_id', $order_id);
        $stmt->bindParam(':product_id', $item['product_id']);
        $stmt->bindParam(':quantity', $item['quantity']);
        $stmt->bindParam(':price', $item['price']);
        $stmt->execute();
    }

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Order created successfully',
        'order' => [
            'order_id' => $order_id,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'total' => $total,
            'status' => 'pending'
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
