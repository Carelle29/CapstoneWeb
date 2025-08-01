<?php
/**
 * Database Manager for ClearTrack
 * Handles connections to both Flutter app database and web app database
 * Provides unified interface for admin features
 */

class DatabaseManager {
    private $flutter_pdo;
    private $web_pdo;
    private $active_connection;
    
    public function __construct() {
        $this->connectToDatabases();
    }
    
    /**
     * Connect to both databases
     */
    private function connectToDatabases() {
        // Flutter App Database
        try {
            $this->flutter_pdo = new PDO(
                "mysql:host=localhost;dbname=flutter_auth_db;charset=utf8mb4",
                'root',
                '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
        } catch(PDOException $e) {
            error_log("Flutter DB Connection Error: " . $e->getMessage());
            $this->flutter_pdo = null;
        }
        
        // Web App Database
        try {
            $this->web_pdo = new PDO(
                "mysql:host=localhost;dbname=cleartrackk_db;charset=utf8mb4",
                'root',
                '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
        } catch(PDOException $e) {
            error_log("Web DB Connection Error: " . $e->getMessage());
            $this->web_pdo = null;
        }
        
        // Set default connection
        $this->active_connection = $this->web_pdo ?: $this->flutter_pdo;
    }
    
    /**
     * Get Flutter database connection
     */
    public function getFlutterDB() {
        return $this->flutter_pdo;
    }
    
    /**
     * Get Web database connection
     */
    public function getWebDB() {
        return $this->web_pdo;
    }
    
    /**
     * Get active database connection
     */
    public function getConnection() {
        return $this->active_connection;
    }
    
    /**
     * Set active connection
     */
    public function setActiveConnection($type) {
        if ($type === 'flutter' && $this->flutter_pdo) {
            $this->active_connection = $this->flutter_pdo;
        } elseif ($type === 'web' && $this->web_pdo) {
            $this->active_connection = $this->web_pdo;
        }
    }
    
    /**
     * Check if both databases are available
     */
    public function isDualMode() {
        return $this->flutter_pdo && $this->web_pdo;
    }
    
    /**
     * Get database status
     */
    public function getDatabaseStatus() {
        return [
            'flutter_db' => $this->flutter_pdo ? 'connected' : 'disconnected',
            'web_db' => $this->web_pdo ? 'connected' : 'disconnected',
            'dual_mode' => $this->isDualMode()
        ];
    }
}

/**
 * Flutter Database Adapter
 * Maps Flutter app data structure to web app expectations
 */
class FlutterDatabaseAdapter {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Get users with role mapping
     */
    public function getUsers() {
        // First check if role column exists, if not add it
        try {
            $this->pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(10) DEFAULT 'client'");
        } catch (Exception $e) {
            // Column might already exist, continue
        }
        
        $stmt = $this->pdo->prepare("
            SELECT 
                id,
                COALESCE(name, 'Unknown') as full_name,
                email,
                COALESCE(contact, '') as phone,
                COALESCE(address, '') as address,
                COALESCE(role, 'client') as role,
                is_verified,
                created_at,
                updated_at
            FROM users 
            ORDER BY updated_at DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get orders with mapping
     */
    public function getOrders() {
        $stmt = $this->pdo->prepare("
            SELECT 
                o.id,
                o.user_id as client_id,
                o.order_date as created_at,
                o.status,
                o.total_amount,
                u.name as client_name,
                u.email as client_email,
                u.contact as client_phone
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            ORDER BY o.order_date DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get order items
     */
    public function getOrderItems($orderId) {
        $stmt = $this->pdo->prepare("
            SELECT 
                id,
                order_id,
                product_name as item_name,
                product_type as category,
                size,
                price as unit_price,
                quantity,
                (price * quantity) as total_price
            FROM order_items 
            WHERE order_id = ?
        ");
        $stmt->execute([$orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get appointments
     */
    public function getAppointments() {
        $stmt = $this->pdo->prepare("
            SELECT 
                id,
                user_id as client_id,
                type as purpose,
                scheduled_date as appointment_date,
                scheduled_date as appointment_time,
                message as notes,
                status,
                created_at
            FROM appointments
            ORDER BY scheduled_date DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get messages
     */
    public function getMessages() {
        $stmt = $this->pdo->prepare("
            SELECT 
                m.id,
                m.user_id as sender_id,
                m.sender,
                m.message,
                m.is_read,
                m.created_at,
                u.name as sender_name,
                u.email as sender_email
            FROM messages m
            LEFT JOIN users u ON m.user_id = u.id
            ORDER BY m.created_at DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get notifications
     */
    public function getNotifications() {
        $stmt = $this->pdo->prepare("
            SELECT 
                id,
                user_id,
                title,
                message,
                type,
                is_read,
                created_at
            FROM notifications
            ORDER BY created_at DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get feedback
     */
    public function getFeedback() {
        $stmt = $this->pdo->prepare("
            SELECT 
                id,
                user_id as client_id,
                rating,
                message as comment,
                created_at,
                u.name as client_name,
                u.email as client_email
            FROM feedback f
            LEFT JOIN users u ON f.user_id = u.id
            ORDER BY f.created_at DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get order progress
     */
    public function getOrderProgress($orderId) {
        $stmt = $this->pdo->prepare("
            SELECT 
                id,
                order_id,
                status,
                description,
                created_at
            FROM order_progress 
            WHERE order_id = ?
            ORDER BY created_at ASC
        ");
        $stmt->execute([$orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Update order status
     */
    public function updateOrderStatus($orderId, $status, $description = '') {
        // Update order status
        $stmt = $this->pdo->prepare("
            UPDATE orders SET status = ? WHERE id = ?
        ");
        $stmt->execute([$status, $orderId]);
        
        // Add progress entry
        $stmt = $this->pdo->prepare("
            INSERT INTO order_progress (order_id, status, description) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$orderId, $status, $description]);
        
        return true;
    }
    
    /**
     * Create notification
     */
    public function createNotification($userId, $title, $message, $type = 'general') {
        $stmt = $this->pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type) 
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$userId, $title, $message, $type]);
    }
    
    /**
     * Send message
     */
    public function sendMessage($userId, $message, $sender = 'admin') {
        $stmt = $this->pdo->prepare("
            INSERT INTO messages (user_id, message, sender) 
            VALUES (?, ?, ?)
        ");
        return $stmt->execute([$userId, $message, $sender]);
    }
}

/**
 * Admin Feature Manager
 * Handles admin-specific features using both databases
 */
class AdminFeatureManager {
    private $db_manager;
    private $flutter_adapter;
    
    public function __construct() {
        $this->db_manager = new DatabaseManager();
        if ($this->db_manager->getFlutterDB()) {
            $this->flutter_adapter = new FlutterDatabaseAdapter($this->db_manager->getFlutterDB());
        }
    }
    
    /**
     * Get unified dashboard data
     */
    public function getDashboardData() {
        $data = [];
        
        // Get Flutter app data
        if ($this->flutter_adapter) {
            $data['flutter'] = [
                'users' => $this->flutter_adapter->getUsers(),
                'orders' => $this->flutter_adapter->getOrders(),
                'appointments' => $this->flutter_adapter->getAppointments(),
                'messages' => $this->flutter_adapter->getMessages(),
                'notifications' => $this->flutter_adapter->getNotifications(),
                'feedback' => $this->flutter_adapter->getFeedback()
            ];
        }
        
        // Get web app data if available
        if ($this->db_manager->getWebDB()) {
            try {
                $web_pdo = $this->db_manager->getWebDB();
                
                // Get web app users
                $stmt = $web_pdo->query("SELECT * FROM users ORDER BY created_at DESC");
                $data['web']['users'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Get web app orders
                $stmt = $web_pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
                $data['web']['orders'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Get web app projects
                $stmt = $web_pdo->query("SELECT * FROM projects ORDER BY created_at DESC");
                $data['web']['projects'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Get web app inventory
                $stmt = $web_pdo->query("SELECT * FROM inventory ORDER BY created_at DESC");
                $data['web']['inventory'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
            } catch (Exception $e) {
                error_log("Web DB Error: " . $e->getMessage());
            }
        }
        
        return $data;
    }
    
    /**
     * Get unified user list
     */
    public function getAllUsers() {
        $users = [];
        
        // Get Flutter users
        if ($this->flutter_adapter) {
            $flutter_users = $this->flutter_adapter->getUsers();
            foreach ($flutter_users as $user) {
                $user['source'] = 'flutter';
                $users[] = $user;
            }
        }
        
        // Get web users
        if ($this->db_manager->getWebDB()) {
            try {
                $stmt = $this->db_manager->getWebDB()->query("SELECT *, 'web' as source FROM users ORDER BY created_at DESC");
                $web_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $users = array_merge($users, $web_users);
            } catch (Exception $e) {
                error_log("Error getting web users: " . $e->getMessage());
            }
        }
        
        return $users;
    }
    
    /**
     * Get unified orders
     */
    public function getAllOrders() {
        $orders = [];
        
        // Get Flutter orders
        if ($this->flutter_adapter) {
            $flutter_orders = $this->flutter_adapter->getOrders();
            foreach ($flutter_orders as $order) {
                $order['source'] = 'flutter';
                $orders[] = $order;
            }
        }
        
        // Get web orders
        if ($this->db_manager->getWebDB()) {
            try {
                $stmt = $this->db_manager->getWebDB()->query("SELECT *, 'web' as source FROM orders ORDER BY created_at DESC");
                $web_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $orders = array_merge($orders, $web_orders);
            } catch (Exception $e) {
                error_log("Error getting web orders: " . $e->getMessage());
            }
        }
        
        return $orders;
    }
    
    /**
     * Update order status (works with both databases)
     */
    public function updateOrderStatus($orderId, $status, $source = 'flutter', $description = '') {
        if ($source === 'flutter' && $this->flutter_adapter) {
            return $this->flutter_adapter->updateOrderStatus($orderId, $status, $description);
        } elseif ($source === 'web' && $this->db_manager->getWebDB()) {
            try {
                $stmt = $this->db_manager->getWebDB()->prepare("UPDATE orders SET status = ? WHERE id = ?");
                return $stmt->execute([$status, $orderId]);
            } catch (Exception $e) {
                error_log("Error updating web order: " . $e->getMessage());
                return false;
            }
        }
        return false;
    }
    
    /**
     * Send notification to user
     */
    public function sendNotification($userId, $title, $message, $type = 'general') {
        if ($this->flutter_adapter) {
            return $this->flutter_adapter->createNotification($userId, $title, $message, $type);
        }
        return false;
    }
    
    /**
     * Send message to user
     */
    public function sendMessage($userId, $message) {
        if ($this->flutter_adapter) {
            return $this->flutter_adapter->sendMessage($userId, $message, 'admin');
        }
        return false;
    }
}

// Initialize global instances
global $db_manager, $admin_manager;
$db_manager = new DatabaseManager();
$admin_manager = new AdminFeatureManager();
?> 