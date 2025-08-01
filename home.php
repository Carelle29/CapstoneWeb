<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

// Check if user is admin, redirect to admin dashboard if true
if(isset($_SESSION["role"]) && $_SESSION["role"] === "admin"){
    header("location: dashboard.php");
    exit;
}

require_once "connection.php";

// Get user's projects
$sql = "SELECT * FROM projects WHERE client_id = :client_id ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(":client_id", $_SESSION["id"], PDO::PARAM_INT);
$stmt->execute();
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user's appointments
$sql = "SELECT * FROM appointments WHERE client_id = :client_id AND status = 'scheduled' ORDER BY appointment_date, appointment_time";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(":client_id", $_SESSION["id"], PDO::PARAM_INT);
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - ClearTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="home.php">Imagenetion</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link active" href="home.php">Home</a>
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
        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">My Projects</h5>
                        <a href="order.php" class="btn btn-primary btn-sm">New Project</a>
                    </div>
                    <div class="card-body">
                        <?php if(empty($projects)): ?>
                            <p class="text-muted">No projects found. Start by creating a new project!</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Status</th>
                                            <th>Start Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($projects as $project): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($project['title']); ?></td>
                                                <td>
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
                                                </td>
                                                <td><?php echo $project['start_date'] ? date('M d, Y', strtotime($project['start_date'])) : 'Not set'; ?></td>
                                                <td>
                                                    <a href="project_status.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i> View
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Upcoming Appointments</h5>
                    </div>
                    <div class="card-body">
                        <?php if(empty($appointments)): ?>
                            <p class="text-muted">No upcoming appointments.</p>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach($appointments as $appointment): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Installation Appointment</h6>
                                            <small class="text-muted">
                                                <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                            </small>
                                        </div>
                                        <p class="mb-1">
                                            <?php echo date('F d, Y', strtotime($appointment['appointment_date'])); ?>
                                        </p>
                                        <?php if($appointment['notes']): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars($appointment['notes']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="order.php" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> New Order
                            </a>
                            <a href="schedule.php" class="btn btn-outline-primary">
                                <i class="bi bi-calendar-plus"></i> Schedule Installation
                            </a>
                            <a href="feedback.php" class="btn btn-outline-primary">
                                <i class="bi bi-star"></i> Submit Feedback
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 