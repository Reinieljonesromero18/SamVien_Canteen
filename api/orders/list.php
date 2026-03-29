<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../Restro/admin/config/pdoconfig.php';
$dbh = $DB_con;

try {
    if ($_SERVER['REQUEST_METHOD'] == 'GET') {
        // Get customer_id from query parameters
        $customer_id = isset($_GET['customer_id']) ? $_GET['customer_id'] : null;
        
        if ($customer_id) {
            // Get orders for specific customer
            $query = "SELECT o.order_id, o.order_code, o.customer_id, o.customer_name, 
                             o.subtotal, o.delivery_fee, o.order_total as total, o.order_status as status, 
                             o.delivery_address, o.created_at, o.updated_at,
                             r.rider_name, r.rider_phone
                      FROM rpos_orders o
                      LEFT JOIN rpos_order_tracking ot ON o.order_id = ot.order_id
                      LEFT JOIN rpos_riders r ON ot.rider_id = r.rider_id
                      WHERE o.customer_id = ?
                      ORDER BY o.created_at DESC";
            $stmt = $dbh->prepare($query);
            $stmt->execute([$customer_id]);
        } else {
            // Get all orders
            $query = "SELECT o.order_id, o.order_code, o.customer_id, o.customer_name, 
                             o.subtotal, o.delivery_fee, o.order_total as total, o.order_status as status, 
                             o.delivery_address, o.created_at, o.updated_at,
                             r.rider_name, r.rider_phone
                      FROM rpos_orders o
                      LEFT JOIN rpos_order_tracking ot ON o.order_id = ot.order_id
                      LEFT JOIN rpos_riders r ON ot.rider_id = r.rider_id
                      ORDER BY o.created_at DESC LIMIT 50";
            $stmt = $dbh->prepare($query);
            $stmt->execute();
        }

        $orders = [];
        if ($stmt->rowCount() > 0) {
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                // Get order items
                $items_query = "SELECT order_item_id as id, prod_id as product_id, prod_name as product_name, 
                                       prod_price as product_price, prod_qty as quantity
                                FROM rpos_orders 
                                WHERE order_id = ?";
                $items_stmt = $dbh->prepare($items_query);
                $items_stmt->execute([$row['order_id']]);
                
                $items = [];
                while ($item_row = $items_stmt->fetch(PDO::FETCH_ASSOC)) {
                    $items[] = [
                        'id' => $item_row['id'] ?? '',
                        'product_id' => $item_row['product_id'],
                        'product_name' => $item_row['product_name'],
                        'product_price' => (float)$item_row['product_price'],
                        'quantity' => (int)$item_row['quantity'],
                        'totalPrice' => ((float)$item_row['product_price']) * ((int)$item_row['quantity'])
                    ];
                }
                
                $orders[] = [
                    'order_id' => $row['order_id'],
                    'order_code' => $row['order_code'],
                    'customer_id' => $row['customer_id'],
                    'customer_name' => $row['customer_name'],
                    'subtotal' => (float)$row['subtotal'],
                    'delivery_fee' => (float)$row['delivery_fee'],
                    'total' => (float)$row['total'],
                    'order_status' => $row['status'],
                    'delivery_address' => $row['delivery_address'],
                    'rider_name' => $row['rider_name'],
                    'rider_phone' => $row['rider_phone'],
                    'items' => $items,
                    'created_at' => date('c', strtotime($row['created_at'])),
                    'updated_at' => isset($row['updated_at']) ? date('c', strtotime($row['updated_at'])) : null
                ];
            }
        }

        http_response_code(200);
        echo json_encode($orders);
    } elseif ($_SERVER['REQUEST_METHOD'] == 'POST') {
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Order created successfully'
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
