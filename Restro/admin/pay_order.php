<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/code-generator.php');

check_login();

if (isset($_POST['pay'])) {
  //Prevent Posting Blank Values
  if (empty($_POST["pay_amt"]) || empty($_POST['pay_method'])) {
    $err = "Blank Values Not Accepted";
  } else {

    $pay_code = $mpesaCode; // Use pre-generated code
    $order_code = $_GET['order_code'];
    $customer_id = $_GET['customer_id'];
    $pay_amt  = $_POST['pay_amt'];
    $pay_method = $_POST['pay_method'];
    $pay_id = $_POST['pay_id'];
    
    // Customer payment and change
    $customer_payment = isset($_POST['customer_payment']) ? floatval($_POST['customer_payment']) : 0;
    $change_amount = 0;
    
    // Discount info
    $discount_type = isset($_POST['discount_type']) ? $_POST['discount_type'] : 'None';
    $discount_percentage = 0;
    $discount_amount = 0;
    
    // Calculate discount based on type
    if ($discount_type === 'Senior Citizen') {
        $discount_percentage = 25;
    } elseif ($discount_type === 'PWD') {
        $discount_percentage = 20;
    } elseif ($discount_type === 'Student') {
        $discount_percentage = 15;
    }
    
    // Calculate discount amount
    if ($discount_percentage > 0) {
        $discount_amount = ($pay_amt * $discount_percentage) / 100;
        $pay_amt = $pay_amt - $discount_amount; // Deduct discount from payment amount
    }
    
    // Calculate change
    if ($customer_payment > 0) {
        $change_amount = $customer_payment - $pay_amt;
        if ($change_amount < 0) {
            $change_amount = 0;
        }
    }

    $order_status = "Paid";

    //Insert Captured information to a database table
    try {
        // First verify the order exists and is unpaid
        $checkOrder = "SELECT order_status FROM rpos_orders WHERE order_code = ? LIMIT 1";
        $checkStmt = $mysqli->prepare($checkOrder);
        if (!$checkStmt) {
            throw new Exception("Error preparing order check: " . $mysqli->error);
        }
        $checkStmt->bind_param('s', $order_code);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows === 0) {
            throw new Exception("Order not found");
        }
        
        $orderStatus = $checkResult->fetch_object()->order_status;
        if ($orderStatus === 'Paid') {
            throw new Exception("This order has already been paid");
        }

        // Begin transaction
        $mysqli->begin_transaction();

        // Insert payment record with discount
        $postQuery = "INSERT INTO rpos_payments (pay_id, pay_code, order_code, customer_id, pay_amt, pay_method, discount_type, discount_percentage, discount_amount, customer_payment, change_amount) VALUES(?,?,?,?,?,?,?,?,?,?,?)";
        $postStmt = $mysqli->prepare($postQuery);
        if (!$postStmt) {
            throw new Exception("Error preparing payment insert: " . $mysqli->error);
        }
        $rc = $postStmt->bind_param('sssssssdddd', $pay_id, $pay_code, $order_code, $customer_id, $pay_amt, $pay_method, $discount_type, $discount_percentage, $discount_amount, $customer_payment, $change_amount);
        if (!$rc) {
            throw new Exception("Error binding payment parameters: " . $postStmt->error);
        }
        if (!$postStmt->execute()) {
            throw new Exception("Error inserting payment: " . $postStmt->error);
        }

        // Update order status
        $upQry = "UPDATE rpos_orders SET order_status = ? WHERE order_code = ?";
        $upStmt = $mysqli->prepare($upQry);
        if (!$upStmt) {
            throw new Exception("Error preparing order update: " . $mysqli->error);
        }
        $rc = $upStmt->bind_param('ss', $order_status, $order_code);
        if (!$rc) {
            throw new Exception("Error binding order update parameters: " . $upStmt->error);
        }
        if (!$upStmt->execute()) {
            throw new Exception("Error updating order: " . $upStmt->error);
        }

        // Commit transaction
        $mysqli->commit();
    } catch (Exception $e) {
        // Rollback transaction on error
        $mysqli->rollback();
        $err = $e->getMessage();
    }
    //declare a varible which will be passed to alert function
    if ($postStmt->affected_rows > 0 && $upStmt->affected_rows > 0) {
      $success = "Payment processed successfully";
      header("refresh:1; url=receipts.php");
    } else {
      $err = "Error processing payment. Please try again.";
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
    <div style="background-image: url(assets/img/theme/restro00.jpg); background-size: cover;" class="header  pb-8 pt-5 pt-md-8">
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
                </div>
                <hr>
                <div class="form-row">
                  <div class="col-md-4">
                    <label>Amount ( ₱ )</label>
                    <input type="text" name="pay_amt" readonly id="original_amt" value="<?php echo $total;?>" class="form-control">
                  </div>
                  <div class="col-md-4">
                    <label>Payment Method</label>
                    <select class="form-control" name="pay_method">
                        <option selected>Cash</option>
                        <option>Paypal</option>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label>Discount Type</label>
                    <select class="form-control" name="discount_type" id="discount_type" onchange="calculateDiscount()">
                        <option value="None">None</option>
                        <option value="Senior Citizen">Senior Citizen (25%)</option>
                        <option value="PWD">PWD (20%)</option>
                        <option value="Student">Student (15%)</option>
                    </select>
                  </div>
                </div>
                <div class="form-row mt-2">
                  <div class="col-md-4">
                    <label>Discount Amount ( ₱ )</label>
                    <input type="text" id="discount_amt" readonly value="0.00" class="form-control" style="color: #f5365c; font-weight: bold;">
                  </div>
                  <div class="col-md-4">
                    <label>Final Amount ( ₱ )</label>
                    <input type="text" id="final_amt" readonly value="<?php echo $total;?>" class="form-control" style="color: #2dce89; font-weight: bold; font-size: 18px;">
                  </div>
                  <div class="col-md-4">
                    <label>Amount Given by Customer ( ₱ )</label>
                    <input type="number" id="customer_payment" name="customer_payment" step="0.01" min="0" placeholder="Enter payment amount" class="form-control" onchange="calculateChange()" onkeyup="calculateChange()" style="font-size: 16px;">
                  </div>
                </div>
                <div class="form-row mt-2">
                  <div class="col-md-4">
                    <label>Change Amount ( ₱ )</label>
                    <input type="text" id="change_amt" readonly value="0.00" class="form-control" style="color: #11cdef; font-weight: bold; font-size: 16px;">
                  </div>
                  <div class="col-md-4">
                  </div>
                  <div class="col-md-4" style="padding-top: 32px;">
                    <input type="submit" name="pay" value="Pay Order" class="btn btn-success btn-block">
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
      calculateChange(); // Recalculate change
    }

    function calculateChange() {
      const finalAmount = parseFloat(document.getElementById('final_amt').value) || 0;
      const customerPayment = parseFloat(document.getElementById('customer_payment').value) || 0;
      const change = customerPayment - finalAmount;
      
      if (change >= 0) {
        document.getElementById('change_amt').value = change.toFixed(2);
      } else {
        document.getElementById('change_amt').value = '0.00';
      }
    }
  </script>
</body>
</html>