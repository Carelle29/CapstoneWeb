<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "connection.php";

// Get user details
$sql = "SELECT * FROM users WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(":id", $_SESSION["id"], PDO::PARAM_INT);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get user's statistics
$sql = "SELECT 
            COUNT(*) as total_projects,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_projects,
            COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as ongoing_projects
        FROM projects 
        WHERE client_id = :client_id";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(":client_id", $_SESSION["id"], PDO::PARAM_INT);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get total spending
$sql = "SELECT SUM(total_amount) as total_spending 
        FROM orders 
        WHERE client_id = :client_id 
        AND status != 'cancelled'";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(":client_id", $_SESSION["id"], PDO::PARAM_INT);
$stmt->execute();
$spending = $stmt->fetch(PDO::FETCH_ASSOC);

$success_message = $error_message = "";

// Handle profile update
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST["update_profile"])){
        $full_name = trim($_POST["full_name"]);
        $phone = trim($_POST["phone"]);
        $current_password = trim($_POST["current_password"]);
        $new_password = trim($_POST["new_password"]);
        $confirm_password = trim($_POST["confirm_password"]);
        
        // Validate current password if trying to change password
        if(!empty($new_password)){
            if(empty($current_password)){
                $error_message = "Please enter your current password to change password.";
            } elseif(!password_verify($current_password, $user["password"])){
                $error_message = "Current password is incorrect.";
            } elseif(empty($confirm_password)){
                $error_message = "Please confirm your new password.";
            } elseif($new_password != $confirm_password){
                $error_message = "New password and confirmation do not match.";
            } elseif(strlen($new_password) < 6){
                $error_message = "New password must have at least 6 characters.";
            }
        }
        
        if(empty($error_message)){
            // Update profile
            $sql = "UPDATE users SET full_name = :full_name, phone = :phone";
            $params = [
                ":full_name" => $full_name,
                ":phone" => $phone,
                ":id" => $_SESSION["id"]
            ];
            
            // Add password update if new password is provided
            if(!empty($new_password)){
                $sql .= ", password = :password";
                $params[":password"] = password_hash($new_password, PASSWORD_DEFAULT);
            }
            
            $sql .= " WHERE id = :id";
            
            $stmt = $pdo->prepare($sql);
            if($stmt->execute($params)){
                $success_message = "Profile updated successfully!";
                // Refresh user data
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
                $stmt->bindParam(":id", $_SESSION["id"], PDO::PARAM_INT);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error_message = "Something went wrong. Please try again later.";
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
    <title>My Profile - ClearTrack</title>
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
                    <li class="nav-item">
                        <a class="nav-link active" href="profile.php">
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

        <div class="row">
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Account Overview</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <i class="bi bi-person-circle display-1"></i>
                            <h4 class="mt-2"><?php echo htmlspecialchars($user["full_name"]); ?></h4>
                            <p class="text-muted"><?php echo htmlspecialchars($user["email"]); ?></p>
                        </div>
                        
                        <div class="list-group list-group-flush">
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                Total Projects
                                <span class="badge bg-primary rounded-pill"><?php echo $stats["total_projects"]; ?></span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                Completed Projects
                                <span class="badge bg-success rounded-pill"><?php echo $stats["completed_projects"]; ?></span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                Ongoing Projects
                                <span class="badge bg-info rounded-pill"><?php echo $stats["ongoing_projects"]; ?></span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                Total Spending
                                <span class="badge bg-secondary">₱<?php echo number_format($spending["total_spending"], 2); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Edit Profile</h5>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <input type="hidden" name="update_profile" value="1">
                            
                            <div class="mb-3">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input type="text" name="full_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($user["full_name"]); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($user["email"]); ?>" readonly disabled>
                                <small class="text-muted">Email cannot be changed</small>
                            </div>

                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($user["phone"]); ?>">
                            </div>

                            <h6 class="mb-3 mt-4">Change Password</h6>
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control">
                            </div>

                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control">
                            </div>

                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control">
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Update Profile</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 