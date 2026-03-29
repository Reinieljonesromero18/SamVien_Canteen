-- Create the categories table
CREATE TABLE `rpos_product_categories` (
  `category_id` varchar(200) NOT NULL,
  `category_name` varchar(200) NOT NULL,
  `category_desc` longtext,
  `created_at` timestamp(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- Add category_id to products table
ALTER TABLE `rpos_products` ADD COLUMN `category_id` varchar(200) DEFAULT NULL;

-- Add foreign key constraint
ALTER TABLE `rpos_products` ADD CONSTRAINT `fk_product_category` 
FOREIGN KEY (`category_id`) REFERENCES `rpos_product_categories` (`category_id`) 
ON DELETE SET NULL ON UPDATE CASCADE;
