<?php
include('config.php');

// Add profile_img column to rpos_admin if it doesn't exist
$check_column = "SHOW COLUMNS FROM rpos_admin LIKE 'profile_img'";
$result = $mysqli->query($check_column);
if ($result->num_rows == 0) {
    $add_column = "ALTER TABLE rpos_admin ADD COLUMN profile_img VARCHAR(255) DEFAULT NULL";
    $mysqli->query($add_column);
}

// Add profile_img column to rpos_customers if it doesn't exist
$check_column = "SHOW COLUMNS FROM rpos_customers LIKE 'profile_img'";
$result = $mysqli->query($check_column);
if ($result->num_rows == 0) {
    $add_column = "ALTER TABLE rpos_customers ADD COLUMN profile_img VARCHAR(255) DEFAULT NULL";
    $mysqli->query($add_column);
}

echo "Profile columns have been added if they didn't exist.";
?>
