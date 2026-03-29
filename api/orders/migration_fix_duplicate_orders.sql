-- Migration to fix duplicate order ID error
-- This adds an auto-increment ID column and fixes the PRIMARY KEY structure

-- Step 1: Drop the old PRIMARY KEY constraint
ALTER TABLE `rpos_orders`
DROP PRIMARY KEY;

-- Step 2: Add the auto-increment ID column as PRIMARY KEY
ALTER TABLE `rpos_orders` 
ADD COLUMN `id` INT AUTO_INCREMENT PRIMARY KEY FIRST;

-- Step 3: Ensure order_id and prod_id are indexed to allow one item per order
-- This allows multiple items in a single order without duplicates
ALTER TABLE `rpos_orders`
ADD UNIQUE KEY `unique_order_item` (`order_id`, `prod_id`);
