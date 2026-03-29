<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../Restro/admin/config/pdoconfig.php';
$dbh = $DB_con;

try {
    $query = "SELECT * FROM rpos_product_categories ORDER BY category_name ASC";
    $stmt = $dbh->prepare($query);
    $stmt->execute();

    $categories = [];
    if ($stmt->rowCount() > 0) {
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $categories[] = [
                'category_id' => $row['category_id'],
                'category_code' => $row['category_code'],
                'category_name' => $row['category_name'],
                'category_desc' => $row['category_desc'],
                'created_at' => date('c', strtotime($row['created_at']))
            ];
        }
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'categories' => $categories
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
