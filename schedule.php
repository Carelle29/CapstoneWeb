<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "connection.php";

// Get user's projects that are approved but don't have appointments
$sql = "SELECT p.* FROM projects p 
        LEFT JOIN appointments a ON p.id = a.project_id 
        WHERE p.client_id = :client_id 
        AND p.status = 'approved' 
        AND a.id IS NULL 
        ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(":client_id", $_SESSION["id"], PDO::PARAM_INT);
$stmt->execute();
$available_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

$success_message = $error_message = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $project_id = trim($_POST["project_id"]);
    $appointment_date = trim($_POST["appointment_date"]);
    $appointment_time = trim($_POST["appointment_time"]);
    $notes = trim($_POST["notes"]);
    
    // Basic validation
    if(empty($project_id) || empty($appointment_date) || empty($appointment_time)){
        $error_message = "Please fill in all required fields.";
    } else {
        // Check if date is in the future
        $selected_datetime = strtotime($appointment_date . ' ' . $appointment_time);
        if($selected_datetime < time()){
            $error_message = "Please select a future date and time.";
        } else {
            // Check if the time slot is available (no other appointments within 2 hours)
            $start_time = date('H:i:s', strtotime('-2 hours', $selected_datetime));
            $end_time = date('H:i:s', strtotime('+2 hours', $selected_datetime));
            
            $sql = "SELECT COUNT(*) FROM appointments 
                    WHERE appointment_date = :date 
                    AND appointment_time BETWEEN :start_time AND :end_time 
                    AND status = 'scheduled'";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(":date", $appointment_date);
            $stmt->bindParam(":start_time", $start_time);
            $stmt->bindParam(":end_time", $end_time);
            $stmt->execute();
            
            if($stmt->fetchColumn() > 0){
                $error_message = "This time slot is not available. Please select a different time.";
            } else {
                // Create the appointment
                $sql = "INSERT INTO appointments (project_id, client_id, appointment_date, appointment_time, notes, status) 
                        VALUES (:project_id, :client_id, :date, :time, :notes, 'scheduled')";
                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(":project_id", $project_id);
                $stmt->bindParam(":client_id", $_SESSION["id"]);
                $stmt->bindParam(":date", $appointment_date);
                $stmt->bindParam(":time", $appointment_time);
                $stmt->bindParam(":notes", $notes);
                
                if($stmt->execute()){
                    // Update project status
                    $sql = "UPDATE projects SET status = 'in_progress' WHERE id = :project_id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindParam(":project_id", $project_id);
                    $stmt->execute();
                    
                    $success_message = "Installation appointment scheduled successfully!";
                } else {
                    $error_message = "Something went wrong. Please try again later.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Installation - ClearTrack</title>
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
                        <a class="nav-link active" href="schedule.php">Schedule Installation</a>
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
            <div class="card-header">
                <h5 class="mb-0">Schedule Installation</h5>
            </div>
            <div class="card-body">
                <?php if(empty($available_projects)): ?>
                    <div class="alert alert-info">
                        No approved projects available for scheduling. Please wait for your orders to be approved.
                    </div>
                <?php else: ?>
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        <div class="mb-3">
                            <label for="project_id" class="form-label">Select Project</label>
                            <select name="project_id" class="form-control" required>
                                <option value="">Choose a project...</option>
                                <?php foreach($available_projects as $project): ?>
                                    <option value="<?php echo $project['id']; ?>">
                                        <?php echo htmlspecialchars($project['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="appointment_date" class="form-label">Installation Date</label>
                                    <input type="date" name="appointment_date" class="form-control" 
                                           min="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="appointment_time" class="form-label">Installation Time</label>
                                    <input type="time" name="appointment_time" class="form-control" 
                                           min="08:00" max="17:00" required>
                                    <small class="text-muted">Available hours: 8:00 AM - 5:00 PM</small>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label">Additional Notes</label>
                            <textarea name="notes" class="form-control" rows="3" 
                                      placeholder="Any special instructions or requirements..."></textarea>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">Schedule Installation</button>
                            <a href="home.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 