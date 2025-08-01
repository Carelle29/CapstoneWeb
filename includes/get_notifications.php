<?php
require_once dirname(__FILE__) . "/../connection.php";

header('Content-Type: application/json');

if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    echo json_encode(['count' => 0, 'notifications' => []]);
    exit;
}

try {
    // Get notifications for the user
    $query = "SELECT n.*, 
              CASE 
                WHEN n.type = 'project' THEN CONCAT('Project ', n.reference_id, ': ', n.message)
                WHEN n.type = 'order' THEN CONCAT('Order ', n.reference_id, ': ', n.message)
                ELSE n.message
              END as formatted_message,
              CASE 
                WHEN n.type = 'project' THEN CONCAT('projects.php?id=', n.reference_id)
                WHEN n.type = 'order' THEN CONCAT('orders.php?id=', n.reference_id)
                ELSE '#'
              END as link
              FROM notifications n
              WHERE n.user_id = ? AND n.is_read = 0
              ORDER BY n.created_at DESC
              LIMIT 5";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$_SESSION['id']]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Count total unread notifications
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['id']]);
    $count = $stmt->fetchColumn();
    
    // Format notifications for display
    $formatted = array_map(function($n) {
        return [
            'id' => $n['id'],
            'message' => $n['formatted_message'],
            'link' => $n['link'],
            'time' => date('g:i A', strtotime($n['created_at'])),
            'type' => $n['type']
        ];
    }, $notifications);
    
    echo json_encode([
        'count' => $count,
        'notifications' => $formatted
    ]);
    
} catch(PDOException $e) {
    error_log("Error fetching notifications: " . $e->getMessage());
    echo json_encode([
        'count' => 0,
        'notifications' => [],
        'error' => 'Failed to fetch notifications'
    ]);
} 