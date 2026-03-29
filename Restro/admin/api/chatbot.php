<?php
session_start();
require_once('../config/config.php');

header('Content-Type: application/json');

// Get the POST data
$data = json_decode(file_get_contents('php://input'), true);
$message = strtolower($data['message']);

// Initialize or get chat context from session
if (!isset($_SESSION['chat_context'])) {
    $_SESSION['chat_context'] = [
        'last_topic' => null,
        'conversation_history' => [],
        'pending_questions' => []
    ];
}

// Natural Language Processing functions
class NLP {
    private static $intents = [
        'system_overview' => [
            'patterns' => [
                'overview', 'system', 'statistics', 'status', 'summary', 
                'how is', 'performance', 'dashboard', 'health', 'report'
            ],
            'keywords' => [
                'show', 'get', 'give', 'display', 'tell', 'what is', 
                'how are', 'check'
            ]
        ],
        'user_management' => [
            'patterns' => [
                'user', 'staff', 'employee', 'account', 'admin', 'cashier',
                'profile', 'member', 'team', 'personnel'
            ],
            'keywords' => [
                'find', 'search', 'list', 'show', 'manage', 'add', 'remove',
                'update', 'who', 'where', 'when'
            ]
        ],
        'sales_analysis' => [
            'patterns' => [
                'sales', 'revenue', 'profit', 'income', 'earning', 'money',
                'transaction', 'financial', 'performance', 'trend'
            ],
            'keywords' => [
                'how much', 'total', 'report', 'analyze', 'compare',
                'show me', 'calculate', 'sum up'
            ]
        ],
        'inventory_management' => [
            'patterns' => [
                'inventory', 'stock', 'product', 'item', 'menu', 'supply',
                'available', 'quantity', 'level', 'storage'
            ],
            'keywords' => [
                'check', 'status', 'level', 'count', 'remaining', 'running low',
                'availability', 'how many'
            ]
        ],
        'customer_insight' => [
            'patterns' => [
                'customer', 'client', 'patron', 'guest', 'feedback',
                'complaint', 'satisfaction', 'review', 'rating'
            ],
            'keywords' => [
                'what do', 'how many', 'feedback', 'think', 'like',
                'prefer', 'popular', 'favorite'
            ]
        ],
        'order_management' => [
            'patterns' => [
                'order', 'purchase', 'transaction', 'payment', 'receipt',
                'delivery', 'service', 'processing'
            ],
            'keywords' => [
                'status', 'track', 'where is', 'when', 'how long',
                'completed', 'pending', 'process'
            ]
        ]
    ];

    public static function classifyIntent($message) {
        $scores = [];
        foreach (self::$intents as $intent => $rules) {
            $score = 0;
            foreach ($rules['patterns'] as $pattern) {
                if (strpos($message, $pattern) !== false) $score += 2;
            }
            foreach ($rules['keywords'] as $keyword) {
                if (strpos($message, $keyword) !== false) $score += 1;
            }
            $scores[$intent] = $score;
        }

        arsort($scores);
        $top_intent = key($scores);
        $confidence = current($scores) / (count(self::$intents[$top_intent]['patterns']) * 2 + count(self::$intents[$top_intent]['keywords']));

        return [
            'intent' => $top_intent,
            'confidence' => $confidence,
            'all_scores' => $scores
        ];
    }

    public static function extractEntities($message) {
        $entities = [];

        // Time periods
        $time_patterns = [
            'today' => ['today', 'now', 'current'],
            'yesterday' => ['yesterday', 'last day'],
            'this week' => ['this week', 'current week'],
            'last week' => ['last week', 'previous week'],
            'this month' => ['this month', 'current month'],
            'last month' => ['last month', 'previous month'],
            'custom' => ['last \d+ days', 'past \d+ weeks', 'previous \d+ months']
        ];

        foreach ($time_patterns as $period => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match("/\b($pattern)\b/i", $message, $matches)) {
                    $entities['time_period'] = $period;
                    if ($period === 'custom') {
                        preg_match('/\d+/', $matches[1], $num);
                        $entities['time_value'] = $num[0];
                    }
                    break 2;
                }
            }
        }

        // Amount ranges
        if (preg_match('/(\d+)\s*(?:to|-)\s*(\d+)/', $message, $matches)) {
            $entities['amount_range'] = [
                'min' => $matches[1],
                'max' => $matches[2]
            ];
        }

        // Products
        if (preg_match('/(?:product|item|menu item|dish)(?:\s+called|\s+named)?\s+["\']?([^"\']+)["\']?/i', $message, $matches)) {
            $entities['product_name'] = trim($matches[1]);
        }

        // Categories
        if (preg_match('/(?:category|type|group)(?:\s+called|\s+named)?\s+["\']?([^"\']+)["\']?/i', $message, $matches)) {
            $entities['category_name'] = trim($matches[1]);
        }

        // Users
        if (preg_match('/(?:user|staff|employee|cashier)(?:\s+called|\s+named)?\s+["\']?([^"\']+)["\']?/i', $message, $matches)) {
            $entities['user_name'] = trim($matches[1]);
        }

        return $entities;
    }

    public static function analyzeSentiment($message) {
        $sentiments = [
            'positive' => [
                'good', 'great', 'excellent', 'amazing', 'wonderful', 'fantastic',
                'perfect', 'thank', 'thanks', 'helpful', 'well', 'appreciate',
                'awesome', 'love', 'best', 'nice', 'clear', 'pleased'
            ],
            'negative' => [
                'bad', 'poor', 'terrible', 'awful', 'horrible', 'wrong',
                'not working', 'error', 'issue', 'problem', 'difficult',
                'confused', 'unclear', 'hate', 'worst', 'failed'
            ],
            'neutral' => [
                'okay', 'ok', 'fine', 'alright', 'so-so', 'moderate',
                'average', 'normal', 'standard', 'regular'
            ]
        ];

        $scores = ['positive' => 0, 'negative' => 0, 'neutral' => 0];

        foreach ($sentiments as $type => $words) {
            foreach ($words as $word) {
                if (strpos($message, $word) !== false) {
                    $scores[$type]++;
                }
            }
        }

        // Determine overall sentiment
        $max_score = max($scores);
        $sentiment = array_search($max_score, $scores);

        // If no clear sentiment is found, default to neutral
        if ($max_score == 0) {
            $sentiment = 'neutral';
        }

        return [
            'sentiment' => $sentiment,
            'scores' => $scores,
            'strength' => $max_score
        ];
    }

    public static function generateFollowUp($intent, $entities, $sentiment) {
        $follow_ups = [
            'system_overview' => [
                'Would you like to see more detailed statistics for any specific area?',
                'Shall I break down these numbers by time period?',
                'Would you like to compare these metrics with previous periods?'
            ],
            'user_management' => [
                'Would you like to see the user\'s recent activities?',
                'Should I show you the performance metrics for this user?',
                'Would you like to see related staff members?'
            ],
            'sales_analysis' => [
                'Would you like to see the breakdown by product category?',
                'Shall I show you the trending products?',
                'Would you like to compare with previous period?'
            ],
            'inventory_management' => [
                'Would you like to see items that need restocking?',
                'Shall I show you the sales velocity for these items?',
                'Would you like to see related products?'
            ]
        ];

        if (isset($follow_ups[$intent])) {
            return $follow_ups[$intent][array_rand($follow_ups[$intent])];
        }

        return null;
    }
}

// Function to check if the query is within admin scope
function isWithinScope($message) {
    $keywords = [
        // System Management
        'system', 'settings', 'configuration', 'backup', 'restore',
        'log', 'audit', 'performance', 'maintenance', 'update',
        
        // User Management
        'user', 'staff', 'cashier', 'employee', 'account',
        'permission', 'role', 'access', 'credential', 'admin',
        
        // Sales & Revenue
        'sales', 'revenue', 'profit', 'income', 'expense',
        'transaction', 'report', 'analytics', 'statistics', 'trend',
        
        // Inventory & Products
        'inventory', 'product', 'stock', 'category', 'item',
        'menu', 'price', 'discount', 'availability', 'supplier',
        
        // Customer Management
        'customer', 'client', 'feedback', 'complaint', 'review',
        'loyalty', 'membership', 'vip', 'blacklist', 'history',
        
        // Order Management
        'order', 'payment', 'refund', 'void', 'cancel',
        'pending', 'processing', 'completed', 'failed', 'status',
        
        // Security
        'security', 'password', 'encryption', 'backup', 'restore',
        'log', 'activity', 'monitor', 'alert', 'warning'
    ];
    
    foreach ($keywords as $keyword) {
        if (strpos($message, $keyword) !== false) {
            return true;
        }
    }
    return false;
}

// Function to get system statistics
function getSystemStats($mysqli) {
    $stats = [];
    
    // Get total users by role
    $roles_query = "
        SELECT user_type as role, COUNT(*) as count
        FROM rpos_users
        GROUP BY user_type";
    $result = $mysqli->query($roles_query);
    $stats['users'] = [];
    while ($row = $result->fetch_object()) {
        $stats['users'][$row->role] = $row->count;
    }
    
    // Get sales statistics
    $sales_query = "
        SELECT 
            COUNT(*) as total_transactions,
            SUM(pay_amt) as total_revenue,
            COUNT(DISTINCT customer_id) as unique_customers
        FROM rpos_payments
        WHERE MONTH(created_at) = MONTH(CURRENT_DATE())
        AND YEAR(created_at) = YEAR(CURRENT_DATE())";
    $stats['sales'] = $mysqli->query($sales_query)->fetch_object();
    
    // Get product statistics
    $products_query = "
        SELECT 
            COUNT(*) as total_products,
            COUNT(CASE WHEN prod_status = 'Available' THEN 1 END) as available_products,
            COUNT(DISTINCT prod_cat_id) as categories
        FROM rpos_products";
    $stats['products'] = $mysqli->query($products_query)->fetch_object();
    
    // Get today's statistics
    $today_query = "
        SELECT 
            COUNT(*) as orders,
            SUM(prod_price * prod_qty) as revenue
        FROM rpos_orders
        WHERE DATE(created_at) = CURDATE()";
    $stats['today'] = $mysqli->query($today_query)->fetch_object();
    
    return $stats;
}

// Function to get user activities
function getUserActivities($mysqli, $limit = 5) {
    $query = "
        SELECT 
            u.user_name,
            u.user_type,
            o.order_code,
            o.prod_name,
            o.prod_price,
            o.prod_qty,
            o.created_at
        FROM rpos_orders o
        JOIN rpos_users u ON o.user_id = u.user_id
        ORDER BY o.created_at DESC
        LIMIT ?";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Function to search users
function searchUsers($mysqli, $term) {
    $term = "%$term%";
    $query = "
        SELECT user_id, user_name, user_email, user_type
        FROM rpos_users
        WHERE user_name LIKE ? OR user_email LIKE ?
        LIMIT 5";
    
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param('ss', $term, $term);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Function to get product inventory status
function getInventoryStatus($mysqli) {
    $query = "
        SELECT 
            p.prod_name,
            p.prod_price,
            p.prod_status,
            c.cat_name,
            (SELECT COUNT(*) FROM rpos_orders WHERE prod_id = p.prod_id) as total_orders
        FROM rpos_products p
        JOIN rpos_product_categories c ON p.prod_cat_id = c.cat_id
        ORDER BY total_orders DESC
        LIMIT 10";
    
    return $mysqli->query($query)->fetch_all(MYSQLI_ASSOC);
}

// Function to format currency
function formatPrice($amount) {
    return '₱' . number_format($amount, 2);
}

// Function to get appropriate response
function getResponse($mysqli, $message) {
    // System Overview
    if (strpos($message, 'system') !== false || strpos($message, 'overview') !== false || 
        strpos($message, 'statistics') !== false) {
        $stats = getSystemStats($mysqli);
        $response = "📊 System Overview:\n\n";
        
        // Users breakdown
        $response .= "👥 Users:\n";
        foreach ($stats['users'] as $role => $count) {
            $response .= "- $role: $count\n";
        }
        
        // Sales stats
        $response .= "\n💰 Monthly Sales:\n";
        $response .= "- Transactions: {$stats['sales']->total_transactions}\n";
        $response .= "- Revenue: " . formatPrice($stats['sales']->total_revenue) . "\n";
        $response .= "- Unique Customers: {$stats['sales']->unique_customers}\n";
        
        // Products stats
        $response .= "\n🍽️ Products:\n";
        $response .= "- Total Products: {$stats['products']->total_products}\n";
        $response .= "- Available Products: {$stats['products']->available_products}\n";
        $response .= "- Categories: {$stats['products']->categories}\n";
        
        // Today's performance
        $response .= "\n📅 Today:\n";
        $response .= "- Orders: {$stats['today']->orders}\n";
        $response .= "- Revenue: " . formatPrice($stats['today']->revenue) . "\n";
        
        return $response;
    }
    
    // Recent Activities
    if (strpos($message, 'activities') !== false || strpos($message, 'recent') !== false) {
        $activities = getUserActivities($mysqli);
        $response = "🔍 Recent Activities:\n\n";
        
        foreach ($activities as $activity) {
            $response .= "⏰ " . date('M j, g:i A', strtotime($activity['created_at'])) . "\n";
            $response .= "👤 {$activity['user_name']} ({$activity['user_type']})\n";
            $response .= "📝 Order #{$activity['order_code']}\n";
            $response .= "   {$activity['prod_name']} x {$activity['prod_qty']}\n";
            $response .= "   Amount: " . formatPrice($activity['prod_price'] * $activity['prod_qty']) . "\n\n";
        }
        
        return $response;
    }
    
    // User Search
    if ((strpos($message, 'find') !== false || strpos($message, 'search') !== false) && 
        (strpos($message, 'user') !== false || strpos($message, 'staff') !== false)) {
        preg_match('/(?:find|search)\s+(?:user|staff)\s+(.+)/', $message, $matches);
        if (isset($matches[1])) {
            $users = searchUsers($mysqli, $matches[1]);
            if (!empty($users)) {
                $response = "🔍 Found Users:\n\n";
                foreach ($users as $user) {
                    $response .= "👤 {$user['user_name']}\n";
                    $response .= "📧 {$user['user_email']}\n";
                    $response .= "🔑 Role: {$user['user_type']}\n\n";
                }
                return $response;
            }
            return "No users found matching '{$matches[1]}'";
        }
    }
    
    // Inventory Status
    if (strpos($message, 'inventory') !== false || strpos($message, 'stock') !== false) {
        $inventory = getInventoryStatus($mysqli);
        $response = "📦 Top Products Inventory Status:\n\n";
        
        foreach ($inventory as $item) {
            $status_emoji = $item['prod_status'] == 'Available' ? '✅' : '❌';
            $response .= "{$status_emoji} {$item['prod_name']}\n";
            $response .= "   Category: {$item['cat_name']}\n";
            $response .= "   Price: " . formatPrice($item['prod_price']) . "\n";
            $response .= "   Orders: {$item['total_orders']}\n\n";
        }
        
        return $response;
    }
    
    // Help with system management
    if (strpos($message, 'help') !== false || strpos($message, 'guide') !== false) {
        return "🤖 Admin System Control Guide:\n\n" .
               "1. System Overview\n" .
               "   • 'show system overview'\n" .
               "   • 'get statistics'\n\n" .
               "2. User Management\n" .
               "   • 'find user [name]'\n" .
               "   • 'search staff [email]'\n\n" .
               "3. Activity Monitoring\n" .
               "   • 'show recent activities'\n" .
               "   • 'get user activities'\n\n" .
               "4. Inventory Management\n" .
               "   • 'check inventory status'\n" .
               "   • 'show stock levels'\n\n" .
               "5. Sales Analytics\n" .
               "   • 'show sales overview'\n" .
               "   • 'get revenue report'\n\n" .
               "What would you like to know about?";
    }
    
    // Default response
    return "I can help you manage the entire system. Try asking about:\n" .
           "• System overview and statistics\n" .
           "• User management and activities\n" .
           "• Inventory and stock levels\n" .
           "• Sales and revenue reports\n\n" .
           "Type 'help' for a complete guide.";
}

// Process the request
$intent = NLP::classifyIntent($message);
$entities = NLP::extractEntities($message);
$sentiment = NLP::analyzeSentiment($message);

// Generate response
$generator = new ResponseGenerator($mysqli, $_SESSION['chat_context'], $intent, $entities, $sentiment);
try {
    $response = $generator->getResponse($message);
    
    // Generate follow-up question if confidence is high
    if ($intent['confidence'] > 0.6) {
        $follow_up = NLP::generateFollowUp($intent['intent'], $entities, $sentiment);
        if ($follow_up) {
            $response .= "\n\n" . $follow_up;
        }
    }
    
    // Update conversation context
    $_SESSION['chat_context']['last_topic'] = $intent['intent'];
    $_SESSION['chat_context']['conversation_history'][] = [
        'message' => $message,
        'intent' => $intent,
        'entities' => $entities,
        'sentiment' => $sentiment,
        'timestamp' => time()
    ];

    // Trim conversation history to prevent session bloat
    if (count($_SESSION['chat_context']['conversation_history']) > 10) {
        array_shift($_SESSION['chat_context']['conversation_history']);
    }

    echo json_encode([
        'status' => 'success',
        'response' => $response,
        'intent' => $intent,
        'entities' => $entities,
        'sentiment' => $sentiment
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'response' => 'I apologize, but I encountered an error processing your request. ' .
                     'Could you please rephrase your question or try a different query?'
    ]);
}
?>