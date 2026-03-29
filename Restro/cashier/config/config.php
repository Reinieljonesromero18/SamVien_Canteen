
<?php
    $dbuser="root";
    $dbpass="";
    $host="localhost";
    $db="rposystem";
    
    // Create connection with error reporting
    $mysqli = mysqli_init();
    if (!$mysqli) {
        die("mysqli_init failed");
    }
    
    // Set error reporting mode
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    
    if (!$mysqli->real_connect($host, $dbuser, $dbpass, $db)) {
        die("Connect Error: " . mysqli_connect_error());
    }
    
    // Set charset to ensure proper character handling
    if (!$mysqli->set_charset("utf8mb4")) {
        die("Error setting charset: " . $mysqli->error);
    }
    
    // Check if categories table exists, if not create it
    $check_table = $mysqli->query("SHOW TABLES LIKE 'rpos_product_categories'");
    if ($check_table->num_rows == 0) {
        // Create the categories table
        $create_table = "CREATE TABLE IF NOT EXISTS `rpos_product_categories` (
            `category_id` varchar(200) NOT NULL,
            `category_name` varchar(200) NOT NULL,
            `category_desc` longtext,
            `created_at` timestamp(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
            PRIMARY KEY (`category_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        
        if (!$mysqli->query($create_table)) {
            die("Error creating categories table: " . $mysqli->error);
        }
        
        // Add category_id to products table if it doesn't exist
        $check_column = $mysqli->query("SHOW COLUMNS FROM `rpos_products` LIKE 'category_id'");
        if ($check_column->num_rows == 0) {
            $alter_table = "ALTER TABLE `rpos_products` ADD COLUMN `category_id` varchar(200) DEFAULT NULL";
            if (!$mysqli->query($alter_table)) {
                die("Error adding category_id column: " . $mysqli->error);
            }
            
            // Add foreign key constraint
            $add_fk = "ALTER TABLE `rpos_products` ADD CONSTRAINT `fk_product_category` 
                      FOREIGN KEY (`category_id`) REFERENCES `rpos_product_categories` (`category_id`) 
                      ON DELETE SET NULL ON UPDATE CASCADE";
            if (!$mysqli->query($add_fk)) {
                die("Error adding foreign key: " . $mysqli->error);
            }
        }
    }

    // Add profile_img column to rpos_staff if it doesn't exist
    $check_staff = $mysqli->query("SHOW COLUMNS FROM rpos_staff LIKE 'profile_img'");
    if ($check_staff->num_rows === 0) {
        $mysqli->query("ALTER TABLE rpos_staff ADD COLUMN profile_img VARCHAR(255) DEFAULT NULL");
    }
?>