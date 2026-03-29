# PayPal Payment Integration Guide

## Overview

This document explains the complete PayPal payment flow in the SamVien Canteen mobile app. The flow includes:
1. User adds products to cart
2. User checks out
3. User creates order  
4. User proceeds to payment
5. User selects PayPal
6. User is directed to PayPal app/website
7. User completes payment on PayPal
8. App verifies payment with backend
9. Order status updated to "Paid"

---

## Business Logic Flow

### Phase 1: Cart & Order Creation
```
Customer View                  Backend                      App
   |                            |                           |
   |-- Add Product ------------>|                           |
   |                     Update Cart                        |
   |                            |                           |
   |-- Checkout ------->-----------------------------------------|
   |                                                    Cart -> Order
   |                                          Create order with items
   |                                          Order Status: PENDING_PAYMENT
   |                                               |
   |<---------[Order Created Response]-------------|
   |
```

### Phase 2: Payment Initiation
```
Customer View                  Backend                 PayPal API
   |                            |                        |
   |-- Select PayPal Payment -->|                        |
   |                    Mobile App Initiates Payment      |
   |                            |-- Generate Token ----->|
   |                            |<-- Token Response -----|
   |                    [Save Payment Record]            |
   |                    Status: PENDING                  |
   |                            |
   |<---------[Token Response]--|
   |
```

### Phase 3: PayPal Checkout
```
Customer View              Mobile App            PayPal App/Website
   |                          |                        |
   |-- Opens PayPal --------->|                        |
   |-- Token + Return URL --->|-- Open App/Website -->|
   |                          |                        |
   |<----------------------[User Completes Payment]---|
   |                          |                        |
   |<-- Redirected Back ----- |<-- Redirect Callback --|
   |   (Deep Link)            |
   |
```

### Phase 4: Payment Verification
```
Mobile App                    Backend              PayPal API
   |                            |                     |
   |-- Verify Payment --------->|                     |
   |   (Order Code)       Query Payment Status        |
   |                            |-- Check Webhooks ->|
   |                            |<- Payment Status ---|
   |                    [Update Order Status]        |
   |                    Status: PAID/FAILED          |
   |                            |
   |<---------[Payment Result]--|
   |
```

---

## Mobile App Implementation

### Key Files Modified

1. **lib/config/app_config.dart**
   - Added deep linking scheme: `samviencanteen`
   - Added return URLs for PayPal callbacks

2. **lib/config/paypal_config.dart**
   - Updated return URLs to use deep links
   - Configured PayPal sandbox/production URLs

3. **lib/services/payment_service.dart**
   - `initiatePayPalPayment()` - Create PayPal payment with backend
   - `openPayPalCheckout()` - Launch PayPal app/website
   - `handlePayPalReturn()` - Verify payment on return
   - `pollPaymentStatus()` - Check payment status

4. **lib/screens/customer/payment_screen.dart**
   - `_processPayment()` - Handles all payment methods
   - `_processPayPalPayment()` - Complete PayPal flow
   - Dialog handlers for processing, verification, and results

5. **android/app/src/main/AndroidManifest.xml**
   - Added deep link intent filter for `samviencanteen://payment/paypal/`

6. **lib/main.dart**
   - Added global navigator key for deep link handling

7. **lib/app.dart**
   - Converted to StatefulWidget to handle deep links

---

## Complete Payment Flow Steps

### Step 1: User Initiates PayPal Payment
```dart
// User taps "Online Payment (PayPal)" button
_processPayment('paypal')
```

### Step 2: Mobile App Calls Backend
```php
// POST /api/payments/paypal/initiate
{
  "order_code": "ORD-123456",
  "customer_id": "123",
  "pay_amt": 500.00,
  "discount_type": "None",
  "discount_percentage": 0,
  "discount_amount": 0
}

// Backend Response
{
  "success": true,
  "paypal_token": "EC-XXXXXXXXXX",
  "payment": {
    "id": "pay_123",
    "order_code": "ORD-123456",
    "status": "PENDING"
  }
}
```

### Step 3: Mobile App Opens PayPal
```dart
// Using the token received from backend
await _paymentService.openPayPalCheckout(paypalToken);
// Opens: com.paypal.android://xo/paypalcheckout/?token=EC-XXXXXXXXXX
// Or Web: https://www.sandbox.paypal.com/checkoutnow?token=EC-XXXXXXXXXX
```

### Step 4: User Completes Payment on PayPal
- User enters PayPal credentials
- User confirms payment amount
- PayPal processes the payment
- PayPal returns to app via deep link:
  - Success: `samviencanteen://payment/paypal/return`
  - Cancel: `samviencanteen://payment/paypal/cancel`

### Step 5: Mobile App Verifies Payment
```dart
// After PayPal returns, app calls verification endpoint
final verifyResponse = await _paymentService.handlePayPalReturn(
  orderCode: "ORD-123456",
  customerId: "123"
);
```

### Step 6: Backend Verifies with PayPal
```php
// POST /api/payments/verify?order_code=ORD-123456
{
  "pay_method": "PayPal",
  "customer_id": "123"
}

// Backend logic:
// 1. Check PayPal API for transaction status
// 2. Check PayPal IPN webhook records
// 3. Update order payment status
// 4. Respond to mobile app
```

### Step 7: Show Result to User
- **If Successful**: Show receipt, update order status to "PAID"
- **If Pending**: Show "Processing..." dialog, allow user to check later
- **If Failed**: Show error message, allow retry

---

## Backend Requirements

### 1. PayPal API Setup
Create `/api/payments/paypal/initiate.php`:
```php
<?php
// POST /api/payments/paypal/initiate

$order_code = $_POST['order_code'];
$customer_id = $_POST['customer_id'];
$pay_amt = $_POST['pay_amt'];

// Step 1: Get PayPal Access Token
$accessToken = getPayPalAccessToken();

// Step 2: Create Payment
$payload = [
    'intent' => 'CAPTURE',
    'purchase_units' => [
        [
            'amount' => [
                'currency_code' => 'PHP',
                'value' => $pay_amt
            ]
        ]
    ],
    'return_url' => 'samviencanteen://payment/paypal/return',
    'cancel_url' => 'samviencanteen://payment/paypal/cancel'
];

$ch = curl_init('https://api-m.sandbox.paypal.com/v2/checkout/orders');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $accessToken
]);

$response = json_decode(curl_exec($ch), true);

// Step 3: Save payment record to database
// INSERT INTO payments (order_code, customer_id, amount, status, paypal_token)
// VALUES ($order_code, $customer_id, $pay_amt, 'PENDING', $response['id'])

echo json_encode([
    'success' => true,
    'paypal_token' => $response['id']
]);
```

### 2. Payment Verification
Update `/api/payments/verify.php`:
```php
<?php
// POST /api/payments/verify?order_code=ORD-123456

$order_code = $_GET['order_code'];
$pay_method = $_POST['pay_method'];

if ($pay_method === 'PayPal') {
    // Get payment record from database
    $payment = getPaymentByOrderCode($order_code);
    
    // Check PayPal API
    $accessToken = getPayPalAccessToken();
    $ch = curl_init("https://api-m.sandbox.paypal.com/v2/checkout/orders/{$payment['paypal_token']}");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken
    ]);
    
    $paypalStatus = json_decode(curl_exec($ch), true);
    
    if ($paypalStatus['status'] === 'APPROVED') {
        // Capture the payment
        capturePayPalPayment($payment['paypal_token'], $accessToken);
        
        // Update database
        updatePaymentStatus($payment['id'], 'PAID');
        updateOrderStatus($order_code, 'PAID');
        
        echo json_encode(['success' => true, 'status' => 'PAID']);
    } else if ($paypalStatus['status'] === 'CREATED' || $paypalStatus['status'] === 'SAVED') {
        echo json_encode(['success' => false, 'message' => 'Payment still pending']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Payment failed']);
    }
}
```

### 3. PayPal Webhook Handler
Create `/api/payments/paypal/webhook.php`:
```php
<?php
// Webhook endpoint for PayPal IPN

$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Verify webhook signature
if (verifyPayPalSignature($input, $_SERVER['HTTP_PAYPAL_TRANSMISSION_SIG'])) {
    
    if ($data['event_type'] === 'PAYMENT.CAPTURE.COMPLETED') {
        $paymentId = $data['resource']['id'];
        $orderCode = getOrderCodeByPaymentId($paymentId);
        
        // Update payment status
        updatePaymentStatus($paymentId, 'PAID');
        updateOrderStatus($orderCode, 'PAID');
        
        // Send success response
        http_response_code(200);
    }
}
```

---

## Testing

### Test Scenarios

#### Scenario 1: Successful Payment
1. Select PayPal payment
2. Complete payment in PayPal sandbox
3. Should see "Payment Successful" dialog
4. Order status should be "PAID"

#### Scenario 2: Pending Payment
1. Select PayPal payment
2. Approve but don't complete in PayPal
3. App should show "Verification Pending" dialog
4. Can retry verification from order details

#### Scenario 3: Cancelled Payment
1. Select PayPal payment
2. Cancel/close PayPal
3. Should see error message
4. Order remains in "PENDING_PAYMENT" status

#### Scenario 4: Network Error
1. Select PayPal payment
2. Network fails during verification
3. Should show error with option to retry
4. Order status unchanged

---

## Configuration

### Android Deep Linking
Already configured in `AndroidManifest.xml`:
```xml
<intent-filter android:autoVerify="true">
    <action android:name="android.intent.action.VIEW" />
    <category android:name="android.intent.category.DEFAULT" />
    <category android:name="android.intent.category.BROWSABLE" />
    <data
        android:scheme="samviencanteen"
        android:host="payment"
        android:pathPrefix="/paypal/" />
</intent-filter>
```

### iOS Deep Linking
Add to `ios/Runner/Info.plist`:
```xml
<key>CFBundleURLTypes</key>
<array>
    <dict>
        <key>CFBundleURLName</key>
        <string>SamVienCanteen</string>
        <key>CFBundleURLSchemes</key>
        <array>
            <string>samviencanteen</string>
        </array>
    </dict>
</array>
```

### PayPal Configuration
Update `lib/config/paypal_config.dart`:
```dart
static const String mode = 'production'; // Change from 'sandbox' when ready
static const String clientId = 'YOUR_PRODUCTION_CLIENT_ID';
static const String clientSecret = 'YOUR_PRODUCTION_CLIENT_SECRET';
```

---

## Security Considerations

1. **Never hardcode credentials** - Use environment variables
2. **Validate tokens** - Always verify PayPal tokens on backend
3. **HTTPS only** - All API calls should use HTTPS
4. **Deep link verification** - Verify deep links before processing
5. **IPN verification** - Always verify PayPal IPN signatures
6. **Amount validation** - Always verify payment amount matches order

---

## Troubleshooting

### PayPal App Not Opening
- Check if PayPal app is installed
- Verify token format is correct
- Check deep link scheme configuration

### Deep Link Not Working
- Uninstall and reinstall the app
- Check Android manifest intent filters
- Verify deep link scheme in app_config.dart

### Payment Verification Fails
- Check backend PayPal credentials
- Verify order code format
- Check database payment records
- Review PayPal API response

### Testing with Sandbox
1. Create PayPal sandbox account
2. Create buyer and seller test accounts
3. Update credentials in paypal_config.dart
4. Test payment flow with test buyer account

---

## Status Codes

| Code | Meaning | Next Action |
|------|---------|-------------|
| PENDING | Payment initiated | Wait for user to complete |
| APPROVED | Payment approved but not captured | Verify and capture |
| CAPTURED | Payment successfully captured | Update order to PAID |
| FAILED | Payment failed | Show error, allow retry |
| CANCELLED | User cancelled payment | Show message, allow retry |
| PENDING_VERIFICATION | Awaiting webhook confirmation | Poll and wait |

---

## Important Notes

1. **Asynchronous Payments**: PayPal payments are asynchronous. The order is created immediately, but payment verification happens in the background.

2. **Webhook Handling**: The IPN webhook from PayPal may arrive before the customer returns to the app. Always check webhook records when verifying payment status.

3. **Order Status Flow**:
   - Created → PENDING_PAYMENT
   - After PayPal approval → PENDING_VERIFICATION (if webhook not yet received)
   - After webhook → PAID
   - If webhook fails → Manual verification via API call

4. **Timeout Considerations**: If verification times out, show a message to the customer that their payment is being verified and they can check back.

---

## Support

For issues or questions:
1. Check PayPal API documentation: https://developer.paypal.com
2. Review PayPal PHP SDK: https://github.com/paypal/checkout-sdk-php
3. Contact PayPal support for API-related issues

