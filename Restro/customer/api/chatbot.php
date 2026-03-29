<?php
session_start();
require_once('../config/config.php');

header('Content-Type: application/json');

// Get the POST data
$data = json_decode(file_get_contents('php://input'), true);
$message = strtolower($data['message']);

// Function to check if the query is within scope
function isWithinScope($message) {
    $keywords = [
        // Menu and Order Related
        'menu', 'order', 'food', 'price', 'payment', 'delivery',
        'hours', 'location', 'contact', 'reservation', 'special',
        'discount', 'available', 'today', 'schedule', 'opening',
        'closing', 'status', 'balance',
        
        // Account & Profile Related
        'account', 'profile', 'password', 'change', 'update', 'edit',
        'information', 'details', 'settings',
        
        // Dashboard Features
        'dashboard', 'recommendation', 'suggestions', 'recent',
        'history', 'reports', 'statistics', 'overview', 'summary',
        'total', 'spending', 'orders', 'receipts',
        
        // Navigation Help
        'how', 'where', 'find', 'access', 'view', 'see', 'check',
        'navigate', 'help', 'guide', 'tutorial', 'explain',
        
        // Feature-specific
        'make order', 'place order', 'cancel order', 'modify order',
        'track order', 'order history', 'payment history',
        'recommended meals', 'favorites', 'popular'
    ];
    
    foreach ($keywords as $keyword) {
        if (strpos($message, $keyword) !== false) {
            return true;
        }
    }
    return false;
}

// Function to get personalized product recommendations
function getProductRecommendations($mysqli, $customer_id) {
    // Get customer's order history to find preferences
    $stmt = $mysqli->prepare("
        SELECT 
            p.prod_id,
            p.prod_name,
            p.prod_desc,
            p.prod_price,
            COUNT(*) as order_count
        FROM rpos_orders o
        JOIN rpos_products p ON o.prod_name = p.prod_name
        WHERE o.customer_id = ? AND p.prod_status = 'Available'
        GROUP BY p.prod_id
        ORDER BY order_count DESC, p.prod_price ASC
        LIMIT 3
    ");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $recommendations = [];
    while ($row = $result->fetch_object()) {
        $recommendations[] = $row;
    }
    
    // If no order history, get popular products
    if (empty($recommendations)) {
        $stmt = $mysqli->prepare("
            SELECT 
                p.prod_id,
                p.prod_name,
                p.prod_desc,
                p.prod_price,
                COUNT(*) as order_count
            FROM rpos_orders o
            JOIN rpos_products p ON o.prod_name = p.prod_name
            WHERE p.prod_status = 'Available'
            GROUP BY p.prod_id
            ORDER BY order_count DESC, p.prod_price ASC
            LIMIT 3
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_object()) {
            $recommendations[] = $row;
        }
    }
    
    return $recommendations;
}

// Function to get recent orders
function getRecentOrders($mysqli, $customer_id) {
    $stmt = $mysqli->prepare("
        SELECT 
            order_code,
            prod_name,
            prod_qty,
            prod_price,
            order_status,
            created_at
        FROM rpos_orders 
        WHERE customer_id = ?
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->bind_param('s', $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $orders = [];
    while ($row = $result->fetch_object()) {
        $orders[] = $row;
    }
    
    return $orders;
}

// Function to format currency
function formatPrice($amount) {
    return '₱' . number_format($amount, 2);
}

// Function to get appropriate response
function getResponse($mysqli, $message) {
    // Get customer ID from session
    $customer_id = $_SESSION['customer_id'];
    
    // Dashboard Overview
    if (strpos($message, 'dashboard') !== false || strpos($message, 'overview') !== false) {
        return "Your dashboard shows your key information including available menu items, total orders, and money spent. You can also see your recommended meals, recent orders, and payment history.";
    }
    
    // Recommendations/Suggestions
    if (strpos($message, 'recommend') !== false || strpos($message, 'suggestion') !== false) {
        $recommendations = getProductRecommendations($mysqli, $customer_id);
        
        if (!empty($recommendations)) {
            $response = "Based on your preferences, I recommend:\n\n";
            foreach ($recommendations as $product) {
                $response .= "🍽️ {$product->prod_name}\n";
                $response .= "   {$product->prod_desc}\n";
                $response .= "   Price: " . formatPrice($product->prod_price) . "\n\n";
            }
            return $response;
        } else {
            return "I don't have any recommendations yet. Try ordering some items first!";
        }
    }
    
    // How to Make an Order
    if ((strpos($message, 'how') !== false || strpos($message, 'where') !== false) && 
        (strpos($message, 'order') !== false || strpos($message, 'buy') !== false)) {
        return "To place an order: 1) Click 'Make Order' in the sidebar 2) Select your desired category 3) Choose your items 4) Specify quantity 5) Confirm your order. You can track your order status in the 'Orders' section.";
    }
    
    // Profile Management
    if (strpos($message, 'profile') !== false || strpos($message, 'account') !== false) {
        if (strpos($message, 'change') !== false || strpos($message, 'update') !== false) {
            return "To update your profile: Click your name in the top-right corner → Select 'Change Profile'. You can update your name, email, and password there.";
        }
        return "Your profile contains your personal information and account settings. Access it by clicking your name in the top-right corner.";
    }
    
    // Order History and Reports
    if (strpos($message, 'history') !== false || strpos($message, 'report') !== false || 
        (strpos($message, 'recent') !== false && strpos($message, 'order') !== false)) {
        
        if (strpos($message, 'payment') !== false) {
            $stmt = $mysqli->prepare("SELECT COUNT(*) as count FROM rpos_payments WHERE customer_id = ?");
            $stmt->bind_param('s', $customer_id);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_object();
            return "Your payment history shows all your transactions. You have made {$result->count} payments so far. View detailed reports in the 'Payment Reports' section.";
        }
        
        if (strpos($message, 'order') !== false) {
            if (strpos($message, 'recent') !== false) {
                $orders = getRecentOrders($mysqli, $customer_id);
                
                if (!empty($orders)) {
                    $response = "Here are your recent orders:\n\n";
                    foreach ($orders as $order) {
                        $response .= "📝 Order #{$order->order_code}\n";
                        $response .= "   Item: {$order->prod_name}\n";
                        $response .= "   Quantity: {$order->prod_qty}\n";
                        $response .= "   Price: " . formatPrice($order->prod_price) . "\n";
                        $response .= "   Status: " . ($order->order_status ?: 'Pending') . "\n";
                        $response .= "   Date: " . date('F j, Y g:i A', strtotime($order->created_at)) . "\n\n";
                    }
                    return $response;
                } else {
                    return "You haven't placed any orders yet. Would you like to see our menu?";
                }
            } else {
                $stmt = $mysqli->prepare("SELECT COUNT(*) as count FROM rpos_orders WHERE customer_id = ?");
                $stmt->bind_param('s', $customer_id);
                $stmt->execute();
                $result = $stmt->get_result()->fetch_object();
                return "You can view your complete order history in the 'Orders Reports' section. You have placed {$result->count} orders in total.";
            }
        }
    }
    
    // Menu and Food Items
    if (strpos($message, 'menu') !== false || strpos($message, 'food') !== false) {
        $stmt = $mysqli->prepare("SELECT COUNT(*) as count FROM rpos_products WHERE prod_status = 'Available'");
        $stmt->execute();
        $result = $stmt->get_result()->fetch_object();
        return "We currently have {$result->count} items available. You can browse them by category in the 'Make Order' section. Each item shows its price, description, and availability status.";
    }
    
    // Order Status
    if (strpos($message, 'status') !== false && strpos($message, 'order') !== false) {
        $stmt = $mysqli->prepare("SELECT 
            COUNT(CASE WHEN order_status = '' THEN 1 END) as pending,
            COUNT(CASE WHEN order_status = 'Paid' THEN 1 END) as completed
            FROM rpos_orders WHERE customer_id = ?");
        $stmt->bind_param('s', $customer_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_object();
        return "You have {$result->pending} pending and {$result->completed} completed orders. Check 'Orders' for real-time status updates.";
    }
    
    // Payment Information
    if (strpos($message, 'payment') !== false || strpos($message, 'spending') !== false) {
        $stmt = $mysqli->prepare("SELECT 
            SUM(pay_amt) as total,
            COUNT(*) as count,
            MAX(created_at) as last_payment
            FROM rpos_payments WHERE customer_id = ?");
        $stmt->bind_param('s', $customer_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_object();
        $total = $result->total ?? 0;
        $last_date = $result->last_payment ? date('F j, Y', strtotime($result->last_payment)) : 'N/A';
        return "Your total spending is ₱" . number_format($total, 2) . ". You've made {$result->count} payments, with your last payment on {$last_date}. View detailed payment history in 'Payment Reports'.";
    }
    
    // Help with Navigation
    if (strpos($message, 'find') !== false || strpos($message, 'where') !== false) {
        $features = [
            'order' => 'Click "Make Order" in the sidebar to start ordering food',
            'payment' => 'Access "Payments" in the sidebar to view your payment history',
            'report' => 'Find detailed reports under "Orders Reports" and "Payments Reports"',
            'profile' => 'Click your name in the top-right corner to access your profile settings'
        ];
        
        foreach ($features as $key => $value) {
            if (strpos($message, $key) !== false) {
                return $value;
            }
        }
    }
    
    // General Information
    if (strpos($message, 'help') !== false || strpos($message, 'guide') !== false) {
        return "I can help you with:\n\n" .
               "1. Placing and tracking orders\n" .
               "2. Checking payment history\n" .
               "3. Getting personalized meal recommendations\n" .
               "4. Viewing your recent orders\n" .
               "5. Updating your profile\n" .
               "6. Navigating the dashboard\n\n" .
               "Try asking me things like:\n" .
               "- 'What do you recommend?'\n" .
               "- 'Show my recent orders'\n" .
               "- 'Help me make an order'\n" .
               "What would you like to know more about?";
    }
    
    // Default response
    return "I can help you with orders, payments, account settings, and navigating the dashboard. Please ask specific questions about these features!";
}
// Check if query is within scope
if (isWithinScope($message)) {
    try {
        $response = getResponse($mysqli, $message);
        echo json_encode(['status' => 'success', 'response' => $response]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'response' => 'Sorry, I encountered an error processing your request.']);
    }
} else {
    echo json_encode(['status' => 'error', 'response' => 'This is beyond your limit.']);
}