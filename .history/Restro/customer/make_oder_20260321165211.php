<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/code-generator.php');

check_login();

// Redirect to order menu if no product is selected and not coming from new menu
if(!isset($_GET['prod_id']) && !isset($_GET['from_menu'])) {
    header("Location: order_menu.php");
    exit;
}
if (isset($_POST['add_to_cart'])) {
    if (empty($_POST["prod_qty"])) {
        $err = "Please enter quantity";
    } else {
        $prod_id = $_GET['prod_id'];
        $prod_name = $_GET['prod_name'];
        $prod_price = trim(str_replace('₱', '', $_GET['prod_price']));
        $prod_qty = $_POST['prod_qty'];

        // Create cart item
        $item = array(
            'prod_id' => $prod_id,
            'prod_name' => $prod_name,
            'prod_price' => $prod_price,
            'prod_qty' => $prod_qty,
            'total' => $prod_price * $prod_qty
        );
        
        // Initialize cart if not exists
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = array();
        }
        
        // Add to cart session
        $_SESSION['cart'][] = $item;
        $success = "Product added to cart";
    }
}

if (isset($_POST['place_order'])) {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        $err = "Your cart is empty";
    } else {
        $order_code = $_POST['order_code'];
        $customer_id = $_SESSION['customer_id'];
        $customer_name = $_POST['customer_name'];
        
        // Begin transaction
        $mysqli->begin_transaction();
        try {
            foreach ($_SESSION['cart'] as $item) {
                // Generate a new unique order_id for each item
                $new_order_id = substr(str_shuffle('0123456789abcdefghijklmnopqrstuvwxyz'), 0, 10);
                
                $postQuery = "INSERT INTO rpos_orders (prod_qty, order_id, order_code, customer_id, customer_name, prod_id, prod_name, prod_price) VALUES(?,?,?,?,?,?,?,?)";
                $postStmt = $mysqli->prepare($postQuery);
                $postStmt->bind_param('ssssssss', 
                    $item['prod_qty'], 
                    $new_order_id,  // Use the new unique order_id
                    $order_code,    // Keep the same order_code for grouping
                    $customer_id,
                    $customer_name,
                    $item['prod_id'],
                    $item['prod_name'],
                    $item['prod_price']
                );
                $postStmt->execute();
            }
            
            // Commit transaction
            $mysqli->commit();
            // Clear cart
            unset($_SESSION['cart']);
            $success = "Order Submitted Successfully" && header("refresh:1; url=payments.php");
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $mysqli->rollback();
            $err = "Please Try Again Or Try Later: " . $e->getMessage();
        }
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
        <div style="background-image: url(../admin/assets/img/backgrounds/carinderia.jpg); background-size: cover;" class="header  pb-8 pt-5 pt-md-8">
        <span class="mask bg-gradient-dark opacity-8"></span>
            <div class="container-fluid">
                <div class="header-body">
                </div>
            </div>
        </div>
        <!-- Page content -->
        <div class="container-fluid mt--8">
            <?php 
            if(!isset($_GET['prod_id'])) { 
            ?>
            <!-- Categories and Products -->
            <div class="row">
                <div class="col">
                    <div class="card shadow">
                        <div class="card-header border-0">
                            <h3>Select Category</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php
                                //Get all categories plus "Uncategorized"
                                $ret = "SELECT * FROM rpos_product_categories ORDER BY category_name ASC";
                                $stmt = $mysqli->prepare($ret);
                                $stmt->execute();
                                $res = $stmt->get_result();
                                
                                // Add "Uncategorized" section first
                                ?>
                                <div class="col-md-4 mb-3">
                                    <div class="card">
                                        <div class="card-body">
                                            <h5 class="card-title">Uncategorized</h5>
                                            <p class="card-text">Products that haven't been categorized yet</p>
                                            <button type="button" class="btn btn-primary" data-toggle="collapse" data-target="#categoryUncategorized">
                                                View Products
                                            </button>
                                        </div>
                                    </div>
                                    <div id="categoryUncategorized" class="collapse mt-3">
                                        <?php
                                        //Get uncategorized products
                                        $ret = "SELECT * FROM rpos_products WHERE category_id IS NULL ORDER BY prod_name ASC";
                                        $stmt = $mysqli->prepare($ret);
                                        $stmt->execute();
                                        $res2 = $stmt->get_result();
                                        while ($prod = $res2->fetch_object()) {
                                        ?>
                                            <div class="card mb-2">
                                                <div class="card-body">
                                                    <div class="row">
                                                        <div class="col-md-4">
                                                            <?php if ($prod->prod_img) { ?>
                                                                <img src="../admin/assets/img/products/<?php echo $prod->prod_img; ?>" alt="<?php echo $prod->prod_name; ?>" class="img-fluid">
                                                            <?php } else { ?>
                                                                <img src="../admin/assets/img/products/default.jpg" alt="default" class="img-fluid">
                                                            <?php } ?>
                                                        </div>
                                                        <div class="col-md-8">
                                                            <h5 class="card-title"><?php echo $prod->prod_name; ?></h5>
                                                            <p class="card-text">Price: ₱<?php echo $prod->prod_price; ?></p>
                                                            <p class="card-text"><?php echo substr($prod->prod_desc, 0, 100); ?>...</p>
                                                            <a href="make_oder.php?prod_id=<?php echo $prod->prod_id; ?>&prod_name=<?php echo $prod->prod_name; ?>&prod_price=<?php echo $prod->prod_price; ?>" class="btn btn-success">
                                                                Order Now
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php
                                        }
                                        ?>
                                    </div>
                                </div>
                                <?php
                                // Show categorized products
                                while ($cat = $res->fetch_object()) {
                                ?>
                                    <div class="col-md-4 mb-3">
                                        <div class="card">
                                            <div class="card-body">
                                                <h5 class="card-title"><?php echo $cat->category_name; ?></h5>
                                                <p class="card-text"><?php echo substr($cat->category_desc, 0, 100); ?>...</p>
                                                <button type="button" class="btn btn-primary" data-toggle="collapse" data-target="#category<?php echo $cat->category_id; ?>">
                                                    View Products
                                                </button>
                                            </div>
                                        </div>
                                        <div id="category<?php echo $cat->category_id; ?>" class="collapse mt-3">
                                            <?php
                                            //Get products in this category
                                            $category_id = $cat->category_id;
                                            $ret = "SELECT * FROM rpos_products WHERE category_id = ? ORDER BY prod_name ASC";
                                            $stmt = $mysqli->prepare($ret);
                                            $stmt->bind_param('s', $category_id);
                                            $stmt->execute();
                                            $res2 = $stmt->get_result();
                                            while ($prod = $res->fetch_object()) {
                                            ?>
                                                <div class="card mb-2">
                                                    <div class="card-body">
                                                        <div class="row">
                                                            <div class="col-md-4">
                                                                <?php if ($prod->prod_img) { ?>
                                                                    <img src="../admin/assets/img/products/<?php echo $prod->prod_img; ?>" alt="<?php echo $prod->prod_name; ?>" class="img-fluid">
                                                                <?php } else { ?>
                                                                    <img src="../admin/assets/img/products/default.jpg" alt="default" class="img-fluid">
                                                                <?php } ?>
                                                            </div>
                                                            <div class="col-md-8">
                                                                <h5 class="card-title"><?php echo $prod->prod_name; ?></h5>
                                                                <p class="card-text">Price: ₱<?php echo $prod->prod_price; ?></p>
                                                                <p class="card-text"><?php echo substr($prod->prod_desc, 0, 100); ?>...</p>
                                                                <a href="make_oder.php?prod_id=<?php echo $prod->prod_id; ?>&prod_name=<?php echo $prod->prod_name; ?>&prod_price=<?php echo $prod->prod_price; ?>" class="btn btn-success">
                                                                    Order Now
                                                                </a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php
                                            }
                                            ?>
                                        </div>
                                    </div>
                                <?php
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php } else { ?>
            <!-- Order Form -->
            <div class="row">
                <div class="col-xl-8 mx-auto">
                    <div class="card shadow">
                        <div class="card-header bg-white border-0">
                            <div class="row align-items-center">
                                <div class="col-8">
                                    <h3 class="mb-0">Confirm Your Order</h3>
                                </div>
                                <div class="col-4 text-right">
                                    <a href="order_products.php" class="btn btn-sm btn-primary">
                                        <i class="fas fa-arrow-left"></i> Back to Menu
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php
                            if(isset($err)) {
                                echo '<div class="alert alert-danger">'.$err.'</div>';
                            }
                            if(isset($success)) {
                                echo '<div class="alert alert-success">'.$success.'</div>';
                            }
                            ?>
                            
                            <form method="POST">
                                <!-- Customer Info -->
                                <div class="pl-lg-4">
                                    <h6 class="heading-small text-muted mb-4">Customer Information</h6>
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label class="form-control-label">Customer Name</label>
                                                <?php
                                                $customer_id = $_SESSION['customer_id'];
                                                $ret = "SELECT * FROM rpos_customers WHERE customer_id = ?";
                                                $stmt = $mysqli->prepare($ret);
                                                $stmt->bind_param('s', $customer_id);
                                                $stmt->execute();
                                                $res = $stmt->get_result();
                                                $cust = $res->fetch_object();
                                                ?>
                                                <input type="text" class="form-control form-control-alternative" readonly 
                                                       name="customer_name" value="<?php echo $cust->customer_name; ?>">
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="form-group">
                                                <label class="form-control-label">Order Code</label>
                                                <input type="text" class="form-control form-control-alternative" readonly 
                                                       name="order_code" value="<?php echo $alpha; ?>-<?php echo $beta; ?>">
                                                <input type="hidden" name="order_id" value="<?php echo $orderid; ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <hr class="my-4" />
                                <!-- Product Info -->
                                <div class="pl-lg-4">
                                    <h6 class="heading-small text-muted mb-4">Product Information</h6>
                                    <?php
                                    $prod_id = $_GET['prod_id'];
                                    $ret = "SELECT * FROM rpos_products WHERE prod_id = ?";
                                    $stmt = $mysqli->prepare($ret);
                                    $stmt->bind_param('s', $prod_id);
                                    $stmt->execute();
                                    $res = $stmt->get_result();
                                    while ($prod = $res->fetch_object()) {
                                    ?>
                                    <div class="row">
                                        <div class="col-lg-4">
                                            <div class="form-group">
                                                <label class="form-control-label">Product Image</label>
                                                <div class="card">
                                                    <?php if($prod->prod_img) { ?>
                                                        <img src="../admin/assets/img/products/<?php echo $prod->prod_img; ?>" 
                                                             alt="<?php echo $prod->prod_name; ?>" 
                                                             class="card-img-top" style="height: 200px; object-fit: cover;">
                                                    <?php } else { ?>
                                                        <img src="../admin/assets/img/products/default.jpg" 
                                                             alt="default" 
                                                             class="card-img-top" style="height: 200px; object-fit: cover;">
                                                    <?php } ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-lg-8">
                                            <div class="row">
                                                <div class="col-lg-12">
                                                    <div class="form-group">
                                                        <label class="form-control-label">Product Name</label>
                                                        <input type="text" class="form-control form-control-alternative" readonly 
                                                               value="<?php echo $prod->prod_name; ?>">
                                                    </div>
                                                </div>
                                                <div class="col-lg-6">
                                                    <div class="form-group">
                                                        <label class="form-control-label">Unit Price (₱)</label>
                                                        <div class="input-group">
                                                            <div class="input-group-prepend">
                                                                <span class="input-group-text">₱</span>
                                                            </div>
                                                            <input type="text" class="form-control form-control-alternative" readonly 
                                                                   name="prod_price" value="<?php echo number_format($prod->prod_price, 2); ?>">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-6">
                                                    <div class="form-group">
                                                        <label class="form-control-label">Quantity</label>
                                                        <input type="number" class="form-control form-control-alternative" required 
                                                               name="prod_qty" min="1" value="1">
                                                    </div>
                                                </div>
                                                <div class="col-lg-12">
                                                    <div class="form-group">
                                                        <label class="form-control-label">Description</label>
                                                        <textarea class="form-control form-control-alternative" rows="3" readonly><?php echo $prod->prod_desc; ?></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php } ?>
                                </div>
                                <hr class="my-4" />
                                <!-- Actions -->
                                <div class="pl-lg-4">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <button type="submit" name="add_to_cart" class="btn btn-info btn-lg btn-block">
                                                <i class="fas fa-cart-plus mr-2"></i>Add to Cart
                                            </button>
                                        </div>
                                        <div class="col-md-4">
                                            <button type="button" data-toggle="modal" data-target="#orderSummaryModal" class="btn btn-success btn-lg btn-block">
                                                <i class="fas fa-shopping-cart mr-2"></i>Review Order
                                            </button>
                                        </div>
                                        <div class="col-md-4">
                                            <a href="order_products.php" class="btn btn-danger btn-lg btn-block">
                                                <i class="fas fa-times mr-2"></i>Cancel
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </form>

                            <!-- Order Summary Modal -->
                            <div class="modal fade" id="orderSummaryModal" tabindex="-1" role="dialog" aria-labelledby="orderSummaryModalLabel" aria-hidden="true">
                                <div class="modal-dialog modal-lg" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="orderSummaryModalLabel">Order Summary</h5>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="table-responsive">
                                                <table class="table">
                                                    <thead>
                                                        <tr>
                                                            <th>Product</th>
                                                            <th class="text-center">Quantity</th>
                                                            <th class="text-right">Unit Price</th>
                                                            <th class="text-right">Total</th>
                                                            <th></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php
                                                        $cart_total = 0;
                                                        if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
                                                            foreach ($_SESSION['cart'] as $index => $item) {
                                                                $cart_total += $item['total'];
                                                        ?>
                                                            <tr>
                                                                <td><?php echo $item['prod_name']; ?></td>
                                                                <td class="text-center"><?php echo $item['prod_qty']; ?></td>
                                                                <td class="text-right">₱<?php echo number_format($item['prod_price'], 2); ?></td>
                                                                <td class="text-right">₱<?php echo number_format($item['total'], 2); ?></td>
                                                                <td class="text-right">
                                                                    <button type="button" class="btn btn-sm btn-danger remove-item" data-index="<?php echo $index; ?>">
                                                                        <i class="fas fa-trash"></i>
                                                                    </button>
                                                                </td>
                                                            </tr>
                                                        <?php
                                                            }
                                                        } else {
                                                        ?>
                                                            <tr>
                                                                <td colspan="5" class="text-center">Your cart is empty</td>
                                                            </tr>
                                                        <?php
                                                        }
                                                        ?>
                                                    </tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <td colspan="3" class="text-right"><strong>Subtotal:</strong></td>
                                                            <td class="text-right">₱<?php echo number_format($cart_total, 2); ?></td>
                                                            <td></td>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="3" class="text-right"><strong>VAT (5%):</strong></td>
                                                            <td class="text-right">₱<?php echo number_format($cart_total * 0.05, 2); ?></td>
                                                            <td></td>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="3" class="text-right"><strong>Total:</strong></td>
                                                            <td class="text-right"><strong>₱<?php echo number_format($cart_total * 1.05, 2); ?></strong></td>
                                                            <td></td>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Continue Shopping</button>
                                            <?php if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) { ?>
                                                <form method="POST">
                                                    <input type="hidden" name="order_id" value="<?php echo $orderid; ?>">
                                                    <input type="hidden" name="order_code" value="<?php echo $alpha; ?>-<?php echo $beta; ?>">
                                                    <input type="hidden" name="customer_name" value="<?php echo $cust->customer_name; ?>">
                                                    <button type="submit" name="place_order" class="btn btn-success">
                                                        <i class="fas fa-check mr-2"></i>Place Order
                                                    </button>
                                                </form>
                                            <?php } ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Add JavaScript for removing items from cart -->
            <script>
                $(document).ready(function() {
                    $('.remove-item').click(function() {
                        var index = $(this).data('index');
                        $.post('remove_from_cart.php', {index: index}, function(response) {
                            if (response.status === 'success') {
                                location.reload();
                            }
                        }, 'json');
                    });
                });
            </script>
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
</body>
</html>
<?php } ?>