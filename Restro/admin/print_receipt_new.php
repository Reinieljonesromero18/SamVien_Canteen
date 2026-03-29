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
    <link rel="apple-touch-icon" sizes="180x180" href="assets/img/icons/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/img/icons/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/img/icons/favicon-16x16.png">
    <link rel="manifest" href="assets/img/icons/site.webmanifest">
    <link rel="mask-icon" href="assets/img/icons/safari-pinned-tab.svg" color="#5bbad5">
    <meta name="msapplication-TileColor" content="#da532c">
    <meta name="theme-color" content="#ffffff">
    <link href="assets/css/bootstrap.css" rel="stylesheet">
    <script src="assets/js/jquery.js"></script>
    <script src="assets/js/bootstrap.js"></script>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: "Courier New", monospace;
            font-size: 12px;
            line-height: 1.2;
        }
        .container {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
        }
        .receipt-container {
            width: 140mm;
            height: 216mm;
            padding: 10mm;
            background: white;
            box-sizing: border-box;
            page-break-after: always;
        }
        .receipt-header {
            text-align: center;
            margin-bottom: 10px;
            white-space: pre-line;
            font-size: 12px;
        }
        .receipt-header .store-name {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .receipt-divider {
            white-space: nowrap;
            overflow: hidden;
            margin: 5px 0;
        }
        .receipt-content {
            white-space: pre-line;
        }
        .receipt-items {
            margin: 10px 0;
            white-space: pre;
        }
        .receipt-footer {
            text-align: center;
            margin-top: 10px;
            white-space: pre-line;
        }
        .print-btn {
            margin-top: 20px;
        }
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        @media print {
            body {
                margin: 0;
                padding: 0;
            }
            .container {
                padding: 0;
            }
            .receipt-container {
                width: 140mm;
                height: 216mm;
                padding: 5mm;
            }
            .print-btn {
                display: none;
            }
            @page {
                size: 140mm 216mm;
                margin: 0;
            }
        }
    </style>
</head>
<?php
$order_code = $_GET['order_code'];
$ret = "SELECT * FROM  rpos_orders WHERE order_code = ?";
$stmt = $mysqli->prepare($ret);
$stmt->bind_param('s', $order_code);
$stmt->execute();
$res = $stmt->get_result();
while ($order = $res->fetch_object()) {
    $total = ($order->prod_price * $order->prod_qty);
?>
<body>
    <div class="container">
        <div id="Receipt" class="receipt-container">
            <div class="receipt-header">
<div class="store-name">SamVien Canteen</div>

                   68 Brgy Siena
        Don Jose Santo Domingo Avenue
                    Quezon City
              (+63) 9686589405</div>
            
            <div class="receipt-divider">---------------------------------------------</div>
            
            <div class="receipt-content">
Order ID: <?php echo $order->order_code; ?>
<?php echo date('m/d/Y | H:i:s', strtotime($order->created_at)); ?>
Cashier: <?php echo $_SESSION['admin_name']; ?></div>

            <div class="receipt-divider">---------------------------------------------</div>
            
            <div class="receipt-content">QTY | Product Name              Price    Amount</div>
            
            <div class="receipt-divider">---------------------------------------------</div>
            
            <div class="receipt-items">
<?php
    $qty = str_pad($order->prod_qty, 4, ' ', STR_PAD_LEFT);
    $name = str_pad($order->prod_name, 20, ' ', STR_PAD_RIGHT);
    $price = str_pad($order->prod_price, 8, ' ', STR_PAD_LEFT);
    $amount = str_pad('₱' . number_format($total, 0), 8, ' ', STR_PAD_LEFT);
    echo "$qty  $name$price$amount\n";
?>
            </div>

            <div class="receipt-divider">---------------------------------------------</div>

<?php
    $subtotal = $total;
    $vat = $subtotal * 0.05; // 5% VAT
    $total_with_vat = $subtotal + $vat;
    $received = $total_with_vat + 101; // Example received amount
    $change = $received - $total_with_vat;
?>
            <div class="receipt-content">
Net Subtotal:                            ₱<?php echo number_format($subtotal, 0); ?></div>

            <div class="receipt-divider">---------------------------------------------</div>

            <div class="receipt-content">
VAT tax:                                         5%</div>

            <div class="receipt-divider">---------------------------------------------</div>

            <div class="receipt-content">
Total to Pay:                           ₱<?php echo number_format($total_with_vat, 0); ?></div>

            <div class="receipt-divider">---------------------------------------------</div>

            <div class="receipt-content">
Received:                              ₱<?php echo number_format($received, 0); ?>
Changed:                               ₱<?php echo number_format($change, 0); ?></div>

            <div class="receipt-divider">---------------------------------------------</div>

            <div class="receipt-content">
Customer Name: <?php echo $order->customer_name; ?>
Receipt #: <?php echo $order->order_code; ?></div>

            <div class="receipt-footer">
    Visit the SamVien Canteen take home
           a Taste of filipino dishes!</div>
        </div>
        
        <button id="print" onclick="printContent('Receipt');" class="btn btn-success btn-sm print-btn">
            Print Receipt <span class="fas fa-print"></span>
        </button>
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