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
    $category_id = isset($_GET['category_id']) ? $_GET['category_id'] : null;
    
    if ($category_id) {
        $query = "SELECT p.*, c.category_name FROM rpos_products p 
                  LEFT JOIN rpos_product_categories c ON p.category_id = c.category_id
                  WHERE p.category_id = :category_id ORDER BY p.product_name ASC";
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(':category_id', $category_id, PDO::PARAM_STR);
    } else {
        $query = "SELECT p.*, c.category_name FROM rpos_products p 
                  LEFT JOIN rpos_product_categories c ON p.category_id = c.category_id
                  ORDER BY p.product_name ASC";
        $stmt = $dbh->prepare($query);
    }
    
    $stmt->execute();

    $products = [];
    if ($stmt->rowCount() > 0) {
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $products[] = [
                'product_id' => $row['product_id'],
                'product_code' => $row['product_code'],
                'product_name' => $row['product_name'],
                'product_desc' => $row['product_desc'],
                'product_price' => (float)$row['product_price'],
                'category_id' => $row['category_id'],
                'category_name' => $row['category_name'] ?? 'Uncategorized',
                'product_quantity' => (int)$row['product_quantity'],
                'product_image' => $row['product_image'] ?? null,
                'created_at' => date('c', strtotime($row['created_at']))
            ];
        }
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'products' => $products
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
