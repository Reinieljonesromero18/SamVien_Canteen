# PayPal Token Fix - Complete Solution

## Problem
The backend was not returning a `paypal_token` in the response, causing the mobile app to fail with:
```
💳 [PAYPAL] Token generated: null
❌ [PAYMENT FLOW] No PayPal token received from backend
```

## Root Cause
The original `/api/payments/paypal/initiate.php` was:
- ❌ Only storing data in session
- ❌ NOT calling PayPal API
- ❌ NOT returning any token

## Solution Implemented

### 1. Created PayPal Configuration File
**File:** `Restro/admin/config/paypal_config.php`
- Centralized PayPal credentials management
- Helper functions for PayPal API calls
- Supports both sandbox and production modes

### 2. Updated Backend Initiate Endpoint
**File:** `api/payments/paypal/initiate.php`
- Now actually calls PayPal API
- Gets access token from PayPal
- Creates order on PayPal
- **Returns `paypal_token` field** ✅

### 3. Created Database Schema
**File:** `DATABASE FILE/paypal_payment_table.sql`
- SQL to create `rpos_payment` table
- Stores payment records with PayPal order IDs

### 4. Created Setup Guide
**File:** `api/payments/PAYPAL_SETUP_GUIDE.md`
- Step-by-step PayPal integration
- How to get credentials
- Configuration instructions

---

## What You Need To Do

### 1. Get PayPal Credentials ⭐ CRITICAL
Go to https://developer.paypal.com/dashboard:
1. Create PayPal Developer Account (free)
2. Create an App in Sandbox mode
3. Get your **Client ID** and **Secret**
4. Keep them safe!

### 2. Configure Backend
**Option A: Using .env file (Recommended)**

Create a `.env` file in your project root:
```env
PAYPAL_MODE=sandbox
PAYPAL_CLIENT_ID=AmQo...paste_your_client_id_here
PAYPAL_CLIENT_SECRET=EHr...paste_your_secret_here
```

Then update `Restro/admin/config/pdoconfig.php` to load .env:
```php
// Add at the top of pdoconfig.php
if (file_exists(__DIR__ . '/../../.env')) {
    $lines = file(__DIR__ . '/../../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            putenv("$key=$value");
        }
    }
}
```

**Option B: Direct Configuration**

Edit `Restro/admin/config/paypal_config.php`, line 10-11:
```php
$PAYPAL_CLIENT_ID = 'YOUR_ACTUAL_CLIENT_ID_HERE';
$PAYPAL_CLIENT_SECRET = 'YOUR_ACTUAL_SECRET_HERE';
```

### 3. Create Database Table
Run this SQL in your database:
```sql
CREATE TABLE IF NOT EXISTS rpos_payment (
    pay_id VARCHAR(100) PRIMARY KEY,
    pay_code VARCHAR(50) UNIQUE NOT NULL,
    order_code VARCHAR(50) NOT NULL,
    customer_id INT NOT NULL,
    pay_amt DECIMAL(10, 2) NOT NULL,
    pay_method VARCHAR(50) NOT NULL DEFAULT 'PayPal',
    status VARCHAR(20) NOT NULL DEFAULT 'PENDING',
    paypal_order_id VARCHAR(100),
    paypal_transaction_id VARCHAR(100),
    discount_type VARCHAR(50),
    discount_percentage DECIMAL(5, 2) DEFAULT 0,
    discount_amount DECIMAL(10, 2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_order_code (order_code),
    INDEX idx_paypal_order_id (paypal_order_id),
    INDEX idx_status (status),
    INDEX idx_customer_id (customer_id),
    FOREIGN KEY (order_code) REFERENCES rpos_orders(order_code) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 4. Test the Flow

1. **Restart your app** (hot restart won't work due to .env changes)
2. **Add products to cart**
3. **Checkout and create order**
4. **Select PayPal payment**
5. **Check the logs** - You should now see:
   ```
   ✅ [PAYPAL] Token generated: EC-1234567890...
   ```

---

## Files Modified

| File | Change |
|------|--------|
| `api/payments/paypal/initiate.php` | Now integrates with PayPal API ✅ |
| `Restro/admin/config/paypal_config.php` | NEW: PayPal helper functions |
| `DATABASE FILE/paypal_payment_table.sql` | NEW: Database schema |
| `api/payments/PAYPAL_SETUP_GUIDE.md` | NEW: Setup guide |

---

## Expected Response After Fix

When you test now, the backend should return:
```json
{
  "success": true,
  "message": "PayPal payment initiated. Redirecting to PayPal...",
  "paypal_token": "EC-1234567890ABCDEF",
  "payment": {
    "pay_id": "PAYPAL-1234567890",
    "pay_code": "PAYPAL20260321065746275",
    "order_code": "ORD20260321065737384",
    "pay_amt": 230,
    "pay_method": "PayPal",
    "paypal_order_id": "EC-1234567890ABCDEF"
  }
}
```

And the mobile app logs should show:
```
✅ [PAYPAL] Token generated: EC-1234567890ABCDEF
🌐 [PAYMENT FLOW] Step 2: Opening PayPal checkout...
```

---

## Troubleshooting

### Still getting "No PayPal token"?
1. Check PayPal credentials in config
2. Verify `rpos_payment` table exists
3. Check PHP error logs (check `php_errors.log`)
4. Verify cURL is enabled in PHP: `php -m | grep curl`

### "Order not found" error?
1. Make sure order code matches your database
2. Check order_status is not already "Paid"

### PayPal API errors?
1. Check credentials are correct
2. Check if PayPal API is accessible
3. Check PayPal sandbox status: https://developer.paypal.com/tools/sandbox/

---

## Next Steps

After this is working:
1. Implement `/api/payments/verify` endpoint (verify payment)
2. Implement webhook handler (for IPN notifications)
3. Implement `/api/payments/cancel` endpoint (handle cancellations)

These are all documented in `PAYPAL_BACKEND_SETUP.md`

---

## Support

- PayPal Developer: https://developer.paypal.com
- API Docs: https://developer.paypal.com/docs/api/
- Sandbox: https://developer.paypal.com/tools/sandbox/
- Status: https://www.paypalstatus.com/

