<?php
require_once dirname(__FILE__) . "/../connection.php";
require_once dirname(__FILE__) . "/../includes/notifications_helper.php";

// Initialize variables with default values
$unread_messages = 0;
$latest_messages = [];

// Only try to get messages if user is logged in
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    try {
        $unread_messages = getUnreadMessagesCount($pdo, $_SESSION["id"]);
        $latest_messages = getLatestMessages($pdo, $_SESSION["id"], 5); // Limit to 5 latest messages
    } catch(Exception $e) {
        // Silently handle any errors to prevent breaking the navbar
        error_log("Error in navbar messages: " . $e->getMessage());
    }
}

// Get current page name
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="<?php echo $_SESSION['role'] === 'admin' ? 'admin_dashboard.php' : 'home.php'; ?>">
            <i class="bi bi-building"></i> ClearTrack
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <?php if($_SESSION['role'] === 'client'): ?>
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'home.php' ? 'active' : ''; ?>" href="home.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'projects.php' ? 'active' : ''; ?>" href="projects.php">Projects</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'orders.php' ? 'active' : ''; ?>" href="orders.php">Orders</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'appointments.php' ? 'active' : ''; ?>" href="appointments.php">Appointments</a>
                </li>
            </ul>
            <?php endif; ?>
            
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown me-2">
                    <a class="nav-link position-relative" href="<?php echo $_SESSION['role'] === 'admin' ? 'admin_messages.php' : 'messages.php'; ?>">
                        <i class="bi bi-chat-dots-fill"></i>
                        <?php if($unread_messages > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="messages-badge">
                                <?php echo $unread_messages; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>

                <li class="nav-item dropdown me-3">
                    <a class="nav-link position-relative" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-bell-fill"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge d-none">
                            0
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end">
                        <h6 class="dropdown-header">Notifications</h6>
                        <div id="notifications-container">
                            <!-- Notifications will be loaded here -->
                            <a class="dropdown-item text-muted" href="#">No new notifications</a>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item text-primary" href="#">View All Notifications</a>
                    </div>
                </li>

                <!-- User Dropdown -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i>
                        <?php echo htmlspecialchars($_SESSION["email"]); ?>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end">
                        <a class="dropdown-item" href="<?php echo $_SESSION['role'] === 'admin' ? 'admin_profile.php' : 'profile.php'; ?>">
                            <i class="bi bi-person-fill"></i> Profile
                        </a>
                        <a class="dropdown-item" href="<?php echo $_SESSION['role'] === 'admin' ? 'admin_settings.php' : 'settings.php'; ?>">
                            <i class="bi bi-gear-fill"></i> Settings
                        </a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item text-danger" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</nav>

<script>
// Function to update unread message count
function updateUnreadMessageCount() {
    fetch('includes/get_unread_count.php')
        .then(response => response.json())
        .then(data => {
            const messagesBadge = document.querySelector('#messages-badge');
            if (data.count > 0) {
                if (!messagesBadge) {
                    const messagesLink = document.querySelector('.bi-chat-dots-fill').parentElement;
                    const newBadge = document.createElement('span');
                    newBadge.id = 'messages-badge';
                    newBadge.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger';
                    newBadge.textContent = data.count;
                    messagesLink.appendChild(newBadge);
                } else {
                    messagesBadge.textContent = data.count;
                    messagesBadge.style.display = 'inline';
                }
            } else if (messagesBadge) {
                messagesBadge.style.display = 'none';
            }
        })
        .catch(error => console.error('Error fetching message count:', error));
}

// Update message count every 30 seconds
setInterval(updateUnreadMessageCount, 30000);

// Update notifications
function updateNotifications() {
    fetch('includes/get_notifications.php')
        .then(response => response.json())
        .then(data => {
            const badge = document.querySelector('.notification-badge');
            const container = document.getElementById('notifications-container');
            
            if (data.count > 0) {
                badge.textContent = data.count;
                badge.classList.remove('d-none');
                
                // Update notifications list
                if (data.notifications && data.notifications.length > 0) {
                    container.innerHTML = data.notifications.map(notif => `
                        <a class="dropdown-item" href="${notif.link || '#'}">
                            <div class="d-flex w-100 justify-content-between">
                                <small class="text-muted">${notif.time}</small>
                            </div>
                            <p class="mb-1">${notif.message}</p>
                        </a>
                    `).join('');
                }
            } else {
                badge.classList.add('d-none');
                container.innerHTML = '<a class="dropdown-item text-muted" href="#">No new notifications</a>';
            }
        })
        .catch(error => console.error('Error fetching notifications:', error));
}

// Update notifications every 30 seconds
setInterval(updateNotifications, 30000);

// Initial updates
updateUnreadMessageCount();
updateNotifications();
</script> 