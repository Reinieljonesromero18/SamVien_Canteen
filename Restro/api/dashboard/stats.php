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
    // Get dashboard statistics
    
    // Total sales
    $query = "SELECT SUM(order_total) as total_sales FROM rpos_orders WHERE order_status = 'completed'";
    $stmt = $dbh->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_sales = (float)($result['total_sales'] ?? 0);

    // Total orders
    $query = "SELECT COUNT(*) as total_orders FROM rpos_orders";
    $stmt = $dbh->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_orders = (int)($result['total_orders'] ?? 0);

    // Pending orders
    $query = "SELECT COUNT(*) as pending_orders FROM rpos_orders WHERE order_status = 'pending'";
    $stmt = $dbh->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $pending_orders = (int)($result['pending_orders'] ?? 0);

    // Total customers
    $query = "SELECT COUNT(*) as total_customers FROM rpos_customers";
    $stmt = $dbh->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_customers = (int)($result['total_customers'] ?? 0);

    // Total products
    $query = "SELECT COUNT(*) as total_products FROM rpos_products";
    $stmt = $dbh->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_products = (int)($result['total_products'] ?? 0);

    // Today's sales
    $query = "SELECT SUM(order_total) as today_sales FROM rpos_orders WHERE DATE(created_at) = CURDATE() AND order_status = 'completed'";
    $stmt = $dbh->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $today_sales = (float)($result['today_sales'] ?? 0);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'stats' => [
            'total_sales' => $total_sales,
            'total_orders' => $total_orders,
            'pending_orders' => $pending_orders,
            'total_customers' => $total_customers,
            'total_products' => $total_products,
            'today_sales' => $today_sales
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
