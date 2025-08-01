<?php
require_once "connection.php";
require_once 'includes/notifications_helper.php';

// Check if user is logged in and is client
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "client"){
    header("location: login.php");
    exit;
}

// Get conversation history
$messages = getLatestMessages($pdo, $_SESSION['id']);

// Mark received messages as read
try {
    $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['id']]);
} catch(PDOException $e) {
    error_log("Error marking messages as read: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - ClearTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .messages-container {
            height: calc(100vh - 280px);
            overflow-y: auto;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            background-color: #f8f9fa;
            border-radius: 10px;
            border: 1px solid #e9ecef;
        }
        .message-bubble {
            max-width: 70%;
            margin-bottom: 1rem;
            padding: 0.75rem 1rem;
            border-radius: 18px;
            word-wrap: break-word;
            display: block;
            position: relative;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
            animation: fadeIn 0.3s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .message-sent {
            background-color: #007bff;
            color: white;
            align-self: flex-end;
            border-bottom-right-radius: 4px;
            margin-left: 25%;
        }
        .message-sent::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: -6px;
            width: 0;
            height: 0;
            border: 6px solid transparent;
            border-left-color: #007bff;
            border-right: 0;
            border-bottom: 0;
            margin-top: -6px;
        }
        .message-received {
            background-color: #f1f1f1;
            color: #333;
            align-self: flex-start;
            border-bottom-left-radius: 4px;
            margin-right: 25%;
            border: 1px solid #e0e0e0;
        }
        .message-received::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: -6px;
            width: 0;
            height: 0;
            border: 6px solid transparent;
            border-right-color: #f1f1f1;
            border-left: 0;
            border-bottom: 0;
            margin-top: -6px;
        }
        .quick-actions {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
        }
        .quick-message {
            position: fixed;
            bottom: 80px;
            right: 20px;
            width: 320px;
            display: none;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            border: none;
        }
        .message-time {
            font-size: 0.75rem;
            opacity: 0.7;
            margin-top: 0.25rem;
        }
        .message-status {
            font-size: 0.7rem;
            margin-top: 0.25rem;
            opacity: 0.8;
        }
        .message-header {
            font-size: 0.75rem;
            margin-bottom: 0.25rem;
            font-weight: 600;
            opacity: 0.9;
        }
        .message-received .message-header {
            color: #666 !important;
        }
        .message-content {
            font-size: 0.95rem;
            line-height: 1.4;
        }
        #messageContent {
            resize: none;
        }
        .loading {
            display: none;
            margin-right: 0.5rem;
        }
    </style>
</head>
<body>
    <?php include 'components/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <h2 class="mb-4">Messages</h2>
                <?php include 'components/error_message.php'; ?>
                
                <div class="messages-container" id="messagesContainer">
                    <div class="text-center text-muted my-4">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Loading messages...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Message Form -->
    <div class="card quick-message shadow" id="quickMessageForm" style="display: none;">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Quick Message</h6>
            <button type="button" class="btn-close btn-close-white" onclick="toggleQuickMessage()"></button>
        </div>
        <div class="card-body">
            <form id="messageForm" onsubmit="return sendMessage(event)">
                <div class="mb-3">
                    <textarea class="form-control border-0" id="messageContent" rows="3" 
                              placeholder="Type your message here..." required
                              style="resize: none; box-shadow: none; background-color: #f8f9fa;"
                              onkeydown="if(event.keyCode == 13 && !event.shiftKey) { event.preventDefault(); this.form.dispatchEvent(new Event('submit')); }"></textarea>
                </div>
                <button type="submit" class="btn btn-primary w-100 d-flex align-items-center justify-content-center" style="border-radius: 25px;">
                    <span class="spinner-border spinner-border-sm loading" role="status"></span>
                    <i class="bi bi-send me-2"></i>Send Message
                </button>
            </form>
        </div>
    </div>

    <!-- Quick Action Button -->
    <div class="quick-actions">
        <button class="btn btn-primary btn-lg rounded-circle shadow-lg" onclick="toggleQuickMessage()" 
                style="width: 60px; height: 60px; border: none;">
            <i class="bi bi-chat-dots-fill" style="font-size: 1.5rem;"></i>
        </button>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let isSubmitting = false;

        function toggleQuickMessage() {
            const form = document.getElementById('quickMessageForm');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
            if (form.style.display === 'block') {
                document.getElementById('messageContent').focus();
            }
        }

        function sendMessage(event) {
            event.preventDefault();
            if (isSubmitting) return false;
            
            const content = document.getElementById('messageContent').value.trim();
            if (!content) return false;
            
            isSubmitting = true;
            const submitBtn = event.target.querySelector('button[type="submit"]');
            const loading = submitBtn.querySelector('.loading');
            submitBtn.disabled = true;
            loading.style.display = 'inline-block';
            
            fetch('send_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    message: content
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('messageContent').value = '';
                    loadNewMessages();
                    toggleQuickMessage();
                } else {
                    alert(data.error || 'Failed to send message. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            })
            .finally(() => {
                isSubmitting = false;
                submitBtn.disabled = false;
                loading.style.display = 'none';
            });

            return false;
        }

        function loadNewMessages() {
            fetch('includes/get_messages.php')
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        throw new Error(data.error || 'Failed to load messages');
                    }
                    
                    const container = document.getElementById('messagesContainer');
                    if (data.messages.length === 0) {
                        container.innerHTML = `
                            <div class="text-center text-muted my-4">
                                <i class="bi bi-chat-dots" style="font-size: 2rem;"></i>
                                <p class="mt-2">No messages yet. Start a conversation!</p>
                            </div>
                        `;
                        return;
                    }
                    
                    container.innerHTML = data.messages.map(message => `
                        <div class="message-bubble ${message.sender_id == <?php echo $_SESSION['id']; ?> ? 'message-sent' : 'message-received'}">
                            <div class="message-header ${message.sender_id == <?php echo $_SESSION['id']; ?> ? 'text-light' : 'text-muted'}">
                                ${message.sender_id == <?php echo $_SESSION['id']; ?> ? 'You' : 'Support'}
                            </div>
                            <div class="message-content">
                                ${message.message.replace(/\n/g, '<br>')}
                            </div>
                            <div class="d-flex justify-content-between align-items-end mt-1">
                                <div class="message-time ${message.sender_id == <?php echo $_SESSION['id']; ?> ? 'text-light' : 'text-muted'}">
                                    ${message.time}
                                </div>
                                ${message.sender_id == <?php echo $_SESSION['id']; ?> ? `
                                    <div class="message-status">
                                        <i class="bi bi-${message.is_read ? 'check2-all' : 'check2'}"></i>
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    `).join('');
                    container.scrollTop = container.scrollHeight;
                })
                .catch(error => console.error('Error:', error));
        }

        // Load messages initially and set up auto-refresh
        document.addEventListener('DOMContentLoaded', function() {
            loadNewMessages(); // Load messages when page loads
            const container = document.getElementById('messagesContainer');
            container.scrollTop = container.scrollHeight;
        });

        // Auto-refresh messages every 30 seconds
        setInterval(loadNewMessages, 30000);
    </script>
</body>
</html> 