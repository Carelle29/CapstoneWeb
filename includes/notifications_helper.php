<?php
require_once dirname(__FILE__) . "/../connection.php";

/**
 * Get unread messages count for a user
 */
function getUnreadMessagesCount($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        return $stmt->fetchColumn();
    } catch(PDOException $e) {
        error_log("Error getting unread message count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get latest messages for a user
 */
function getLatestMessages($pdo, $user_id, $limit = 50) {
    try {
        $query = "SELECT m.*, 
                  CASE 
                    WHEN m.sender_id = ? THEN r.email 
                    ELSE s.email 
                  END as sender_email,
                  CASE 
                    WHEN m.sender_id = ? THEN r.full_name 
                    ELSE s.full_name 
                  END as sender_name
                  FROM messages m
                  LEFT JOIN users s ON m.sender_id = s.id
                  LEFT JOIN users r ON m.receiver_id = r.id
                  WHERE m.sender_id = ? OR m.receiver_id = ?
                  ORDER BY m.created_at DESC
                  LIMIT ?";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([$user_id, $user_id, $user_id, $user_id, $limit]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Reverse to show oldest first (chronological order for chat)
        return array_reverse($messages);
    } catch(PDOException $e) {
        error_log("Error getting latest messages: " . $e->getMessage());
        return [];
    }
}

/**
 * Mark message as read
 */
function markMessageAsRead($pdo, $message_id, $user_id) {
    try {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ? AND receiver_id = ?");
        return $stmt->execute([$message_id, $user_id]);
    } catch(PDOException $e) {
        error_log("Error marking message as read: " . $e->getMessage());
        return false;
    }
}

/**
 * Send a new message
 */
function sendMessage($pdo, $sender_id, $receiver_id, $message) {
    try {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, created_at) VALUES (?, ?, ?, NOW())");
        return $stmt->execute([$sender_id, $receiver_id, $message]);
    } catch(PDOException $e) {
        error_log("Error sending message: " . $e->getMessage());
        return false;
    }
} 