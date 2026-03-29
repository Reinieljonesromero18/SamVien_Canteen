<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
check_login();

if (isset($_POST['updateCategory'])) {
    $category_id = $_GET['category_id'];
    $category_name = $_POST['category_name'];
    $category_desc = $_POST['category_desc'];

    $postQuery = "UPDATE rpos_product_categories SET category_name =?, category_desc =? WHERE category_id = ?";
    $postStmt = $mysqli->prepare($postQuery);
    $rc = $postStmt->bind_param('sss', $category_name, $category_desc, $category_id);
    $postStmt->execute();
    if ($postStmt) {
        $success = "Category Updated" && header("refresh:1; url=categories.php");
    } else {
        $err = "Please Try Again Or Try Later";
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
                            <?php
                            $category_id = $_GET['category_id'];
                            $ret = "SELECT * FROM  rpos_product_categories WHERE category_id = ?";
                            $stmt = $mysqli->prepare($ret);
                            $stmt->bind_param('s', $category_id);
                            $stmt->execute();
                            $res = $stmt->get_result();
                            while ($cat = $res->fetch_object()) {
                            ?>
                                <form method="POST">
                                    <div class="form-row">
                                        <div class="col-md-6">
                                            <label>Category ID</label>
                                            <input type="text" name="category_id" value="<?php echo $cat->category_id; ?>" class="form-control" readonly>
                                        </div>
                                        <div class="col-md-6">
                                            <label>Category Name</label>
                                            <input type="text" name="category_name" value="<?php echo $cat->category_name; ?>" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="form-row">
                                        <div class="col-md-12">
                                            <label>Category Description</label>
                                            <textarea name="category_desc" class="form-control" rows="5"><?php echo $cat->category_desc; ?></textarea>
                                        </div>
                                    </div>
                                    <br>
                                    <div class="form-row">
                                        <div class="col-md-6">
                                            <input type="submit" name="updateCategory" value="Update Category" class="btn btn-success">
                                        </div>
                                    </div>
                                </form>
                            <?php
                            } ?>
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
