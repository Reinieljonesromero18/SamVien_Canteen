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

$request_method = $_SERVER['REQUEST_METHOD'];
$request_data = json_decode(file_get_contents("php://input"), true);

// GET - List all available riders
if ($request_method == 'GET' && isset($_GET['action']) && $_GET['action'] == 'available') {
    try {
        $query = "SELECT rider_id, rider_name, rider_phone, rider_status, current_latitude, current_longitude, total_deliveries, rating 
                  FROM rpos_riders 
                  WHERE rider_status = 'Available' 
                  ORDER BY rating DESC, total_deliveries ASC";
        $stmt = $dbh->prepare($query);
        $stmt->execute();

        $riders = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $riders[] = [
                'id' => $row['rider_id'],
                'name' => $row['rider_name'],
                'phone' => $row['rider_phone'],
                'status' => $row['rider_status'],
                'latitude' => $row['current_latitude'],
                'longitude' => $row['current_longitude'],
                'deliveries' => $row['total_deliveries'],
                'rating' => $row['rating']
            ];
        }

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Available riders retrieved',
            'data' => $riders
        ]);
        exit();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error retrieving riders: ' . $e->getMessage()
        ]);
        exit();
    }
}

// GET - Get rider details by ID
if ($request_method == 'GET' && isset($_GET['rider_id'])) {
    $rider_id = $_GET['rider_id'];
    
    try {
        $query = "SELECT rider_id, rider_name, rider_phone, rider_status, current_latitude, current_longitude, total_deliveries, rating 
                  FROM rpos_riders 
                  WHERE rider_id = :rider_id LIMIT 1";
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(':rider_id', $rider_id, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $rider = $stmt->fetch(PDO::FETCH_ASSOC);
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => 'Rider details retrieved',
                'data' => [
                    'id' => $rider['rider_id'],
                    'name' => $rider['rider_name'],
                    'phone' => $rider['rider_phone'],
                    'status' => $rider['rider_status'],
                    'latitude' => $rider['current_latitude'],
                    'longitude' => $rider['current_longitude'],
                    'deliveries' => $rider['total_deliveries'],
                    'rating' => $rider['rating']
                ]
            ]);
            exit();
        }

        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Rider not found'
        ]);
        exit();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error retrieving rider: ' . $e->getMessage()
        ]);
        exit();
    }
}

// POST - Assign rider to order
if ($request_method == 'POST' && isset($request_data['action']) && $request_data['action'] == 'assign') {
    $order_id = $request_data['order_id'] ?? null;
    $rider_id = $request_data['rider_id'] ?? null;

    if (!$order_id || !$rider_id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Order ID and Rider ID required'
        ]);
        exit();
    }

    try {
        // Update order with rider
        $query = "UPDATE rpos_orders SET rider_id = :rider_id, order_status_detailed = 'Ready' WHERE order_id = :order_id";
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(':rider_id', $rider_id, PDO::PARAM_STR);
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_STR);
        $stmt->execute();

        // Update rider status to Busy
        $query = "UPDATE rpos_riders SET rider_status = 'Busy' WHERE rider_id = :rider_id";
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(':rider_id', $rider_id, PDO::PARAM_STR);
        $stmt->execute();

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Rider assigned successfully',
            'data' => [
                'order_id' => $order_id,
                'rider_id' => $rider_id
            ]
        ]);
        exit();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error assigning rider: ' . $e->getMessage()
        ]);
        exit();
    }
}

http_response_code(400);
echo json_encode([
    'success' => false,
    'message' => 'Invalid request'
]);
