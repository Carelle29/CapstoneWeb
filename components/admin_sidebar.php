<?php
// Get current page name
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="card">
    <div class="card-body p-0">
        <div class="list-group list-group-flush">
            <a href="dashboard.php" class="list-group-item list-group-item-action <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="admin_projects.php" class="list-group-item list-group-item-action <?php echo $current_page === 'admin_projects.php' ? 'active' : ''; ?>">
                <i class="bi bi-kanban"></i> Projects
            </a>
            <a href="admin_orders.php" class="list-group-item list-group-item-action <?php echo $current_page === 'admin_orders.php' ? 'active' : ''; ?>">
                <i class="bi bi-cart3"></i> Orders
            </a>
            <a href="admin_appointments.php" class="list-group-item list-group-item-action <?php echo $current_page === 'admin_appointments.php' ? 'active' : ''; ?>">
                <i class="bi bi-calendar-event"></i> Appointments
            </a>
            <a href="admin_inventory.php" class="list-group-item list-group-item-action <?php echo $current_page === 'admin_inventory.php' ? 'active' : ''; ?>">
                <i class="bi bi-box-seam"></i> Inventory
            </a>
            <a href="admin_clients.php" class="list-group-item list-group-item-action <?php echo $current_page === 'admin_clients.php' ? 'active' : ''; ?>">
                <i class="bi bi-people"></i> Clients
            </a>
            <a href="admin_flutter_management.php" class="list-group-item list-group-item-action <?php echo $current_page === 'admin_flutter_management.php' ? 'active' : ''; ?>">
                <i class="bi bi-phone"></i> Flutter App
            </a>
            <a href="admin_feedback.php" class="list-group-item list-group-item-action <?php echo $current_page === 'admin_feedback.php' ? 'active' : ''; ?>">
                <i class="bi bi-star"></i> Feedback
            </a>
            <a href="admin_reports.php" class="list-group-item list-group-item-action <?php echo $current_page === 'admin_reports.php' ? 'active' : ''; ?>">
                <i class="bi bi-graph-up"></i> Reports
            </a>
            <a href="admin_settings.php" class="list-group-item list-group-item-action <?php echo $current_page === 'admin_settings.php' ? 'active' : ''; ?>">
                <i class="bi bi-gear"></i> Settings
            </a>
        </div>
    </div>
</div> 