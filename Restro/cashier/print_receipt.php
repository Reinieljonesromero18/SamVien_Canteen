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
            font-size: 12px;
            line-height: 1.2;
            background: #f4f4f4;
        }
        
        .container {
            max-width: 400px;
            margin: 20px auto;
        }
        
        #Receipt {
            width: 80mm;
            margin: 0 auto;
            padding: 5mm;
            background: white;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
            padding: 0;
            height: 0;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .table {
            width: 100%;
            margin: 0;
            border-collapse: collapse;
            table-layout: fixed;
        }
        
        .table th, .table td {
            padding: 2px 4px;
            vertical-align: top;
            overflow-wrap: break-word;
            word-wrap: break-word;
            hyphens: auto;
            font-size: 12px;
            line-height: 1.2;
        }
        
        .table th {
            font-weight: bold;
        }
        
        h2 {
            font-size: 14px;
            margin: 0 0 4px 0;
            font-weight: bold;
        }
        
        p {
            margin: 2px 0;
            font-size: 12px;
            line-height: 1.2;
        }
        
        .receipt-info table {
            border-collapse: collapse;
        }
        
        .receipt-info td {
            padding: 1px 0;
            line-height: 1.2;
        }
        
        .totals-section table {
            border-collapse: collapse;
        }
        
        .totals-section td {
            padding: 1px 0;
            line-height: 1.2;
        }
        
        .footer-text {
            margin-top: 6px;
        }
        
        .footer-text p {
            margin: 2px 0;
            line-height: 1.2;
        }
        
        .btn {
            margin: 20px 0;
            padding: 10px 30px;
            font-size: 14px;
        }
        
        @media print {
            @page {
                margin: 0;
                size: 80mm auto;
            }
            
            html, body {
                margin: 0;
                padding: 0;
                background: none;
                width: 80mm;
            }
            
            .container {
                width: 80mm;
                max-width: none;
                margin: 0;
                padding: 0;
            }
            
            #Receipt {
                width: 80mm;
                margin: 0;
                padding: 2mm;
                box-shadow: none;
                page-break-after: always;
            }
            
            .no-print {
                display: none !important;
            }
            
            * {
                -webkit-print-color-adjust: exact !important;
                color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            
            .table {
                width: 100%;
            }
            
            .table th, .table td {
                padding: 1px 2px;
            }
            
            .divider {
                margin: 4px 0;
            }
            
            p {
                margin: 2px 0;
            }
            
            .receipt-info td,
            .totals-section td {
                padding: 1px 0;
            }
            
            .footer-text {
                margin-top: 4px;
            }
            
            .footer-text p {
                margin: 2px 0;
            }
        }
    </style>
</head>
<?php
$order_code = $_GET['order_code'];
// First get the order details
$ret = "SELECT * FROM rpos_orders WHERE order_code = ? ORDER BY created_at DESC LIMIT 1";
$stmt = $mysqli->prepare($ret);
$stmt->bind_param('s', $order_code);
$stmt->execute();
$order_details = $stmt->get_result()->fetch_object();

// Then get all items in the order
$ret = "SELECT * FROM rpos_orders WHERE order_code = ?";
$stmt = $mysqli->prepare($ret);
$stmt->bind_param('s', $order_code);
$stmt->execute();
$res = $stmt->get_result();
$total_amount = 0;

// Get payment details including discount
$payment_ret = "SELECT * FROM rpos_payments WHERE order_code = ? LIMIT 1";
$payment_stmt = $mysqli->prepare($payment_ret);
$payment_stmt->bind_param('s', $order_code);
$payment_stmt->execute();
$payment_res = $payment_stmt->get_result();
$payment_details = $payment_res->fetch_object();
?>
    <body>
        <div class="container">
            <div id="Receipt">
                <div class="text-center">
                    <h2>SAMVIEN CANTEEN</h2>
                    <p style="margin: 4px 0;">68</p>
                    <p style="margin: 4px 0;">Brgy Siena, Don Jose Santo Domingo Avenue</p>
                    <p style="margin: 4px 0;">Quezon City</p>
                    <p style="margin: 4px 0;">(+63) 9686589405</p>
                </div>
                
                <div class="divider"></div>
                
                <div class="receipt-info">
                    <table style="width: 100%; margin: 4px 0;">
                        <tr>
                            <td style="padding: 2px 0;"><strong>Receipt #:</strong></td>
                            <td style="text-align: right; padding: 2px 0;"><?php echo $order_code; ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;"><strong>Date:</strong></td>
                            <td style="text-align: right; padding: 2px 0;"><?php echo date('d/M/Y H:i', strtotime($order_details->created_at)); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 0;"><strong>Cashier:</strong></td>
                            <td style="text-align: right; padding: 2px 0;"><?php echo isset($_SESSION['staff_name']) ? $_SESSION['staff_name'] : 'N/A'; ?></td>
                        </tr>
                    </table>
                </div>

                <div class="divider"></div>

                <table class="table" style="margin: 8px 0;">
                    <tr>
                        <th style="text-align: left; padding: 2px 4px; width: 45%;">Item</th>
                        <th style="text-align: center; padding: 2px 4px; width: 15%;">Qty</th>
                        <th style="text-align: right; padding: 2px 4px; width: 20%;">Price</th>
                        <th style="text-align: right; padding: 2px 4px; width: 20%;">Total</th>
                    </tr>
                    <?php
                    while ($order = $res->fetch_object()) {
                        $item_total = ($order->prod_price * $order->prod_qty);
                        $total_amount += $item_total;
                    ?>
                    <tr>
                        <td style="text-align: left; padding: 2px 4px;"><?php echo $order->prod_name; ?></td>
                        <td style="text-align: center; padding: 2px 4px;"><?php echo $order->prod_qty; ?></td>
                        <td style="text-align: right; padding: 2px 4px;">₱<?php echo number_format($order->prod_price, 2); ?></td>
                        <td style="text-align: right; padding: 2px 4px;">₱<?php echo number_format($item_total, 2); ?></td>
                    </tr>
                    <?php
                    }
                    ?>
                </table>

                <div class="divider"></div>

                <div class="totals-section">
                    <table style="width: 100%; margin: 4px 0;">
                        <tr>
                            <td style="text-align: left; padding: 2px 0;"><strong>Subtotal:</strong></td>
                            <td style="text-align: right; padding: 2px 0;">₱<?php echo number_format($total_amount, 2); ?></td>
                        </tr>
                        <?php if ($payment_details && property_exists($payment_details, 'discount_type') && $payment_details->discount_type && $payment_details->discount_type !== 'None'): ?>
                        <tr>
                            <td style="text-align: left; padding: 2px 0;"><strong style="color: #f5365c;">Discount (<?php echo $payment_details->discount_type; ?> - <?php echo (property_exists($payment_details, 'discount_percentage') ? $payment_details->discount_percentage : 0); ?>%):</strong></td>
                            <td style="text-align: right; padding: 2px 0; color: #f5365c;">-₱<?php echo number_format((property_exists($payment_details, 'discount_amount') ? $payment_details->discount_amount : 0), 2); ?></td>
                        </tr>
                        <tr>
                            <td style="text-align: left; padding: 2px 0;"><strong>Subtotal After Discount:</strong></td>
                            <td style="text-align: right; padding: 2px 0;">₱<?php echo number_format($total_amount - (property_exists($payment_details, 'discount_amount') ? $payment_details->discount_amount : 0), 2); ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td style="text-align: left; padding: 2px 0;"><strong>VAT (5%):</strong></td>
                            <td style="text-align: right; padding: 2px 0;">₱<?php echo number_format(($total_amount - ($payment_details && property_exists($payment_details, 'discount_amount') ? $payment_details->discount_amount : 0)) * 0.05, 2); ?></td>
                        </tr>
                        <tr>
                            <td style="text-align: left; padding: 2px 0;"><strong>Total:</strong></td>
                            <td style="text-align: right; padding: 2px 0;">₱<?php echo number_format(($total_amount - ($payment_details && property_exists($payment_details, 'discount_amount') ? $payment_details->discount_amount : 0)) * 1.05, 2); ?></td>
                        </tr>
                    </table>
                </div>

                <div class="divider"></div>

                <div class="text-center footer-text">
                    <p style="margin: 4px 0;">Thank you for dining with us!</p>
                    <p style="margin: 4px 0;">Please come again</p>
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
        // Create a new window for printing
        var printWindow = window.open('', '_blank');
        var printContent = document.getElementById(el).innerHTML;
        
        // Build the print window content
        var html = '<!DOCTYPE html>' +
            '<html>' +
            '<head>' +
            '<meta charset="utf-8">' +
            '<meta name="viewport" content="width=device-width, initial-scale=1">' +
            '<title>Print Receipt</title>' +
            '<style>' +
            document.querySelector('style').innerHTML +
            '</style>' +
            '</head>' +
            '<body>' +
            '<div id="Receipt">' +
            printContent +
            '</div>' +
            '</body>' +
            '</html>';
        
        // Write to the new window and print
        printWindow.document.write(html);
        printWindow.document.close();
        
        // Wait for resources to load before printing
        printWindow.onload = function() {
            printWindow.print();
            // Close the print window after printing (or if user cancels)
            printWindow.onfocus = function() { 
                printWindow.close();
            };
        };
    }
</script>