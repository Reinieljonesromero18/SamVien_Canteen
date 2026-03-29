<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/code-generator.php');

check_login();

// Handle Cash Payment
if (isset($_POST['pay'])) {
  //Prevent Posting Blank Values
  if (empty($_POST["pay_amt"]) || empty($_POST['pay_method']) || empty($_POST['customer_payment'])) {
    $err = "Please fill all required fields";
    
  } else {

    try {
      $pay_code = $mpesaCode; // Use pre-generated code
      $order_code = $_GET['order_code'];
      $customer_id = $_SESSION['customer_id']; // Get from session
      $original_amt = $_POST['original_amt'];
      $pay_amt  = $_POST['pay_amt'];
      $pay_method = $_POST['pay_method'];
      $pay_id = $_POST['pay_id'];
      $discount_type = $_POST['discount_type'] ?? 'None';
      $discount_percentage = $_POST['discount_percentage'] ?? 0;
      $discount_amount = $_POST['discount_amount'] ?? 0;
      
      // Customer payment and change
      $customer_payment = isset($_POST['customer_payment']) ? floatval($_POST['customer_payment']) : 0;
      $change_amount = 0;
      
      // Calculate change
      if ($customer_payment > 0) {
          $change_amount = $customer_payment - $pay_amt;
          if ($change_amount < 0) {
              $change_amount = 0;
          }
      }

      $order_status = "Paid";

      // Verify order exists and is unpaid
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

      //Insert Captured information to a database table
      $postQuery = "INSERT INTO rpos_payments (pay_id, pay_code, order_code, customer_id, pay_amt, pay_method, discount_type, discount_percentage, discount_amount, customer_payment, change_amount) VALUES(?,?,?,?,?,?,?,?,?,?,?)";
      $upQry = "UPDATE rpos_orders SET order_status =? WHERE order_code =?";

      $postStmt = $mysqli->prepare($postQuery);
      $upStmt = $mysqli->prepare($upQry);
      
      if (!$postStmt || !$upStmt) {
          throw new Exception("Error preparing statements: " . $mysqli->error);
      }

      //bind paramaters
      $rc = $postStmt->bind_param('sssssssdddd', $pay_id, $pay_code, $order_code, $customer_id, $pay_amt, $pay_method, $discount_type, $discount_percentage, $discount_amount, $customer_payment, $change_amount);
      if (!$rc) {
          throw new Exception("Error binding payment parameters: " . $postStmt->error);
      }
      
      $rc = $upStmt->bind_param('ss', $order_status, $order_code);
      if (!$rc) {
          throw new Exception("Error binding order parameters: " . $upStmt->error);
      }

      if (!$postStmt->execute()) {
          throw new Exception("Error inserting payment: " . $postStmt->error);
      }
      
      if (!$upStmt->execute()) {
          throw new Exception("Error updating order: " . $upStmt->error);
      }
      
      //declare a varible which will be passed to alert function
      $success = "Payment Successful!";
      header("refresh:2; url=payments_reports.php");
      
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
  }
}

// Handle PayPal Payment
if (isset($_POST['paypal_pay'])) {
  // Prevent Posting Blank Values
  if (empty($_POST["pay_amt"])) {
    $err = "Please fill all required fields";
  } else {
    try {
      $order_code = $_GET['order_code'];
      $customer_id = $_SESSION['customer_id'];
      $pay_id = $_POST['pay_id'];
      $pay_amt = $_POST['pay_amt'];
      $customer_payment = 0; // Not applicable for PayPal
      $change_amount = 0;
      
      // Calculate change
      if ($customer_payment > 0) {
          $change_amount = $customer_payment - $pay_amt;
          if ($change_amount < 0) {
              $change_amount = 0;
          }
      }
      
      // Get discount info
      $discount_type = $_POST['discount_type'] ?? 'None';
      $discount_percentage = $_POST['discount_percentage'] ?? 0;
      $discount_amount = $_POST['discount_amount'] ?? 0;
      
      // Store payment info in session for PayPal processor
      $_SESSION['paypal_payment'] = array(
          'order_code' => $order_code,
          'customer_id' => $customer_id,
          'pay_id' => $pay_id,
          'pay_amt' => $pay_amt,
          'customer_payment' => $customer_payment,
          'change_amount' => $change_amount,
          'discount_type' => $discount_type,
          'discount_percentage' => $discount_percentage,
          'discount_amount' => $discount_amount
      );
      
      // Redirect to PayPal processor
      header('Location: paypal_process.php?order_code=' . $order_code . '&amount=' . $pay_amt);
      exit;
    } catch (Exception $e) {
        $err = $e->getMessage();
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
    $ret = "SELECT 
            order_code,
            GROUP_CONCAT(prod_name SEPARATOR ', ') as products,
            SUM(prod_price * prod_qty) as total_amount
        FROM rpos_orders 
        WHERE order_code = ? 
        GROUP BY order_code";
    $stmt = $mysqli->prepare($ret);
    $stmt->bind_param('s', $order_code);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($order = $res->fetch_object()) {
        $total = $order->total_amount;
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
              <h3>Please Fill All Fields</h3>
            </div>
            <div class="card-body">
              <form method="POST" enctype="multipart/form-data" id="paymentForm">
                <div class="row justify-content-center">
                  <div class="col-md-6">
                    <div class="form-row">
                      <div class="col-md-12">
                        <label>Payment ID</label>
                        <input type="text" name="pay_id" readonly value="<?php echo $payid;?>" class="form-control">
                      </div>
                    </div>
                    <div class="form-row mt-2">
                      <div class="col-md-12">
                        <label>Original Amount ( ₱ )</label>
                        <input type="text" id="original_amt" name="original_amt" readonly value="<?php echo $total;?>" class="form-control" style="background-color: #f5f5f5;">
                      </div>
                    </div>
                    <div class="form-row mt-2">
                      <div class="col-md-12">
                        <label>Select Discount Type</label>
                        <select id="discount_type" name="discount_type" onchange="calculateDiscount()" class="form-control">
                          <option value="None" data-percent="0">No Discount</option>
                          <option value="Senior Citizen" data-percent="20">Senior Citizen (20%)</option>
                          <option value="PWD" data-percent="20">PWD (20%)</option>
                        </select>
                      </div>
                    </div>
                    <div class="form-row mt-2">
                      <div class="col-md-12">
                        <label style="color: #f5365c;">Discount Amount ( ₱ )</label>
                        <input type="text" id="discount_amt" name="discount_amount" readonly value="0.00" class="form-control" style="background-color: #ffe8eb; color: #f5365c; font-weight: bold;">
                      </div>
                    </div>
                    <div class="form-row mt-2">
                      <div class="col-md-12">
                        <label style="color: #11cdef; font-weight: bold;">Final Amount ( ₱ )</label>
                        <input type="text" id="final_amt" name="pay_amt" readonly value="<?php echo $total;?>" class="form-control" style="background-color: #e3f2fd; color: #11cdef; font-weight: bold; font-size: 1.1rem;">
                      </div>
                    </div>
                    <input type="hidden" id="customer_payment" name="customer_payment" value="0">
                    <input type="hidden" id="change_amt" name="change_amount" value="0.00">
                    <input type="hidden" id="discount_percentage" name="discount_percentage" value="0">

                    <!-- Payment Method Options Stacked -->
                    <div class="row mt-4">
                      <div class="col-md-12">
                        <div style="border-radius: 8px; padding: 20px; text-align: center; background-color: #f8fff9; cursor: pointer; margin-bottom: 20px;">
                          <input type="hidden" name="pay_method" value="Cash on Delivery">
                          <input type="submit" name="pay" value="💰 Cash on Delivery" class="btn btn-success btn-block" style="cursor: pointer; font-size: 1rem; font-weight: 600;">
                        </div>
                      </div>
                    </div>

                    <div class="row">
                      <div class="col-md-12">
                        <div style="border-radius: 8px; padding: 20px; text-align: center; background-color: #f0f7ff; cursor: pointer;">
                          <p style="font-size: 0.85rem; color: #666; margin-bottom: 15px;">You will be redirected to PayPal to complete payment securely.</p>
                          <input type="submit" name="paypal_pay" value="🔵 Online Payment (PayPal)" class="btn btn-primary btn-block" style="background-color: #003087; cursor: pointer; font-size: 1rem; font-weight: 600;">
                        </div>
                      </div>
                    </div>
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
  function selectPaymentMethod(method) {
    // Just allow form submission with the selected method
    // Method is determined by which button is clicked
  }

  function calculateDiscount() {
    const originalAmt = parseFloat(document.getElementById('original_amt').value);
    const discountType = document.getElementById('discount_type').value;
    
    let discountPercent = 0;
    
    if (discountType === 'Senior Citizen') {
      discountPercent = 20;
    } else if (discountType === 'PWD') {
      discountPercent = 20;
    }
    
    const discountAmount = (originalAmt * discountPercent) / 100;
    const finalAmount = originalAmt - discountAmount;
    
    document.getElementById('discount_amt').value = discountAmount.toFixed(2);
    document.getElementById('final_amt').value = finalAmount.toFixed(2);
    document.getElementById('discount_percentage').value = discountPercent;
    
    // Recalculate change when discount changes
    calculateChange();
  }
  
  function calculateChange() {
    const finalAmount = parseFloat(document.getElementById('final_amt').value) || 0;
    const customerPayment = parseFloat(document.getElementById('customer_payment').value) || 0;
    
    let changeAmount = 0;
    if (customerPayment > 0) {
      changeAmount = customerPayment - finalAmount;
      if (changeAmount < 0) {
        changeAmount = 0;
      }
    }
    
    document.getElementById('change_amt').value = changeAmount.toFixed(2);
  }
  </script>
</body>

</html>