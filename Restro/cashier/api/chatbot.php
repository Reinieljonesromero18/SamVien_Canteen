<?php
session_start();
require_once('../config/config.php');

header('Content-Type: application/json');

// Get the POST data
$data = json_decode(file_get_contents('php://input'), true);
$message = strtolower($data['message']);

// Function to check if the query is within cashier scope
function isWithinScope($message) {
    $keywords = [
        // Order Management
        'order', 'payment', 'receipt', 'refund', 'void', 'transaction',
        'pending', 'completed', 'processing', 'status', 'total',
        
        // Receipt Related
        'print receipt', 'reprint', 'last receipt', 'receipt number',
        'invoice', 'bill', 'tax', 'discount', 'void receipt',
        
        // Customer Related
        'customer', 'queue', 'waiting', 'service', 'complaint',
        
        // Product Related
        'menu', 'price', 'availability', 'stock', 'inventory',
        'product', 'item', 'category', 'special', 'discount',
        
        // Payment Related
        'payment', 'cash', 'change', 'balance', 'void payment',
        'refund', 'partial payment', 'split bill',
        
        // Report Related
        'sales', 'report', 'summary', 'daily', 'shift',
        'transactions', 'history', 'audit',
        
        // Help Related
        'help', 'guide', 'how to', 'where', 'what', 'when'
    ];
    
    foreach ($keywords as $keyword) {
        if (strpos($message, $keyword) !== false) {
            return true;
        }
    }
    return false;
}

// Function to get receipt details
function getReceiptDetails($mysqli, $receipt_number = null) {
    if ($receipt_number) {
        $stmt = $mysqli->prepare("
            SELECT 
                p.pay_id,
                p.pay_code as receipt_number,
                p.pay_amt as total_amount,
                p.created_at as payment_date,
                o.order_code,
                o.prod_name,
                o.prod_price,
                o.prod_qty,
                c.customer_name
            FROM rpos_payments p
            JOIN rpos_orders o ON p.order_code = o.order_code
            LEFT JOIN rpos_customers c ON o.customer_id = c.customer_id
            WHERE p.pay_code = ?
            ORDER BY p.created_at DESC
        ");
        $stmt->bind_param("s", $receipt_number);
    } else {
        $stmt = $mysqli->prepare("
            SELECT 
                p.pay_id,
                p.pay_code as receipt_number,
                p.pay_amt as total_amount,
                p.created_at as payment_date,
                o.order_code,
                o.prod_name,
                o.prod_price,
                o.prod_qty,
                c.customer_name
            FROM rpos_payments p
            JOIN rpos_orders o ON p.order_code = o.order_code
            LEFT JOIN rpos_customers c ON o.customer_id = c.customer_id
            ORDER BY p.created_at DESC
            LIMIT 1
        ");
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Function to get daily summary
function getDailySummary($mysqli) {
    $summary = [];
    
    // Get today's total sales
    $stmt = $mysqli->prepare("
        SELECT 
            COUNT(DISTINCT pay_id) as total_transactions,
            SUM(pay_amt) as total_sales
        FROM rpos_payments
        WHERE DATE(created_at) = CURDATE()
    ");
    $stmt->execute();
    $summary['sales'] = $stmt->get_result()->fetch_object();
    
    // Get today's popular items
    $stmt = $mysqli->prepare("
        SELECT 
            o.prod_name,
            COUNT(*) as order_count,
            SUM(o.prod_qty) as total_quantity
        FROM rpos_orders o
        WHERE DATE(o.created_at) = CURDATE()
        GROUP BY o.prod_name
        ORDER BY order_count DESC
        LIMIT 3
    ");
    $stmt->execute();
    $summary['popular_items'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Get pending orders
    $stmt = $mysqli->prepare("
        SELECT COUNT(*) as count
        FROM rpos_orders
        WHERE DATE(created_at) = CURDATE()
        AND order_status = ''
    ");
    $stmt->execute();
    $summary['pending_orders'] = $stmt->get_result()->fetch_object()->count;
    
    return $summary;
}

// Function to format currency
function formatPrice($amount) {
    return '₱' . number_format($amount, 2);
}

// Function to get appropriate response
function getResponse($mysqli, $message) {
    // Receipt Related Queries
    if (strpos($message, 'receipt') !== false) {
        if (strpos($message, 'last') !== false || strpos($message, 'recent') !== false) {
            $receipt = getReceiptDetails($mysqli);
            if (!empty($receipt)) {
                $receipt = $receipt[0];
                return "Latest Receipt Details:\n" .
                       "Receipt #: {$receipt['receipt_number']}\n" .
                       "Amount: " . formatPrice($receipt['total_amount']) . "\n" .
                       "Date: " . date('F j, Y g:i A', strtotime($receipt['payment_date'])) . "\n" .
                       "Customer: " . ($receipt['customer_name'] ?? 'Walk-in') . "\n" .
                       "Items: {$receipt['prod_name']} (x{$receipt['prod_qty']})";
            }
            return "No recent receipts found.";
        }
        
        // Search specific receipt
        if (preg_match('/(?:receipt|number|#)\s*(\d+)/', $message, $matches)) {
            $receipt = getReceiptDetails($mysqli, $matches[1]);
            if (!empty($receipt)) {
                $receipt = $receipt[0];
                return "Receipt Details:\n" .
                       "Receipt #: {$receipt['receipt_number']}\n" .
                       "Amount: " . formatPrice($receipt['total_amount']) . "\n" .
                       "Date: " . date('F j, Y g:i A', strtotime($receipt['payment_date'])) . "\n" .
                       "Customer: " . ($receipt['customer_name'] ?? 'Walk-in') . "\n" .
                       "Items: {$receipt['prod_name']} (x{$receipt['prod_qty']})";
            }
            return "Receipt not found.";
        }
    }
    
    // Daily Summary
    if (strpos($message, 'summary') !== false || strpos($message, 'today') !== false || 
        strpos($message, 'sales') !== false) {
        $summary = getDailySummary($mysqli);
        $response = "Today's Summary:\n\n";
        $response .= "💰 Sales: " . formatPrice($summary['sales']->total_sales ?? 0) . "\n";
        $response .= "🧾 Transactions: {$summary['sales']->total_transactions}\n";
        $response .= "⏳ Pending Orders: {$summary['pending_orders']}\n\n";
        
        if (!empty($summary['popular_items'])) {
            $response .= "📊 Top Selling Items Today:\n";
            foreach ($summary['popular_items'] as $item) {
                $response .= "- {$item['prod_name']} (Ordered {$item['total_quantity']} times)\n";
            }
        }
        return $response;
    }
    
    // How to print receipt
    if (strpos($message, 'how') !== false && strpos($message, 'print') !== false) {
        return "To print a receipt:\n" .
               "1. Go to 'Orders' in the sidebar\n" .
               "2. Find the order you want to print\n" .
               "3. Click the printer icon next to the order\n" .
               "4. Select your printer and click Print\n\n" .
               "To reprint a receipt, go to 'Receipts' and search by receipt number.";
    }
    
    // Help with payments
    if (strpos($message, 'payment') !== false || strpos($message, 'pay') !== false) {
        if (strpos($message, 'how') !== false) {
            return "To process a payment:\n" .
                   "1. Select the order from 'Orders'\n" .
                   "2. Click 'Process Payment'\n" .
                   "3. Enter the amount received\n" .
                   "4. Confirm payment\n" .
                   "5. Print receipt\n\n" .
                   "The system will automatically calculate change.";
        }
        
        if (strpos($message, 'void') !== false || strpos($message, 'cancel') !== false) {
            return "To void a payment, please contact the administrator. Only administrators have permission to void transactions.";
        }
    }
    
    // Default help message
    if (strpos($message, 'help') !== false || strpos($message, 'guide') !== false) {
        return "I can help you with:\n\n" .
               "1. Receipt Information\n" .
               "   - View latest receipt\n" .
               "   - Search receipt by number\n" .
               "   - Print/reprint receipts\n\n" .
               "2. Daily Summary\n" .
               "   - Today's sales\n" .
               "   - Popular items\n" .
               "   - Pending orders\n\n" .
               "3. Payment Processing\n" .
               "   - How to process payments\n" .
               "   - Payment status\n\n" .
               "What would you like to know about?";
    }
    
    // Default response
    return "I can help you with receipts, payments, daily summary, and other cashier-related tasks. Type 'help' to see what I can do.";
}

// Process the request
if (isWithinScope($message)) {
    try {
        $response = getResponse($mysqli, $message);
        echo json_encode(['status' => 'success', 'response' => $response]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'response' => 'Sorry, I encountered an error processing your request.']);
    }
} else {
    echo json_encode([
        'status' => 'error', 
        'response' => 'I can only help with cashier-related tasks like receipts, payments, and daily summaries. Please ask about these topics.'
    ]);
}
?>