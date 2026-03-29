<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS, PUT');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../Restro/admin/config/pdoconfig.php';
$dbh = $DB_con;

$request_method = $_SERVER['REQUEST_METHOD'];
$request_data = json_decode(file_get_contents("php://input"), true);

// GET profile - retrieve customer profile with address
if ($request_method == 'GET' && isset($_GET['customer_id'])) {
    $customer_id = $_GET['customer_id'];
    
    try {
        $query = "SELECT customer_id, customer_name, customer_email, customer_phoneno, customer_address, created_at FROM rpos_customers WHERE customer_id = :customer_id LIMIT 1";
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(':customer_id', $customer_id, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => 'Profile retrieved successfully',
                'data' => [
                    'id' => $customer['customer_id'],
                    'name' => $customer['customer_name'],
                    'email' => $customer['customer_email'],
                    'phone' => $customer['customer_phoneno'],
                    'address' => $customer['customer_address'] ?? '',
                    'created_at' => $customer['created_at']
                ]
            ]);
            exit();
        }

        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Customer not found'
        ]);
        exit();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error retrieving profile: ' . $e->getMessage()
        ]);
        exit();
    }
}

// PUT/POST - Update customer profile with address
if (($request_method == 'PUT' || $request_method == 'POST') && isset($request_data['customer_id'])) {
    $customer_id = $request_data['customer_id'];
    $customer_name = $request_data['name'] ?? null;
    $customer_email = $request_data['email'] ?? null;
    $customer_phone = $request_data['phone'] ?? null;
    $customer_address = $request_data['address'] ?? null;

    try {
        // Build dynamic update query
        $updateFields = [];
        $bindParams = [':customer_id' => $customer_id];

        if ($customer_name) {
            $updateFields[] = "customer_name = :name";
            $bindParams[':name'] = $customer_name;
        }
        if ($customer_email) {
            $updateFields[] = "customer_email = :email";
            $bindParams[':email'] = $customer_email;
        }
        if ($customer_phone) {
            $updateFields[] = "customer_phoneno = :phone";
            $bindParams[':phone'] = $customer_phone;
        }
        if ($customer_address !== null) {
            $updateFields[] = "customer_address = :address";
            $bindParams[':address'] = $customer_address;
        }

        if (empty($updateFields)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'No fields to update'
            ]);
            exit();
        }

        $query = "UPDATE rpos_customers SET " . implode(', ', $updateFields) . " WHERE customer_id = :customer_id";
        $stmt = $dbh->prepare($query);
        
        foreach ($bindParams as $param => $value) {
            $stmt->bindParam($param, $bindParams[$param]);
        }
        
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => [
                    'id' => $customer_id,
                    'name' => $customer_name,
                    'email' => $customer_email,
                    'phone' => $customer_phone,
                    'address' => $customer_address
                ]
            ]);
            exit();
        }

        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'No changes made'
        ]);
        exit();
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error updating profile: ' . $e->getMessage()
        ]);
        exit();
    }
}

http_response_code(400);
echo json_encode([
    'success' => false,
    'message' => 'Invalid request'
]);
