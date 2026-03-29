<?php
/**
 * PayPal Configuration File
 * Location: /Restro/admin/config/paypal_config.php
 * 
 * Update these values with your actual PayPal credentials from:
 * https://developer.paypal.com/dashboard
 */

// Determine PayPal Mode (sandbox or production)
$PAYPAL_MODE = getenv('PAYPAL_MODE') ? getenv('PAYPAL_MODE') : 'sandbox';

// PayPal API Credentials - SAME AS WEBSITE
// Get these from: https://developer.paypal.com/
$PAYPAL_CLIENT_ID = 'Ae8asDn4eb8dJAs3JYrdZYrq2PDBgX3_I8J2InO28dH_h84SLGQHD46ihx7jxg0tMRJ5LGXK0bCE2G7s';
$PAYPAL_CLIENT_SECRET = 'ECZxul1JTEJSZGD_rAFOVUQqduBLqmozY8yQM0d-1jFSiMn5SHJjsAnRAPPLEKH6klQ6PFdLdQn-ltoW';

// Determine API Base URL based on mode
$PAYPAL_API_URL = ($PAYPAL_MODE === 'production') 
    ? 'https://api.paypal.com' 
    : 'https://api.sandbox.paypal.com';

// Webhook Configuration
$PAYPAL_WEBHOOK_ID = getenv('PAYPAL_WEBHOOK_ID') ? getenv('PAYPAL_WEBHOOK_ID') : '';

// Validate credentials
$PAYPAL_CONFIGURED = (
    $PAYPAL_CLIENT_ID !== 'YOUR_SANDBOX_CLIENT_ID' && 
    $PAYPAL_CLIENT_SECRET !== 'YOUR_SANDBOX_CLIENT_SECRET' &&
    !empty($PAYPAL_CLIENT_ID) && 
    !empty($PAYPAL_CLIENT_SECRET)
);

// Log configuration status
if (!$PAYPAL_CONFIGURED) {
    error_log("⚠️ [PAYPAL] Configuration incomplete! Please update PayPal credentials.");
} else {
    error_log("✅ [PAYPAL] Configuration loaded - Using website credentials");
}

// Helper function to get PayPal access token
function getPayPalAccessToken() {
    global $PAYPAL_API_URL, $PAYPAL_CLIENT_ID, $PAYPAL_CLIENT_SECRET;
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $PAYPAL_API_URL . '/v1/oauth2/token',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
        CURLOPT_USERPWD => $PAYPAL_CLIENT_ID . ':' . $PAYPAL_CLIENT_SECRET,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_TIMEOUT => 30,
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        error_log("❌ [PAYPAL] Token Error: HTTP $httpCode - $response");
        return null;
    }
    
    $data = json_decode($response, true);
    $token = $data['access_token'] ?? null;
    
    if ($token) {
        error_log("✅ [PAYPAL] Access token obtained");
    }
    
    return $token;
}

// Helper function to create PayPal order
function createPayPalOrder($accessToken, $orderCode, $amount) {
    global $PAYPAL_API_URL;
    
    $payload = [
        'intent' => 'CAPTURE',
        'purchase_units' => [
            [
                'reference_id' => $orderCode,
                'amount' => [
                    'currency_code' => 'PHP',
                    'value' => number_format($amount, 2, '.', '')
                ],
                'description' => "SamVien Canteen Order #$orderCode"
            ]
        ],
        'application_context' => [
            'return_url' => 'samviencanteen://payment/paypal/return',
            'cancel_url' => 'samviencanteen://payment/paypal/cancel',
            'brand_name' => 'SamVien Canteen',
            'user_action' => 'PAY_NOW'
        ]
    ];
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $PAYPAL_API_URL . '/v2/checkout/orders',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken
        ],
        CURLOPT_TIMEOUT => 30,
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 201 && $httpCode !== 200) {
        error_log("❌ [PAYPAL] Order Creation Error: HTTP $httpCode - $response");
        return null;
    }
    
    $data = json_decode($response, true);
    $orderId = $data['id'] ?? null;
    
    if ($orderId) {
        error_log("✅ [PAYPAL] Order created: $orderId");
    }
    
    return $orderId;
}

// Helper function to get PayPal order details
function getPayPalOrder($accessToken, $paypalOrderId) {
    global $PAYPAL_API_URL;
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $PAYPAL_API_URL . '/v2/checkout/orders/' . $paypalOrderId,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $accessToken
        ],
        CURLOPT_TIMEOUT => 30,
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        error_log("❌ [PAYPAL] Get Order Error: HTTP $httpCode - $response");
        return null;
    }
    
    return json_decode($response, true);
}

// Helper function to capture PayPal order
function capturePayPalOrder($accessToken, $paypalOrderId) {
    global $PAYPAL_API_URL;
    
    error_log("📝 [PAYPAL] Attempting to capture order: $paypalOrderId");
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $PAYPAL_API_URL . '/v2/checkout/orders/' . $paypalOrderId . '/capture',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => '{}',  // Required: empty JSON body for capture
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken
        ],
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,  // For sandbox testing
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    error_log("📊 [PAYPAL] Capture Response - HTTP: $httpCode, Body: " . substr($response, 0, 500));
    
    if ($error) {
        error_log("❌ [PAYPAL] Capture cURL Error: $error");
        return null;
    }
    
    if ($httpCode !== 201 && $httpCode !== 200) {
        error_log("❌ [PAYPAL] Capture Error: HTTP $httpCode - $response");
        return null;
    }
    
    $data = json_decode($response, true);
    
    if (!$data) {
        error_log("❌ [PAYPAL] Failed to parse capture response");
        return null;
    }
    
    if ($data && isset($data['status'])) {
        error_log("✅ [PAYPAL] Order captured with status: " . $data['status']);
    }
    
    return $data;
}

?>
