<?php
/**
 * API Update Profile Endpoint
 * File: /api/auth/update-profile.php
 * Updates customer profile information including profile picture
 */

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../../Restro/admin/config/pdoconfig.php';

// CORS Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get customer ID
    $customer_id = $_POST['customer_id'] ?? null;
    
    if (empty($customer_id)) {
        throw new Exception('Customer ID is required');
    }

    // Get form data
    $name = $_POST['name'] ?? null;
    $email = $_POST['email'] ?? null;
    $phoneno = $_POST['phoneno'] ?? null;
    $address = $_POST['address'] ?? null;

    // Validate required fields
    if (empty($name) || empty($email) || empty($phoneno)) {
        throw new Exception('Name, email, and phone number are required');
    }

    // Check if customer exists
    $checkQuery = "SELECT customer_id FROM rpos_customers WHERE customer_id = ? LIMIT 1";
    $checkStmt = $DB_con->prepare($checkQuery);
    $checkStmt->execute([$customer_id]);
    
    if (!$checkStmt->fetch()) {
        throw new Exception("Customer not found");
    }

    // Handle profile picture upload
    $profilePictureUrl = null;
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['size'] > 0) {
        $uploadDir = __DIR__ . '/../../uploads/profiles/';
        
        // Create directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $file = $_FILES['profile_picture'];
        $fileName = 'profile_' . $customer_id . '_' . time() . '.jpg';
        $uploadPath = $uploadDir . $fileName;

        // Validate file
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowedTypes)) {
            throw new Exception('Invalid file type. Only JPEG, PNG, and GIF are allowed');
        }

        if ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
            throw new Exception('File size exceeds 5MB limit');
        }

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            throw new Exception('Failed to upload profile picture');
        }

        $profilePictureUrl = '/uploads/profiles/' . $fileName;
    }

    // Update customer information
    $updateQuery = "UPDATE rpos_customers SET customer_name = ?, customer_email = ?, customer_phoneno = ?";
    $params = [$name, $email, $phoneno];

    if (!empty($address)) {
        $updateQuery .= ", customer_address = ?";
        $params[] = $address;
    }

    if ($profilePictureUrl) {
        $updateQuery .= ", profile_img = ?";
        $params[] = $profilePictureUrl;
    }

    $updateQuery .= " WHERE customer_id = ?";
    $params[] = $customer_id;

    $updateStmt = $DB_con->prepare($updateQuery);
    $updateStmt->execute($params);

    // Fetch updated customer data
    $selectQuery = "SELECT customer_id as id, customer_name as name, customer_email as email, customer_phoneno as phone, customer_address as address, profile_img as profile_picture, created_at FROM rpos_customers WHERE customer_id = ? LIMIT 1";
    $selectStmt = $DB_con->prepare($selectQuery);
    $selectStmt->execute([$customer_id]);
    $customer = $selectStmt->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {
        throw new Exception('Failed to retrieve updated customer information');
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully',
        'user' => $customer,
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
?>
