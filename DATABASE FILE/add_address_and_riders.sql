-- Add address field to customers table if not exists
ALTER TABLE `rpos_customers` ADD COLUMN `customer_address` VARCHAR(500) DEFAULT NULL AFTER `customer_phoneno`;

-- Create riders table
CREATE TABLE IF NOT EXISTS `rpos_riders` (
  `rider_id` VARCHAR(200) NOT NULL PRIMARY KEY,
  `rider_name` VARCHAR(200) NOT NULL,
  `rider_phone` VARCHAR(200) NOT NULL,
  `rider_email` VARCHAR(200) NOT NULL,
  `rider_password` VARCHAR(200) NOT NULL,
  `rider_status` VARCHAR(50) DEFAULT 'Available' COMMENT 'Available or Busy',
  `current_latitude` DECIMAL(10, 8) DEFAULT NULL,
  `current_longitude` DECIMAL(10, 8) DEFAULT NULL,
  `total_deliveries` INT DEFAULT 0,
  `rating` DECIMAL(3, 2) DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- Add rider_id to orders table if not exists
ALTER TABLE `rpos_orders` ADD COLUMN `rider_id` VARCHAR(200) DEFAULT NULL AFTER `customer_id`;
ALTER TABLE `rpos_orders` ADD COLUMN `order_status_detailed` VARCHAR(50) DEFAULT 'Preparing' COMMENT 'Preparing, Ready, Out for Delivery, Delivered, Cancelled' AFTER `order_status`;
ALTER TABLE `rpos_orders` ADD COLUMN `customer_address` VARCHAR(500) DEFAULT NULL AFTER `customer_name`;
ALTER TABLE `rpos_orders` ADD COLUMN `delivery_latitude` DECIMAL(10, 8) DEFAULT NULL AFTER `customer_address`;
ALTER TABLE `rpos_orders` ADD COLUMN `delivery_longitude` DECIMAL(10, 8) DEFAULT NULL AFTER `delivery_latitude`;

-- Create order tracking table for map updates
CREATE TABLE IF NOT EXISTS `rpos_order_tracking` (
  `tracking_id` VARCHAR(200) NOT NULL PRIMARY KEY,
  `order_id` VARCHAR(200) NOT NULL,
  `rider_id` VARCHAR(200) DEFAULT NULL,
  `latitude` DECIMAL(10, 8) NOT NULL,
  `longitude` DECIMAL(10, 8) NOT NULL,
  `status` VARCHAR(50) DEFAULT 'In Progress',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `rpos_orders`(`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
