<?php
session_start();

if (isset($_POST['index'])) {
    $index = $_POST['index'];
    
    if (isset($_SESSION['cart'][$index])) {
        // Remove the item from cart
        unset($_SESSION['cart'][$index]);
        // Reindex the array
        $_SESSION['cart'] = array_values($_SESSION['cart']);
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Item not found']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}
?>