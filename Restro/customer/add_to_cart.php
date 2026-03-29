<?php
session_start();
include('config/config.php');

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

if (isset($_POST['add_to_cart'])) {
    $prod_id = $_POST['prod_id'];
    $prod_name = $_POST['prod_name'];
    $prod_price = $_POST['prod_price'];
    $prod_qty = $_POST['prod_qty'];
    
    // Create cart item
    $item = array(
        'prod_id' => $prod_id,
        'prod_name' => $prod_name,
        'prod_price' => $prod_price,
        'prod_qty' => $prod_qty,
        'total' => $prod_price * $prod_qty
    );
    
    // Add to cart session
    $_SESSION['cart'][] = $item;
    
    // Return success response
    echo json_encode(['status' => 'success', 'message' => 'Product added to cart']);
    exit;
}
?>