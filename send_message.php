<?php
require_once "connection.php";
require_once 'includes/notifications_helper.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    echo json_encode([
        'success' => false, 
        'error' => 'Not authenticated'
    ]);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['message']) || empty(trim($data['message']))) {
    echo json_encode([
        'success' => false, 
        'error' => 'Message cannot be empty'
    ]);
    exit;
}

try {
    // Get admin user ID (assuming there's only one admin for now)
    $stmt = $pdo->prepare("SELECT id, email FROM users WHERE role = 'admin' LIMIT 1");
    $stmt->execute();
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        echo json_encode([
            'success' => false, 
            'error' => 'No admin available to receive messages'
        ]);
        exit;
    }

    // Clean and validate message
    $message = trim($data['message']);
    if (strlen($message) > 1000) { // Limit message length
        echo json_encode([
            'success' => false, 
            'error' => 'Message is too long. Maximum 1000 characters allowed.'
        ]);
        exit;
    }

    // Send the message
    $success = sendMessage($pdo, $_SESSION['id'], $admin['id'], $message);

    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => 'Message sent successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'error' => 'Failed to send message'
        ]);
    }
} catch(PDOException $e) {
    error_log("Error in send_message.php: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'error' => 'An error occurred while sending the message'
    ]);
} 