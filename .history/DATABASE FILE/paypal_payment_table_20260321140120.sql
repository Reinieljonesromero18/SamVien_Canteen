-- PayPal Payment Table SQL Schema
-- Add this to your database to store payment records

-- Create payments table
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

-- Also ensure your rpos_orders table has these columns
ALTER TABLE rpos_orders ADD COLUMN IF NOT EXISTS payment_status VARCHAR(20) DEFAULT 'PENDING' AFTER order_status;
ALTER TABLE rpos_orders ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) AFTER payment_status;
