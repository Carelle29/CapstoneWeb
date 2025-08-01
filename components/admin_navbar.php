<?php
require_once "notification.php";
require_once "includes/notifications_helper.php";

$notification = new Notification($pdo);
$unread_notifications = $notification->getUnreadNotifications($_SESSION["id"]);
$notification_count = count($unread_notifications);

$unread_messages = getUnreadMessagesCount($pdo, $_SESSION["id"]);
$latest_messages = getLatestMessages($pdo, $_SESSION["id"]);
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">ClearTrack Admin</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown me-3">
                    <a class="nav-link" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-chat-dots-fill"></i>
                        <?php if($unread_messages > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo $unread_messages; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end" style="width: 300px;">
                        <h6 class="dropdown-header">Messages</h6>
                        <?php if(count($latest_messages) > 0): ?>
                            <?php foreach($latest_messages as $msg): ?>
                                <a class="dropdown-item" href="admin_messages.php?client_id=<?php echo $msg['sender_id']; ?>">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($msg['sender_name']); ?></h6>
                                        <small class="text-muted">
                                            <?php echo date('g:i A', strtotime($msg['created_at'])); ?>
                                        </small>
                                    </div>
                                    <p class="mb-1 text-truncate"><?php echo htmlspecialchars($msg['message']); ?></p>
                                    <small class="text-muted"><?php echo htmlspecialchars($msg['sender_email']); ?></small>
                                </a>
                            <?php endforeach; ?>
                            <div class="dropdown-divider"></div>
                        <?php else: ?>
                            <p class="dropdown-item text-muted mb-0">No unread messages</p>
                            <div class="dropdown-divider"></div>
                        <?php endif; ?>
                        <a class="dropdown-item text-primary" href="admin_messages.php">
                            View All Messages
                        </a>
                    </div>
                </li>
                <li class="nav-item dropdown me-3">
                    <a class="nav-link" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-bell-fill"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            3
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end">
                        <h6 class="dropdown-header">Notifications</h6>
                        <a class="dropdown-item" href="#">New order received</a>
                        <a class="dropdown-item" href="#">Low stock alert</a>
                        <a class="dropdown-item" href="#">Project deadline approaching</a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item text-primary" href="#">View All Notifications</a>
                    </div>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION["email"]); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                        <li><a class="dropdown-item" href="admin_profile.php">Profile</a></li>
                        <li><a class="dropdown-item" href="admin_settings.php">Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<script>
// Auto-refresh unread message count every 30 seconds
setInterval(function() {
    fetch('includes/get_unread_count.php')
        .then(response => response.json())
        .then(data => {
            const messagesBadge = document.querySelector('#messages-badge');
            if (messagesBadge) {
                if (data.count > 0) {
                    messagesBadge.textContent = data.count;
                    messagesBadge.style.display = 'inline';
                } else {
                    messagesBadge.style.display = 'none';
                }
            }
        });
}, 30000);
</script> 