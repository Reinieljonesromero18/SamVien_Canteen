<?php
function getMealSuggestions($mysqli, $customer_id) {
    // Get current hour to determine meal time
    $current_hour = date('H');
    $meal_category = '';
    
    // Set meal category based on time
    if ($current_hour >= 6 && $current_hour < 10) {
        $meal_category = 'Breakfast';
    } elseif ($current_hour >= 11 && $current_hour < 14) {
        $meal_category = 'Lunch';
    } elseif ($current_hour >= 14 && $current_hour < 17) {
        $meal_category = 'Snacks';
    } elseif ($current_hour >= 17 && $current_hour < 21) {
        $meal_category = 'Dinner';
    }

    // Get customer's favorite meals and trending items
    $query = "SELECT p.*, c.cat_name,
              COUNT(DISTINCT o.order_id) as order_count 
              FROM rpos_products p 
              LEFT JOIN rpos_orders o ON p.prod_id = o.prod_id 
              LEFT JOIN rpos_product_categories c ON p.prod_cat_id = c.cat_id
              WHERE (o.customer_id = ? OR o.customer_id IS NULL)
              " . (!empty($meal_category) ? "AND c.cat_name LIKE '%$meal_category%'" : "") . "
              GROUP BY p.prod_id 
              ORDER BY order_count DESC, RAND()
              LIMIT 6";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $frequent_orders = $stmt->get_result();
    
    // Get related products (products often ordered together)
    $suggestions = array();
    while ($order = $frequent_orders->fetch_object()) {
        // Find products that other customers ordered along with this product
        $related_query = "SELECT DISTINCT p.prod_id, p.prod_name, p.prod_price, p.prod_img 
                         FROM rpos_products p 
                         JOIN rpos_orders o1 ON p.prod_id = o1.prod_id 
                         WHERE o1.customer_id IN (
                             SELECT DISTINCT customer_id 
                             FROM rpos_orders 
                             WHERE prod_id = ? 
                             AND customer_id != ?
                         )
                         AND p.prod_id != ?
                         LIMIT 2";
        
        $stmt = $mysqli->prepare($related_query);
        $stmt->bind_param('iii', $order->prod_id, $customer_id, $order->prod_id);
        $stmt->execute();
        $related_products = $stmt->get_result();
        
        // Get the original frequently ordered product details
        $prod_query = "SELECT * FROM rpos_products WHERE prod_id = ?";
        $stmt = $mysqli->prepare($prod_query);
        $stmt->bind_param('i', $order->prod_id);
        $stmt->execute();
        $main_product = $stmt->get_result()->fetch_object();
        
        if ($main_product) {
            $combo = array(
                'main' => $main_product,
                'related' => array()
            );
            
            while ($related = $related_products->fetch_object()) {
                $combo['related'][] = $related;
            }
            
            $suggestions[] = $combo;
        }
    }
    
    return $suggestions;
}
?>