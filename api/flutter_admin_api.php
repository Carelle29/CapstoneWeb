<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../connection.php';
require_once '../includes/auth_helper.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

global $admin_manager;

// Get request data
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get_dashboard_stats':
            getDashboardStats();
            break;
            
        case 'get_flutter_users':
            getFlutterUsers();
            break;
            
        case 'get_flutter_orders':
            getFlutterOrders();
            break;
            
        case 'update_order_status':
            updateOrderStatus($input);
            break;
            
        case 'send_notification':
            sendNotification($input);
            break;
            
        case 'send_message':
            sendMessage($input);
            break;
            
        case 'send_bulk_notification':
            sendBulkNotification($input);
            break;
            
        case 'get_order_details':
            getOrderDetails($input);
            break;
            
        case 'get_user_details':
            getUserDetails($input);
            break;
            
        case 'update_appointment_status':
            updateAppointmentStatus($input);
            break;
            
        case 'get_message_thread':
            getMessageThread($input);
            break;
            
        case 'mark_messages_read':
            markMessagesRead($input);
            break;
            
        case 'export_data':
            exportData($input);
            break;
            
        case 'get_analytics':
            getAnalytics($input);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

function getDashboardStats() {
    global $admin_manager;
    
    $flutter_data = $admin_manager->getDashboardData()['flutter'] ?? [];
    
    $stats = [
        'total_users' => count($flutter_data['users'] ?? []),
        'verified_users' => count(array_filter($flutter_data['users'] ?? [], fn($u) => $u['is_verified'])),
        'total_orders' => count($flutter_data['orders'] ?? []),
        'pending_orders' => count(array_filter($flutter_data['orders'] ?? [], fn($o) => $o['status'] === 'pending')),
        'completed_orders' => count(array_filter($flutter_data['orders'] ?? [], fn($o) => $o['status'] === 'completed')),
        'total_appointments' => count($flutter_data['appointments'] ?? []),
        'scheduled_appointments' => count(array_filter($flutter_data['appointments'] ?? [], fn($a) => $a['status'] === 'scheduled')),
        'unread_messages' => count(array_filter($flutter_data['messages'] ?? [], fn($m) => !$m['is_read'])),
        'total_revenue' => array_sum(array_column(array_filter($flutter_data['orders'] ?? [], fn($o) => $o['status'] === 'completed'), 'total_amount'))
    ];
    
    echo json_encode(['success' => true, 'data' => $stats]);
}

function getFlutterUsers() {
    global $admin_manager;
    
    $flutter_adapter = new FlutterDatabaseAdapter($admin_manager->getDatabaseManager()->getFlutterDB());
    $users = $flutter_adapter->getUsers();
    
    // Add additional user analytics
    foreach ($users as &$user) {
        $user['total_orders'] = getUserOrderCount($user['id']);
        $user['total_spent'] = getUserTotalSpent($user['id']);
        $user['last_activity'] = getUserLastActivity($user['id']);
    }
    
    echo json_encode(['success' => true, 'data' => $users]);
}

function getFlutterOrders() {
    global $admin_manager;
    
    $flutter_adapter = new FlutterDatabaseAdapter($admin_manager->getDatabaseManager()->getFlutterDB());
    $orders = $flutter_adapter->getOrders();
    
    // Add order items for each order
    foreach ($orders as &$order) {
        $order['items'] = $flutter_adapter->getOrderItems($order['id']);
        $order['progress'] = $flutter_adapter->getOrderProgress($order['id']);
    }
    
    echo json_encode(['success' => true, 'data' => $orders]);
}

function updateOrderStatus($input) {
    global $admin_manager;
    
    $orderId = $input['order_id'] ?? null;
    $status = $input['status'] ?? null;
    $source = $input['source'] ?? 'flutter';
    $description = $input['description'] ?? '';
    
    if (!$orderId || !$status) {
        throw new Exception('Order ID and status are required');
    }
    
    $result = $admin_manager->updateOrderStatus($orderId, $status, $source, $description);
    
    if ($result) {
        // Send notification to customer
        if ($source === 'flutter') {
            $flutter_adapter = new FlutterDatabaseAdapter($admin_manager->getDatabaseManager()->getFlutterDB());
            $order = getOrderById($orderId);
            if ($order) {
                $title = "Order Update";
                $message = "Your order #" . str_pad($orderId, 4, '0', STR_PAD_LEFT) . " status has been updated to: " . ucfirst($status);
                $flutter_adapter->createNotification($order['client_id'], $title, $message, 'order_update');
            }
        }
        
        echo json_encode(['success' => true, 'message' => 'Order status updated successfully']);
    } else {
        throw new Exception('Failed to update order status');
    }
}

function sendNotification($input) {
    global $admin_manager;
    
    $userId = $input['user_id'] ?? null;
    $title = $input['title'] ?? null;
    $message = $input['message'] ?? null;
    $type = $input['type'] ?? 'general';
    
    if (!$userId || !$title || !$message) {
        throw new Exception('User ID, title, and message are required');
    }
    
    $result = $admin_manager->sendNotification($userId, $title, $message, $type);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Notification sent successfully']);
    } else {
        throw new Exception('Failed to send notification');
    }
}

function sendMessage($input) {
    global $admin_manager;
    
    $userId = $input['user_id'] ?? null;
    $message = $input['message'] ?? null;
    
    if (!$userId || !$message) {
        throw new Exception('User ID and message are required');
    }
    
    $result = $admin_manager->sendMessage($userId, $message);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Message sent successfully']);
    } else {
        throw new Exception('Failed to send message');
    }
}

function sendBulkNotification($input) {
    global $admin_manager;
    
    $title = $input['title'] ?? null;
    $message = $input['message'] ?? null;
    $userIds = $input['user_ids'] ?? [];
    $type = $input['type'] ?? 'general';
    
    if (!$title || !$message) {
        throw new Exception('Title and message are required');
    }
    
    $flutter_adapter = new FlutterDatabaseAdapter($admin_manager->getDatabaseManager()->getFlutterDB());
    
    // If no specific users, send to all
    if (empty($userIds)) {
        $users = $flutter_adapter->getUsers();
        $userIds = array_column($users, 'id');
    }
    
    $successCount = 0;
    foreach ($userIds as $userId) {
        if ($flutter_adapter->createNotification($userId, $title, $message, $type)) {
            $successCount++;
        }
    }
    
    echo json_encode([
        'success' => true, 
        'message' => "Sent to {$successCount} users",
        'sent_count' => $successCount,
        'total_count' => count($userIds)
    ]);
}

function getOrderDetails($input) {
    global $admin_manager;
    
    $orderId = $input['order_id'] ?? null;
    $source = $input['source'] ?? 'flutter';
    
    if (!$orderId) {
        throw new Exception('Order ID is required');
    }
    
    if ($source === 'flutter') {
        $flutter_adapter = new FlutterDatabaseAdapter($admin_manager->getDatabaseManager()->getFlutterDB());
        $flutter_pdo = $admin_manager->getDatabaseManager()->getFlutterDB();
        
        // Get order details
        $stmt = $flutter_pdo->prepare("
            SELECT o.*, u.name as client_name, u.email as client_email, u.contact as client_phone 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            WHERE o.id = ?
        ");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($order) {
            $order['items'] = $flutter_adapter->getOrderItems($orderId);
            $order['progress'] = $flutter_adapter->getOrderProgress($orderId);
        }
        
        echo json_encode(['success' => true, 'data' => $order]);
    } else {
        // Handle web orders
        echo json_encode(['success' => false, 'message' => 'Web order details not implemented yet']);
    }
}

function getUserDetails($input) {
    global $admin_manager;
    
    $userId = $input['user_id'] ?? null;
    
    if (!$userId) {
        throw new Exception('User ID is required');
    }
    
    $flutter_pdo = $admin_manager->getDatabaseManager()->getFlutterDB();
    
    // Get user details
    $stmt = $flutter_pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        // Get user orders
        $stmt = $flutter_pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
        $stmt->execute([$userId]);
        $user['orders'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get user appointments
        $stmt = $flutter_pdo->prepare("SELECT * FROM appointments WHERE user_id = ? ORDER BY scheduled_date DESC");
        $stmt->execute([$userId]);
        $user['appointments'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get user messages
        $stmt = $flutter_pdo->prepare("SELECT * FROM messages WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
        $stmt->execute([$userId]);
        $user['messages'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate user stats
        $user['total_orders'] = count($user['orders']);
        $user['total_spent'] = array_sum(array_column($user['orders'], 'total_amount'));
        $user['completed_orders'] = count(array_filter($user['orders'], fn($o) => $o['status'] === 'completed'));
    }
    
    echo json_encode(['success' => true, 'data' => $user]);
}

function updateAppointmentStatus($input) {
    global $admin_manager;
    
    $appointmentId = $input['appointment_id'] ?? null;
    $status = $input['status'] ?? null;
    $notes = $input['notes'] ?? '';
    
    if (!$appointmentId || !$status) {
        throw new Exception('Appointment ID and status are required');
    }
    
    $flutter_pdo = $admin_manager->getDatabaseManager()->getFlutterDB();
    
    $stmt = $flutter_pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $result = $stmt->execute([$status, $appointmentId]);
    
    if ($result) {
        // Get appointment details to notify user
        $stmt = $flutter_pdo->prepare("SELECT * FROM appointments WHERE id = ?");
        $stmt->execute([$appointmentId]);
        $appointment = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($appointment) {
            $title = "Appointment Update";
            $message = "Your appointment scheduled for " . date('M d, Y', strtotime($appointment['scheduled_date'])) . " has been " . $status;
            
            $flutter_adapter = new FlutterDatabaseAdapter($flutter_pdo);
            $flutter_adapter->createNotification($appointment['user_id'], $title, $message, 'appointment_update');
        }
        
        echo json_encode(['success' => true, 'message' => 'Appointment status updated successfully']);
    } else {
        throw new Exception('Failed to update appointment status');
    }
}

function getMessageThread($input) {
    global $admin_manager;
    
    $userId = $input['user_id'] ?? null;
    
    if (!$userId) {
        throw new Exception('User ID is required');
    }
    
    $flutter_pdo = $admin_manager->getDatabaseManager()->getFlutterDB();
    
    $stmt = $flutter_pdo->prepare("
        SELECT m.*, u.name as sender_name 
        FROM messages m 
        LEFT JOIN users u ON m.user_id = u.id 
        WHERE m.user_id = ? 
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$userId]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $messages]);
}

function markMessagesRead($input) {
    global $admin_manager;
    
    $messageIds = $input['message_ids'] ?? [];
    
    if (empty($messageIds)) {
        throw new Exception('Message IDs are required');
    }
    
    $flutter_pdo = $admin_manager->getDatabaseManager()->getFlutterDB();
    
    $placeholders = str_repeat('?,', count($messageIds) - 1) . '?';
    $stmt = $flutter_pdo->prepare("UPDATE messages SET is_read = 1 WHERE id IN ($placeholders)");
    $result = $stmt->execute($messageIds);
    
    echo json_encode(['success' => $result, 'message' => 'Messages marked as read']);
}

function exportData($input) {
    global $admin_manager;
    
    $type = $input['type'] ?? 'users';
    $format = $input['format'] ?? 'csv';
    
    $flutter_adapter = new FlutterDatabaseAdapter($admin_manager->getDatabaseManager()->getFlutterDB());
    
    switch ($type) {
        case 'users':
            $data = $flutter_adapter->getUsers();
            break;
        case 'orders':
            $data = $flutter_adapter->getOrders();
            break;
        case 'appointments':
            $data = $flutter_adapter->getAppointments();
            break;
        default:
            throw new Exception('Invalid export type');
    }
    
    if ($format === 'csv') {
        exportToCSV($data, $type);
    } else {
        echo json_encode(['success' => true, 'data' => $data]);
    }
}

function exportToCSV($data, $filename) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="flutter_' . $filename . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
    }
    
    fclose($output);
}

function getAnalytics($input) {
    global $admin_manager;
    
    $period = $input['period'] ?? '30days';
    $flutter_pdo = $admin_manager->getDatabaseManager()->getFlutterDB();
    
    $analytics = [];
    
    // User registration trends
    $stmt = $flutter_pdo->prepare("
        SELECT DATE(created_at) as date, COUNT(*) as count 
        FROM users 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at) 
        ORDER BY date ASC
    ");
    $stmt->execute();
    $analytics['user_registrations'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Order trends
    $stmt = $flutter_pdo->prepare("
        SELECT DATE(order_date) as date, COUNT(*) as count, SUM(total_amount) as revenue 
        FROM orders 
        WHERE order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(order_date) 
        ORDER BY date ASC
    ");
    $stmt->execute();
    $analytics['orders'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Popular products
    $stmt = $flutter_pdo->prepare("
        SELECT product_name, product_type, COUNT(*) as count, SUM(quantity) as total_quantity 
        FROM order_items 
        GROUP BY product_name, product_type 
        ORDER BY count DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $analytics['popular_products'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $analytics]);
}

// Helper functions
function getUserOrderCount($userId) {
    global $admin_manager;
    $flutter_pdo = $admin_manager->getDatabaseManager()->getFlutterDB();
    
    $stmt = $flutter_pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE user_id = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['count'] ?? 0;
}

function getUserTotalSpent($userId) {
    global $admin_manager;
    $flutter_pdo = $admin_manager->getDatabaseManager()->getFlutterDB();
    
    $stmt = $flutter_pdo->prepare("SELECT SUM(total_amount) as total FROM orders WHERE user_id = ? AND status = 'completed'");
    $stmt->execute([$userId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['total'] ?? 0;
}

function getUserLastActivity($userId) {
    global $admin_manager;
    $flutter_pdo = $admin_manager->getDatabaseManager()->getFlutterDB();
    
    $stmt = $flutter_pdo->prepare("
        SELECT MAX(activity_date) as last_activity FROM (
            SELECT MAX(order_date) as activity_date FROM orders WHERE user_id = ?
            UNION
            SELECT MAX(created_at) as activity_date FROM messages WHERE user_id = ?
            UNION
            SELECT MAX(created_at) as activity_date FROM appointments WHERE user_id = ?
        ) as activities
    ");
    $stmt->execute([$userId, $userId, $userId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['last_activity'] ?? null;
}

function getOrderById($orderId) {
    global $admin_manager;
    $flutter_pdo = $admin_manager->getDatabaseManager()->getFlutterDB();
    
    $stmt = $flutter_pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
?> 