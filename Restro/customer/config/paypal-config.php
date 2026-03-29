<?php
/**
 * PayPal Configuration for REST API
 * Get your credentials from: https://developer.paypal.com/
 */

// PayPal API Credentials
define('PAYPAL_MODE', 'sandbox'); // Use 'sandbox' for testing, 'live' for production

if (PAYPAL_MODE === 'sandbox') {
    // Sandbox Credentials - Use for testing
    define('PAYPAL_CLIENT_ID', 'Ae8asDn4eb8dJAs3JYrdZYrq2PDBgX3_I8J2InO28dH_h84SLGQHD46ihx7jxg0tMRJ5LGXK0bCE2G7s');
    define('PAYPAL_CLIENT_SECRET', 'ECZxul1JTEJSZGD_rAFOVUQqduBLqmozY8yQM0d-1jFSiMn5SHJjsAnRAPPLEKH6klQ6PFdLdQn-ltoW');
    define('PAYPAL_API_URL', 'https://api.sandbox.paypal.com');
} else {
    // Live Credentials - Use for production
    define('PAYPAL_CLIENT_ID', 'Ae8asDn4eb8dJAs3JYrdZYrq2PDBgX3_I8J2InO28dH_h84SLGQHD46ihx7jxg0tMRJ5LGXK0bCE2G7s');
    define('PAYPAL_CLIENT_SECRET', 'ECZxul1JTEJSZGD_rAFOVUQqduBLqmozY8yQM0d-1jFSiMn5SHJjsAnRAPPLEKH6klQ6PFdLdQn-ltoW');
    define('PAYPAL_API_URL', 'https://api.paypal.com');
}

// Redirect URLs
define('PAYPAL_RETURN_URL', 'http://localhost/SamVien_Canteen/Restro/customer/paypal_success.php');
define('PAYPAL_CANCEL_URL', 'http://localhost/SamVien_Canteen/Restro/customer/paypal_cancel.php');

/**
 * Get PayPal Access Token
 */
function getPayPalAccessToken() {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, PAYPAL_API_URL . '/v1/oauth2/token');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_USERPWD, PAYPAL_CLIENT_ID . ':' . PAYPAL_CLIENT_SECRET);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $data = json_decode($response, true);
    
    if (isset($data['access_token'])) {
        return $data['access_token'];
    }
    
    return null;
}

/**
 * Create a PayPal Order
 */
function createPayPalOrder($amount, $currency, $order_code, $order_description) {
    $access_token = getPayPalAccessToken();
    
    if (!$access_token) {
        return array('error' => 'Could not authenticate with PayPal');
    }
    
    $ch = curl_init();
    
    $order_data = array(
        'intent' => 'CAPTURE',
        'purchase_units' => array(
            array(
                'reference_id' => $order_code,
                'amount' => array(
                    'currency_code' => $currency,
                    'value' => $amount
                ),
                'description' => $order_description
            )
        ),
        'payer' => array(
            'email_address' => $_SESSION['customer_email'] ?? 'customer@example.com'
        ),
        'application_context' => array(
            'return_url' => PAYPAL_RETURN_URL,
            'cancel_url' => PAYPAL_CANCEL_URL,
            'brand_name' => 'SamVien Canteen',
            'user_action' => 'PAY_NOW'
        )
    );
    
    curl_setopt($ch, CURLOPT_URL, PAYPAL_API_URL . '/v2/checkout/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($order_data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: Bearer ' . $access_token
    ));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($response, true);
}

/**
 * Capture a PayPal Order
 */
function capturePayPalOrder($order_id) {
    $access_token = getPayPalAccessToken();
    
    if (!$access_token) {
        return array('error' => 'Could not authenticate with PayPal');
    }
    
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, PAYPAL_API_URL . '/v2/checkout/orders/' . $order_id . '/capture');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, '{}');
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: Bearer ' . $access_token
    ));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($response, true);
}

?>
