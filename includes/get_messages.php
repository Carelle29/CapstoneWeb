<?php
require_once dirname(__FILE__) . "/../connection.php";
require_once 'notifications_helper.php';

header('Content-Type: application/json');

if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    echo json_encode([
        'success' => false, 
        'error' => 'Not authenticated',
        'messages' => []
    ]);
    exit;
}

try {
    // Get messages
    $messages = getLatestMessages($pdo, $_SESSION['id']);
    
    // Mark messages as read
    $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['id']]);
    
    // Format messages for display
    $formatted = array_map(function($message) {
        return [
            'id' => $message['id'],
            'sender_id' => $message['sender_id'],
            'message' => htmlspecialchars($message['message']),
            'time' => date('g:i A', strtotime($message['created_at'])),
            'is_read' => $message['is_read'] == 1,
            'sender_name' => $message['sender_name'],
            'sender_email' => $message['sender_email']
        ];
    }, $messages);
    
    echo json_encode([
        'success' => true,
        'messages' => $formatted
    ]);
    
} catch(PDOException $e) {
    error_log("Error in get_messages.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch messages',
        'messages' => []
    ]);
} 