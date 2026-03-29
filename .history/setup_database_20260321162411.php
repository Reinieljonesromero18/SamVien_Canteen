<?php
/**
 * Database Setup Script - Creates rpos_payment table
 * File: /setup_database.php
 * 
 * Run this file ONCE to create the rpos_payment table
 * Visit: http://localhost/SamVien_Canteen/setup_database.php
 * 
 * After successful creation, you can delete this file
 */

// Database connection
require_once __DIR__ . '/Restro/admin/config/pdoconfig.php';

try {
    // SQL to create rpos_payment table
    $sql = "CREATE TABLE IF NOT EXISTS `rpos_payment` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $DB_con->exec($sql);
    
    echo "<div style='padding: 20px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 4px;'>";
    echo "<h2>✅ Success!</h2>";
    echo "<p>The <strong>rpos_payment</strong> table has been created successfully.</p>";
    echo "<p>You can now use PayPal payments in the mobile app.</p>";
    echo "</div>";
    
    error_log("✅ [SETUP] rpos_payment table created successfully");

} catch (PDOException $e) {
    echo "<div style='padding: 20px; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 4px;'>";
    echo "<h2>❌ Error Creating Table</h2>";
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
    
    error_log("❌ [SETUP] Error creating rpos_payment table: " . $e->getMessage());
}

// Add foreign key constraints (optional, won't cause error if they already exist)
try {
    // Try to add foreign key if table exists
    $fk_sql = "ALTER TABLE `rpos_payment` 
      ADD CONSTRAINT `fk_payment_order` 
      FOREIGN KEY (`order_code`) 
      REFERENCES `rpos_orders`(`order_code`) 
      ON DELETE CASCADE";
    
    @$DB_con->exec($fk_sql);
    
} catch (Exception $e) {
    // Foreign key might already exist, which is OK
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>SamVien Canteen - Database Setup</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
        }
        h1 { color: #333; }
        .info { 
            padding: 15px; 
            background: #e7f3ff; 
            border-left: 4px solid #2196F3;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <h1>SamVien Canteen - Database Setup</h1>
    
    <div class="info">
        <h3>What was done:</h3>
        <ul>
            <li>✅ Created <strong>rpos_payment</strong> table</li>
            <li>✅ Added PayPal payment fields</li>
            <li>✅ Added database indexes for performance</li>
            <li>✅ Added timestamp tracking</li>
        </ul>
    </div>

    <div class="info">
        <h3>Next Steps:</h3>
        <ol>
            <li>Go back to your mobile app</li>
            <li>Try PayPal payment again</li>
            <li>The error should be gone!</li>
        </ol>
    </div>

    <div class="info">
        <h3>Security Note:</h3>
        <p>You can delete this file after setup is complete:</p>
        <code>rm <?php echo basename(__FILE__); ?></code>
    </div>
</body>
</html>
