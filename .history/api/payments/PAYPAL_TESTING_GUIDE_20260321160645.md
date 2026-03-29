# PayPal Mobile Payment Testing Guide

## 🎯 Quick Start Testing

### Prerequisites
1. ✅ Mobile app configured with PayPal endpoints
2. ✅ Backend endpoints created (`initiate.php` & `verify.php`)
3. ✅ Credentials configured in `paypal_config.php`
4. ✅ Database tables ready for payment records

### Test Account
- **Username**: john
- **Password**: (your sandbox password)
- **Status**: Pre-loaded with test funds ✅

---

## 📱 Mobile App PayPal Payment Flow (Testing)

### Step 1: Start Order in Mobile App
```
1. Open mobile app
2. Select PayPal as payment method
3. Verify order details:
   - Order Code: ORD-XXXX
   - Amount: PHP 500 (example)
   - Discount: None
```

**Expected Log Output**:
```
💳 [PAYMENT FLOW] Starting PayPal payment flow for order ORD-XXXX
📦 [PAYMENT FLOW] Step 1: Initiating PayPal payment with backend...
```

### Step 2: Backend Creates PayPal Order
```
Mobile calls: POST /api/payments/paypal/initiate.php
Send JSON:
{
  "pay_id": "PAYPAL-1234567890",
  "order_code": "ORD-XXXX",
  "customer_id": "cust_123",
  "pay_amt": 500.00,
  "discount_type": "None",
  "discount_percentage": 0,
  "discount_amount": 0
}
```

**Expected Backend Steps**:
1. ✅ Check PayPal credentials in `paypal_config.php`
2. ✅ Call `getPayPalAccessToken()` → Get OAuth2 token
3. ✅ Call `createPayPalOrder()` → Create order on PayPal
4. ✅ Return `paypal_token` (ORDER_ID) to mobile app

**Expected Mobile Response**:
```json
{
  "success": true,
  "message": "PayPal payment initiated...",
  "paypal_token": "8PG12345678901234567",
  "payment": {
    "pay_id": "PAYPAL-1234567890",
    "pay_code": "PAYPAL202503211234567",
    "order_code": "ORD-XXXX",
    "pay_amt": 500.00,
    "paypal_order_id": "8PG12345678901234567"
  }
}
```

**Expected Mobile Log**:
```
💳 [PAYPAL] Token generated: 8PG12345678901234567
🌐 [PAYMENT FLOW] Step 2: Opening PayPal checkout...
```

### Step 3: Open PayPal App/Web
```
Mobile attempts to launch:
1. PayPal App: com.paypal.android://xo/paypalcheckout/?token=8PG12345678901234567
2. OR Web: https://www.sandbox.paypal.com/checkoutnow?token=8PG12345678901234567
```

**Expected Actions**:
- PayPal app opens (or web if app not installed)
- Shows order for PHP 500.00
- Prompts to login/approve with "john" account

**Expected Mobile Log**:
```
📱 [PAYPAL] Opening PayPal app
OR
🌐 [PAYPAL] Opening web checkout: https://www.sandbox.paypal.com/...
```

### Step 4: User Approves Payment
```
In PayPal:
1. Login as: john
2. Review payment (PHP 500.00)
3. Tap "COMPLETE PURCHASE" or "APPROVE"
4. PayPal processes payment
```

### Step 5: Return to App (Deep Link)
```
PayPal redirects to:
samviencanteen://payment/paypal/return?token=8PG12345678901234567
```

**Expected Mobile Behavior**:
- App comes to foreground
- Loads payment verification dialog
- Calls backend verify endpoint

**Expected Mobile Log**:
```
✅ [PAYMENT FLOW] Step 3: PayPal returned. Verifying payment...
```

### Step 6: Backend Captures Payment
```
Mobile calls: POST /api/payments/paypal/verify.php
Send JSON:
{
  "paypal_token": "8PG12345678901234567",
  "pay_id": "PAYPAL-1234567890"
}
```

**Expected Backend Steps**:
1. ✅ Get PayPal access token again
2. ✅ Call `capturePayPalOrder()` → Capture the payment
3. ✅ Extract payer details from PayPal response
4. ✅ Update `rpos_payment` table:
   - Set `status = 'COMPLETED'`
   - Save `paypal_transaction_id`
   - Save `paypal_payer` name
   - Save `paypal_payer_email`
5. ✅ Update `rpos_orders` table:
   - Set `order_status = 'Paid'`

**Expected Backend Response**:
```json
{
  "success": true,
  "message": "Payment verified and captured successfully",
  "payment": {
    "pay_id": "PAYPAL-1234567890",
    "order_code": "ORD-XXXX",
    "paypal_transaction_id": "CAPTURE_ID_123",
    "paypal_status": "COMPLETED",
    "payer": {
      "name": "John Doe",
      "email": "john@sandbox.paypal.com"
    }
  }
}
```

**Expected Mobile Log**:
```
📊 [PAYMENT FLOW] Step 4: Verification result - true
✅ [PAYMENT FLOW] PayPal payment verified successfully
```

### Step 7: Show Success Dialog
```
Mobile shows:
✅ Payment Successful
Order: ORD-XXXX
Amount: PHP 500.00
Method: PayPal
Payer: John Doe

[View Receipt] [Back to Orders]
```

---

## 🔍 Verification Steps

### Check Database Records

**1. Verify Payment Record**
```sql
SELECT * FROM rpos_payment 
WHERE order_code = 'ORD-XXXX' 
ORDER BY created_at DESC LIMIT 1;
```

Expected columns:
- ✅ `pay_id` = "PAYPAL-1234567890"
- ✅ `order_code` = "ORD-XXXX"
- ✅ `pay_method` = "PayPal"
- ✅ `status` = "COMPLETED"
- ✅ `paypal_transaction_id` = (captured ID)
- ✅ `paypal_payer` = "John Doe"
- ✅ `paypal_payer_email` = "john@sandbox.paypal.com"

**2. Verify Order Status**
```sql
SELECT order_code, order_status, total 
FROM rpos_orders 
WHERE order_code = 'ORD-XXXX';
```

Expected:
- ✅ `order_status` = "Paid"

**3. Verify PayPal Transaction**
```
Go to: https://www.sandbox.paypal.com/
Login as: john
Check Transaction History
Should show: PHP 500.00 payment received
```

---

## 🐛 Troubleshooting

### Issue: "Failed to initiate PayPal payment"

**Cause**: Backend can't reach PayPal API

**Debug Steps**:
1. Check `/xampp/apache/logs/error.log`
2. Verify credentials in `/Restro/admin/config/paypal_config.php`:
   ```php
   $PAYPAL_CLIENT_ID = 'Ae8asDn4eb8dJAs3JYrdZYrq2PDBgX3_I8J2InO28dH_h84SLGQHD46ihx7jxg0tMRJ5LGXK0bCE2G7s';
   $PAYPAL_CLIENT_SECRET = 'ECZxul1JTEJSZGD_rAFOVUQqduBLqmozY8yQM0d-1jFSiMn5SHJjsAnRAPPLEKH6klQ6PFdLdQn-ltoW';
   ```
3. Test with cURL:
   ```bash
   curl -X POST https://api.sandbox.paypal.com/v1/oauth2/token \
     -u "CLIENT_ID:CLIENT_SECRET" \
     -d "grant_type=client_credentials"
   ```

### Issue: "Failed to open PayPal" or PayPal doesn't open

**Cause**: PayPal app not installed OR deep link not configured

**Debug Steps**:
1. Check if PayPal app is installed:
   - Android: Settings → Apps → PayPal
2. Verify deep link in `AndroidManifest.xml`:
   ```xml
   <data android:scheme="samviencanteen" android:host="payment" />
   ```
3. Test with web checkout instead of app

### Issue: "Payment verification pending" after return

**Cause**: Backend didn't receive correct paypal_token

**Debug Steps**:
1. Check mobile logs for token value
2. Verify backend is receiving POST data:
   ```php
   error_log("Received: " . print_r($_POST, true));
   ```
3. Check that PayPal order ID is valid:
   ```bash
   curl -X GET "https://api.sandbox.paypal.com/v2/checkout/orders/ORDER_ID" \
     -H "Authorization: Bearer TOKEN"
   ```

### Issue: Database fields not found

**Cause**: `rpos_payment` table doesn't have new columns

**Fix**:
Run SQL migration:
```sql
-- File: /DATABASE FILE/paypal_payment_fields.sql
ALTER TABLE rpos_payment ADD COLUMN paypal_order_id VARCHAR(50);
ALTER TABLE rpos_payment ADD COLUMN paypal_transaction_id VARCHAR(50);
ALTER TABLE rpos_payment ADD COLUMN paypal_payer VARCHAR(100);
ALTER TABLE rpos_payment ADD COLUMN paypal_payer_email VARCHAR(100);
ALTER TABLE rpos_payment ADD COLUMN updated_at TIMESTAMP;
```

---

## 📊 Expected Test Results Summary

| Step | Component | Expected Result | ✅ Status |
|------|-----------|-----------------|-----------|
| 1 | Mobile Order | Display order with PayPal option | Pending |
| 2 | Backend Initiate | Return paypal_token | Pending |
| 3 | PayPal Open | App/Web opens with token | Pending |
| 4 | User Approval | User approves in PayPal | Pending |
| 5 | Deep Link Return | App returns from PayPal | Pending |
| 6 | Backend Capture | Payment captured successfully | Pending |
| 7 | Database Record | Payment saved to rpos_payment | Pending |
| 8 | Order Status | Order marked as "Paid" | Pending |
| 9 | Success Dialog | Show payment confirmation | Pending |
| 10 | Transaction History | Visible in PayPal sandbox | Pending |

---

## 📝 Logging Reference

### Backend Logs (PHP)
Look in PHP error log for:
```
✅ [PAYPAL] Configuration loaded - Using website credentials
✅ [PAYPAL] Access token obtained
✅ [PAYPAL] Order created: 8PG12345678901234567
✅ [PAYPAL] Order captured successfully
```

### Mobile Logs (Flutter)
Look in console for:
```
💳 [PAYMENT FLOW] Starting PayPal payment flow
📦 [PAYMENT FLOW] Step 1: Initiating PayPal payment with backend...
💳 [PAYPAL] Token generated: 8PG12345678901234567
🌐 [PAYMENT FLOW] Step 2: Opening PayPal checkout...
✅ [PAYMENT FLOW] Step 3: PayPal returned. Verifying payment...
📊 [PAYMENT FLOW] Step 4: Verification result - true
✅ [PAYMENT FLOW] PayPal payment verified successfully
```

---

## 🎓 Next Steps After Successful Test

1. ✅ Test with multiple orders
2. ✅ Test cancellation flow (samviencanteen://payment/paypal/cancel)
3. ✅ Test with different amounts
4. ✅ Test with refunds
5. ✅ Move to production credentials when ready
6. ✅ Setup webhook notifications
7. ✅ Implement automated receipt generation
