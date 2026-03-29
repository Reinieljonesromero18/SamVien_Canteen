<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Check if request is OPTIONS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Include database connection
require_once __DIR__ . '/../../Restro/admin/config/pdoconfig.php';

// Assign $dbh to $DB_con for compatibility
$dbh = $DB_con;

// Get request data
$request_method = $_SERVER['REQUEST_METHOD'];
$request_data = json_decode(file_get_contents("php://input"), true);

if ($request_method == 'POST') {
    // Validate required fields
    if (!isset($request_data['name']) || !isset($request_data['email']) || !isset($request_data['password'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing required fields: name, email, password'
        ]);
        exit();
    }

    $name = trim($request_data['name']);
    $email = trim($request_data['email']);
    $password = $request_data['password'];
    $phone = isset($request_data['phoneno']) ? trim($request_data['phoneno']) : '';

    // Validate inputs
    if (empty($name) || empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Name, email, and password cannot be empty'
        ]);
        exit();
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid email format'
        ]);
        exit();
    }

    // Validate password length
    if (strlen($password) < 6) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Password must be at least 6 characters long'
        ]);
        exit();
    }

    try {
        // Check if email already exists in customers table
        $query = "SELECT customer_id FROM rpos_customers WHERE customer_email = :email LIMIT 1";
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'Email already registered'
            ]);
            exit();
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Generate customer ID (timestamp-based)
        $customer_id = 'CUST_' . time() . '_' . bin2hex(random_bytes(4));

        // Insert new customer
        $query = "INSERT INTO rpos_customers (customer_id, customer_name, customer_email, customer_password, customer_phoneno, created_at) 
                  VALUES (:id, :name, :email, :password, :phone, NOW())";
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(':id', $customer_id, PDO::PARAM_STR);
        $stmt->bindParam(':name', $name, PDO::PARAM_STR);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->bindParam(':password', $hashed_password, PDO::PARAM_STR);
        $stmt->bindParam(':phone', $phone, PDO::PARAM_STR);
        $stmt->execute();

        // Get the created customer
        $query = "SELECT * FROM rpos_customers WHERE customer_id = :id LIMIT 1";
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(':id', $customer_id, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            $token = bin2hex(random_bytes(32));

            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Registration successful',
                'token' => $token,
                'user' => [
                    'id' => $user['customer_id'],
                    'email' => $user['customer_email'],
                    'name' => $user['customer_name'],
                    'phone' => $user['customer_phoneno'] ?? '',
                    'address' => $user['customer_address'] ?? '',
                    'profile_picture' => $user['profile_img'] ?? '',
                    'role' => 'customer',
                    'created_at' => date('c', strtotime($user['created_at']))
                ]
            ]);
            exit();
        }

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
        exit();
    }
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Use POST.'
    ]);
}
?>
