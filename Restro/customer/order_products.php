<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/code-generator.php');

check_login();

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
                                    <h3 class="mb-0">Products</h3>
                                </div>
                                <div class="col text-right">
                                    <a href="order_menu.php" class="btn btn-sm btn-primary">Back to Menu</a>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php
                                if(isset($_GET['category_id'])) {
                                    $category_id = $_GET['category_id'];
                                    
                                    if($category_id === 'uncategorized') {
                                        $ret = "SELECT * FROM rpos_products WHERE category_id IS NULL ORDER BY prod_name ASC";
                                        $stmt = $mysqli->prepare($ret);
                                    } else {
                                        $ret = "SELECT * FROM rpos_products WHERE category_id = ? ORDER BY prod_name ASC";
                                        $stmt = $mysqli->prepare($ret);
                                        $stmt->bind_param('s', $category_id);
                                    }
                                    
                                    $stmt->execute();
                                    $res = $stmt->get_result();
                                    
                                    if(mysqli_num_rows($res) > 0) {
                                        while($product = $res->fetch_object()) {
                                ?>
                                            <div class="col-lg-4 col-md-6 mb-4">
                                                <div class="card product-card">
                                                    <img src="../admin/assets/img/products/<?php echo $product->prod_img; ?>" class="card-img-top product-image" alt="<?php echo $product->prod_name; ?>">
                                                    <div class="card-body">
                                                        <h5 class="card-title"><?php echo $product->prod_name; ?></h5>
                                                        <p class="card-text"><?php echo substr($product->prod_desc, 0, 100) . '...'; ?></p>
                                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                                            <span class="price-tag">₱<?php echo $product->prod_price; ?></span>
                                                            <a href="make_oder.php?prod_id=<?php echo $product->prod_id; ?>&prod_name=<?php echo $product->prod_name; ?>&prod_price=<?php echo $product->prod_price; ?>" 
                                                               class="btn btn-sm btn-primary btn-order-now">
                                                                <i class="fas fa-shopping-cart"></i> Order Now
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                <?php
                                        }
                                    } else {
                                ?>
                                        <div class="col-12">
                                            <div class="alert alert-info">
                                                <strong>No products found in this category.</strong>
                                            </div>
                                        </div>
                                <?php
                                    }
                                } else {
                                    // Show all products if no category specified
                                    $ret = "SELECT * FROM rpos_products ORDER BY prod_name ASC";
                                    $stmt = $mysqli->prepare($ret);
                                    $stmt->execute();
                                    $res = $stmt->get_result();
                                    
                                    if(mysqli_num_rows($res) > 0) {
                                        while($product = $res->fetch_object()) {
                                ?>
                                            <div class="col-lg-4 col-md-6 mb-4">
                                                <div class="card product-card">
                                                    <img src="../admin/assets/img/products/<?php echo $product->prod_img; ?>" class="card-img-top product-image" alt="<?php echo $product->prod_name; ?>">
                                                    <div class="card-body">
                                                        <h5 class="card-title"><?php echo $product->prod_name; ?></h5>
                                                        <p class="card-text"><?php echo substr($product->prod_desc, 0, 100) . '...'; ?></p>
                                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                                            <span class="price-tag">₱<?php echo $product->prod_price; ?></span>
                                                            <a href="make_oder.php?prod_id=<?php echo $product->prod_id; ?>&prod_name=<?php echo $product->prod_name; ?>&prod_price=<?php echo $product->prod_price; ?>" 
                                                               class="btn btn-sm btn-primary btn-order-now">
                                                                <i class="fas fa-shopping-cart"></i> Order Now
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                <?php
                                        }
                                    } else {
                                ?>
                                        <div class="col-12">
                                            <div class="alert alert-info">
                                                <strong>No products available.</strong>
                                            </div>
                                        </div>
                                <?php
                                    }
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Footer -->
            <?php require_once('partials/_footer.php'); ?>
        </div>
    </div>
    <!-- Argon Scripts -->
    <?php
    require_once('partials/_scripts.php');
    ?>
    <style>
        .product-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            margin-bottom: 20px;
            border: none;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            height: 100%;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .product-image {
            height: 250px;
            width: 100%;
            object-fit: cover;
            border-radius: 8px 8px 0 0;
        }
        .price-tag {
            background: #2dce89;
            color: white;
            padding: 6px 16px;
            border-radius: 25px;
            font-weight: bold;
            display: inline-block;
            box-shadow: 0 4px 6px rgba(50,50,93,.11), 0 1px 3px rgba(0,0,0,.08);
        }
        .btn-order-now {
            padding: 8px 16px;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.025em;
            transition: all 0.15s ease;
        }
        .btn-order-now:hover {
            transform: translateY(-1px);
            box-shadow: 0 7px 14px rgba(50,50,93,.1), 0 3px 6px rgba(0,0,0,.08);
        }
    </style>
</body>
</html>
