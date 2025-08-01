<?php
require_once dirname(__FILE__) . "/../connection.php";
require_once 'notifications_helper.php';

header('Content-Type: application/json');

if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
    echo json_encode(['count' => 0]);
    exit;
}

try {
    $count = getUnreadMessagesCount($pdo, $_SESSION['id']);
    echo json_encode(['count' => $count]);
} catch(Exception $e) {
    error_log("Error getting unread count: " . $e->getMessage());
    echo json_encode(['count' => 0, 'error' => 'Failed to get unread count']);
} 