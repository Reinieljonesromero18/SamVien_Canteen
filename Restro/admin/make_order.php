<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/code-generator.php');

check_login();

// Redirect to category selection if no product is selected
if(!isset($_GET['prod_id'])) {
    header("Location: order_categories.php");
    exit;
}

if (isset($_POST['make'])) {
    //Prevent Posting Blank Values
    if (empty($_POST["order_code"]) || empty($_POST["prod_qty"])) {
        $err = "Please fill in all required fields";
    } else {
        $order_id = $_POST['order_id'];
        $order_code = $_POST['order_code'];
        $customer_id = $_POST['customer_id'];
        $customer_name = $_POST['customer_name'];
        $prod_id = $_GET['prod_id'];
        $prod_name = $_GET['prod_name'];
        $prod_price = $_GET['prod_price'];
        
        // Remove currency symbol and trim spaces
        $prod_price = trim(str_replace('₱', '', $prod_price));
        
        $prod_qty = $_POST['prod_qty'];

        try {
            //Insert Captured information to a database table
            $postQuery = "INSERT INTO rpos_orders (prod_qty, order_id, order_code, customer_id, customer_name, prod_id, prod_name, prod_price) VALUES(?,?,?,?,?,?,?,?)";
            $postStmt = $mysqli->prepare($postQuery);
            if (!$postStmt) {
                throw new Exception("Error preparing statement: " . $mysqli->error);
            }
            
            //bind parameters
            $rc = $postStmt->bind_param('ssssssss', $prod_qty, $order_id, $order_code, $customer_id, $customer_name, $prod_id, $prod_name, $prod_price);
            if (!$rc) {
                throw new Exception("Error binding parameters: " . $postStmt->error);
            }
            
            if (!$postStmt->execute()) {
                throw new Exception("Error executing statement: " . $postStmt->error);
            }
            
            $success = "Order Submitted";
            header("refresh:1; url=payments.php");
            
        } catch (Exception $e) {
            $err = "Error: " . $e->getMessage();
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
        <div style="background-image: url(assets/img/theme/restro00.jpg); background-size: cover;" class="header pb-8 pt-5 pt-md-8">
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
                            <h3>Please Fill All Fields</h3>
                        </div>
                        <div class="card-body">
                            <!-- Customer Selection Form -->
                            <form method="POST" enctype="multipart/form-data" id="orderForm">
                                <div class="form-row mb-4">
                                    <div class="col-md-4">
                                        <label class="form-control-label">Customer Name</label>
                                        <select class="form-control" name="customer_name" id="custName" onChange="getCustomer(this.value)" required>
                                            <option value="">Select Customer Name</option>
                                            <?php
                                            //Load All Customers
                                            $ret = "SELECT * FROM rpos_customers";
                                            $stmt = $mysqli->prepare($ret);
                                            $stmt->execute();
                                            $res = $stmt->get_result();
                                            while ($cust = $res->fetch_object()) {
                                                ?>
                                                <option value="<?php echo htmlspecialchars($cust->customer_name); ?>" data-id="<?php echo htmlspecialchars($cust->customer_id); ?>">
                                                    <?php echo htmlspecialchars($cust->customer_name); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                        <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($orderid); ?>" class="form-control">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-control-label">Customer ID</label>
                                        <input type="text" name="customer_id" readonly id="customerID" class="form-control">
                                    </div>
                                </div>
                                
                                <!-- Categories Section -->
                                <div id="categoriesSection" class="mb-5">
                                    <h4 class="section-heading">Select a Category</h4>
                                    <div class="row">
                                        <?php
                                        try {
                                            // Load All Categories
                                            $ret = "SELECT * FROM rpos_product_categories";
                                            $stmt = $mysqli->prepare($ret);
                                            if (!$stmt) {
                                                throw new Exception("Error preparing statement: " . $mysqli->error);
                                            }
                                            
                                            $stmt->execute();
                                            $res = $stmt->get_result();
                                            
                                            if ($res->num_rows > 0) {
                                                while ($category = $res->fetch_object()) {
                                                    $icon = 'fa-utensils'; // default icon
                                                    
                                                    // Set specific icons based on category name
                                                    $keywords = array(
                                                        'beverage' => 'fa-glass-martini-alt',
                                                        'drink' => 'fa-glass-martini-alt',
                                                        'soup' => 'fa-bowl-food',
                                                        'meat' => 'fa-drumstick-bite',
                                                        'dessert' => 'fa-ice-cream',
                                                        'snack' => 'fa-cookie',
                                                        'breakfast' => 'fa-egg',
                                                        'lunch' => 'fa-plate-wheat',
                                                        'dinner' => 'fa-plate-wheat'
                                                    );
                                                    
                                                    foreach ($keywords as $keyword => $iconClass) {
                                                        if (stripos($category->category_name, $keyword) !== false) {
                                                            $icon = $iconClass;
                                                            break;
                                                        }
                                                    }
                                                    ?>
                                                    <div class="col-md-4 mb-4">
                                                        <div class="category-card" onclick="loadProducts('<?php echo htmlspecialchars($category->category_id); ?>')">
                                                            <div class="card-body text-center">
                                                                <i class="fas <?php echo htmlspecialchars($icon); ?> category-icon"></i>
                                                                <h4 class="category-name"><?php echo htmlspecialchars($category->category_name); ?></h4>
                                                                <p class="category-desc"><?php echo htmlspecialchars(substr($category->category_desc, 0, 100)); ?></p>
                                                                <button type="button" class="btn btn-primary btn-block btn-category">
                                                                    <i class="fas fa-arrow-right"></i>
                                                                    Browse Products
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php 
                                                }
                                            } else {
                                                echo '<div class="col-12"><div class="alert alert-info">No categories found</div></div>';
                                            }
                                        } catch (Exception $e) {
                                            echo '<div class="col-12"><div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div></div>';
                                        }
                                        ?>
                                    </div>
                                </div>

                                <div id="productsSection" style="display: none;">
                                    <!-- Products will be loaded here via AJAX -->
                                </div>

                                <div id="orderDetails" class="form-row" style="display: none;">
                                    <div class="col-md-6">
                                        <label class="form-control-label">Order Code</label>
                                        <input type="text" name="order_code" value="<?php echo htmlspecialchars($alpha) . '-' . htmlspecialchars($beta); ?>" class="form-control" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-control-label">Product Quantity</label>
                                        <input type="number" name="prod_qty" class="form-control" value="1" min="1" required>
                                    </div>
                                    <div class="col-md-12 mt-4">
                                        <input type="submit" name="make" value="Place Order" class="btn btn-success">
                                        <a href="orders.php" class="btn btn-warning">Cancel Order</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Footer -->
            <?php require_once('partials/_footer.php'); ?>
        </div>
    </div>
    <!-- Argon Scripts -->
    <?php require_once('partials/_scripts.php'); ?>
    <script>
        function loadProducts(categoryId) {
            // AJAX call to load products for the selected category
            $.ajax({
                url: 'ajax/get_products.php',
                type: 'POST',
                data: { category_id: categoryId },
                success: function(response) {
                    $('#productsSection').html(response).show();
                    $('#orderDetails').show();
                },
                error: function() {
                    alert('Error loading products. Please try again.');
                }
            });
        }

        // Update customer ID when customer is selected
        document.getElementById('custName').addEventListener('change', function() {
            var selectedOption = this.options[this.selectedIndex];
            document.getElementById('customerID').value = selectedOption.getAttribute('data-id');
        });
    </script>
    <style>
        .category-card {
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fe 100%);
            height: 100%;
            position: relative;
            overflow: hidden;
        }
        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(94,114,228,0.1) 0%, rgba(130,214,22,0.1) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .category-card:hover::before {
            opacity: 1;
        }
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .category-icon {
            font-size: 3rem;
            margin-bottom: 1.5rem;
            color: #5e72e4;
        }
    </style>
</body>
</html>