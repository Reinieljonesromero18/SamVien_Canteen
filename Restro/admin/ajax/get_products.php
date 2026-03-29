<?php
session_start();
include('../config/config.php');

if (!isset($_GET['category'])) {
    echo "Category not specified";
    exit;
}

$category = $_GET['category'];

// Get category name if it's a regular category
if ($category !== 'free' && $category !== 'uncategorized') {
    $ret = "SELECT category_name FROM rpos_product_categories WHERE category_id = ?";
    $stmt = $mysqli->prepare($ret);
    $stmt->bind_param('s', $category);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($cat = $res->fetch_object()) {
        echo "<input type='hidden' id='categoryName' value='" . htmlspecialchars($cat->category_name) . "'>";
    }
}

// Fetch appropriate products based on category
if ($category === 'free') {
    $ret = "SELECT * FROM rpos_products WHERE prod_price = 0 OR prod_price = '0' OR prod_price = '0.00' ORDER BY prod_name ASC";
    $stmt = $mysqli->prepare($ret);
} elseif ($category === 'uncategorized') {
    $ret = "SELECT * FROM rpos_products WHERE category_id IS NULL ORDER BY prod_name ASC";
    $stmt = $mysqli->prepare($ret);
} else {
    $ret = "SELECT * FROM rpos_products WHERE category_id = ? ORDER BY prod_name ASC";
    $stmt = $mysqli->prepare($ret);
    $stmt->bind_param('s', $category);
}

$stmt->execute();
$res = $stmt->get_result();

while ($prod = $res->fetch_object()) {
?>
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card product-card h-100">
            <?php if($prod->prod_img) { ?>
                <img src="../assets/img/products/<?php echo $prod->prod_img; ?>" 
                     alt="<?php echo $prod->prod_name; ?>" 
                     class="card-img-top product-image">
            <?php } else { ?>
                <img src="../assets/img/products/default.jpg" 
                     alt="default" 
                     class="card-img-top product-image">
            <?php } ?>
            <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <h5 class="card-title mb-0"><?php echo $prod->prod_name; ?></h5>
                    <?php if($prod->prod_price == 0) { ?>
                        <span class="free-tag">FREE!</span>
                    <?php } else { ?>
                        <span class="price-tag">₱<?php echo number_format($prod->prod_price, 2); ?></span>
                    <?php } ?>
                </div>
                <p class="card-text flex-grow-1"><?php echo $prod->prod_desc; ?></p>
                <?php
                // Clean the price (remove ₱ symbol) before passing to URL
                $clean_price = str_replace('₱', '', $prod->prod_price);
                $clean_price = trim($clean_price);
                ?>
                <a href="make_oder.php?prod_id=<?php echo $prod->prod_id; ?>&prod_name=<?php echo $prod->prod_name; ?>&prod_price=<?php echo $clean_price; ?>" 
                   class="btn btn-primary btn-block mt-auto">
                    <i class="fas fa-shopping-cart mr-2"></i>Order Now
                </a>
            </div>
        </div>
    </div>
<?php
}

if ($res->num_rows === 0) {
    echo '<div class="col-12 text-center py-5">
            <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
            <h3 class="text-muted">No products found in this category</h3>
          </div>';
}
?>
