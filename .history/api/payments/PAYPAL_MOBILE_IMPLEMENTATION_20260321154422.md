# PayPal Mobile App Implementation Guide

## ✅ Status: IMPLEMENTATION IN PROGRESS

This document tracks the PayPal integration for the mobile app to match the **website's working implementation**.

---

## 🎯 Overview

The mobile app now uses the **same PayPal credentials and flow** as your website:

- **Website Implementation**: `/Restro/customer/paypal_process.php` → `/Restro/customer/paypal_success.php`
- **Mobile Backend**: `/api/payments/paypal/initiate.php` → `/api/payments/paypal/verify.php`
- **PayPal Credentials** (Sandbox):
  - **Client ID**: `Ae8asDn4eb8dJAs3JYrdZYrq2PDBgX3_I8J2InO28dH_h84SLGQHD46ihx7jxg0tMRJ5LGXK0bCE2G7s`
  - **Secret**: `ECZxul1JTEJSZGD_rAFOVUQqduBLqmozY8yQM0d-1jFSiMn5SHJjsAnRAPPLEKH6klQ6PFdLdQn-ltoW`
  - **Test Account**: `john` (with pre-loaded funds)

---

## 📋 Files Updated/Created

### Backend Files (PHP)

✅ **`/Restro/admin/config/paypal_config.php`** (UPDATED)
- Now uses **website credentials** (hardcoded for testing)
- Includes PayPal API helper functions:
  - `getPayPalAccessToken()` - Gets OAuth2 token
  - `createPayPalOrder()` - Creates CAPTURE intent order
  - `getPayPalOrder()` - Retrieves order details
  - `capturePayPalOrder()` - Captures completed payment
- Fixed API URL: `https://api.sandbox.paypal.com`

✅ **`/api/payments/paypal/initiate.php`** (UPDATED)
- Initiates PayPal payment for mobile app
- Creates payment record in `rpos_payment` table
- Returns `paypal_token` (the PayPal Order ID) to mobile app
- **Request Parameters**:
  ```json
  {
    "pay_id": "PAYPAL-1234567890",
    "order_code": "ORD-2025-001",
    "customer_id": "cust_123",
    "pay_amt": 500.00,
    "discount_type": "None",
    "discount_percentage": 0,
    "discount_amount": 0
  }
  ```
- **Response**:
  ```json
  {
    "success": true,
    "message": "PayPal payment initiated...",
    "paypal_token": "8PG12345678901234567",
    "payment": {
      "pay_id": "PAYPAL-1234567890",
      "pay_code": "PAYPAL202503211234567",
      "order_code": "ORD-2025-001",
      "pay_amt": 500.00,
      "paypal_order_id": "8PG12345678901234567"
    }
  }
  ```

✅ **`/api/payments/paypal/verify.php`** (NEW)
- Called when user returns from PayPal approval (via deep link `samviencanteen://payment/paypal/return?token=ORDER_ID`)
- **Mirrors website's `paypal_success.php`**
- Captures the PayPal order
- Saves payment to `rpos_payment` table
- Updates `rpos_orders` status to "Paid"
- **Request Parameters**:
  ```json
  {
    "paypal_token": "8PG12345678901234567",
    "pay_id": "PAYPAL-1234567890"
  }
  ```
- **Response**:
  ```json
  {
    "success": true,
    "message": "Payment verified and captured successfully",
    "payment": {
      "pay_id": "PAYPAL-1234567890",
      "order_code": "ORD-2025-001",
      "paypal_transaction_id": "capture_id_123",
      "paypal_status": "COMPLETED",
      "payer": {
        "name": "John Doe",
        "email": "john@example.com"
      }
    }
  }
  ```

### Mobile App Files (Dart/Flutter)

✅ **`/lib/config/app_config.dart`** (UPDATED)
- Added `paypalVerifyEndpoint = '/api/payments/paypal/verify'`
- Endpoint used for payment verification after PayPal return

✅ **`/lib/services/payment_service.dart`** (UPDATED)
- `initiatePayPalPayment()` - Calls backend to get PayPal token
- `openPayPalCheckout()` - Opens PayPal app or web checkout
- `handlePayPalReturn()` - **NEW SIGNATURE** with `paypalToken` parameter
  - Calls `/api/payments/paypal/verify.php` to capture order
  - Returns payment verification response

✅ **`/lib/screens/customer/payment_screen.dart`** (UPDATED)
- Added tracking fields:
  - `_currentPaypalToken` - Stores PayPal order ID
  - `_currentPaymentId` - Stores our internal payment ID
- Updates `_processPayPalPayment()` to pass token to verification
- Calls `handlePayPalReturn()` with all required parameters

✅ **`/lib/app.dart`** (UPDATED)
- Added `_initializeDeepLinks()` placeholder for future PayPal return handling
- Prepared for deep link handling: `samviencanteen://payment/paypal/return`

---

## 🔄 PayPal Payment Flow (Mobile App)

```
User Selects PayPal Payment
         ↓
[STEP 1] Mobile initiatePayPalPayment()
         ↓
Backend: /api/payments/paypal/initiate.php
  - Calls PayPal API v2 to create order
  - Returns paypal_token (ORDER_ID)
         ↓
[STEP 2] Open PayPal Checkout
  - Opens: com.paypal.android://... OR web checkout
  - User approves payment in PayPal app
         ↓
[STEP 3] PayPal Returns to App
  - Deep Link: samviencanteen://payment/paypal/return?token=ORDER_ID
         ↓
[STEP 4] Mobile handlePayPalReturn()
         ↓
Backend: /api/payments/paypal/verify.php
  - Captures PayPal order (FINAL PAYMENT)
  - Saves to rpos_payment table
  - Updates rpos_orders status to "Paid"
         ↓
Payment Complete ✅
```

---

## 📱 Android Deep Link Configuration

**File**: `/mobile_app_code/android/app/src/main/AndroidManifest.xml`

Already configured to handle PayPal returns:
```xml
<intent-filter>
    <action android:name="android.intent.action.VIEW" />
    <category android:name="android.intent.category.DEFAULT" />
    <category android:name="android.intent.category.BROWSABLE" />
    <data android:scheme="samviencanteen" android:host="payment" />
</intent-filter>
```

Deep Link Formats:
- ✅ `samviencanteen://payment/paypal/return?token=ORDER_ID` (Success)
- ✅ `samviencanteen://payment/paypal/cancel` (Cancelled)

---

## 🧪 Testing Checklist

### Test Account
- **Username**: john
- **Password**: (Check in sandbox)
- **Account**: Pre-loaded with funds for testing ✅

### Test Flow
- [ ] 1. Start order in mobile app
- [ ] 2. Select PayPal payment method
- [ ] 3. Enter order total
- [ ] 4. Tap "Pay with PayPal"
- [ ] 5. Backend creates PayPal order (check logs)
- [ ] 6. PayPal app/web opens with token
- [ ] 7. Approve payment with "john" account
- [ ] 8. Return to app (deep link triggered)
- [ ] 9. Backend captures order (check logs)
- [ ] 10. Verify payment in `rpos_payment` table
- [ ] 11. Check `rpos_orders` status = "Paid"

### Log Locations
- **PHP Backend**: Check `/xampp/apache/logs/` or PHP error log
- **Mobile App**: Check Flutter console output during testing

---

## 🔐 Security Notes

⚠️ **WARNING**: PayPal credentials are currently hardcoded in `paypal_config.php` for testing.

**For Production**:
1. Move credentials to environment variables (`.env` file)
2. Use environment: `https://api.paypal.com` (production)
3. Setup webhook for payment confirmations
4. Implement SSL/TLS for all API calls
5. Add request validation and rate limiting

---

## 📞 Support Information

### Common Issues

**Issue**: PayPal token not returned
- Solution: Check that `paypal_config.php` has correct credentials

**Issue**: Deep link not triggering
- Solution: Verify `AndroidManifest.xml` has the intent filter

**Issue**: Order not captured
- Solution: Check that `verify.php` is being called with correct `paypal_token`

### Debug Mode

Enable detailed logging in backend:
```php
error_log("🔍 [DEBUG] Variable: " . print_r($variable, true));
```

Enable Flutter logs:
```dart
print('🔍 [DEBUG] ' + message);
```

---

## 📝 Next Steps

- [ ] Test complete PayPal flow with "john" account
- [ ] Verify payment records in database
- [ ] Setup webhook for production notifications
- [ ] Implement environment variables for credentials
- [ ] Add payment receipt generation
- [ ] Setup automated refund handling
