<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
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
                            <a href="add_category.php" class="btn btn-outline-success">
                                <i class="fas fa-plus"></i>
                                Add New Category
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-items-center table-flush">
                                <thead class="thead-light">
                                    <tr>
                                        <th scope="col">Category Code</th>
                                        <th scope="col">Category Name</th>
                                        <th scope="col">Description</th>
                                        <th scope="col">Created At</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    try {
                                      $ret = "SELECT * FROM  rpos_product_categories ORDER BY created_at DESC";
                                      $stmt = $mysqli->prepare($ret);
                                      $stmt->execute();
                                      $res = $stmt->get_result();
                                      while ($cat = $res->fetch_object()) {
                                    ?>
                                        <tr>
                                            <td><?php echo $cat->category_id; ?></td>
                                            <td><?php echo $cat->category_name; ?></td>
                                            <td><?php echo $cat->category_desc; ?></td>
                                            <td><?php echo date('d/m/Y g:i', strtotime($cat->created_at)); ?></td>
                                            <td>
                                                <a href="update_category.php?category_id=<?php echo $cat->category_id; ?>">
                                                    <button class="btn btn-sm btn-primary">
                                                        <i class="fas fa-edit"></i>
                                                        Update
                                                    </button>
                                                </a>
                                                <a href="delete_category.php?category_id=<?php echo $cat->category_id; ?>">
                                                    <button class="btn btn-sm btn-danger">
                                                        <i class="fas fa-trash"></i>
                                                        Delete
                                                    </button>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php
                                    }
                                    } catch(Exception $e) {
                                        echo "<tr><td colspan='5' class='text-center text-danger'>Error loading categories. Please ensure the product categories table is created.</td></tr>";
                                    }
                                    ?>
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
</body>

</html>
