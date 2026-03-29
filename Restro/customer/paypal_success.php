<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/paypal-config.php');
include('config/code-generator.php');

check_login();

// Check if PayPal token is present
if (!isset($_GET['token'])) {
    header('Location: dashboard.php');
    exit;
}

$paypal_token = $_GET['token'];

// Capture the PayPal order
$paypal_response = capturePayPalOrder($paypal_token);

// Check if capture was successful
if (isset($paypal_response['status']) && $paypal_response['status'] == 'COMPLETED') {
    // Payment was successful
    // Safely extract payment details from PayPal response
    $order_code = isset($paypal_response['purchase_units'][0]['reference_id']) ? $paypal_response['purchase_units'][0]['reference_id'] : '';
    $pay_amt = isset($paypal_response['purchase_units'][0]['payments']['captures'][0]['amount']['value']) ? $paypal_response['purchase_units'][0]['payments']['captures'][0]['amount']['value'] : 0;
    $transaction_id = isset($paypal_response['id']) ? $paypal_response['id'] : '';
    $customer_id = $_SESSION['customer_id'];
    
    // Validate extracted data
    if (empty($order_code) || empty($pay_amt) || empty($transaction_id)) {
        $_SESSION['error'] = 'PayPal response missing critical data. Please contact support.';
        header('Location: dashboard.php');
        exit;
    }
    
    // Generate payment code and ID using code-generator functions
    // Create alphanumeric code (10 characters)
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    $pay_code = '';
    for ($i = 0; $i < 10; $i++) {
        $pay_code .= $characters[rand(0, strlen($characters) - 1)];
    }
    
    // Create numeric ID (6 characters)
    $pay_id = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    
    $pay_method = 'PayPal';
    $order_status = 'Paid';
    
    // Get payment info from session if available
    $customer_payment = 0;
    $change_amount = 0;
    $discount_type = 'None';
    $discount_percentage = 0;
    $discount_amount = 0;
    $pay_id = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    
    if (isset($_SESSION['paypal_payment'])) {
        $payment_info = $_SESSION['paypal_payment'];
        $customer_payment = isset($payment_info['customer_payment']) ? $payment_info['customer_payment'] : 0;
        $change_amount = isset($payment_info['change_amount']) ? $payment_info['change_amount'] : 0;
        $discount_type = isset($payment_info['discount_type']) ? $payment_info['discount_type'] : 'None';
        $discount_percentage = isset($payment_info['discount_percentage']) ? $payment_info['discount_percentage'] : 0;
        $discount_amount = isset($payment_info['discount_amount']) ? $payment_info['discount_amount'] : 0;
        $pay_id = isset($payment_info['pay_id']) ? $payment_info['pay_id'] : $pay_id;
        unset($_SESSION['paypal_payment']); // Clear session data
    }
    
    // Insert payment record with customer payment and change
    $postQuery = "INSERT INTO rpos_payments (pay_id, pay_code, order_code, customer_id, pay_amt, pay_method, customer_payment, change_amount, discount_type, discount_percentage, discount_amount) VALUES(?,?,?,?,?,?,?,?,?,?,?)";
    $upQry = "UPDATE rpos_orders SET order_status = ? WHERE order_code = ?";
    
    $postStmt = $mysqli->prepare($postQuery);
    $upStmt = $mysqli->prepare($upQry);
    
    $postStmt->bind_param('ssssssddsii', $pay_id, $pay_code, $order_code, $customer_id, $pay_amt, $pay_method, $customer_payment, $change_amount, $discount_type, $discount_percentage, $discount_amount);
    $upStmt->bind_param('ss', $order_status, $order_code);
    
    if ($postStmt->execute() && $upStmt->execute()) {
        // Payment successful
        $_SESSION['success'] = 'Payment successful! Transaction ID: ' . $transaction_id;
        header('Location: payments_reports.php');
        exit;
    } else {
        $_SESSION['error'] = 'Payment captured but failed to save. Please contact support.';
        header('Location: payments_reports.php');
        exit;
    }
} else {
    // Payment failed
    $error_message = isset($paypal_response['message']) ? $paypal_response['message'] : 'Payment processing failed';
    if (isset($paypal_response['details'])) {
        $error_message .= ' - ' . $paypal_response['details'][0]['issue'];
    }
    $_SESSION['error'] = 'PayPal Payment Failed: ' . $error_message;
    header('Location: dashboard.php');
    exit;
}
?>
