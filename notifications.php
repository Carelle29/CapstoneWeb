<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "connection.php";
require_once "notification.php";

$notification = new Notification($pdo);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Get total notifications count
$sql = "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $_SESSION["id"]]);
$total_notifications = $stmt->fetchColumn();
$total_pages = ceil($total_notifications / $limit);

// Get notifications for current page
$sql = "SELECT * FROM notifications 
        WHERE user_id = :user_id 
        ORDER BY created_at DESC 
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':user_id', $_SESSION["id"], PDO::PARAM_INT);
$stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle mark as read
if(isset($_POST['mark_read']) && isset($_POST['notification_id'])) {
    $notification->markAsRead($_POST['notification_id'], $_SESSION["id"]);
    header("Location: " . $_SERVER['PHP_SELF'] . "?page=" . $page);
    exit;
}

if(isset($_POST['mark_all_read'])) {
    $notification->markAllAsRead($_SESSION["id"]);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - ClearTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="home.php">ClearTrack</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="home.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="order.php">New Order</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="schedule.php">Schedule Installation</a>
                    </li>
                </ul>
                <ul class="navbar-nav ms-auto">
                    <?php include 'components/notification_dropdown.php'; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION["email"]); ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">All Notifications</h5>
                <?php if($total_notifications > 0): ?>
                    <form method="post" class="d-inline">
                        <input type="hidden" name="mark_all_read" value="1">
                        <button type="submit" class="btn btn-link text-decoration-none">Mark all as read</button>
                    </form>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <?php if(empty($notifications)): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="bi bi-bell-slash display-4"></i>
                        <p class="mt-3">No notifications found</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach($notifications as $notif): ?>
                            <div class="list-group-item list-group-item-action <?php echo $notif['is_read'] ? '' : 'bg-light'; ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <?php echo date('F j, Y g:i A', strtotime($notif['created_at'])); ?>
                                    </small>
                                    <?php if(!$notif['is_read']): ?>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="notification_id" value="<?php echo $notif['id']; ?>">
                                            <input type="hidden" name="mark_read" value="1">
                                            <button type="submit" class="btn btn-link btn-sm text-decoration-none">
                                                Mark as read
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                                <div class="mt-1">
                                    <?php if($notif['link']): ?>
                                        <a href="<?php echo $notif['link']; ?>" class="text-decoration-none text-dark">
                                            <?php echo htmlspecialchars($notif['message']); ?>
                                        </a>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($notif['message']); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="mt-1">
                                    <span class="badge bg-<?php 
                                        echo match($notif['type']) {
                                            'order_approval' => 'success',
                                            'installation_scheduled' => 'primary',
                                            'project_completion' => 'info',
                                            default => 'secondary'
                                        };
                                    ?>">
                                        <?php echo ucwords(str_replace('_', ' ', $notif['type'])); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if($total_pages > 1): ?>
                        <div class="card-footer">
                            <nav aria-label="Notifications pagination">
                                <ul class="pagination justify-content-center mb-0">
                                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
                                    </li>
                                    
                                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 