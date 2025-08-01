<?php
/**
 * Admin API for Flutter App Integration
 * Provides endpoints for Flutter app to communicate with web admin
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../connection.php';

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get request method and endpoint
$method = $_SERVER['REQUEST_METHOD'];
$endpoint = $_GET['action'] ?? '';

// Include database manager for dual database support
require_once '../includes/database_manager.php';
global $admin_manager;

// Authentication check
function authenticateRequest() {
    $headers = getallheaders();
    $auth_header = $headers['Authorization'] ?? '';
    
    if (empty($auth_header) || !str_starts_with($auth_header, 'Bearer ')) {
        return false;
    }
    
    $token = substr($auth_header, 7);
    
    // Simple token validation (you can implement more secure methods)
    if ($token === 'admin_secret_token_2024') {
        return true;
    }
    
    return false;
}

// Response helper
function sendResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Error response helper
function sendError($message, $status = 400) {
    sendResponse(['error' => $message], $status);
}

// Check authentication for protected endpoints
if (!in_array($endpoint, ['status', 'health'])) {
    if (!authenticateRequest()) {
        sendError('Unauthorized', 401);
    }
}

try {
    switch ($endpoint) {
        case 'status':
            // Get system status
            $status = $db_manager->getDatabaseStatus();
            $status['timestamp'] = date('Y-m-d H:i:s');
            $status['version'] = '1.0.0';
            sendResponse($status);
            break;
            
        case 'dashboard':
            // Get dashboard data
            $data = $admin_manager->getDashboardData();
            sendResponse($data);
            break;
            
        case 'users':
            // Get all users
            $users = $admin_manager->getAllUsers();
            sendResponse($users);
            break;
            
        case 'orders':
            // Get all orders
            $orders = $admin_manager->getAllOrders();
            sendResponse($orders);
            break;
            
        case 'order_details':
            // Get specific order details
            $order_id = $_GET['order_id'] ?? null;
            if (!$order_id) {
                sendError('Order ID required');
            }
            
            $order_details = [];
            
            // Try to get from Flutter database
            if ($db_manager->getFlutterDB()) {
                $flutter_adapter = new FlutterDatabaseAdapter($db_manager->getFlutterDB());
                $order_items = $flutter_adapter->getOrderItems($order_id);
                $order_progress = $flutter_adapter->getOrderProgress($order_id);
                
                $order_details['flutter'] = [
                    'items' => $order_items,
                    'progress' => $order_progress
                ];
            }
            
            // Try to get from web database
            if ($db_manager->getWebDB()) {
                try {
                    $stmt = $db_manager->getWebDB()->prepare("
                        SELECT oi.*, i.item_name, i.description 
                        FROM order_items oi 
                        LEFT JOIN inventory i ON oi.inventory_id = i.id 
                        WHERE oi.order_id = ?
                    ");
                    $stmt->execute([$order_id]);
                    $web_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    $order_details['web'] = [
                        'items' => $web_items
                    ];
                } catch (Exception $e) {
                    // Web database might not have this order
                }
            }
            
            sendResponse($order_details);
            break;
            
        case 'update_order_status':
            // Update order status
            if ($method !== 'POST') {
                sendError('Method not allowed', 405);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $order_id = $input['order_id'] ?? null;
            $status = $input['status'] ?? null;
            $source = $input['source'] ?? 'flutter';
            $description = $input['description'] ?? '';
            
            if (!$order_id || !$status) {
                sendError('Order ID and status required');
            }
            
            $result = $admin_manager->updateOrderStatus($order_id, $status, $source, $description);
            
            if ($result) {
                sendResponse(['success' => true, 'message' => 'Order status updated']);
            } else {
                sendError('Failed to update order status');
            }
            break;
            
        case 'send_notification':
            // Send notification to user
            if ($method !== 'POST') {
                sendError('Method not allowed', 405);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $user_id = $input['user_id'] ?? null;
            $title = $input['title'] ?? null;
            $message = $input['message'] ?? null;
            $type = $input['type'] ?? 'general';
            
            if (!$user_id || !$title || !$message) {
                sendError('User ID, title, and message required');
            }
            
            $result = $admin_manager->sendNotification($user_id, $title, $message, $type);
            
            if ($result) {
                sendResponse(['success' => true, 'message' => 'Notification sent']);
            } else {
                sendError('Failed to send notification');
            }
            break;
            
        case 'send_message':
            // Send message to user
            if ($method !== 'POST') {
                sendError('Method not allowed', 405);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $user_id = $input['user_id'] ?? null;
            $message = $input['message'] ?? null;
            
            if (!$user_id || !$message) {
                sendError('User ID and message required');
            }
            
            $result = $admin_manager->sendMessage($user_id, $message);
            
            if ($result) {
                sendResponse(['success' => true, 'message' => 'Message sent']);
            } else {
                sendError('Failed to send message');
            }
            break;
            
        case 'appointments':
            // Get appointments
            $appointments = [];
            
            if ($db_manager->getFlutterDB()) {
                $flutter_adapter = new FlutterDatabaseAdapter($db_manager->getFlutterDB());
                $appointments = $flutter_adapter->getAppointments();
            }
            
            sendResponse($appointments);
            break;
            
        case 'messages':
            // Get messages
            $messages = [];
            
            if ($db_manager->getFlutterDB()) {
                $flutter_adapter = new FlutterDatabaseAdapter($db_manager->getFlutterDB());
                $messages = $flutter_adapter->getMessages();
            }
            
            sendResponse($messages);
            break;
            
        case 'feedback':
            // Get feedback
            $feedback = [];
            
            if ($db_manager->getFlutterDB()) {
                $flutter_adapter = new FlutterDatabaseAdapter($db_manager->getFlutterDB());
                $feedback = $flutter_adapter->getFeedback();
            }
            
            sendResponse($feedback);
            break;
            
        case 'notifications':
            // Get notifications
            $notifications = [];
            
            if ($db_manager->getFlutterDB()) {
                $flutter_adapter = new FlutterDatabaseAdapter($db_manager->getFlutterDB());
                $notifications = $flutter_adapter->getNotifications();
            }
            
            sendResponse($notifications);
            break;
            
        case 'health':
            // Health check endpoint
            sendResponse([
                'status' => 'healthy',
                'timestamp' => date('Y-m-d H:i:s'),
                'databases' => $db_manager->getDatabaseStatus()
            ]);
            break;
            
        default:
            sendError('Invalid endpoint', 404);
            break;
    }
    
} catch (Exception $e) {
    error_log("Admin API Error: " . $e->getMessage());
    sendError('Internal server error', 500);
}
?> 