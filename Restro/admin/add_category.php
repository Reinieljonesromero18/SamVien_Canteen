<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
check_login();

if (isset($_POST['addCategory'])) {
    $category_id = $_POST['category_id'];
    $category_name = $_POST['category_name'];
    $category_desc = $_POST['category_desc'];

    try {
        $postQuery = "INSERT INTO rpos_product_categories (category_id, category_name, category_desc) VALUES(?,?,?)";
        $postStmt = $mysqli->prepare($postQuery);
        if (!$postStmt) {
            throw new Exception("Error preparing statement: " . $mysqli->error);
        }
        $rc = $postStmt->bind_param('sss', $category_id, $category_name, $category_desc);
        $postStmt->execute();
        if ($postStmt->affected_rows > 0) {
            $success = "Category Added";
            header("refresh:1; url=categories.php");
        } else {
            $err = "Please Try Again Or Try Later";
        }
    } catch (Exception $e) {
        $err = "Error: " . $e->getMessage() . ". Please ensure the product categories table exists.";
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
                            <form method="POST">
                                <div class="form-row">
                                    <div class="col-md-6">
                                        <label>Category ID</label>
                                        <?php
                                        $length = 10;
                                        $rand = substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 1, $length);
                                        ?>
                                        <input type="text" name="category_id" value="CAT-<?php echo $rand; ?>" class="form-control" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label>Category Name</label>
                                        <input type="text" name="category_name" class="form-control" required>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="col-md-12">
                                        <label>Category Description</label>
                                        <textarea name="category_desc" class="form-control" rows="5"></textarea>
                                    </div>
                                </div>
                                <br>
                                <div class="form-row">
                                    <div class="col-md-6">
                                        <input type="submit" name="addCategory" value="Add Category" class="btn btn-success">
                                    </div>
                                </div>
                            </form>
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
