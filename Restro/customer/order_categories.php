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
        <div style="background-image: url(../admin/assets/img/theme/restro00.jpg); background-size: cover;" class="header pb-8 pt-5 pt-md-8">
            <span class="mask bg-gradient-dark opacity-8"></span>
            <div class="container-fluid">
                <div class="header-body">
                </div>
            </div>
        </div>
        <!-- Page content -->
        <div class="container-fluid mt--8">
            <!-- Categories -->
            <div class="row">
                <div class="col">
                    <div class="card shadow">
                        <div class="card-header border-0">
                            <h3>Select Category</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php
                                //Get all categories
                                try {
                                    $ret = "SELECT * FROM rpos_product_categories ORDER BY category_name ASC";
                                    $stmt = $mysqli->prepare($ret);
                                    $stmt->execute();
                                    $res = $stmt->get_result();
                                    $category_count = $res->num_rows;
                                    
                                    if($category_count > 0) {
                                        while($category = $res->fetch_object()) {
                                ?>
                                <div class="col-md-4 mb-3">
                                    <div class="category-card card">
                                        <div class="card-body text-center">
                                            <i class="fas fa-utensils category-icon"></i>
                                            <h5 class="card-title"><?php echo $category->category_name; ?></h5>
                                            <p class="card-text"><?php echo substr($category->category_desc, 0, 100); ?></p>
                                            <a href="order_products.php?category_id=<?php echo $category->category_id; ?>" class="btn btn-primary">View Products</a>
                                        </div>
                                    </div>
                                </div>
                                <?php 
                                        }
                                    } else {
                                        // If no categories exist, show all products
                                ?>
                                <div class="col-md-12 mb-3">
                                    <div class="alert alert-info">
                                        <p>Loading all available products...</p>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="category-card card">
                                        <div class="card-body text-center">
                                            <i class="fas fa-utensils category-icon"></i>
                                            <h5 class="card-title">All Products</h5>
                                            <p class="card-text">View all available items</p>
                                            <a href="order_products.php" class="btn btn-primary">View All Products</a>
                                        </div>
                                    </div>
                                </div>
                                <?php 
                                    }
                                } catch(Exception $e) {
                                    // Table doesn't exist - show all products
                                ?>
                                <div class="col-md-12 mb-3">
                                    <div class="alert alert-info">
                                        <p>Showing all available products...</p>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="category-card card">
                                        <div class="card-body text-center">
                                            <i class="fas fa-utensils category-icon"></i>
                                            <h5 class="card-title">All Products</h5>
                                            <p class="card-text">View all available items</p>
                                            <a href="order_products.php" class="btn btn-primary">View All Products</a>
                                        </div>
                                    </div>
                                </div>
                                <?php } ?>
                                <!-- Add Uncategorized section -->
                                <div class="col-md-4 mb-3">
                                    <div class="category-card card">
                                        <div class="card-body text-center">
                                            <i class="fas fa-question-circle category-icon"></i>
                                            <h5 class="card-title">Uncategorized</h5>
                                            <p class="card-text">Products without a category</p>
                                            <a href="order_products.php?category_id=uncategorized" class="btn btn-primary">View Products</a>
                                        </div>
                                    </div>
                                </div>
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
