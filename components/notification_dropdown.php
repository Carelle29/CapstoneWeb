<?php
require_once "notification.php";

$notification = new Notification($pdo);
$unread_notifications = $notification->getUnreadNotifications($_SESSION["id"]);
$notification_count = count($unread_notifications);

// Handle mark as read
if(isset($_POST['mark_read']) && isset($_POST['notification_id'])) {
    $notification->markAsRead($_POST['notification_id'], $_SESSION["id"]);
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit;
}

if(isset($_POST['mark_all_read'])) {
    $notification->markAllAsRead($_SESSION["id"]);
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit;
}
?>

<li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle position-relative" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-bell"></i>
        <?php if($notification_count > 0): ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                <?php echo $notification_count; ?>
                <span class="visually-hidden">unread notifications</span>
            </span>
        <?php endif; ?>
    </a>
    <div class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown" style="width: 300px; max-height: 400px; overflow-y: auto;">
        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
            <h6 class="mb-0">Notifications</h6>
            <?php if($notification_count > 0): ?>
                <form method="post" class="d-inline">
                    <input type="hidden" name="mark_all_read" value="1">
                    <button type="submit" class="btn btn-link btn-sm text-decoration-none p-0">Mark all as read</button>
                </form>
            <?php endif; ?>
        </div>
        
        <?php if(empty($unread_notifications)): ?>
            <div class="dropdown-item text-muted">
                <small>No new notifications</small>
            </div>
        <?php else: ?>
            <?php foreach($unread_notifications as $notif): ?>
                <div class="dropdown-item border-bottom">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="text-muted">
                            <?php echo date('M j, g:i A', strtotime($notif['created_at'])); ?>
                        </small>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="notification_id" value="<?php echo $notif['id']; ?>">
                            <input type="hidden" name="mark_read" value="1">
                            <button type="submit" class="btn btn-link btn-sm p-0" style="font-size: 0.75rem;">
                                <i class="bi bi-check2-circle"></i>
                            </button>
                        </form>
                    </div>
                    <?php if($notif['link']): ?>
                        <a href="<?php echo $notif['link']; ?>" class="text-decoration-none text-dark">
                            <?php echo htmlspecialchars($notif['message']); ?>
                        </a>
                    <?php else: ?>
                        <?php echo htmlspecialchars($notif['message']); ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <div class="dropdown-item text-center">
            <a href="notifications.php" class="btn btn-link btn-sm text-decoration-none">View All</a>
        </div>
    </div>
</li> 