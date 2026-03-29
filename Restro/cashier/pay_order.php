<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/code-generator.php');

check_login();

if (isset($_POST['pay'])) {
  //Prevent Posting Blank Values
  if (empty($_POST["pay_code"]) || empty($_POST["pay_amt"]) || empty($_POST['pay_method'])) {
    $err = "Blank Values Not Accepted";
  } else {

    $pay_code = $_POST['pay_code'];
    $order_code = $_GET['order_code'];
    $customer_id = $_GET['customer_id'];
    $original_amt = $_POST['original_amt'];
    $pay_amt  = $_POST['pay_amt'];
    $pay_method = $_POST['pay_method'];
    $pay_id = $_POST['pay_id'];
    $discount_type = $_POST['discount_type'] ?? 'None';
    $discount_percentage = $_POST['discount_percentage'] ?? 0;
    $discount_amount = $_POST['discount_amount'] ?? 0;

    $order_status = $_GET['order_status'];

    //Insert Captured information to a database table
    $postQuery = "INSERT INTO rpos_payments (pay_id, pay_code, order_code, customer_id, pay_amt, pay_method, discount_type, discount_percentage, discount_amount) VALUES(?,?,?,?,?,?,?,?,?)";
    $upQry = "UPDATE rpos_orders SET order_status =? WHERE order_code =?";

    $postStmt = $mysqli->prepare($postQuery);
    $upStmt = $mysqli->prepare($upQry);
    //bind paramaters

    $rc = $postStmt->bind_param('sssssssii', $pay_id, $pay_code, $order_code, $customer_id, $pay_amt, $pay_method, $discount_type, $discount_percentage, $discount_amount);
    $rc = $upStmt->bind_param('ss', $order_status, $order_code);

    $postStmt->execute();
    $upStmt->execute();
    //declare a varible which will be passed to alert function
    if ($upStmt && $postStmt) {
      $success = "Paid" && header("refresh:1; url=receipts.php");
    } else {
      $err = "Please Try Again Or Try Later";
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
    $order_code = $_GET['order_code'];
    $ret = "SELECT * FROM  rpos_orders WHERE order_code ='$order_code' ";
    $stmt = $mysqli->prepare($ret);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($order = $res->fetch_object()) {
        $total = ($order->prod_price * $order->prod_qty);
    ?>
    
    <!-- Header -->
    <div style="background-image: url(../admin/assets/img/backgrounds/karenderya.webp); background-size: cover;" class="header  pb-8 pt-5 pt-md-8">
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
              <form method="POST"  enctype="multipart/form-data">
                <div class="form-row">
                  <div class="col-md-6">
                    <label>Payment ID</label>
                    <input type="text" name="pay_id" readonly value="<?php echo $payid;?>" class="form-control">
                  </div>
                  <div class="col-md-6">
                    <label>Payment Code</label>
                    <input type="text" name="pay_code" value="<?php echo $mpesaCode; ?>" class="form-control" value="">
                  </div>
                </div>
                <hr>
                <div class="form-row">
                  <div class="col-md-6">
                    <label>Original Amount ( ₱ )</label>
                    <input type="text" id="original_amt" name="original_amt" readonly value="<?php echo $total;?>" class="form-control" style="background-color: #f5f5f5;">
                  </div>
                  <div class="col-md-6">
                    <label>Select Discount Type</label>
                    <select id="discount_type" name="discount_type" onchange="calculateDiscount()" class="form-control">
                      <option value="None" data-percent="0">No Discount</option>
                      <option value="Senior Citizen" data-percent="25">Senior Citizen (25%)</option>
                      <option value="PWD" data-percent="20">PWD (20%)</option>
                      <option value="Student" data-percent="15">Student (15%)</option>
                    </select>
                  </div>
                </div>
                <div class="form-row mt-3">
                  <div class="col-md-6">
                    <label style="color: #f5365c;">Discount Amount ( ₱ )</label>
                    <input type="text" id="discount_amt" name="discount_amount" readonly value="0.00" class="form-control" style="background-color: #ffe8eb; color: #f5365c; font-weight: bold;">
                  </div>
                  <div class="col-md-6">
                    <label style="color: #11cdef; font-weight: bold;">Final Amount ( ₱ )</label>
                    <input type="text" id="final_amt" name="pay_amt" readonly value="<?php echo $total;?>" class="form-control" style="background-color: #e3f2fd; color: #11cdef; font-weight: bold; font-size: 1.1rem;">
                  </div>
                </div>
                <div class="form-row mt-3">
                  <div class="col-md-6">
                    <label>Payment Method</label>
                    <select class="form-control" name="pay_method">
                        <option selected>Cash</option>
                        <option>Paypal</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <br>
                    <input type="submit" name="pay" value="Pay Order" class="btn btn-success btn-block" value="">
                  </div>
                </div>
                <input type="hidden" id="discount_percentage" name="discount_percentage" value="0">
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
  require_once('partials/_scripts.php'); }
  ?>

  <script>
  function calculateDiscount() {
    const originalAmt = parseFloat(document.getElementById('original_amt').value);
    const discountType = document.getElementById('discount_type').value;
    
    let discountPercent = 0;
    
    if (discountType === 'Senior Citizen') {
      discountPercent = 25;
    } else if (discountType === 'PWD') {
      discountPercent = 20;
    } else if (discountType === 'Student') {
      discountPercent = 15;
    }
    
    const discountAmount = (originalAmt * discountPercent) / 100;
    const finalAmount = originalAmt - discountAmount;
    
    document.getElementById('discount_amt').value = discountAmount.toFixed(2);
    document.getElementById('final_amt').value = finalAmount.toFixed(2);
    document.getElementById('discount_percentage').value = discountPercent;
  }
  </script>
</body>
</html>