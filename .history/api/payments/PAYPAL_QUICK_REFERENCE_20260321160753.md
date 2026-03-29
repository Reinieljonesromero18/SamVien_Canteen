# PayPal Integration - Quick Reference Card

## 🎯 One-Page Developer Guide

### Endpoints

**Initiate Payment**
```
POST /api/payments/paypal/initiate.php
Body: {pay_id, order_code, customer_id, pay_amt, discount_type, discount_percentage, discount_amount}
Returns: {success, paypal_token, payment}
```

**Verify Payment**
```
POST /api/payments/paypal/verify.php
Body: {paypal_token, pay_id}
Returns: {success, payment}
```

---

### Mobile Flow (3 Steps)

```dart
// STEP 1: Get PayPal Token
final initiate = await paymentService.initiatePayPalPayment(...);
final token = initiate.message; // paypal_token

// STEP 2: Open PayPal
await paymentService.openPayPalCheckout(token);

// STEP 3: Verify After Return
await paymentService.handlePayPalReturn(
  paypalToken: token,
  ...
);
```

---

### Database

**Payment Record**
```sql
SELECT * FROM rpos_payment WHERE order_code = 'ORD-XXX';
-- Check: status='COMPLETED', paypal_transaction_id, paypal_payer
```

**Order Status**
```sql
SELECT order_status FROM rpos_orders WHERE order_code = 'ORD-XXX';
-- Should be: 'Paid'
```

---

### Test Credentials

```
Account: john
Client ID: Ae8asDn4eb8dJAs3JYrdZYrq2PDBgX3_I8J2InO28dH_h84SLGQHD46ihx7jxg0tMRJ5LGXK0bCE2G7s
Secret: ECZxul1JTEJSZGD_rAFOVUQqduBLqmozY8yQM0d-1jFSiMn5SHJjsAnRAPPLEKH6klQ6PFdLdQn-ltoW
API: https://api.sandbox.paypal.com
```

---

### Files Modified

1. `/Restro/admin/config/paypal_config.php` - Config & helpers
2. `/api/payments/paypal/initiate.php` - Create order
3. `/api/payments/paypal/verify.php` - Capture order (NEW)
4. `/lib/services/payment_service.dart` - Payment logic
5. `/lib/screens/customer/payment_screen.dart` - UI flow
6. `/lib/config/app_config.dart` - App constants

---

### Debug Logs

**Backend**: Look for `[PAYPAL]` prefix in error log
**Mobile**: Look for `💳 [PAYMENT FLOW]` in console

---

### Troubleshooting

| Issue | Check |
|-------|-------|
| No token | Verify credentials in paypal_config.php |
| PayPal won't open | PayPal app installed? Valid token? |
| Capture fails | Valid paypal_token sent? Order exists? |
| DB empty | Is verify.php being called? Log errors? |

---

### Next: Production Setup

[ ] Use environment variables for credentials
[ ] Switch to production PayPal account
[ ] Setup webhooks
[ ] Remove hardcoded secrets from code
[ ] Test with real account
[ ] Deploy to production API

---

### Documentation

- **Full Implementation**: `PAYPAL_MOBILE_IMPLEMENTATION.md`
- **Testing Steps**: `PAYPAL_TESTING_GUIDE.md`
- **Configuration Status**: `PAYPAL_CONFIG_STATUS.md`

---

### Key Files by Role

**Backend Dev**: `/Restro/admin/config/paypal_config.php`
**Mobile Dev**: `/lib/services/payment_service.dart`
**QA/Testing**: `/api/payments/PAYPAL_TESTING_GUIDE.md`
**DevOps**: `paypal_config.php` (credentials)
