
<?php
$dbuser = "root";
$dbpass = "";
$host = "localhost";
$db = "rposystem";
$mysqli = new mysqli($host, $dbuser, $dbpass, $db);

// Add profile_img column to rpos_customers if it doesn't exist
$check_customers = $mysqli->query("SHOW COLUMNS FROM rpos_customers LIKE 'profile_img'");
if ($check_customers->num_rows === 0) {
    $mysqli->query("ALTER TABLE rpos_customers ADD COLUMN profile_img VARCHAR(255) DEFAULT NULL");
}
?>