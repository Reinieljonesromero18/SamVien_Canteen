<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/code-generator.php');

check_login();

// Redirect to category selection if no product is selected
if(!isset($_GET['prod_id'])) {
    header("Location: order_categories.php");
    exit;
}

if (isset($_POST['make'])) {
  //Prevent Posting Blank Values
  if (empty($_POST["order_code"]) || empty($_POST["prod_qty"])) {
    $err = "Please fill in all required fields";
  } else {
    $order_id = $_POST['order_id'];
    $order_code  = $_POST['order_code'];
    $customer_id = $_POST['customer_id'];
    $customer_name = $_POST['customer_name'];
    $prod_id  = $_GET['prod_id'];
    $prod_name = $_GET['prod_name'];
    $prod_price = $_GET['prod_price'];
    
    // Remove currency symbol and trim spaces
    $prod_price = trim(str_replace('₱', '', $prod_price));
    
    $prod_qty = $_POST['prod_qty'];

    //Insert Captured information to a database table
    $postQuery = "INSERT INTO rpos_orders (prod_qty, order_id, order_code, customer_id, customer_name, prod_id, prod_name, prod_price) VALUES(?,?,?,?,?,?,?,?)";
    $postStmt = $mysqli->prepare($postQuery);
    //bind paramaters
    $rc = $postStmt->bind_param('ssssssss', $prod_qty, $order_id, $order_code, $customer_id, $customer_name, $prod_id, $prod_name, $prod_price);
    $postStmt->execute();
    //declare a varible which will be passed to alert function
    if ($postStmt) {
      $success = "Order Submitted" && header("refresh:1; url=payments.php");
    } else {
      $err = "Please Try Again Or Try Later";
    }
  }
}
require_once('partials/_head.php');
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
        height: 200px;
        width: 100%;
        object-fit: cover;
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
    .free-tag {
        background: linear-gradient(45deg, #5e72e4 0%, #825ee4 100%);
        color: white;
        padding: 6px 16px;
        border-radius: 25px;
        font-weight: bold;
        display: inline-block;
        box-shadow: 0 4px 6px rgba(50,50,93,.11), 0 1px 3px rgba(0,0,0,.08);
    }
    .btn-category {
        padding: 1rem;
        font-size: 1.1rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.025em;
        transition: all 0.15s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }
    .btn-category:hover {
        transform: translateY(-2px);
        box-shadow: 0 7px 14px rgba(50,50,93,.1), 0 3px 6px rgba(0,0,0,.08);
    }
    .category-name {
        font-size: 1.5rem;
        font-weight: 600;
        margin-bottom: 1rem;
        color: #32325d;
    }
    .category-desc {
        color: #525f7f;
        font-size: 1rem;
        line-height: 1.6;
        margin-bottom: 1.5rem;
    }
    #productsSection {
        display: none;
    }
    .section-heading {
        position: relative;
        padding-bottom: 1rem;
        margin-bottom: 2rem;
        border-bottom: 2px solid #f6f9fc;
    }
    .section-heading::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        width: 50px;
        height: 2px;
        background: #5e72e4;
    }
</style>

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
    <div style="background-image: url(assets/img/backgrounds/karenderya.webp); background-size: cover;" class="header  pb-8 pt-5 pt-md-8">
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
              <!-- Customer Selection Form -->
              <form method="POST" enctype="multipart/form-data" id="orderForm">
                <div class="form-row mb-4">
                  <div class="col-md-4">
                    <label class="form-control-label">Customer Name</label>
                    <select class="form-control" name="customer_name" id="custName" onChange="getCustomer(this.value)" required>
                      <option value="">Select Customer Name</option>
                      <?php
                      //Load All Customers
                      $ret = "SELECT * FROM  rpos_customers ";
                      $stmt = $mysqli->prepare($ret);
                      $stmt->execute();
                      $res = $stmt->get_result();
                      while ($cust = $res->fetch_object()) {
                      ?>
                        <option value="<?php echo $cust->customer_name; ?>" data-id="<?php echo $cust->customer_id; ?>">
                          <?php echo $cust->customer_name; ?>
                        </option>
                      <?php } ?>
                    </select>
                    <input type="hidden" name="order_id" value="<?php echo $orderid; ?>" class="form-control">
                  </div>

                  <div class="col-md-4">
                    <label class="form-control-label">Customer ID</label>
                    <input type="text" name="customer_id" readonly id="customerID" class="form-control">
                  </div>
                </div>
                
                <?php if(!isset($_GET['prod_id'])): ?>
                <!-- Categories Section -->
                <div id="categoriesSection" class="mb-5">
                  <h4 class="section-heading">Select a Category</h4>
                  <div class="row">
                    <?php
                    // Load All Categories
                    $ret = "SELECT * FROM rpos_product_categories";
                    $stmt = $mysqli->prepare($ret);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    while ($cat = $res->fetch_object()) {
                      // Determine icon based on category name
                      $icon = 'fas fa-utensils'; // default icon
                      $keywords = array(
                        'rice' => 'fa-rice-ball',
                        'drink' => 'fa-glass-water',
                        'beverage' => 'fa-glass-water',
                        'soup' => 'fa-bowl-food',
                        'meat' => 'fa-drumstick-bite',
                        'dessert' => 'fa-ice-cream',
                        'snack' => 'fa-cookie',
                        'breakfast' => 'fa-egg',
                        'lunch' => 'fa-plate-wheat',
                        'dinner' => 'fa-plate-wheat'
                      );
                      foreach ($keywords as $keyword => $iconClass) {
                        if (stripos($cat->category_name, $keyword) !== false) {
                          $icon = $iconClass;
                          break;
                        }
                      }
                    ?>
                      <div class="col-md-4 mb-4">
                        <div class="category-card" onclick="loadProducts('<?php echo $cat->category_id; ?>')">
                          <div class="card-body text-center">
                            <i class="fas <?php echo $icon; ?> category-icon"></i>
                            <h4 class="category-name"><?php echo $cat->category_name; ?></h4>
                            <p class="category-desc"><?php echo substr($cat->category_desc, 0, 100); ?></p>
                            <button type="button" class="btn btn-primary btn-block btn-category">
                              <i class="fas fa-arrow-right"></i>
                              Browse Products
                            </button>
                          </div>
                        </div>
                      </div>
                    <?php } ?>
                  </div>
                </div>

                <!-- Products Section (Hidden by default) -->
                <div id="productsSection" class="mb-5" style="display: none;">
                  <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="section-heading mb-0">Select a Product</h4>
                    <button type="button" class="btn btn-outline-primary" onclick="showCategories()">
                      <i class="fas fa-arrow-left mr-2"></i>Back to Categories
                    </button>
                  </div>
                  <div class="row" id="productsContainer">
                    <!-- Products will be loaded here via AJAX -->
                  </div>
                </div>
                <?php endif; ?>

                <?php if(isset($_GET['prod_id'])): ?>
                <!-- Product Order Form -->
                <div class="selected-product-info">
                    <?php
                    $prod_id = $_GET['prod_id'];
                    $ret = "SELECT * FROM rpos_products WHERE prod_id = ?";
                    $stmt = $mysqli->prepare($ret);
                    $stmt->bind_param('s', $prod_id);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $prod = $res->fetch_object();
                    if($prod):
                    ?>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h4>Selected Product: <?php echo htmlspecialchars($prod->prod_name); ?></h4>
                            <p class="text-muted">Price: ₱<?php echo htmlspecialchars($prod->prod_price); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                  <div class="form-row">
                    <div class="col-md-6">
                      <label>Order Code</label>
                      <input type="text" name="order_code" value="<?php echo $alpha; ?>-<?php echo $beta; ?>" class="form-control" readonly>
                    </div>
                    <div class="col-md-6">
                      <label>Quantity</label>
                      <input type="number" required name="prod_qty" min="1" class="form-control" value="1">
                    </div>
                  </div>
                  <br>
                  <div class="form-row">
                    <div class="col-md-6">
                      <input type="submit" name="make" value="Place Order" class="btn btn-success btn-block btn-lg">
                    </div>
                    <div class="col-md-6">
                      <a href="order_products.php" class="btn btn-danger btn-block btn-lg">Cancel</a>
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
    function getCustomer(name) {
      var select = document.getElementById('custName');
      var option = select.options[select.selectedIndex];
      var customerId = option.getAttribute('data-id');
      document.getElementById('customerID').value = customerId;
    }

    // Only show these functions if we're on the category selection page
    <?php if(!isset($_GET['prod_id'])): ?>
    function loadProducts(categoryId) {
      // Hide categories and show products section
      document.getElementById('categoriesSection').style.display = 'none';
      document.getElementById('productsSection').style.display = 'block';
      
      // Show loading state
      document.getElementById('productsContainer').innerHTML = `
        <div class="col-12 text-center">
          <div class="spinner-border text-primary" role="status">
            <span class="sr-only">Loading...</span>
          </div>
        </div>
      `;

      // Fetch products via AJAX
      fetch(`ajax/get_products.php?category_id=${categoryId}`)
        .then(response => response.text())
        .then(data => {
          document.getElementById('productsContainer').innerHTML = data;
        })
        .catch(error => {
          console.error('Error:', error);
          document.getElementById('productsContainer').innerHTML = `
            <div class="col-12 text-center">
              <div class="alert alert-danger" role="alert">
                Failed to load products. Please try again.
              </div>
            </div>
          `;
        });
    }

    function showCategories() {
      document.getElementById('categoriesSection').style.display = 'block';
      document.getElementById('productsSection').style.display = 'none';
    }
    <?php endif; ?>

    // Form validation before submission
    document.querySelector('form').addEventListener('submit', function(e) {
      var customerID = document.getElementById('customerID').value;
      var prodQty = document.querySelector('input[name="prod_qty"]').value;
      
      if (!customerID) {
        e.preventDefault();
        alert('Please select a customer first');
        return false;
      }
      
      if (!prodQty || prodQty < 1) {
        e.preventDefault();
        alert('Please enter a valid quantity');
        return false;
      }
    });
  </script>
</body>

</html>