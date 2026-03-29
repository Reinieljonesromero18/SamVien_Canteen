<?php
function getMealSuggestions($mysqli, $customer_id) {
    if (!$mysqli || !$customer_id) {
        return array();
    }

    try {
        $suggestions = array();

        // Get the customer's recent orders and their categories
        $recent_orders_query = "
            SELECT DISTINCT p.prod_cat_id, p.prod_id, o.created_at
            FROM rpos_orders o
            JOIN rpos_products p ON o.prod_id = p.prod_id
            WHERE o.customer_id = ?
            ORDER BY o.created_at DESC
            LIMIT 3";
        
        $stmt = $mysqli->prepare($recent_orders_query);
        if ($stmt) {
            $stmt->bind_param("s", $customer_id);
            $stmt->execute();
            $recent_orders = $stmt->get_result();
            
            while ($recent = $recent_orders->fetch_object()) {
                // Get similar products from the same category
                $similar_products_query = "
                    SELECT p.*, c.cat_name,
                        (SELECT COUNT(*) FROM rpos_orders WHERE prod_id = p.prod_id) as popularity
                    FROM rpos_products p
                    JOIN rpos_product_categories c ON p.prod_cat_id = c.cat_id
                    WHERE p.prod_status = 'Available'
                    AND p.prod_cat_id = ?
                    AND p.prod_id != ?
                    ORDER BY popularity DESC, RAND()
                    LIMIT 3";
                
                $stmt_similar = $mysqli->prepare($similar_products_query);
                if ($stmt_similar) {
                    $stmt_similar->bind_param("ii", $recent->prod_cat_id, $recent->prod_id);
                    $stmt_similar->execute();
                    $similar_result = $stmt_similar->get_result();
                    
                    $similar_products = array();
                    while ($similar = $similar_result->fetch_object()) {
                        $similar_products[] = $similar;
                    }
                    
                    // Get the main product details
                    $main_query = "
                        SELECT p.*, c.cat_name
                        FROM rpos_products p
                        JOIN rpos_product_categories c ON p.prod_cat_id = c.cat_id
                        WHERE p.prod_id = ?";
                    
                    $stmt_main = $mysqli->prepare($main_query);
                    if ($stmt_main) {
                        $stmt_main->bind_param("i", $recent->prod_id);
                        $stmt_main->execute();
                        $main_product = $stmt_main->get_result()->fetch_object();
                        
                        if ($main_product && !empty($similar_products)) {
                            $suggestions[] = array(
                                'main' => $main_product,
                                'related' => $similar_products,
                                'ordered_date' => $recent->created_at
                            );
                        }
                    }
                }
            }
        }

        // If we don't have enough suggestions based on recent orders
        $category_query = "
            SELECT c.cat_id, c.cat_name, COUNT(*) as order_count
            FROM rpos_orders o
            JOIN rpos_products p ON o.prod_id = p.prod_id
            JOIN rpos_product_categories c ON p.prod_cat_id = c.cat_id
            WHERE o.customer_id = ?
            GROUP BY c.cat_id, c.cat_name
            ORDER BY order_count DESC
            LIMIT 3";

        $stmt = $mysqli->prepare($category_query);
        if (!$stmt) {
            throw new Exception($mysqli->error);
        }

        $stmt->bind_param("s", $customer_id);
        $stmt->execute();
        $favorite_categories = $stmt->get_result();

        $category_ids = array();
        while ($category = $favorite_categories->fetch_object()) {
            $category_ids[] = $category->cat_id;
        }

        // If customer has order history
        if (!empty($category_ids)) {
            // For each favorite category
            foreach ($category_ids as $cat_id) {
                // Get a product from this category that the customer hasn't ordered yet
                $main_query = "
                    SELECT p.*, c.cat_name,
                        (SELECT COUNT(*) FROM rpos_orders WHERE prod_id = p.prod_id) as total_orders
                    FROM rpos_products p
                    JOIN rpos_product_categories c ON p.prod_cat_id = c.cat_id
                    WHERE p.prod_status = 'Available'
                    AND p.prod_cat_id = ?
                    AND p.prod_id NOT IN (
                        SELECT prod_id FROM rpos_orders WHERE customer_id = ?
                    )
                    ORDER BY total_orders DESC, RAND()
                    LIMIT 1";

                $stmt = $mysqli->prepare($main_query);
                if (!$stmt) {
                    continue;
                }
                
                $stmt->bind_param("is", $cat_id, $customer_id);
                $stmt->execute();
                $main_product = $stmt->get_result()->fetch_object();

                if ($main_product) {
                    // Get related products from the same category
                    $related_query = "
                        SELECT DISTINCT p.*, c.cat_name
                        FROM rpos_products p
                        JOIN rpos_product_categories c ON p.prod_cat_id = c.cat_id
                        WHERE p.prod_status = 'Available'
                        AND p.prod_cat_id = ?
                        AND p.prod_id != ?
                        ORDER BY (
                            SELECT COUNT(*) FROM rpos_orders WHERE prod_id = p.prod_id
                        ) DESC
                        LIMIT 2";

                    $stmt = $mysqli->prepare($related_query);
                    if ($stmt) {
                        $stmt->bind_param("ii", $cat_id, $main_product->prod_id);
                        $stmt->execute();
                        $related_result = $stmt->get_result();

                        $related_products = array();
                        while ($related = $related_result->fetch_object()) {
                            $related_products[] = $related;
                        }

                        $suggestions[] = array(
                            'main' => $main_product,
                            'related' => $related_products
                        );
                    }
                }
            }
        }

        // If we don't have enough suggestions based on recent orders, get popular items
        if (count($suggestions) < 3) {
            $remaining_needed = 3 - count($suggestions);
            
            // Get popular products from categories the customer hasn't tried yet
            $popular_query = "
                SELECT p.*, c.cat_name,
                    (SELECT COUNT(*) FROM rpos_orders WHERE prod_id = p.prod_id) as total_orders
                FROM rpos_products p
                JOIN rpos_product_categories c ON p.prod_cat_id = c.cat_id
                WHERE p.prod_status = 'Available'
                AND p.prod_cat_id NOT IN (
                    SELECT DISTINCT prod_cat_id 
                    FROM rpos_products p2 
                    JOIN rpos_orders o ON p2.prod_id = o.prod_id 
                    WHERE o.customer_id = ?
                )
                ORDER BY total_orders DESC, RAND()
                LIMIT ?";

            $stmt = $mysqli->prepare($popular_query);
            if ($stmt) {
                $stmt->bind_param("si", $customer_id, $remaining_needed);
                $stmt->execute();
                $result = $stmt->get_result();
                
                while ($product = $result->fetch_object()) {
                    // Get other popular products from the same category
                    $related_query = "
                        SELECT DISTINCT p.*, c.cat_name,
                            (SELECT COUNT(*) FROM rpos_orders WHERE prod_id = p.prod_id) as popularity
                        FROM rpos_products p
                        JOIN rpos_product_categories c ON p.prod_cat_id = c.cat_id
                        WHERE p.prod_status = 'Available'
                        AND p.prod_cat_id = ?
                        AND p.prod_id != ?
                        ORDER BY popularity DESC
                        LIMIT 3";

                    $stmt_related = $mysqli->prepare($related_query);
                    if ($stmt_related) {
                        $stmt_related->bind_param("ii", $product->prod_cat_id, $product->prod_id);
                        $stmt_related->execute();
                        $related_result = $stmt_related->get_result();

                        $related_products = array();
                        while ($related = $related_result->fetch_object()) {
                            $related_products[] = $related;
                        }

                        if (!empty($related_products)) {
                            $suggestions[] = array(
                                'main' => $product,
                                'related' => $related_products
                            );
                        }
                    }
                }
            }
            
            // If still not enough suggestions, get overall popular products
            if (count($suggestions) < 3) {
                $remaining_needed = 3 - count($suggestions);
                $fallback_query = "
                    SELECT p.*, c.cat_name,
                        (SELECT COUNT(*) FROM rpos_orders WHERE prod_id = p.prod_id) as total_orders
                    FROM rpos_products p
                    JOIN rpos_product_categories c ON p.prod_cat_id = c.cat_id
                    WHERE p.prod_status = 'Available'
                    ORDER BY total_orders DESC, RAND()
                    LIMIT ?";

                $stmt = $mysqli->prepare($fallback_query);
                if ($stmt) {
                    $stmt->bind_param("i", $remaining_needed);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    while ($product = $result->fetch_object()) {
                        // Get related products from same category
                        $related_query = "
                            SELECT DISTINCT p.*, c.cat_name,
                                (SELECT COUNT(*) FROM rpos_orders WHERE prod_id = p.prod_id) as popularity
                            FROM rpos_products p
                            JOIN rpos_product_categories c ON p.prod_cat_id = c.cat_id
                            WHERE p.prod_status = 'Available'
                            AND p.prod_cat_id = ?
                            AND p.prod_id != ?
                            ORDER BY popularity DESC
                            LIMIT 3";

                        $stmt_related = $mysqli->prepare($related_query);
                        if ($stmt_related) {
                            $stmt_related->bind_param("ii", $product->prod_cat_id, $product->prod_id);
                            $stmt_related->execute();
                            $related_result = $stmt_related->get_result();

                            $related_products = array();
                            while ($related = $related_result->fetch_object()) {
                                $related_products[] = $related;
                            }

                            if (!empty($related_products)) {
                                $suggestions[] = array(
                                    'main' => $product,
                                    'related' => $related_products
                                );
                            }
                        }
                    }
                }
            }
        }

        return $suggestions;

    } catch (Exception $e) {
        error_log("Error in getMealSuggestions: " . $e->getMessage());
        return array();
    }
}
?>