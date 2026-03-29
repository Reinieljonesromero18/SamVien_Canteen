-- Create rpos_payment table for PayPal and other payment methods
-- Run this SQL in phpMyAdmin or MySQL command line

CREATE TABLE `rpos_payment` (
  `pay_id` varchar(50) NOT NULL PRIMARY KEY,
  `pay_code` varchar(50) UNIQUE,
  `order_code` varchar(50) NOT NULL,
  `customer_id` varchar(50) NOT NULL,
  `pay_amt` decimal(10,2) NOT NULL,
  `pay_method` varchar(50),
  `status` varchar(50) DEFAULT 'PENDING',
  `customer_payment` decimal(10,2),
  `change_amount` decimal(10,2),
  `discount_type` varchar(50),
  `discount_percentage` decimal(5,2),
  `discount_amount` decimal(10,2),
  `paypal_order_id` varchar(50),
  `paypal_transaction_id` varchar(50),
  `paypal_payer` varchar(100),
  `paypal_payer_email` varchar(100),
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_order_code` (`order_code`),
  INDEX `idx_customer_id` (`customer_id`),
  INDEX `idx_pay_method` (`pay_method`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign key constraint if rpos_orders table exists
ALTER TABLE `rpos_payment` 
ADD CONSTRAINT `fk_payment_order` 
FOREIGN KEY (`order_code`) 
REFERENCES `rpos_orders`(`order_code`) 
ON DELETE CASCADE;

ALTER TABLE `rpos_payment` 
ADD CONSTRAINT `fk_payment_customer` 
FOREIGN KEY (`customer_id`) 
REFERENCES `rpos_customers`(`customer_id`) 
ON DELETE CASCADE;

-- Verify table creation
DESCRIBE rpos_payment;

-- Check indexes
SHOW INDEX FROM rpos_payment;
