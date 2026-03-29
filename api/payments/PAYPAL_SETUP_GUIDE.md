# PayPal Integration Setup - Quick Start

## Step 1: Get PayPal Credentials

1. Go to [PayPal Developer Dashboard](https://developer.paypal.com/dashboard)
2. Log in or create an account
3. Create a new app:
   - Click **Create App**
   - Choose "Merchant" as app type
   - Enter app name
4. Get your credentials:
   - Under **Sandbox** section, you'll see:
     - **Client ID** (something like: `AYo...`)
     - **Secret** (something like: `EHr...`)
5. Keep these credentials safe!

---

## Step 2: Configure Your Backend

### Option A: Using Environment Variables (.env file)

Create or update a `.env` file in your project root:

```env
# PayPal Configuration
PAYPAL_MODE=sandbox
PAYPAL_CLIENT_ID=YOUR_SANDBOX_CLIENT_ID_HERE
PAYPAL_CLIENT_SECRET=YOUR_SANDBOX_CLIENT_SECRET_HERE
```

Your `.env` should be loaded in your `pdoconfig.php` or main config file. Make sure to add this before the includes:

```php
<?php
// Load .env file
if (file_exists(__DIR__ . '/../../.env')) {
    $dotenv = parse_ini_file(__DIR__ . '/../../.env');
    foreach ($dotenv as $key => $value) {
        putenv("$key=$value");
    }
}
```

### Option B: Direct Configuration

Edit the following files and replace the placeholder values:

**File: `/api/payments/paypal/initiate.php`**
```php
define('PAYPAL_CLIENT_ID', 'YOUR_SANDBOX_CLIENT_ID_HERE');
define('PAYPAL_CLIENT_SECRET', 'YOUR_SANDBOX_CLIENT_SECRET_HERE');
define('PAYPAL_MODE', 'sandbox'); // 'sandbox' or 'production'
```

---

## Step 3: Test PayPal Account Setup

PayPal Sandbox requires test accounts:

1. Go to [Sandbox Accounts](https://developer.paypal.com/dashboard/accounts)
2. You should see:
   - **Buyer Account** (for testing payments)
   - **Seller Account** (your business account)
3. Use the Buyer account credentials when testing payments

---

## Step 4: Create Database Table

Run this SQL command in your database:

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

-- Add payment columns to orders table if not exists
ALTER TABLE rpos_orders ADD COLUMN IF NOT EXISTS payment_status VARCHAR(20) DEFAULT 'PENDING' AFTER order_status;
ALTER TABLE rpos_orders ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) AFTER payment_status;
```

---

## Step 5: Test the Integration

### Test Payment Flow:

1. **Start the app** and add products to cart
2. **Checkout and create order**
3. **Go to payment screen and select PayPal**
4. **App should now:**
   - Call `/api/payments/paypal/initiate`
   - Get PayPal order token
   - Open PayPal sandbox checkout
5. **Login with PayPal Sandbox Buyer Account:**
   - Email: (your sandbox buyer email)
   - Password: (your sandbox buyer password)
6. **Confirm payment** in PayPal
7. **App should verify** and show success

---

## Step 6: Verify Logs

Check your app logs for errors:

```
✅ [PAYPAL] Token generated: EC-1234567890ABC...
```

If you see this, the integration is working!

---

## Troubleshooting

### Issue: "No PayPal token received"
**Solution:** Check that PayPal credentials are correct in `.env` or `initiate.php`

### Issue: "cURL error" or "connection failed"
**Solution:** 
- Enable CURL extension in PHP
- Check firewall/proxy settings
- Verify curl is installed: `php -m | grep curl`

### Issue: "Order not found" error
**Solution:** Make sure the order code matches exactly with what's in the database

### Issue: Database table error
**Solution:** Run the SQL commands above to create the `rpos_payment` table

---

## Production Setup

When you're ready for production:

1. **Switch to Production Mode:**
   ```env
   PAYPAL_MODE=production
   PAYPAL_CLIENT_ID=YOUR_PRODUCTION_CLIENT_ID
   PAYPAL_CLIENT_SECRET=YOUR_PRODUCTION_CLIENT_SECRET
   ```

2. **Get Production Credentials:**
   - Go to PayPal Dashboard
   - Switch from **Sandbox** to **Live** (top right)
   - Get your Live credentials

3. **Test with Real Test:**
   - Use a small amount first
   - Verify payment goes through PayPal

4. **Update App Configuration:**
   - In `lib/config/paypal_config.dart`, update the deep link URLs if needed
   - Test deep linking works on real devices

---

## Important Notes

1. **Keep credentials safe** - Never commit `.env` file to git
2. **Use HTTPS** - PayPal requires HTTPS in production
3. **Test thoroughly** - Always test in sandbox first
4. **Set return URLs** - The app uses deep links: `samviencanteen://payment/paypal/return`
5. **Enable CURL** - Your PHP server must have cURL enabled

---

## Next Endpoints to Implement

After initiate.php, you'll need:

1. **`/api/payments/verify`** - Verify payment status
2. **`/api/payments/paypal/webhook`** - Handle PayPal webhooks
3. **`/api/payments/cancel`** - Handle cancelled payments

These are already documented in `PAYPAL_BACKEND_SETUP.md`

---

## Support

- PayPal Status: https://developer.paypal.com/tools/sandbox/
- API Docs: https://developer.paypal.com/docs/api/
- Sandbox Testing: https://developer.paypal.com/docs/checkout/

