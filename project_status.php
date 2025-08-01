<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "connection.php";

// Check if project ID is provided
if(!isset($_GET["id"])){
    header("location: home.php");
    exit;
}

$project_id = $_GET["id"];

// Get project details
$sql = "SELECT p.*, o.total_amount, o.status as order_status 
        FROM projects p 
        LEFT JOIN orders o ON p.id = o.project_id 
        WHERE p.id = :project_id AND p.client_id = :client_id";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(":project_id", $project_id, PDO::PARAM_INT);
$stmt->bindParam(":client_id", $_SESSION["id"], PDO::PARAM_INT);
$stmt->execute();

if($stmt->rowCount() == 0){
    header("location: home.php");
    exit;
}

$project = $stmt->fetch(PDO::FETCH_ASSOC);

// Get order items
$sql = "SELECT oi.*, i.item_name 
        FROM order_items oi 
        JOIN orders o ON oi.order_id = o.id 
        JOIN inventory i ON oi.inventory_id = i.id 
        WHERE o.project_id = :project_id";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(":project_id", $project_id, PDO::PARAM_INT);
$stmt->execute();
$order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get appointment details
$sql = "SELECT * FROM appointments WHERE project_id = :project_id ORDER BY appointment_date, appointment_time";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(":project_id", $project_id, PDO::PARAM_INT);
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get feedback if project is completed
$feedback = null;
if($project['status'] === 'completed'){
    $sql = "SELECT * FROM feedback WHERE project_id = :project_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":project_id", $project_id, PDO::PARAM_INT);
    $stmt->execute();
    $feedback = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle feedback submission
$feedback_message = "";
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["rating"])){
    $rating = trim($_POST["rating"]);
    $comment = trim($_POST["comment"]);
    
    $sql = "INSERT INTO feedback (project_id, client_id, rating, comment) VALUES (:project_id, :client_id, :rating, :comment)";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":project_id", $project_id, PDO::PARAM_INT);
    $stmt->bindParam(":client_id", $_SESSION["id"], PDO::PARAM_INT);
    $stmt->bindParam(":rating", $rating, PDO::PARAM_INT);
    $stmt->bindParam(":comment", $comment, PDO::PARAM_STR);
    
    if($stmt->execute()){
        $feedback_message = "Thank you for your feedback!";
        // Refresh the page to show the submitted feedback
        header("location: " . $_SERVER["PHP_SELF"] . "?id=" . $project_id);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Status - ClearTrack</title>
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
        <?php if(!empty($feedback_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $feedback_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Project Details</h5>
                    </div>
                    <div class="card-body">
                        <h4><?php echo htmlspecialchars($project['title']); ?></h4>
                        <p class="text-muted"><?php echo htmlspecialchars($project['description']); ?></p>
                        
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <p><strong>Status:</strong> 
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
                                </p>
                                <p><strong>Created:</strong> <?php echo date('M d, Y', strtotime($project['created_at'])); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Start Date:</strong> <?php echo $project['start_date'] ? date('M d, Y', strtotime($project['start_date'])) : 'Not set'; ?></p>
                                <p><strong>End Date:</strong> <?php echo $project['end_date'] ? date('M d, Y', strtotime($project['end_date'])) : 'Not set'; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Order Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Quantity</th>
                                        <th>Unit Price</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($order_items as $item): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                            <td><?php echo $item['quantity']; ?></td>
                                            <td>₱<?php echo number_format($item['unit_price'], 2); ?></td>
                                            <td>₱<?php echo number_format($item['quantity'] * $item['unit_price'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-end"><strong>Total Amount:</strong></td>
                                        <td><strong>₱<?php echo number_format($project['total_amount'], 2); ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Installation Schedule</h5>
                    </div>
                    <div class="card-body">
                        <?php if(empty($appointments)): ?>
                            <p class="text-muted">No installation appointments scheduled yet.</p>
                            <?php if($project['status'] === 'approved'): ?>
                                <a href="schedule.php" class="btn btn-primary">Schedule Installation</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php foreach($appointments as $appointment): ?>
                                <div class="mb-3">
                                    <h6>Installation Appointment</h6>
                                    <p class="mb-1">
                                        <strong>Date:</strong> <?php echo date('F d, Y', strtotime($appointment['appointment_date'])); ?>
                                    </p>
                                    <p class="mb-1">
                                        <strong>Time:</strong> <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                    </p>
                                    <p class="mb-1">
                                        <strong>Status:</strong> 
                                        <span class="badge bg-<?php 
                                            echo match($appointment['status']) {
                                                'scheduled' => 'info',
                                                'completed' => 'success',
                                                'cancelled' => 'danger'
                                            };
                                        ?>">
                                            <?php echo ucfirst($appointment['status']); ?>
                                        </span>
                                    </p>
                                    <?php if($appointment['notes']): ?>
                                        <p class="mb-0">
                                            <strong>Notes:</strong><br>
                                            <?php echo nl2br(htmlspecialchars($appointment['notes'])); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if($project['status'] === 'completed' && !$feedback): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Submit Feedback</h5>
                        </div>
                        <div class="card-body">
                            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"] . "?id=" . $project_id); ?>" method="post">
                                <div class="mb-3">
                                    <label for="rating" class="form-label">Rating</label>
                                    <select name="rating" class="form-control" required>
                                        <option value="">Select rating...</option>
                                        <option value="5">5 - Excellent</option>
                                        <option value="4">4 - Very Good</option>
                                        <option value="3">3 - Good</option>
                                        <option value="2">2 - Fair</option>
                                        <option value="1">1 - Poor</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="comment" class="form-label">Comment</label>
                                    <textarea name="comment" class="form-control" rows="3"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Submit Feedback</button>
                            </form>
                        </div>
                    </div>
                <?php elseif($feedback): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Your Feedback</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-2">
                                <strong>Rating:</strong>
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi bi-star<?php echo $i <= $feedback['rating'] ? '-fill' : ''; ?> text-warning"></i>
                                <?php endfor; ?>
                            </div>
                            <?php if($feedback['comment']): ?>
                                <div>
                                    <strong>Comment:</strong>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($feedback['comment'])); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 