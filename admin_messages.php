<?php
session_start();

// Check if user is logged in and is admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin"){
    header("location: login.php");
    exit;
}

require_once "connection.php";
$success_message = $error_message = "";

// Handle sending message
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST["send_message"])){
        $receiver_id = (int)$_POST["receiver_id"];
        $message = trim($_POST["message"]);
        
        if(empty($message)){
            $error_message = "Message cannot be empty.";
        } else {
            try {
                $sql = "INSERT INTO messages (sender_id, receiver_id, message) 
                        VALUES (:sender_id, :receiver_id, :message)";
                $stmt = $pdo->prepare($sql);
                if($stmt->execute([
                    ':sender_id' => $_SESSION["id"],
                    ':receiver_id' => $receiver_id,
                    ':message' => $message
                ])){
                    $success_message = "Message sent successfully!";
                }
            } catch(Exception $e) {
                $error_message = "Error: " . $e->getMessage();
            }
        }
    }
}

// Get list of clients
$sql = "SELECT id, full_name, email,
        (SELECT COUNT(*) FROM messages WHERE sender_id = users.id AND receiver_id = :admin_id AND is_read = 0) as unread_count
        FROM users 
        WHERE role = 'client'
        ORDER BY full_name";
$stmt = $pdo->prepare($sql);
$stmt->execute([':admin_id' => $_SESSION["id"]]);
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get selected client's conversation
$selected_client = null;
$messages = [];
if(isset($_GET["client_id"])){
    $client_id = (int)$_GET["client_id"];
    
    // Get client details
    $sql = "SELECT id, full_name, email FROM users WHERE id = :id AND role = 'client'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $client_id]);
    $selected_client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($selected_client){
        // Mark messages as read
        $sql = "UPDATE messages 
                SET is_read = 1 
                WHERE sender_id = :client_id 
                AND receiver_id = :admin_id 
                AND is_read = 0";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':client_id' => $client_id,
            ':admin_id' => $_SESSION["id"]
        ]);
        
        // Get conversation
        $sql = "SELECT m.*, 
                       CASE WHEN m.sender_id = :admin_id THEN 'sent' ELSE 'received' END as type,
                       u.full_name as sender_name
                FROM messages m
                JOIN users u ON m.sender_id = u.id
                WHERE (m.sender_id = :admin_id AND m.receiver_id = :client_id)
                OR (m.sender_id = :client_id AND m.receiver_id = :admin_id)
                ORDER BY m.created_at DESC
                LIMIT 50";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':admin_id' => $_SESSION["id"],
            ':client_id' => $client_id
        ]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - ClearTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .messages-list {
            height: calc(100vh - 300px);
            overflow-y: auto;
        }
        .message-bubble {
            max-width: 75%;
            margin-bottom: 1rem;
            padding: 0.75rem;
            border-radius: 1rem;
        }
        .message-sent {
            background-color: #007bff;
            color: white;
            margin-left: auto;
        }
        .message-received {
            background-color: #e9ecef;
            margin-right: auto;
        }
        .client-list {
            height: calc(100vh - 200px);
            overflow-y: auto;
        }
        .client-item {
            cursor: pointer;
        }
        .client-item:hover {
            background-color: #f8f9fa;
        }
        .client-item.active {
            background-color: #e9ecef;
        }
    </style>
</head>
<body>
    <?php include 'components/admin_navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-3">
                <?php include 'components/admin_sidebar.php'; ?>
            </div>
            
            <div class="col-md-9">
                <?php if(!empty($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if(!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body p-0">
                        <div class="row g-0">
                            <!-- Clients List -->
                            <div class="col-md-4 border-end">
                                <div class="p-3 border-bottom">
                                    <h5 class="mb-0">Clients</h5>
                                </div>
                                <div class="client-list">
                                    <?php foreach($clients as $client): ?>
                                        <div class="p-3 border-bottom client-item <?php echo isset($_GET['client_id']) && $_GET['client_id'] == $client['id'] ? 'active' : ''; ?>"
                                             onclick="window.location.href='?client_id=<?php echo $client['id']; ?>'">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($client['full_name']); ?></h6>
                                                    <small class="text-muted"><?php echo htmlspecialchars($client['email']); ?></small>
                                                </div>
                                                <?php if($client['unread_count'] > 0): ?>
                                                    <span class="badge bg-danger rounded-pill">
                                                        <?php echo $client['unread_count']; ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Messages -->
                            <div class="col-md-8">
                                <?php if($selected_client): ?>
                                    <div class="p-3 border-bottom">
                                        <h5 class="mb-0">
                                            <?php echo htmlspecialchars($selected_client['full_name']); ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($selected_client['email']); ?></small>
                                        </h5>
                                    </div>
                                    <div class="messages-list p-3">
                                        <?php foreach($messages as $message): ?>
                                            <div class="message-bubble <?php echo $message['type'] == 'sent' ? 'message-sent' : 'message-received'; ?>">
                                                <div class="message-text">
                                                    <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                                                </div>
                                                <small class="<?php echo $message['type'] == 'sent' ? 'text-light' : 'text-muted'; ?>">
                                                    <?php echo date('M j, Y g:i A', strtotime($message['created_at'])); ?>
                                                </small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="p-3 border-top">
                                        <form method="post" class="message-form">
                                            <input type="hidden" name="send_message" value="1">
                                            <input type="hidden" name="receiver_id" value="<?php echo $selected_client['id']; ?>">
                                            <div class="input-group">
                                                <textarea name="message" class="form-control" rows="1" placeholder="Type your message..." required></textarea>
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="bi bi-send"></i>
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center h-100">
                                        <div class="text-center text-muted">
                                            <i class="bi bi-chat-dots" style="font-size: 3rem;"></i>
                                            <p class="mt-3">Select a client to start messaging</p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-scroll to bottom of messages list
        function scrollToBottom() {
            const messagesList = document.querySelector('.messages-list');
            if (messagesList) {
                messagesList.scrollTop = messagesList.scrollHeight;
            }
        }

        // Scroll on page load
        scrollToBottom();

        // Scroll after sending message
        document.querySelector('.message-form')?.addEventListener('submit', function() {
            setTimeout(scrollToBottom, 100);
        });
    </script>
</body>
</html> 