<?php
/**
 * Unified Order Menu Page
 * Combines category selection and product browsing in one page
 * Similar to mobile app UI with category tabs and inline product ordering
 * File: /Restro/customer/order_menu.php
 */

session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/code-generator.php');

check_login();

// AJAX HANDLERS - Must be before any HTML output
if (isset($_GET['get_products'])) {
    header('Content-Type: application/json');
    
    $category = $_GET['category'] ?? 'all';
    
    if ($category === 'all') {
        $ret = "SELECT p.prod_id, p.prod_name, p.prod_desc, p.prod_price, p.prod_img, p.category_id, c.category_name FROM rpos_products p 
                LEFT JOIN rpos_product_categories c ON p.category_id = c.category_id 
                ORDER BY p.prod_name ASC";
        $stmt = $mysqli->prepare($ret);
    } else {
        $ret = "SELECT p.prod_id, p.prod_name, p.prod_desc, p.prod_price, p.prod_img, p.category_id, c.category_name FROM rpos_products p 
                LEFT JOIN rpos_product_categories c ON p.category_id = c.category_id 
                WHERE p.category_id = ? 
                ORDER BY p.prod_name ASC";
        $stmt = $mysqli->prepare($ret);
        $stmt->bind_param('s', $category);
    }
    
    $stmt->execute();
    $res = $stmt->get_result();
    $products = array();
    
    while($product = $res->fetch_assoc()) {
        $products[] = array(
            'prod_id' => $product['prod_id'],
            'prod_name' => $product['prod_name'],
            'prod_desc' => $product['prod_desc'] ?? '',
            'prod_price' => $product['prod_price'],
            'prod_img' => $product['prod_img'] ?? '',
            'category_name' => $product['category_name'] ?? 'Uncategorized',
            'is_available' => true
        );
    }
    
    echo json_encode([
        'success' => count($products) > 0,
        'products' => $products
    ]);
    exit;
}

// Handle cart saving
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['save_cart'])) {
    $input = json_decode(file_get_contents('php://input'), true);
    if (is_array($input)) {
        $_SESSION['cart'] = $input;
        echo json_encode(['success' => true]);
        exit;
    }
}

require_once('partials/_head.php');

// Get order code for this session
$order_code = isset($_SESSION['current_order_code']) ? $_SESSION['current_order_code'] : $alpha.'-'.$beta;
if (!isset($_SESSION['current_order_code'])) {
    $_SESSION['current_order_code'] = $order_code;
}

// Get customer info
$customer_id = $_SESSION['customer_id'];
$ret = "SELECT customer_name, customer_email FROM rpos_customers WHERE customer_id = ?";
$stmt = $mysqli->prepare($ret);
$stmt->bind_param('s', $customer_id);
$stmt->execute();
$res = $stmt->get_result();
$customer = $res->fetch_object();
$customer_name = $customer->customer_name;

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}
?>

<style>
    /* Order Menu Styles */
    :root {
        --primary-color: #5e72e4;
        --success-color: #2dce89;
        --danger-color: #f5365c;
        --warning-color: #fb6340;
    }

    .order-menu-container {
        min-height: 100vh;
        background-color: #f7fafc;
    }

    /* Category Tabs */
    .category-tabs {
        position: sticky;
        top: 0;
        background: white;
        padding: 15px 0;
        border-bottom: 2px solid #e9ecef;
        z-index: 100;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    .category-tabs-scroll {
        display: flex;
        gap: 10px;
        overflow-x: auto;
        padding: 0 15px;
        -webkit-overflow-scrolling: touch;
    }

    .category-tabs-scroll::-webkit-scrollbar {
        height: 4px;
    }

    .category-tabs-scroll::-webkit-scrollbar-track {
        background: #e9ecef;
    }

    .category-tabs-scroll::-webkit-scrollbar-thumb {
        background: #cbd5e0;
        border-radius: 2px;
    }

    .category-chip {
        padding: 8px 20px;
        border: 2px solid #e9ecef;
        background: white;
        border-radius: 25px;
        cursor: pointer;
        white-space: nowrap;
        font-weight: 500;
        font-size: 14px;
        transition: all 0.3s ease;
        color: #6c757d;
    }

    .category-chip:hover {
        border-color: var(--primary-color);
        color: var(--primary-color);
    }

    .category-chip.active {
        background: var(--primary-color);
        color: white;
        border-color: var(--primary-color);
    }

    /* Products Grid */
    .products-section {
        padding: 30px 15px;
    }

    .products-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 20px;
    }

    .product-card {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
    }

    .product-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.12);
    }

    .product-image-container {
        width: 100%;
        height: 200px;
        background: #f0f2f5;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
    }

    .product-image-container img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .product-image-container .placeholder {
        font-size: 48px;
        color: #cbd5e0;
    }

    .product-body {
        padding: 15px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }

    .product-name {
        font-size: 16px;
        font-weight: 600;
        margin: 0 0 5px 0;
        color: #2c3e50;
        line-height: 1.3;
    }

    .product-category {
        font-size: 12px;
        color: #95a5a6;
        margin: 0 0 8px 0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .product-description {
        font-size: 13px;
        color: #7f8c8d;
        margin: 0 0 10px 0;
        line-height: 1.4;
    }

    .product-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-top: auto;
    }

    .product-price {
        font-size: 18px;
        font-weight: 700;
        color: var(--success-color);
    }

    .quantity-control {
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 5px 10px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        background: white;
    }

    .quantity-btn {
        background: none;
        border: none;
        color: var(--primary-color);
        cursor: pointer;
        font-size: 16px;
        padding: 0 3px;
        transition: all 0.2s ease;
    }

    .quantity-btn:hover {
        font-size: 18px;
    }

    .quantity-input {
        width: 35px;
        text-align: center;
        border: none;
        background: none;
        font-weight: 600;
        font-size: 14px;
    }

    .quantity-input:focus {
        outline: none;
    }

    .add-to-cart-btn {
        flex: 1;
        padding: 8px 12px;
        background: var(--primary-color);
        color: white;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .add-to-cart-btn:hover {
        background: #4c63d2;
        transform: translateY(-1px);
    }

    .add-to-cart-btn:active {
        transform: translateY(0);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
    }

    .empty-state-icon {
        font-size: 64px;
        color: #cbd5e0;
        margin-bottom: 20px;
    }

    .empty-state-text {
        color: #7f8c8d;
        font-size: 18px;
    }

    /* Floating Cart Button */
    .floating-cart-btn {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 70px;
        height: 70px;
        background: var(--primary-color);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        cursor: pointer;
        box-shadow: 0 4px 16px rgba(94, 114, 228, 0.4);
        transition: all 0.3s ease;
        z-index: 50;
        border: none;
    }

    .floating-cart-btn:hover {
        transform: scale(1.1);
        box-shadow: 0 6px 24px rgba(94, 114, 228, 0.5);
    }

    .cart-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        background: var(--danger-color);
        color: white;
        border-radius: 50%;
        width: 28px;
        height: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 700;
    }

    /* Toast Notifications */
    .toast-notification {
        position: fixed;
        top: 20px;
        right: 20px;
        background: var(--success-color);
        color: white;
        padding: 15px 25px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideIn 0.3s ease;
        z-index: 9999;
    }

    @keyframes slideIn {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    .out-of-stock {
        position: relative;
    }

    .out-of-stock::after {
        content: "Out of Stock";
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: rgba(0,0,0,0.6);
        color: white;
        padding: 10px 20px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 14px;
    }

    .out-of-stock .add-to-cart-btn {
        opacity: 0.5;
        cursor: not-allowed;
    }

    @media (max-width: 768px) {
        .products-grid {
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 15px;
        }

        .floating-cart-btn {
            width: 60px;
            height: 60px;
            bottom: 20px;
            right: 20px;
            font-size: 20px;
        }

        .product-image-container {
            height: 150px;
        }

        .product-body {
            padding: 12px;
        }

        .product-price {
            font-size: 16px;
        }
    }
</style>

<body>
    <!-- Sidenav -->
    <?php require_once('partials/_sidebar.php'); ?>

    <!-- Main content -->
    <div class="main-content">
        <!-- Top navbar -->
        <?php require_once('partials/_topnav.php'); ?>

        <!-- Header -->
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); background-size: cover;" class="header pb-8 pt-5 pt-md-8">
            <span class="mask bg-gradient-dark opacity-4"></span>
            <div class="container-fluid">
                <div class="header-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <h1 class="text-white mb-0">Order Menu</h1>
                            <p class="text-white mt-2 mb-0">Select what you'd like to order</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Page content -->
        <div class="order-menu-container mt--5 pb-4">
            <!-- Category Tabs -->
            <div class="category-tabs">
                <div class="category-tabs-scroll">
                    <button class="category-chip active" data-category="all">All</button>
                    <?php
                    // Get all categories
                    $ret = "SELECT category_id, category_name FROM rpos_product_categories ORDER BY category_name ASC";
                    $stmt = $mysqli->prepare($ret);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    while($category = $res->fetch_object()) {
                        echo '<button class="category-chip" data-category="'.$category->category_id.'">'.$category->category_name.'</button>';
                    }
                    ?>
                </div>
            </div>

            <!-- Products Section -->
            <div class="products-section">
                <div id="products-grid" class="products-grid">
                    <!-- Products will be loaded here via AJAX -->
                </div>
            </div>
        </div>

        <!-- Footer -->
        <?php require_once('partials/_footer.php'); ?>
    </div>

    <!-- Floating Cart Button -->
    <button class="floating-cart-btn" onclick="goToCart()">
        🛒
        <span class="cart-badge" id="cart-count">0</span>
    </button>

    <!-- Scripts -->
    <?php require_once('partials/_scripts.php'); ?>

    <script>
        let selectedCategory = 'all';
        let cartItems = [];

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadProducts('all');
            updateCartCount();

            // Category filter buttons
            document.querySelectorAll('.category-chip').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('.category-chip').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    selectedCategory = this.dataset.category;
                    loadProducts(selectedCategory);
                });
            });
        });

        function loadProducts(category) {
            fetch('<?php echo $_SERVER['PHP_SELF']; ?>?get_products=1&category=' + category, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderProducts(data.products);
                } else {
                    document.getElementById('products-grid').innerHTML = `
                        <div class="empty-state" style="grid-column: 1/-1;">
                            <div class="empty-state-icon">🔍</div>
                            <div class="empty-state-text">No products found in this category</div>
                        </div>
                    `;
                }
            })
            .catch(error => console.error('Error:', error));
        }

        function renderProducts(products) {
            const grid = document.getElementById('products-grid');
            grid.innerHTML = '';

            products.forEach(product => {
                const isOutOfStock = !product.is_available;
                const cartItem = cartItems.find(item => item.prod_id === product.prod_id);
                const quantity = cartItem ? cartItem.prod_qty : 0;

                const productHtml = `
                    <div class="product-card ${isOutOfStock ? 'out-of-stock' : ''}">
                        <div class="product-image-container">
                            ${product.prod_img ? `
                                <img src="../admin/assets/img/products/${product.prod_img}" alt="${product.prod_name}">
                            ` : `
                                <div class="placeholder">🍽️</div>
                            `}
                        </div>
                        <div class="product-body">
                            <h6 class="product-name">${product.prod_name}</h6>
                            ${product.category_name ? `<p class="product-category">${product.category_name}</p>` : ''}
                            <p class="product-description">${product.prod_desc ? product.prod_desc.substring(0, 60) + '...' : ''}</p>
                            <div class="product-footer">
                                <div class="product-price">₱${parseFloat(product.prod_price).toFixed(2)}</div>
                                ${quantity > 0 ? `
                                    <div class="quantity-control">
                                        <button class="quantity-btn" onclick="decrementQuantity('${product.prod_id}')">−</button>
                                        <input type="text" class="quantity-input" value="${quantity}" readonly>
                                        <button class="quantity-btn" onclick="incrementQuantity('${product.prod_id}')">+</button>
                                    </div>
                                ` : `
                                    <button class="add-to-cart-btn" ${isOutOfStock ? 'disabled' : ''} onclick="addToCart('${product.prod_id}', '${product.prod_name}', ${product.prod_price})">
                                        Add
                                    </button>
                                `}
                            </div>
                        </div>
                    </div>
                `;
                grid.innerHTML += productHtml;
            });
        }

        function addToCart(productId, productName, productPrice) {
            const existingItem = cartItems.find(item => item.prod_id === productId);

            if (existingItem) {
                existingItem.prod_qty++;
            } else {
                cartItems.push({
                    prod_id: productId,
                    prod_name: productName,
                    prod_price: productPrice,
                    prod_qty: 1,
                    total: productPrice
                });
            }

            saveCart();
            loadProducts(selectedCategory);
            showNotification('Added to cart: ' + productName);
            updateCartCount();
        }

        function incrementQuantity(productId) {
            const item = cartItems.find(i => i.prod_id === productId);
            if (item) {
                item.prod_qty++;
                item.total = item.prod_price * item.prod_qty;
                saveCart();
                loadProducts(selectedCategory);
                updateCartCount();
            }
        }

        function decrementQuantity(productId) {
            const index = cartItems.findIndex(i => i.prod_id === productId);
            if (index !== -1) {
                if (cartItems[index].prod_qty > 1) {
                    cartItems[index].prod_qty--;
                    cartItems[index].total = cartItems[index].prod_price * cartItems[index].prod_qty;
                } else {
                    cartItems.splice(index, 1);
                    showNotification('Removed from cart');
                }
                saveCart();
                loadProducts(selectedCategory);
                updateCartCount();
            }
        }

        function saveCart() {
            fetch('<?php echo $_SERVER['PHP_SELF']; ?>?save_cart=1', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(cartItems)
            });
        }

        function updateCartCount() {
            const totalItems = cartItems.reduce((sum, item) => sum + item.prod_qty, 0);
            const badge = document.getElementById('cart-count');
            badge.textContent = totalItems;
            badge.style.display = totalItems > 0 ? 'flex' : 'none';
        }

        function goToCart() {
            window.location.href = 'make_oder.php?from_menu=1';
        }

        function showNotification(message) {
            const notification = document.createElement('div');
            notification.className = 'toast-notification';
            notification.textContent = message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease forwards';
                setTimeout(() => notification.remove(), 300);
            }, 2000);
        }

        // Add slideOut animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideOut {
                to {
                    transform: translateX(400px);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    </script>

    <?php
    /**
     * AJAX Handlers
     */

    // Handle product fetching
    if (isset($_GET['get_products'])) {
        header('Content-Type: application/json');
        
        $category = $_GET['category'] ?? 'all';
        
        if ($category === 'all') {
            $ret = "SELECT p.*, c.category_name FROM rpos_products p 
                    LEFT JOIN rpos_product_categories c ON p.category_id = c.category_id 
                    ORDER BY p.prod_name ASC";
            $stmt = $mysqli->prepare($ret);
        } else {
            $ret = "SELECT p.*, c.category_name FROM rpos_products p 
                    LEFT JOIN rpos_product_categories c ON p.category_id = c.category_id 
                    WHERE p.category_id = ? 
                    ORDER BY p.prod_name ASC";
            $stmt = $mysqli->prepare($ret);
            $stmt->bind_param('s', $category);
        }
        
        $stmt->execute();
        $res = $stmt->get_result();
        $products = array();
        
        while($product = $res->fetch_assoc()) {
            $products[] = array(
                'prod_id' => $product['prod_id'],
                'prod_name' => $product['prod_name'],
                'prod_desc' => $product['prod_desc'] ?? '',
                'prod_price' => $product['prod_price'],
                'prod_img' => $product['prod_img'] ?? '',
                'category_name' => $product['category_name'] ?? 'Uncategorized',
                'is_available' => true
            );
        }
        
        echo json_encode([
            'success' => count($products) > 0,
            'products' => $products
        ]);
        exit;
    }

    // Handle cart saving
    if (isset($_POST) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (is_array($input)) {
            $_SESSION['cart'] = $input;
            echo json_encode(['success' => true]);
            exit;
        }
    }
    ?>
</body>
</html>
