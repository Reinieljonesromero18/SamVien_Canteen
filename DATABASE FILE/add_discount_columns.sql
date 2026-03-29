-- Add discount columns to rpos_payments table if they don't exist
ALTER TABLE `rpos_payments` ADD COLUMN `discount_type` VARCHAR(100) DEFAULT NULL;
ALTER TABLE `rpos_payments` ADD COLUMN `discount_percentage` DECIMAL(5,2) DEFAULT 0;
ALTER TABLE `rpos_payments` ADD COLUMN `discount_amount` DECIMAL(10,2) DEFAULT 0;

-- Available discount types:
-- Senior Citizen = 25%
-- PWD = 20%
-- Student = 15%
-- None = 0%
