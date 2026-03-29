<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../Restro/admin/config/pdoconfig.php';
$dbh = $DB_con;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $request_data = json_decode(file_get_contents("php://input"), true);

    try {
        // Validate required fields
        if (!isset($request_data['customer_id']) || !isset($request_data['items']) || !isset($request_data['total'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Missing required fields'
            ]);
            exit();
        }

        $customer_id = $request_data['customer_id'];
        $customer_name = $request_data['customer_name'] ?? 'Guest';
        $items = $request_data['items'] ?? [];
        $subtotal = (float)$request_data['subtotal'] ?? 0;
        $delivery_fee = (float)$request_data['delivery_fee'] ?? 0;
        $total = (float)$request_data['total'] ?? 0;
        $delivery_address = $request_data['delivery_address'] ?? '';
        $order_status = 'Pending';

        // Generate unique order ID
        $order_id = 'ORD' . date('YmdHis') . random_int(10000, 99999);
        $order_code = 'ORD' . date('YmdHis') . random_int(100, 999);

        // Insert order items (one row per item)
        if (is_array($items) && count($items) > 0) {
            foreach ($items as $item) {
                $prod_id = $item['product_id'] ?? '';
                $prod_name = $item['product_name'] ?? '';
                $prod_price = (float)($item['product_price'] ?? 0);
                $prod_qty = (int)($item['product_qty'] ?? 1);
                
                try {
                    // First try with all columns
                    $query = "INSERT INTO rpos_orders (order_id, order_code, customer_id, customer_name, prod_id, prod_name, prod_price, prod_qty, subtotal, delivery_fee, delivery_address, order_status, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                    $stmt = $dbh->prepare($query);
                    $stmt->execute([$order_id, $order_code, $customer_id, $customer_name, $prod_id, $prod_name, $prod_price, $prod_qty, $subtotal, $delivery_fee, $delivery_address, $order_status]);
                } catch (PDOException $e) {
                    // If error, try with basic columns only
                    try {
                        $query = "INSERT INTO rpos_orders (order_id, order_code, customer_id, customer_name, prod_id, prod_name, prod_price, prod_qty, order_status, created_at) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                        $stmt = $dbh->prepare($query);
                        $stmt->execute([$order_id, $order_code, $customer_id, $customer_name, $prod_id, $prod_name, $prod_price, $prod_qty, $order_status]);
                    } catch (PDOException $fallback_error) {
                        throw new Exception('Database error: ' . $fallback_error->getMessage());
                    }
                }
            }
        } else {
            throw new Exception('No items in order');
        }

        http_response_code(201);
        
        // Format items for response (add both field name variations)
        $formattedItems = array_map(function($item) {
            return [
                'id' => '',
                'product_id' => $item['product_id'] ?? '',
                'product_name' => $item['product_name'] ?? '',
                'product_price' => (float)($item['product_price'] ?? 0),
                'product_qty' => (int)($item['product_qty'] ?? 1),
                'prod_id' => $item['product_id'] ?? '',
                'prod_name' => $item['product_name'] ?? '',
                'prod_price' => (float)($item['product_price'] ?? 0),
                'prod_qty' => (int)($item['product_qty'] ?? 1),
            ];
        }, $items);
        
        echo json_encode([
            'success' => true,
            'message' => 'Order created successfully',
            'order_id' => $order_id,
            'order' => [
                'order_id' => $order_id,
                'order_code' => $order_code,
                'customer_id' => $customer_id,
                'customer_name' => $customer_name,
                'total' => $total,
                'delivery_fee' => $delivery_fee,
                'subtotal' => $subtotal,
                'delivery_address' => $delivery_address,
                'order_status' => $order_status,
                'items' => $formattedItems,
                'created_at' => date('c')
            ]
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
}
?>
