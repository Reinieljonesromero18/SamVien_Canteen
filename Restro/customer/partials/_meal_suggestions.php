<?php
require_once(__DIR__ . '/../config/meal_functions.php');

if (!isset($mysqli) || !isset($_SESSION['customer_id'])) {
    echo '<p class="text-danger">Error: Could not load meal suggestions. Please try again later.</p>';
    return;
}

$suggestions = getMealSuggestions($mysqli, $_SESSION['customer_id']);
?>
<div class="modal fade" id="mealSuggestionsModal" tabindex="-1" role="dialog" aria-labelledby="mealSuggestionsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="mealSuggestionsModalLabel">
                    <i class="fas fa-lightbulb text-warning"></i> Personalized Meal Suggestions
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <?php if (!empty($suggestions)): ?>
                    <?php foreach ($suggestions as $combo): 
                        $main_product = $combo['main'];
                        $ordered_date = isset($combo['ordered_date']) ? date('F j, Y', strtotime($combo['ordered_date'])) : null;
                    ?>
                        <div class="suggestion-card mb-4">
                            <div class="card shadow-hover">
                                <div class="card-body">
                                    <?php if ($ordered_date): ?>
                                        <div class="recent-order-badge mb-3">
                                            <i class="fas fa-history"></i> You ordered this on <?php echo $ordered_date; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="main-product">
                                                <div class="product-image-wrapper">
                                                    <img src="../admin/assets/img/products/<?php echo htmlspecialchars($main_product->prod_img ?? 'default.jpg'); ?>" 
                                                         class="img-fluid rounded product-image" 
                                                         alt="<?php echo htmlspecialchars($main_product->prod_name); ?>"
                                                         loading="lazy"
                                                         onerror="this.src='../admin/assets/img/products/default.jpg'">
                                                </div>
                                                <div class="product-info">
                                                    <h5 class="mt-3"><?php echo htmlspecialchars($main_product->prod_name); ?></h5>
                                                    <p class="text-muted mb-2"><?php echo htmlspecialchars($main_product->prod_desc ?? ''); ?></p>
                                                    <h6 class="text-primary">₱<?php echo number_format($main_product->prod_price, 2); ?></h6>
                                                </div>
                                                <a href="make_oder.php?prod_id=<?php echo (int)$main_product->prod_id; ?>" 
                                                   class="btn btn-primary btn-block mt-3">
                                                   <i class="fas fa-shopping-cart"></i> Order Now
                                                </a>
                                            </div>
                                        </div>
                                        <?php if (!empty($combo['related'])): ?>
                                            <div class="col-md-8">
                                                <h6 class="text-muted mb-3">
                                                    <i class="fas fa-utensils"></i> 
                                                    More from <?php echo htmlspecialchars($main_product->cat_name); ?>:
                                                </h6>
                                                <div class="row">
                                                    <?php foreach ($combo['related'] as $related): ?>
                                                        <div class="col-md-4">
                                                            <div class="related-product">
                                                                <div class="product-image-wrapper">
                                                                    <img src="../admin/assets/img/products/<?php echo htmlspecialchars($related->prod_img ?? 'default.jpg'); ?>" 
                                                                         class="img-fluid rounded product-image" 
                                                                         alt="<?php echo htmlspecialchars($related->prod_name); ?>"
                                                                         loading="lazy"
                                                                         onerror="this.src='../admin/assets/img/products/default.jpg'">
                                                                </div>
                                                                <div class="product-info">
                                                                    <h6 class="mt-2"><?php echo htmlspecialchars($related->prod_name); ?></h6>
                                                                    <p class="text-muted small mb-1"><?php echo htmlspecialchars(substr($related->prod_desc ?? '', 0, 50) . (strlen($related->prod_desc ?? '') > 50 ? '...' : '')); ?></p>
                                                                    <p class="text-primary mb-2">₱<?php echo number_format($related->prod_price, 2); ?></p>
                                                                    <a href="make_oder.php?prod_id=<?php echo (int)$related->prod_id; ?>" 
                                                                       class="btn btn-outline-primary btn-sm">
                                                                       Order This Instead
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">No suggestions available yet. Keep ordering to get personalized recommendations!</p>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
.suggestion-card {
    transition: transform 0.3s ease;
}

.suggestion-card:hover {
    transform: translateY(-5px);
}

.shadow-hover {
    transition: box-shadow 0.3s ease;
}

.shadow-hover:hover {
    box-shadow: 0 8px 16px rgba(0,0,0,0.1) !important;
}

.product-image-wrapper {
    position: relative;
    overflow: hidden;
    border-radius: 8px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.product-image {
    width: 100%;
    height: 180px;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.product-image:hover {
    transform: scale(1.05);
}

.main-product, .related-product {
    text-align: center;
    background: white;
    border-radius: 8px;
    padding: 10px;
    height: 100%;
}

.product-info {
    padding: 10px 0;
}

.recent-order-badge {
    background: #e8f4ff;
    color: #2196F3;
    padding: 8px 15px;
    border-radius: 20px;
    display: inline-block;
    font-size: 0.9em;
}

.recent-order-badge i {
    margin-right: 5px;
}

.modal-content {
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(10px);
    border: none;
    border-radius: 15px;
}

.modal-header {
    border-bottom: 2px solid #f8f9fe;
    padding: 20px 30px;
}

.modal-body {
    padding: 30px;
}

.modal-footer {
    border-top: 2px solid #f8f9fe;
    padding: 20px 30px;
}

.btn-outline-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

@media (max-width: 768px) {
    .product-image {
        height: 140px;
    }
    
    .related-product {
        margin-bottom: 20px;
    }
    
    .modal-body {
        padding: 15px;
    }
}
</style>

<script>
function initializeMealSuggestions() {
    try {
        if (!localStorage.getItem('lastSuggestionShow') || 
            Date.now() - localStorage.getItem('lastSuggestionShow') > 24 * 60 * 60 * 1000) {
            $('#mealSuggestionsModal').modal({
                keyboard: true,
                backdrop: true,
                show: true
            });
            localStorage.setItem('lastSuggestionShow', Date.now());
        }
    } catch (e) {
        console.error('Error initializing meal suggestions:', e);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    setTimeout(initializeMealSuggestions, 500);
});
</script>
