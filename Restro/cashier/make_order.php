<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once('config/config.php');
require_once('config/checklogin.php');
require_once('config/code-generator.php');

check_login();

if(!isset($_GET['prod_id'])) {
    header("Location: order_categories.php");
    exit;
}

// Generate order ID and code
$order_id = isset($orderid) ? $orderid : bin2hex(random_bytes('5')); // Fallback if code-generator fails
$order_code = isset($alpha) && isset($beta) ? $alpha . '-' . $beta : date('Ymd-His'); // Fallback if code-generator fails

if (isset($_POST['make'])) {
  //Prevent Posting Blank Values
  if (empty($_POST["customer_name"]) || empty($_POST["prod_qty"])) {
    $err = "Please fill in all required fields";
  } else {
    $order_id = $_POST['order_id'];
    $order_code = $_POST['order_code'];
    $customer_id = $_POST['customer_id'];
    $customer_name = $_POST['customer_name'];
    $prod_id = $_GET['prod_id'];
    $prod_name = $_GET['prod_name'];
    $prod_price = $_GET['prod_price'];
    
    // Remove currency symbol and formatting
    $prod_price = str_replace(['₱', ','], '', $prod_price);
    $prod_price = trim($prod_price);
    
    $prod_qty = $_POST['prod_qty'];

    try {
        //Insert Captured information to a database table
        $postQuery = "INSERT INTO rpos_orders (prod_qty, order_id, order_code, customer_id, customer_name, prod_id, prod_name, prod_price) VALUES(?,?,?,?,?,?,?,?)";
        $postStmt = $mysqli->prepare($postQuery);
        if (!$postStmt) {
            throw new Exception("Database prepare error: " . $mysqli->error);
        }
        //bind paramaters
        $rc = $postStmt->bind_param('ssssssss', $prod_qty, $order_id, $order_code, $customer_id, $customer_name, $prod_id, $prod_name, $prod_price);
        if (!$rc) {
            throw new Exception("Parameter binding error: " . $postStmt->error);
        }
        $exec = $postStmt->execute();
        if (!$exec) {
            throw new Exception("Execution error: " . $postStmt->error);
        }
        
        if ($postStmt->affected_rows > 0) {
            $success = "Order Submitted";
            header("refresh:1; url=payments.php");
        } else {
            $err = "Failed to submit order";
        }
    } catch (Exception $e) {
        $err = "Error: " . $e->getMessage();
    }
  }
}

require_once('partials/_head.php');

// Check if all required files are loaded
if (!isset($mysqli)) {
    die("Database connection not established. Check config.php");
}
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
    <?php if (isset($err)) { ?>
        <div class="alert alert-danger">
            <?php echo $err; ?>
        </div>
    <?php } ?>
    <?php if (isset($success)) { ?>
        <div class="alert alert-success">
            <?php echo $success; ?>
        </div>
    <?php } ?>
    <!-- Header -->
    <div style="background-image: url(../admin/assets/img/backgrounds/carinderia.jpg); background-size: cover;" class="header pb-8 pt-5 pt-md-8">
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
                    <label>Customer Name</label>
                    <?php
                    //Load All Customers
                    $ret = "SELECT * FROM rpos_customers ORDER BY customer_name ASC";
                    $stmt = $mysqli->prepare($ret);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    ?>
                    <select name="customer_name" id="customerName" class="form-control">
                      <option value="">Select Customer Name</option>
                      <?php
                      while ($cust = $res->fetch_object()) {
                      ?>
                        <option value="<?php echo $cust->customer_name; ?>" data-id="<?php echo $cust->customer_id; ?>">
                          <?php echo $cust->customer_name; ?>
                        </option>
                      <?php } ?>
                    </select>
                    <input type="hidden" name="customer_id" id="customerId" value="" />
                  </div>
                  <div class="col-md-6">
                    <label>Product Quantity</label>
                    <input type="number" name="prod_qty" class="form-control" value="1" min="1">
                  </div>
                </div>
                <br>
                <div class="form-row">
                  <div class="col-md-6">
                    <input type="hidden" name="order_id" value="<?php echo $order_id; ?>" class="form-control">
                  </div>
                  <div class="col-md-6">
                    <input type="hidden" name="order_code" value="<?php echo $order_code; ?>" class="form-control">
                  </div>
                </div>
                <br>
                <div class="form-row">
                  <div class="col-md-12">
                    <button name="make" type="submit" class="btn btn-success">
                      <i class="fas fa-cart-plus"></i>
                      Place Order
                    </button>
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
  <script>
    document.getElementById('customerName').addEventListener('change', function() {
      var selectedOption = this.options[this.selectedIndex];
      document.getElementById('customerId').value = selectedOption.getAttribute('data-id');
    });
  </script>
</body>

</html>
