-- PayPal Payment Database Schema
-- File: /DATABASE FILE/paypal_payment_fields.sql
-- Ensures rpos_payment table has all required fields for PayPal payments

-- Add PayPal-specific columns to rpos_payment table if they don't exist
-- Run this once to update your database

ALTER TABLE rpos_payment ADD COLUMN IF NOT EXISTS paypal_order_id VARCHAR(50);
ALTER TABLE rpos_payment ADD COLUMN IF NOT EXISTS paypal_transaction_id VARCHAR(50);
ALTER TABLE rpos_payment ADD COLUMN IF NOT EXISTS paypal_payer VARCHAR(100);
ALTER TABLE rpos_payment ADD COLUMN IF NOT EXISTS paypal_payer_email VARCHAR(100);
ALTER TABLE rpos_payment ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Verify table structure
DESCRIBE rpos_payment;

-- You should see columns:
-- pay_id, pay_code, order_code, customer_id, pay_amt, pay_method, 
-- customer_payment, change_amount, status, discount_type, 
-- discount_percentage, discount_amount, paypal_order_id, 
-- paypal_transaction_id, paypal_payer, paypal_payer_email,
-- created_at, updated_at
