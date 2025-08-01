<?php
session_start();

// Check if user is logged in and is admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin"){
    header("location: login.php");
    exit;
}

require_once "connection.php";

// Get statistics
$stats = [];

// Total projects
$sql = "SELECT 
            COUNT(*) as total_projects,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_projects,
            COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as ongoing_projects,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_projects
        FROM projects";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$stats['projects'] = $stmt->fetch(PDO::FETCH_ASSOC);

// Total orders and revenue
$sql = "SELECT 
            COUNT(*) as total_orders,
            SUM(total_amount) as total_revenue
        FROM orders 
        WHERE status != 'cancelled'";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$stats['orders'] = $stmt->fetch(PDO::FETCH_ASSOC);

// Total clients
$sql = "SELECT COUNT(*) as total_clients FROM users WHERE role = 'client'";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$stats['clients'] = $stmt->fetch(PDO::FETCH_ASSOC);

// Today's appointments
$sql = "SELECT COUNT(*) as today_appointments 
        FROM appointments 
        WHERE appointment_date = CURDATE() 
        AND status = 'scheduled'";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$stats['appointments'] = $stmt->fetch(PDO::FETCH_ASSOC);

// Recent projects
$sql = "SELECT p.*, u.full_name as client_name 
        FROM projects p 
        JOIN users u ON p.client_id = u.id 
        ORDER BY p.created_at DESC 
        LIMIT 5";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$recent_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pending orders
$sql = "SELECT o.*, u.full_name as client_name, p.title as project_title 
        FROM orders o 
        JOIN users u ON o.client_id = u.id 
        JOIN projects p ON o.project_id = p.id 
        WHERE o.status = 'pending' 
        ORDER BY o.created_at DESC 
        LIMIT 5";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$pending_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Today's appointments
$sql = "SELECT a.*, u.full_name as client_name, p.title as project_title 
        FROM appointments a 
        JOIN users u ON a.client_id = u.id 
        JOIN projects p ON a.project_id = p.id 
        WHERE a.appointment_date = CURDATE() 
        AND a.status = 'scheduled' 
        ORDER BY a.appointment_date";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$today_appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Low stock items (items with quantity <= 10)
$sql = "SELECT * FROM inventory WHERE quantity <= 10 ORDER BY quantity ASC LIMIT 5";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$low_stock = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ClearTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'components/admin_navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-3">
                <?php include 'components/admin_sidebar.php'; ?>
            </div>
            
            <div class="col-md-9">
                <h4 class="mb-4">Dashboard Overview</h4>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <h6 class="card-title">Total Projects</h6>
                                <h2 class="mb-0"><?php echo $stats['projects']['total_projects']; ?></h2>
                                <small>
                                    <?php echo $stats['projects']['ongoing_projects']; ?> ongoing
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <h6 class="card-title">Total Revenue</h6>
                                <h2 class="mb-0">₱<?php echo number_format($stats['orders']['total_revenue'], 2); ?></h2>
                                <small>
                                    <?php echo $stats['orders']['total_orders']; ?> orders
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <h6 class="card-title">Total Clients</h6>
                                <h2 class="mb-0"><?php echo $stats['clients']['total_clients']; ?></h2>
                                <small>Registered users</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body">
                                <h6 class="card-title">Today's Appointments</h6>
                                <h2 class="mb-0"><?php echo $stats['appointments']['today_appointments']; ?></h2>
                                <small>Scheduled installations</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Recent Projects -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Recent Projects</h6>
                                <a href="admin_projects.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body p-0">
                                <div class="list-group list-group-flush">
                                    <?php foreach($recent_projects as $project): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($project['title']); ?></h6>
                                                <small class="text-muted">
                                                    <?php echo date('M j', strtotime($project['created_at'])); ?>
                                                </small>
                                            </div>
                                            <p class="mb-1">Client: <?php echo htmlspecialchars($project['client_name']); ?></p>
                                            <span class="badge bg-<?php 
                                                echo match($project['status']) {
                                                    'pending' => 'warning',
                                                    'approved' => 'info',
                                                    'in_progress' => 'primary',
                                                    'completed' => 'success',
                                                    'cancelled' => 'danger',
                                                    default => 'secondary'
                                                };
                                            ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pending Orders -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Pending Orders</h6>
                                <a href="admin_orders.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body p-0">
                                <div class="list-group list-group-flush">
                                    <?php foreach($pending_orders as $order): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($order['project_title']); ?></h6>
                                                <small class="text-muted">
                                                    ₱<?php echo number_format($order['total_amount'], 2); ?>
                                                </small>
                                            </div>
                                            <p class="mb-1">Client: <?php echo htmlspecialchars($order['client_name']); ?></p>
                                            <small class="text-muted">
                                                Ordered: <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                                            </small>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Today's Appointments -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Today's Appointments</h6>
                                <a href="admin_appointments.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if(empty($today_appointments)): ?>
                                    <div class="p-3 text-center text-muted">
                                        No appointments scheduled for today
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach($today_appointments as $appointment): ?>
                                            <div class="list-group-item">
                                                <div class="d-flex w-100 justify-content-between">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($appointment['project_title']); ?></h6>
                                                    <small class="text-muted">
                                                        <?php echo date('g:i A', strtotime($appointment['appointment_date'])); ?>
                                                    </small>
                                                </div>
                                                <p class="mb-1">Client: <?php echo htmlspecialchars($appointment['client_name']); ?></p>
                                                <?php if($appointment['notes']): ?>
                                                    <small class="text-muted"><?php echo htmlspecialchars($appointment['notes']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Low Stock Alert -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Low Stock Alert</h6>
                                <a href="admin_inventory.php" class="btn btn-sm btn-primary">View All</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if(empty($low_stock)): ?>
                                    <div class="p-3 text-center text-muted">
                                        No items low in stock
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach($low_stock as $item): ?>
                                            <div class="list-group-item">
                                                <div class="d-flex w-100 justify-content-between">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($item['item_name']); ?></h6>
                                                    <span class="badge bg-danger">
                                                        <?php echo $item['quantity']; ?> left
                                                    </span>
                                                </div>
                                                <small class="text-muted">
                                                    Low Stock Threshold: 10
                                                </small>
                                            </div>
                                        <?php endforeach; ?>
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
</body>
</html> 