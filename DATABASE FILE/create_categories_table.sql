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
