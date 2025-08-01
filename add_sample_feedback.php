<?php
session_start();

// Check if user is admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin"){
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once "connection.php";

header('Content-Type: application/json');

try {
    // Get input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if($input['action'] !== 'add_sample') {
        throw new Exception('Invalid action');
    }
    
    // Check if we already have feedback
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM feedback");
    $stmt->execute();
    $count = $stmt->fetchColumn();
    
    if($count > 0) {
        echo json_encode(['success' => false, 'message' => 'Sample data already exists']);
        exit;
    }
    
    // Get existing client ID (user ID 2 from the database)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'client' LIMIT 1");
    $stmt->execute();
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$client) {
        throw new Exception('No client users found');
    }
    
    $client_id = $client['id'];
    
    // Sample feedback data
    $sample_feedback = [
        ['rating' => 5, 'comment' => 'Excellent service! Very professional and high-quality work. Highly recommended!'],
        ['rating' => 4, 'comment' => 'Great job overall. The installation was smooth and the team was very courteous.'],
        ['rating' => 5, 'comment' => 'Outstanding quality! The windows look amazing and the workmanship is top-notch.'],
        ['rating' => 3, 'comment' => 'Good service but took a bit longer than expected. Final result is satisfactory.'],
        ['rating' => 4, 'comment' => 'Professional team and good communication throughout the project.'],
        ['rating' => 5, 'comment' => 'Perfect! Everything was done exactly as promised. Will definitely use again.'],
        ['rating' => 2, 'comment' => 'Service was okay but had some issues with timing and communication.'],
        ['rating' => 4, 'comment' => 'Very happy with the results. Good value for money and reliable service.']
    ];
    
    // Insert sample feedback
    $sql = "INSERT INTO feedback (client_id, rating, comment, created_at) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    
    foreach($sample_feedback as $feedback) {
        // Random dates in the past 3 months
        $days_ago = rand(1, 90);
        $created_at = date('Y-m-d H:i:s', strtotime("-{$days_ago} days"));
        
        $stmt->execute([
            $client_id,
            $feedback['rating'],
            $feedback['comment'],
            $created_at
        ]);
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Sample feedback added successfully!',
        'count' => count($sample_feedback)
    ]);
    
} catch(Exception $e) {
    error_log("Error adding sample feedback: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Failed to add sample feedback: ' . $e->getMessage()
    ]);
}
?>