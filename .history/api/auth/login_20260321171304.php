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

if ($request_method == 'POST' && isset($request_data['email']) && isset($request_data['password'])) {
    $email = $request_data['email'];
    $password = $request_data['password'];

    try {
        // Query user from database
        $query = "SELECT * FROM rpos_staff WHERE staff_email = :email LIMIT 1";
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Verify password
            if (password_verify($password, $user['staff_password'])) {
                // Generate simple token
                $token = bin2hex(random_bytes(32));
                
                http_response_code(200);
                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful',
                    'token' => $token,
                    'user' => [
                        'id' => $user['staff_id'],
                        'email' => $user['staff_email'],
                        'name' => $user['staff_name'],
                        'phone' => $user['staff_phone'] ?? '',
                        'role' => strtolower($user['staff_role']),
                        'created_at' => date('c', strtotime($user['created_at']))
                    ]
                ]);
                exit();
            }
        }

        // Also check customer table
        $query = "SELECT * FROM rpos_customers WHERE customer_email = :email LIMIT 1";
        $stmt = $dbh->prepare($query);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Try modern password_hash() first (current standard)
            if (password_verify($password, $user['customer_password'])) {
                $token = bin2hex(random_bytes(32));
                
                http_response_code(200);
                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful',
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
            } else {
                // Fallback: Try legacy sha1(md5()) for backward compatibility
                $legacy_password = sha1(md5($password));
                if ($legacy_password === $user['customer_password']) {
                    $token = bin2hex(random_bytes(32));
                    
                    http_response_code(200);
                    echo json_encode([
                        'success' => true,
                        'message' => 'Login successful',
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
            }
        }

        // Invalid credentials
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid email or password'
        ]);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
} else {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing email or password'
    ]);
}
?>
