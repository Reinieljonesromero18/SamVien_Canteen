# SQL Commands for Database Updates

## Quick Copy-Paste Commands

### 1. Create Product Categories Table (if not already created)

```sql
-- Create rpos_product_categories table
CREATE TABLE IF NOT EXISTS `rpos_product_categories` (
  `category_id` varchar(200) NOT NULL,
  `category_code` varchar(200) NOT NULL,
  `category_name` varchar(200) NOT NULL,
  `category_desc` longtext NOT NULL,
  `created_at` timestamp(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- Insert default categories
INSERT INTO `rpos_product_categories` (`category_id`, `category_code`, `category_name`, `category_desc`, `created_at`) VALUES
('cat_001', 'CAT-001', 'Beverages', 'Hot and cold drinks including coffee, tea, juices and smoothies', NOW()),
('cat_002', 'CAT-002', 'Sandwiches', 'Various types of sandwiches and wraps', NOW()),
('cat_003', 'CAT-003', 'Pizza', 'Delicious pizzas with various toppings', NOW()),
('cat_004', 'CAT-004', 'Burgers', 'Delicious burgers and cheeseburgers', NOW()),
('cat_005', 'CAT-005', 'Main Courses', 'Pasta, steak and other main dishes', NOW()),
('cat_006', 'CAT-006', 'Appetizers', 'Wings, nuggets, crab cakes and more', NOW()),
('cat_007', 'CAT-007', 'Desserts', 'Pies and sweet treats', NOW());

-- Add category_id column to rpos_products table if it doesn't exist
ALTER TABLE `rpos_products` ADD COLUMN `category_id` varchar(200) DEFAULT NULL;
ALTER TABLE `rpos_products` ADD FOREIGN KEY (`category_id`) REFERENCES `rpos_product_categories` (`category_id`) ON DELETE SET NULL ON UPDATE CASCADE;
```

---

### 2. Add Payment Tracking Columns

```sql
-- Add columns to rpos_payments table for customer payment and change tracking
ALTER TABLE `rpos_payments` ADD COLUMN `customer_payment` DECIMAL(10,2) DEFAULT 0 AFTER `pay_method`;
ALTER TABLE `rpos_payments` ADD COLUMN `change_amount` DECIMAL(10,2) DEFAULT 0 AFTER `customer_payment`;

-- Also add discount columns if they don't exist yet
ALTER TABLE `rpos_payments` ADD COLUMN `discount_type` VARCHAR(200) DEFAULT 'None';
ALTER TABLE `rpos_payments` ADD COLUMN `discount_percentage` INT DEFAULT 0;
ALTER TABLE `rpos_payments` ADD COLUMN `discount_amount` DECIMAL(10,2) DEFAULT 0;
```

---

## How to Run These Commands

### In phpMyAdmin:

1. **Open phpMyAdmin** in your browser (usually `http://localhost/phpmyadmin`)
2. **Select the `rposystem` database** from the left sidebar
3. **Click the "SQL" tab** at the top
4. **Copy the entire SQL script** from above
5. **Paste it** into the SQL query box
6. **Click "Go"** to execute

### Alternatively, in MySQL Command Line:

```bash
mysql -u root -p rposystem < path/to/sqlfile.sql
```

---

## Verify the Updates

### Check if Tables Were Created:

```sql
-- Check if categories table exists
SHOW TABLES LIKE '%categories%';

-- Check if payments table has the new columns
DESCRIBE rpos_payments;
```

### Expected Output for rpos_payments:

```
pay_id             varchar(200)
pay_code           varchar(200)
order_code         varchar(200)
customer_id        varchar(200)
pay_amt            varchar(200)
pay_method         varchar(200)
customer_payment   decimal(10,2)     <- NEW
change_amount      decimal(10,2)     <- NEW
discount_type      varchar(200)      <- NEW or existing
discount_percentage int              <- NEW or existing
discount_amount    decimal(10,2)     <- NEW or existing
created_at         timestamp
```

---

## Troubleshooting

### If you get "Column already exists" error:

This means the column was already created. You can safely ignore this error and continue.

### If you get "Table doesn't exist" error:

Make sure you're running the command in the correct database (`rposystem`).

### To verify column addition:

Run this command in phpMyAdmin SQL tab:

```sql
SHOW COLUMNS FROM rpos_payments;
```

---

## Files with SQL Scripts Ready to Use

- **[create_categories_table.sql](create_categories_table.sql)** - Product categories table
- **[add_payment_columns.sql](add_payment_columns.sql)** - Payment tracking columns

**Recommended Order:**
1. First run: `create_categories_table.sql`
2. Second run: `add_payment_columns.sql`
