# PayPal Backend Implementation Guide (PHP)

This guide provides the PHP backend implementations needed to support the PayPal payment flow in the mobile app.

---

## 1. PayPal Configuration Helper

Create `api/payments/paypal/config.php`:

```php
<?php
// PayPal Configuration & Helper Functions

class PayPalConfig {
    // Use environment variables for credentials
    private $clientId = getenv('PAYPAL_CLIENT_ID') ?: 'YOUR_SANDBOX_CLIENT_ID';
    private $clientSecret = getenv('PAYPAL_CLIENT_SECRET') ?: 'YOUR_SANDBOX_CLIENT_SECRET';
    private $mode = getenv('PAYPAL_MODE') ?: 'sandbox';
    
    public function getBaseUrl() {
        return $this->mode === 'production' 
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }
    
    public function getWebUrl() {
        return $this->mode === 'production'
            ? 'https://www.paypal.com'
            : 'https://www.sandbox.paypal.com';
    }
    
    public function getClientId() {
        return $this->clientId;
    }
    
    public function getClientSecret() {
        return $this->clientSecret;
    }
}

class PayPalAPI {
    private $config;
    private $accessToken;
    
    public function __construct() {
        $this->config = new PayPalConfig();
    }
    
    /**
     * Get PayPal Access Token
     */
    public function getAccessToken() {
        if ($this->accessToken) {
            return $this->accessToken;
        }
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->config->getBaseUrl() . '/v1/oauth2/token',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
            CURLOPT_USERPWD => $this->config->getClientId() . ':' . $this->config->getClientSecret(),
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        
        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        if (isset($response['access_token'])) {
            $this->accessToken = $response['access_token'];
            return $this->accessToken;
        }
        
        throw new Exception('Failed to get PayPal access token');
    }
    
    /**
     * Create Order (for Checkout)
     */
    public function createOrder($orderCode, $amount, $currency = 'PHP', $description = '') {
        $accessToken = $this->getAccessToken();
        
        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'reference_id' => $orderCode,
                    'amount' => [
                        'currency_code' => $currency,
                        'value' => number_format($amount, 2, '.', '')
                    ],
                    'description' => $description
                ]
            ],
            'return_url' => 'samviencanteen://payment/paypal/return',
            'cancel_url' => 'samviencanteen://payment/paypal/cancel'
        ];
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->config->getBaseUrl() . '/v2/checkout/orders',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $accessToken
            ]
        ]);
        
        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        return $response;
    }
    
    /**
     * Get Order Details
     */
    public function getOrder($paypalOrderId) {
        $accessToken = $this->getAccessToken();
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->config->getBaseUrl() . '/v2/checkout/orders/' . $paypalOrderId,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken
            ]
        ]);
        
        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        return $response;
    }
    
    /**
     * Capture Order
     */
    public function captureOrder($paypalOrderId) {
        $accessToken = $this->getAccessToken();
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->config->getBaseUrl() . '/v2/checkout/orders/' . $paypalOrderId . '/capture',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $accessToken
            ]
        ]);
        
        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);
        
        return $response;
    }
}
?>
```

---

## 2. Initiate PayPal Payment Endpoint

Create `api/payments/paypal/initiate.php`:

```php
<?php
// POST /api/payments/paypal/initiate
// Initiates a PayPal payment and returns the checkout token

require_once '../../config/db.php';
require_once '../paypal/config.php';
require_once '../../auth/validate_token.php';

header('Content-Type: application/json');

try {
    // Validate request
    $_POST = json_decode(file_get_contents('php://input'), true) ?? [];
    
    $order_code = $_POST['order_code'] ?? null;
    $customer_id = $_POST['customer_id'] ?? null;
    $pay_amt = floatval($_POST['pay_amt'] ?? 0);
    
    if (!$order_code || !$customer_id || $pay_amt <= 0) {
        throw new Exception('Invalid payment parameters');
    }
    
    // Verify order exists and belongs to customer
    $stmt = $pdo->prepare('
        SELECT id, status, code FROM orders 
        WHERE code = ? AND customer_id = ?
    ');
    $stmt->execute([$order_code, $customer_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        throw new Exception('Order not found');
    }
    
    if ($order['status'] !== 'PENDING') {
        throw new Exception('Order is not eligible for payment');
    }
    
    // Create PayPal order
    $paypal = new PayPalAPI();
    $paypalResponse = $paypal->createOrder(
        $order_code,
        $pay_amt,
        'PHP',
        "Payment for order #$order_code"
    );
    
    if ($paypalResponse['status'] !== 'CREATED') {
        throw new Exception('Failed to create PayPal order');
    }
    
    $paypalToken = $paypalResponse['id'];
    
    // Save payment record to database
    $paymentId = 'PAY-' . time();
    
    $stmt = $pdo->prepare('
        INSERT INTO payments (
            id, order_id, customer_id, order_code, amount, 
            status, pay_method, paypal_token, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ');
    
    $stmt->execute([
        $paymentId,
        $order['id'],
        $customer_id,
        $order_code,
        $pay_amt,
        'PENDING',
        'PayPal',
        $paypalToken
    ]);
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'PayPal payment initiated',
        'paypal_token' => $paypalToken,
        'payment' => [
            'id' => $paymentId,
            'order_code' => $order_code,
            'status' => 'PENDING',
            'amount' => $pay_amt
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
```

---

## 3. Verify PayPal Payment Endpoint

Create `api/payments/paypal/verify.php`:

```php
<?php
// POST /api/payments/verify?order_code=ORD-123456
// Verifies PayPal payment and updates order status

require_once '../../config/db.php';
require_once '../paypal/config.php';

header('Content-Type: application/json');

try {
    $_POST = json_decode(file_get_contents('php://input'), true) ?? [];
    
    $order_code = $_GET['order_code'] ?? null;
    $customer_id = $_POST['customer_id'] ?? null;
    $pay_method = $_POST['pay_method'] ?? null;
    
    if (!$order_code || $pay_method !== 'PayPal') {
        throw new Exception('Invalid request');
    }
    
    // Get payment record
    $stmt = $pdo->prepare('
        SELECT id, paypal_token, status, amount FROM payments 
        WHERE order_code = ? AND pay_method = "PayPal"
        ORDER BY created_at DESC LIMIT 1
    ');
    $stmt->execute([$order_code]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        throw new Exception('Payment record not found');
    }
    
    if ($payment['status'] === 'PAID') {
        // Already paid
        echo json_encode([
            'success' => true,
            'message' => 'Payment already verified',
            'payment' => [
                'id' => $payment['id'],
                'status' => 'PAID',
                'amount' => $payment['amount']
            ]
        ]);
        exit;
    }
    
    // Check PayPal API for order status
    $paypal = new PayPalAPI();
    $paypalOrder = $paypal->getOrder($payment['paypal_token']);
    
    if (!isset($paypalOrder['status'])) {
        throw new Exception('Failed to get PayPal order status');
    }
    
    $orderStatus = $paypalOrder['status'];
    
    // Handle different statuses
    if ($orderStatus === 'APPROVED') {
        // Capture the payment
        $captureResponse = $paypal->captureOrder($payment['paypal_token']);
        
        if ($captureResponse['status'] === 'COMPLETED') {
            // Payment successful - update database
            updatePaymentStatus($pdo, $payment['id'], 'PAID', $order_code);
            
            echo json_encode([
                'success' => true,
                'message' => 'Payment verified and captured',
                'payment' => [
                    'id' => $payment['id'],
                    'status' => 'PAID',
                    'amount' => $payment['amount']
                ]
            ]);
        } else {
            // Capture failed
            echo json_encode([
                'success' => false,
                'message' => 'Payment capture failed'
            ]);
        }
    } elseif ($orderStatus === 'CREATED' || $orderStatus === 'SAVED') {
        // Still pending
        echo json_encode([
            'success' => false,
            'message' => 'Payment still pending. Awaiting PayPal confirmation.'
        ]);
    } else {
        // Failed or unknown status
        updatePaymentStatus($pdo, $payment['id'], 'FAILED', $order_code);
        
        echo json_encode([
            'success' => false,
            'message' => 'Payment verification failed: ' . $orderStatus
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function updatePaymentStatus($pdo, $paymentId, $status, $orderCode) {
    // Update payment record
    $stmt = $pdo->prepare('
        UPDATE payments SET status = ?, updated_at = NOW() 
        WHERE id = ?
    ');
    $stmt->execute([$status, $paymentId]);
    
    // Update order status based on payment status
    if ($status === 'PAID') {
        $orderStatus = 'CONFIRMED';
    } elseif ($status === 'FAILED') {
        $orderStatus = 'CANCELLED';
    } else {
        return;
    }
    
    $stmt = $pdo->prepare('
        UPDATE orders SET status = ?, updated_at = NOW() 
        WHERE code = ?
    ');
    $stmt->execute([$orderStatus, $orderCode]);
}
?>
```

---

## 4. PayPal Webhook Handler

Create `api/payments/paypal/webhook.php`:

```php
<?php
// PayPal IPN Webhook Handler
// Configure this URL in PayPal Dashboard

require_once '../../config/db.php';
require_once '../paypal/config.php';

header('Content-Type: application/json');

try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    // Log webhook for debugging
    file_put_contents('/logs/paypal_webhook.log', 
        date('Y-m-d H:i:s') . ' - ' . json_encode($data) . "\n",
        FILE_APPEND
    );
    
    // Verify webhook signature
    if (!verifyPayPalSignature($input, $_SERVER['HTTP_PAYPAL_TRANSMISSION_SIG'] ?? '')) {
        http_response_code(403);
        exit;
    }
    
    $eventType = $data['event_type'] ?? null;
    
    // Handle payment capture completed
    if ($eventType === 'PAYMENT.CAPTURE.COMPLETED') {
        $resource = $data['resource'] ?? [];
        $paypalOrderId = $resource['supplementary_data']['related_ids']['order_id'] ?? null;
        
        if ($paypalOrderId) {
            // Find payment by PayPal order ID
            $stmt = $pdo->prepare('
                SELECT id, order_code FROM payments 
                WHERE paypal_token = ?
            ');
            $stmt->execute([$paypalOrderId]);
            $payment = $stmt->fetch();
            
            if ($payment) {
                // Update payment status
                $stmt = $pdo->prepare('
                    UPDATE payments SET status = "PAID", updated_at = NOW() 
                    WHERE id = ?
                ');
                $stmt->execute([$payment['id']]);
                
                // Update order status
                $stmt = $pdo->prepare('
                    UPDATE orders SET status = "CONFIRMED", updated_at = NOW() 
                    WHERE code = ?
                ');
                $stmt->execute([$payment['order_code']]);
            }
        }
    }
    
    // Handle payment capture denied
    if ($eventType === 'PAYMENT.CAPTURE.DENIED') {
        $resource = $data['resource'] ?? [];
        $paypalOrderId = $resource['supplementary_data']['related_ids']['order_id'] ?? null;
        
        if ($paypalOrderId) {
            $stmt = $pdo->prepare('
                SELECT id, order_code FROM payments 
                WHERE paypal_token = ?
            ');
            $stmt->execute([$paypalOrderId]);
            $payment = $stmt->fetch();
            
            if ($payment) {
                $stmt = $pdo->prepare('
                    UPDATE payments SET status = "FAILED", updated_at = NOW() 
                    WHERE id = ?
                ');
                $stmt->execute([$payment['id']]);
            }
        }
    }
    
    http_response_code(200);
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function verifyPayPalSignature($input, $signature) {
    // TODO: Implement PayPal signature verification
    // Reference: https://developer.paypal.com/docs/api/webhooks/v1/
    
    // For now, return true - implement proper verification in production
    return true;
}
?>
```

---

## 5. Database Schema Updates

Add these tables to your database:

```sql
-- Update orders table to track payment status
ALTER TABLE orders ADD COLUMN IF NOT EXISTS 
  payment_status VARCHAR(20) DEFAULT 'PENDING' AFTER status;

-- Create payments table if not exists
CREATE TABLE IF NOT EXISTS payments (
    id VARCHAR(50) PRIMARY KEY,
    order_id INT NOT NULL,
    customer_id INT NOT NULL,
    order_code VARCHAR(20) NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    status VARCHAR(20) DEFAULT 'PENDING', -- PENDING, PAID, FAILED, CANCELLED
    pay_method VARCHAR(20) NOT NULL, -- Cash, COD, PayPal
    paypal_token VARCHAR(100),
    paypal_order_id VARCHAR(100),
    transaction_id VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    INDEX idx_order_code (order_code),
    INDEX idx_paypal_token (paypal_token),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 6. Environment Configuration

Create `.env` or update existing:

```env
# PayPal Configuration
PAYPAL_MODE=sandbox  # Change to 'production' when ready
PAYPAL_CLIENT_ID=your_sandbox_client_id_here
PAYPAL_CLIENT_SECRET=your_sandbox_client_secret_here

# Webhook Configuration
PAYPAL_WEBHOOK_ID=your_webhook_id_here
PAYPAL_WEBHOOK_SIGNATURE_KEY=your_signature_key_here
```

---

## 7. PayPal API Documentation Links

- **Official Documentation**: https://developer.paypal.com/docs/api/orders/v2/
- **PHP SDK**: https://github.com/paypal/checkout-sdk-php
- **Sandbox Testing**: https://developer.paypal.com/sandbox/
- **Webhook Management**: https://www.paypal.com/connect-partner-paypal-sandbox-in-your-personal-sandbox-account-eeek-eeekek-eeek

---

## 8. Testing Checklist

- [ ] Create sandbox PayPal account
- [ ] Set up buyer and seller test accounts
- [ ] Configure API credentials in `.env`
- [ ] Update database schema with new tables
- [ ] Deploy payment endpoints
- [ ] Test payment initiation
- [ ] Test payment verification
- [ ] Test webhook handling
- [ ] Test error scenarios
- [ ] Monitor payment logs

---

## 9. Production Considerations

Before going live:

1. **Update PayPal Credentials**
   ```php
   PAYPAL_MODE=production
   PAYPAL_CLIENT_ID=your_production_client_id
   PAYPAL_CLIENT_SECRET=your_production_client_secret
   ```

2. **Implement Proper Webhook Verification**
   - Verify PayPal signatures on all webhooks
   - Reference: https://developer.paypal.com/docs/webhook-guide/

3. **Add Logging & Monitoring**
   - Log all PayPal API calls
   - Set up email alerts for failed payments
   - Monitor webhook delivery

4. **Implement Retry Logic**
   - Queue failed payment verifications for retry
   - Set up batch jobs to check pending payments
   - Implement exponential backoff for API calls

5. **Security Hardening**
   - Use HTTPS everywhere
   - Implement rate limiting on payment endpoints
   - Add additional payment verification checks
   - Implement fraud detection

---

## Support Resources

- PayPal Developer: https://developer.paypal.com/
- PayPal API Docs: https://developer.paypal.com/docs/apis/
- PHP SDK Examples: https://github.com/paypal/checkout-sdk-php/tree/main/samples
- Stack Overflow: Tag `paypal` for questions

