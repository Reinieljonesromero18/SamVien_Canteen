<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
check_login();
//Cancel Order
if (isset($_GET['cancel'])) {
    $order_code = $_GET['cancel'];
    $adn = "DELETE FROM rpos_orders WHERE order_code = ?";
    $stmt = $mysqli->prepare($adn);
    $stmt->bind_param('s', $order_code);
    $stmt->execute();
    $stmt->close();
    if ($stmt) {
        $success = "Order Cancelled" && header("refresh:1; url=payments.php");
    } else {
        $err = "Try Again Later";
    }
}
require_once('partials/_head.php');
?>

<body>
    <!-- Sidenav -->
    <?php
    require_once('partials/_sidebar.php');
    ?>
    <!-- Main content -->
    <div class="main-content">
        <!-- Top navbar -->
        <?php
        require_once('partials/_topnav.php');
        ?>
        <!-- Header -->
        <div style="background-image: url(../admin/assets/img/theme/restro00.jpg); background-size: cover;" class="header  pb-8 pt-5 pt-md-8">
        <span class="mask bg-gradient-dark opacity-8"></span>
            <div class="container-fluid">
                <div class="header-body">
                </div>
            </div>
        </div>
        <!-- Page content -->
        <div class="container-fluid mt--8">
            <!-- Table -->
            <div class="row">
                <div class="col">
                    <div class="card shadow">
                        <div class="card-header border-0">
                            <div class="row align-items-center">
                                <div class="col">
                                    <h3 class="mb-0">Payment Management</h3>
                                </div>
                                <div class="col text-right">
                                    <a href="order_menu.php" class="btn btn-sm btn-success">
                                        <i class="fas fa-plus"></i> 
                                        <i class="fas fa-utensils"></i>
                                        Make A New Order
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-items-center table-flush">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="text-success" scope="col"><b>Code</b></th>
                                        <th scope="col"><b>Customer</b></th>
                                        <th class="text-success" scope="col"><b>Product</b></th>
                                        <th scope="col"><b>Total Price</b></th>
                                        <th class="text-success" scope="col"><b>Date</b></th>
                                        <th scope="col"><b>Action</b></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $customer_id = $_SESSION['customer_id'];
                                    $ret = "SELECT 
                                            order_code,
                                            customer_name,
                                            GROUP_CONCAT(prod_name SEPARATOR ', ') as products,
                                            SUM(prod_price * prod_qty) as total_price,
                                            MIN(created_at) as order_date,
                                            MIN(order_id) as first_order_id
                                        FROM rpos_orders 
                                        WHERE order_status = '' AND customer_id = ? 
                                        GROUP BY order_code, customer_name 
                                        ORDER BY order_date DESC";
                                    $stmt = $mysqli->prepare($ret);
                                    $stmt->bind_param('s', $customer_id);
                                    $stmt->execute();
                                    $res = $stmt->get_result();
                                    while ($order = $res->fetch_object()) {
                                        $total = $order->total_price;
                                    ?>
                                        <tr>
                                            <th class="text-success" scope="row"><?php echo $order->order_code; ?></th>
                                            <td><?php echo $order->customer_name; ?></td>
                                            <td><?php echo $order->products; ?></td>
                                            <td>₱<?php echo number_format($total, 2); ?></td>
                                            <td><?php echo date('d/M/Y g:i', strtotime($order->order_date)); ?></td>
                                            <td>
                                                <a href="pay_order.php?order_code=<?php echo $order->order_code;?>&customer_id=<?php echo $customer_id;?>&order_status=Paid">
                                                    <button class="btn btn-sm btn-warning">
                                                        <i class="fas fa-handshake"></i>
                                                        Pay Order
                                                    </button>
                                                </a>

                                                <a href="javascript:void(0);" onclick="cancelOrder('<?php echo $order->order_code; ?>')">
                                                    <button class="btn btn-sm btn-danger">
                                                        <i class="fas fa-times-circle"></i>
                                                        Cancel
                                                    </button>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Footer -->
            <?php
            require_once('partials/_footer.php');
            ?>
        </div>
    </div>
    <!-- Argon Scripts -->
    <?php
    require_once('partials/_scripts.php');
    ?>
    <script>
        function cancelOrder(orderCode) {
            if (confirm("Are you sure you want to cancel this entire order?")) {
                window.location.href = `payments.php?cancel=${orderCode}`;
            }
        }
    </script>
</body>

</html>