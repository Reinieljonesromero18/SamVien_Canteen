<?php
session_start();
include('config/config.php');
include('config/checklogin.php');

check_login();

// User cancelled the payment
$_SESSION['error'] = 'Payment was cancelled. Please try again.';
header('Location: dashboard.php');
exit;
?>
