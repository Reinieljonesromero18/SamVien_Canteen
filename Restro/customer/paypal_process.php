<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/paypal-config.php');

check_login();

if (!isset($_GET['order_code']) || !isset($_GET['amount'])) {
    $_SESSION['error'] = 'Invalid request parameters';
    header('Location: dashboard.php');
    exit;
}

// Check if PayPal credentials are configured
if (PAYPAL_CLIENT_ID === 'YOUR_SANDBOX_CLIENT_ID' || PAYPAL_CLIENT_SECRET === 'YOUR_SANDBOX_CLIENT_SECRET') {
    $_SESSION['error'] = 'PayPal is not configured. Please add your API credentials in the admin panel or contact support.';
    header('Location: dashboard.php');
    exit;
}

$order_code = $_GET['order_code'];
$amount = $_GET['amount'];
$customer_id = $_SESSION['customer_id'];

// Validate amount
if (!is_numeric($amount) || $amount <= 0) {
    $_SESSION['error'] = 'Invalid amount';
    header('Location: dashboard.php');
    exit;
}

// Create PayPal order
$paypal_response = createPayPalOrder($amount, 'PHP', $order_code, 'Order: ' . $order_code);

if (isset($paypal_response['id'])) {
    // Find the PayPal approval link
    if (isset($paypal_response['links']) && is_array($paypal_response['links'])) {
        foreach ($paypal_response['links'] as $link) {
            if ($link['rel'] === 'approve') {
                // Redirect user to PayPal
                header('Location: ' . $link['href']);
                exit;
            }
        }
    }
    
    // If no approve link found
    $_SESSION['error'] = 'Could not create PayPal payment link. Response: ' . json_encode($paypal_response);
    header('Location: pay_order.php?order_code=' . $order_code);
    exit;
} else {
    $error = isset($paypal_response['message']) ? $paypal_response['message'] : 'Unknown error';
    $details = isset($paypal_response['details']) ? json_encode($paypal_response['details']) : '';
    $_SESSION['error'] = 'PayPal Error: ' . $error . ($details ? ' - ' . $details : '');
    header('Location: pay_order.php?order_code=' . $order_code);
    exit;
}
?>
