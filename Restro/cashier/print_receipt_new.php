<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
check_login();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Start your development with a Dashboard for Bootstrap 4.">
    <meta name="author" content="MartDevelopers Inc">
    <title>SamVien Canteen</title>
    <!-- Favicon -->
    <link rel="apple-touch-icon" sizes="180x180" href="../admin/assets/img/icons/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="../admin/assets/img/icons/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../admin/assets/img/icons/favicon-16x16.png">
    <link rel="manifest" href="../admin/assets/img/icons/site.webmanifest">
    <link rel="mask-icon" href="../admin/assets/img/icons/safari-pinned-tab.svg" color="#5bbad5">
    <meta name="msapplication-TileColor" content="#da532c">
    <meta name="theme-color" content="#ffffff">
    <link href="assets/css/bootstrap.css" rel="stylesheet" id="bootstrap-css">
    <script src="assets/js/bootstrap.js"></script>
    <script src="assets/js/jquery.js"></script>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Courier New', monospace;
        }
        #Receipt {
            width: 140mm;
            min-height: 216mm;
            margin: 0 auto;
            padding: 10mm;
            border: 1px solid #000;
            border-radius: 0;
            background: white;
            box-shadow: 0 0 0.5mm rgba(0,0,0,0.5);
        }
        .divider {
            border-top: 1px dashed #000;
            margin: 10px 0;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .table {
            width: 100%;
            margin-bottom: 1rem;
        }
        .table th, .table td {
            padding: 0.5rem;
            border-top: 1px dashed #000;
        }
        @media print {
            body {
                margin: 0;
                padding: 0;
            }
            #Receipt {
                width: 140mm;
                border: none;
                box-shadow: none;
                padding: 0;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<?php
$order_code = $_GET['order_code'];
$ret = "SELECT * FROM  rpos_orders WHERE order_code = '$order_code'";
$stmt = $mysqli->prepare($ret);
$stmt->execute();
$res = $stmt->get_result();
while ($order = $res->fetch_object()) {
    $total = ($order->prod_price * $order->prod_qty);
?>
    <body>
        <div class="container">
            <div id="Receipt">
                <div class="text-center">
                    <h2>SAMVIEN CANTEEN</h2>
                    <p>68<br>
                    Brgy Siena, Don Jose Santo Domingo Avenue<br>
                    Quezon City<br>
                    (+63) 9686589405</p>
                </div>
                
                <div class="divider"></div>
                
                <div style="margin: 10px 0;">
                    <strong>Receipt #:</strong> <?php echo $order->order_code; ?><br>
                    <strong>Date:</strong> <?php echo date('d/M/Y g:i', strtotime($order->created_at)); ?><br>
                    <?php 
                    // Get cashier details
                    $cashier_id = $_SESSION['cashier_id'];
                    $ret = "SELECT * FROM rpos_staff WHERE staff_id = ?";
                    $stmt = $mysqli->prepare($ret);
                    $stmt->bind_param('s', $cashier_id);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $cashier = $res->fetch_object();
                    ?>
                    <strong>Cashier:</strong> <?php echo isset($cashier->staff_name) ? $cashier->staff_name : 'N/A'; ?>
                </div>

                <div class="divider"></div>

                <table class="table">
                    <tr>
                        <th style="text-align: left">Item</th>
                        <th style="text-align: center">Qty</th>
                        <th style="text-align: right">Price</th>
                        <th style="text-align: right">Total</th>
                    </tr>
                    <tr>
                        <td style="text-align: left"><?php echo $order->prod_name; ?></td>
                        <td style="text-align: center"><?php echo $order->prod_qty; ?></td>
                        <td style="text-align: right">₱<?php echo number_format($order->prod_price, 2); ?></td>
                        <td style="text-align: right">₱<?php echo number_format($total, 2); ?></td>
                    </tr>
                </table>

                <div class="divider"></div>

                <div style="margin: 10px 0;">
                    <div class="text-right">
                        <p>
                            <strong>Subtotal:</strong> ₱<?php echo number_format($total, 2); ?><br>
                            <strong>VAT (14%):</strong> ₱<?php echo number_format($total * 0.14, 2); ?><br>
                            <strong>Total:</strong> ₱<?php echo number_format($total * 1.14, 2); ?>
                        </p>
                    </div>
                </div>

                <div class="divider"></div>

                <div class="text-center" style="margin: 10px 0;">
                    <p>Thank you for dining with us!</p>
                    <p>Please come again</p>
                </div>
            </div>
            
            <div class="text-center no-print" style="margin-top: 20px;">
                <button id="print" onclick="printContent('Receipt');" class="btn btn-success btn-lg">
                    Print Receipt
                </button>
            </div>
        </div>
    </body>
</html>
<script>
    function printContent(el) {
        var restorepage = $('body').html();
        var printcontent = $('#' + el).clone();
        $('body').empty().html(printcontent);
        window.print();
        $('body').html(restorepage);
    }
</script>
<?php } ?>