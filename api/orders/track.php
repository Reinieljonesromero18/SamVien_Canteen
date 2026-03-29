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

// GET - Track single order with rider info
if ($request_method == 'GET' && isset($_GET['order_id'])) {
    $order_id = $_GET['order_id'];
    
    try {
        $query = "SELECT o.order_id, o.order_code, o.customer_id, o.customer_name, 
                         o.order_status, o.order_status_detailed, o.customer_address,
                         o.delivery_latitude, o.delivery_longitude, o.rider_id, o.created_at,
                         r.rider_id, r.rider_name, r.rider_phone, r.rider_status,
                         r.current_latitude, r.current_longitude, r.rating
                  FROM rpos_orders o
                  LEFT JOIN rpos_riders r ON o.rider_id = r.rider_id
                  WHERE o.order_id = :order_id LIMIT 1";
        
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $response_data = [
                'order_id' => $order['order_id'],
                'order_code' => $order['order_code'],
                'customer_name' => $order['customer_name'],
                'customer_address' => $order['customer_address'],
                'status' => $order['order_status_detailed'] ?? $order['order_status'],
                'delivery_location' => [
                    'latitude' => $order['delivery_latitude'],
                    'longitude' => $order['delivery_longitude']
                ],
                'created_at' => $order['created_at']
            ];

            // Add rider info if assigned
            if ($order['rider_id']) {
                $response_data['rider'] = [
                    'id' => $order['rider_id'],
                    'name' => $order['rider_name'],
                    'phone' => $order['rider_phone'],
                    'status' => $order['rider_status'],
                    'current_location' => [
                        'latitude' => $order['current_latitude'],
                        'longitude' => $order['current_longitude']
                    ],
                    'rating' => $order['rating']
                ];
            }

            // Get latest tracking location
            $trackQuery = "SELECT latitude, longitude, status, updated_at FROM rpos_order_tracking 
                          WHERE order_id = :order_id ORDER BY updated_at DESC LIMIT 1";
            $trackStmt = $dbh->prepare($trackQuery);
            $trackStmt->bindParam(':order_id', $order_id, PDO::PARAM_STR);
            $trackStmt->execute();

            if ($trackStmt->rowCount() > 0) {
                $track = $trackStmt->fetch(PDO::FETCH_ASSOC);
                $response_data['current_location'] = [
                    'latitude' => $track['latitude'],
                    'longitude' => $track['longitude'],
                    'status' => $track['status'],
                    'updated_at' => $track['updated_at']
                ];
            }

            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => 'Order tracking retrieved',
                'data' => $response_data
            ]);
            exit();
        }

        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Order not found'
        ]);
        exit();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error tracking order: ' . $e->getMessage()
        ]);
        exit();
    }
}

// POST - Update tracking location (for rider app)
if ($request_method == 'POST' && isset($request_data['action']) && $request_data['action'] == 'update_location') {
    $order_id = $request_data['order_id'] ?? null;
    $rider_id = $request_data['rider_id'] ?? null;
    $latitude = $request_data['latitude'] ?? null;
    $longitude = $request_data['longitude'] ?? null;
    $status = $request_data['status'] ?? 'In Progress';

    if (!$order_id || !$latitude || !$longitude) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Order ID, latitude, and longitude required'
        ]);
        exit();
    }

    try {
        // Generate tracking ID
        $tracking_id = uniqid('TRACK_');

        // Insert tracking record
        $query = "INSERT INTO rpos_order_tracking (tracking_id, order_id, rider_id, latitude, longitude, status) 
                  VALUES (:tracking_id, :order_id, :rider_id, :latitude, :longitude, :status)";
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(':tracking_id', $tracking_id, PDO::PARAM_STR);
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_STR);
        $stmt->bindParam(':rider_id', $rider_id, PDO::PARAM_STR);
        $stmt->bindParam(':latitude', $latitude);
        $stmt->bindParam(':longitude', $longitude);
        $stmt->bindParam(':status', $status);
        $stmt->execute();

        // Update rider current location
        if ($rider_id) {
            $query = "UPDATE rpos_riders SET current_latitude = :latitude, current_longitude = :longitude 
                      WHERE rider_id = :rider_id";
            $stmt = $dbh->prepare($query);
            $stmt->bindParam(':latitude', $latitude);
            $stmt->bindParam(':longitude', $longitude);
            $stmt->bindParam(':rider_id', $rider_id, PDO::PARAM_STR);
            $stmt->execute();
        }

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Location updated successfully',
            'data' => [
                'tracking_id' => $tracking_id,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'status' => $status
            ]
        ]);
        exit();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error updating location: ' . $e->getMessage()
        ]);
        exit();
    }
}

http_response_code(400);
echo json_encode([
    'success' => false,
    'message' => 'Invalid request'
]);
