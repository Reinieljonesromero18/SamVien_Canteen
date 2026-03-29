-- Add columns to rpos_payments table for customer payment and change tracking
-- Run this script in phpMyAdmin to add customer payment tracking

ALTER TABLE `rpos_payments` ADD COLUMN `customer_payment` DECIMAL(10,2) DEFAULT 0 AFTER `pay_method`;
ALTER TABLE `rpos_payments` ADD COLUMN `change_amount` DECIMAL(10,2) DEFAULT 0 AFTER `customer_payment`;

-- Also add discount columns if they don't exist yet
ALTER TABLE `rpos_payments` ADD COLUMN `discount_type` VARCHAR(200) DEFAULT 'None';
ALTER TABLE `rpos_payments` ADD COLUMN `discount_percentage` INT DEFAULT 0;
ALTER TABLE `rpos_payments` ADD COLUMN `discount_amount` DECIMAL(10,2) DEFAULT 0;

-- Table structure should now look like:
-- pay_id, pay_code, order_code, customer_id, pay_amt, pay_method, customer_payment, change_amount, discount_type, discount_percentage, discount_amount
