<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
check_login();

if (isset($_GET['category_id'])) {
    $category_id = $_GET['category_id'];
    
    // First update products to remove the category reference
    $updateQuery = "UPDATE rpos_products SET category_id = NULL WHERE category_id = ?";
    $updateStmt = $mysqli->prepare($updateQuery);
    $updateStmt->bind_param('s', $category_id);
    $updateStmt->execute();
    
    // Then delete the category
    $deleteQuery = "DELETE FROM rpos_product_categories WHERE category_id = ?";
    $deleteStmt = $mysqli->prepare($deleteQuery);
    $deleteStmt->bind_param('s', $category_id);
    $deleteStmt->execute();
    
    if ($deleteStmt) {
        $success = "Category Deleted" && header("refresh:1; url=categories.php");
    } else {
        $err = "Please Try Again Or Try Later";
    }
}
