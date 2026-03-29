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
                                    <a href="order_categories.php" class="btn btn-sm btn-primary">Back to Categories</a>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-items-center table-flush">
                                <thead class="thead-light">
                                    <tr>
                                        <th scope="col">Image</th>
                                        <th scope="col">Product Code</th>
                                        <th scope="col">Name</th>
                                        <th scope="col">Price</th>
                                        <th scope="col">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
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
                                            while($row = $res->fetch_object()) {
                                    ?>
                                                <tr>
                                                    <td>
                                                        <?php 
                                                        if($row->prod_img) {
                                                            echo "<img src='../admin/assets/img/products/$row->prod_img' height='60' width='60' class='img-thumbnail'>";
                                                        } else {
                                                            echo "<img src='../admin/assets/img/products/default.jpg' height='60' width='60' class='img-thumbnail'>";
                                                        }
                                                        ?>
                                                    </td>
                                                    <td><?php echo $row->prod_code; ?></td>
                                                    <td><?php echo $row->prod_name; ?></td>
                                                    <td>₱<?php echo $row->prod_price; ?></td>
                                                    <td>
                                                        <a href="make_oder.php?prod_id=<?php echo $row->prod_id; ?>&prod_name=<?php echo $row->prod_name; ?>&prod_price=<?php echo $row->prod_price; ?>" class="btn btn-sm btn-success">
                                                            <i class="fas fa-cart-plus"></i>
                                                            Place Order
                                                        </a>
                                                    </td>
                                                </tr>
                                    <?php
                                            }
                                        } else {
                                    ?>
                                            <tr>
                                                <td colspan="5" class="text-center">
                                                    <div class="alert alert-info">
                                                        No products found in this category.
                                                    </div>
                                                </td>
                                            </tr>
                                    <?php
                                        }
                                    } else {
                                        // Show all products if no category specified
                                        $ret = "SELECT * FROM rpos_products ORDER BY prod_name ASC";
                                        $stmt = $mysqli->prepare($ret);
                                        $stmt->execute();
                                        $res = $stmt->get_result();
                                        
                                        if(mysqli_num_rows($res) > 0) {
                                            while($row = $res->fetch_object()) {
                                    ?>
                                                <tr>
                                                    <td>
                                                        <?php 
                                                        if($row->prod_img) {
                                                            echo "<img src='../admin/assets/img/products/$row->prod_img' height='60' width='60' class='img-thumbnail'>";
                                                        } else {
                                                            echo "<img src='../admin/assets/img/products/default.jpg' height='60' width='60' class='img-thumbnail'>";
                                                        }
                                                        ?>
                                                    </td>
                                                    <td><?php echo $row->prod_code; ?></td>
                                                    <td><?php echo $row->prod_name; ?></td>
                                                    <td>₱<?php echo $row->prod_price; ?></td>
                                                    <td>
                                                        <a href="make_oder.php?prod_id=<?php echo $row->prod_id; ?>&prod_name=<?php echo $row->prod_name; ?>&prod_price=<?php echo $row->prod_price; ?>" class="btn btn-sm btn-success">
                                                            <i class="fas fa-cart-plus"></i>
                                                            Place Order
                                                        </a>
                                                    </td>
                                                </tr>
                                    <?php
                                            }
                                        } else {
                                    ?>
                                            <tr>
                                                <td colspan="5" class="text-center">
                                                    <div class="alert alert-info">
                                                        No products available.
                                                    </div>
                                                </td>
                                            </tr>
                                    <?php
                                        }
                                    }
                                    ?>
                                </tbody>
                            </table>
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
</body>
</html>
