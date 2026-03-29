<?php
/**
 * API Change Password Endpoint
 * File: /api/auth/change-password.php
 * Allows customers to change their password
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
    // Get JSON data
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        throw new Exception('Invalid input data');
    }

    $customer_id = $input['customer_id'] ?? null;
    $current_password = $input['current_password'] ?? null;
    $new_password = $input['new_password'] ?? null;

    // Validate required fields
    if (empty($customer_id) || empty($current_password) || empty($new_password)) {
        throw new Exception('Customer ID, current password, and new password are required');
    }

    // Check if customer exists
    $query = "SELECT customer_id, customer_password FROM rpos_customers WHERE customer_id = ? LIMIT 1";
    $stmt = $DB_con->prepare($query);
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {
        throw new Exception("Customer not found");
    }

    // Verify current password
    if (!password_verify($current_password, $customer['customer_password'])) {
        throw new Exception("Current password is incorrect");
    }

    // Hash new password
    $hashedPassword = password_hash($new_password, PASSWORD_BCRYPT);

    // Update password
    $updateQuery = "UPDATE rpos_customers SET customer_password = ? WHERE customer_id = ?";
    $updateStmt = $DB_con->prepare($updateQuery);
    $updateStmt->execute([$hashedPassword, $customer_id]);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Password changed successfully',
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
?>
