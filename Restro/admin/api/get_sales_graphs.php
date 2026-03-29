<?php
header('Content-Type: application/json');
session_start();
include('../config/config.php');
include('../config/checklogin.php');
check_login();

$period = isset($_GET['period']) ? $_GET['period'] : 'weekly';

if ($period == 'weekly') {
    // Get last 7 days sales
    $query = "SELECT DATE(rpos_payments.created_at) as sale_date, SUM(rpos_payments.pay_amt) as total_sales 
              FROM rpos_payments 
              WHERE rpos_payments.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
              GROUP BY DATE(rpos_payments.created_at) 
              ORDER BY DATE(rpos_payments.created_at) ASC";
} elseif ($period == 'monthly') {
    // Get last 12 months sales
    $query = "SELECT DATE_FORMAT(rpos_payments.created_at, '%Y-%m') as sale_date, SUM(rpos_payments.pay_amt) as total_sales 
              FROM rpos_payments 
              WHERE rpos_payments.created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) 
              GROUP BY DATE_FORMAT(rpos_payments.created_at, '%Y-%m') 
              ORDER BY DATE_FORMAT(rpos_payments.created_at, '%Y-%m') ASC";
} elseif ($period == 'yearly') {
    // Get last 5 years sales
    $query = "SELECT YEAR(rpos_payments.created_at) as sale_date, SUM(rpos_payments.pay_amt) as total_sales 
              FROM rpos_payments 
              WHERE rpos_payments.created_at >= DATE_SUB(NOW(), INTERVAL 5 YEAR) 
              GROUP BY YEAR(rpos_payments.created_at) 
              ORDER BY YEAR(rpos_payments.created_at) ASC";
} else {
    echo json_encode(['error' => 'Invalid period']);
    exit;
}

$stmt = $mysqli->prepare($query);
$stmt->execute();
$result = $stmt->get_result();

$labels = [];
$data = [];

while ($row = $result->fetch_assoc()) {
    $labels[] = $row['sale_date'];
    $data[] = (float)$row['total_sales'];
}

echo json_encode([
    'labels' => $labels,
    'data' => $data
]);

$stmt->close();
$mysqli->close();
?>
