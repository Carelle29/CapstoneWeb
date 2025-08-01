<?php
session_start();

// Check if user is logged in and is admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin"){
    header("location: login.php");
    exit;
}

require_once "connection.php";
require_once "notification.php";

$notification = new Notification($pdo);
$success_message = $error_message = "";

// Handle settings update
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST["update_profile"])){
        $full_name = trim($_POST["full_name"]);
        $email = trim($_POST["email"]);
        $current_password = trim($_POST["current_password"]);
        $new_password = trim($_POST["new_password"]);
        $confirm_password = trim($_POST["confirm_password"]);
        
        // Validate current password
        $sql = "SELECT password FROM users WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $_SESSION["id"]]);
        $user = $stmt->fetch();
        
        if(!password_verify($current_password, $user["password"])){
            $error_message = "Current password is incorrect.";
        } elseif(!empty($new_password) && $new_password != $confirm_password) {
            $error_message = "New passwords do not match.";
        } else {
            try {
                if(!empty($new_password)){
                    $sql = "UPDATE users 
                            SET full_name = :full_name,
                                email = :email,
                                password = :password
                            WHERE id = :id";
                    $params = [
                        ':full_name' => $full_name,
                        ':email' => $email,
                        ':password' => password_hash($new_password, PASSWORD_DEFAULT),
                        ':id' => $_SESSION["id"]
                    ];
                } else {
                    $sql = "UPDATE users 
                            SET full_name = :full_name,
                                email = :email
                            WHERE id = :id";
                    $params = [
                        ':full_name' => $full_name,
                        ':email' => $email,
                        ':id' => $_SESSION["id"]
                    ];
                }
                
                $stmt = $pdo->prepare($sql);
                if($stmt->execute($params)){
                    $_SESSION["full_name"] = $full_name;
                    $success_message = "Profile updated successfully!";
                } else {
                    $error_message = "Something went wrong. Please try again later.";
                }
            } catch(PDOException $e) {
                if($e->getCode() == 23000) { // Duplicate entry error
                    $error_message = "Email address already exists.";
                } else {
                    $error_message = "Database error: " . $e->getMessage();
                }
            }
        }
    }
    
    if(isset($_POST["update_notification_settings"])){
        $email_notifications = isset($_POST["email_notifications"]) ? 1 : 0;
        $sms_notifications = isset($_POST["sms_notifications"]) ? 1 : 0;
        
        try {
            $sql = "UPDATE users 
                    SET email_notifications = :email,
                        sms_notifications = :sms
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            if($stmt->execute([
                ':email' => $email_notifications,
                ':sms' => $sms_notifications,
                ':id' => $_SESSION["id"]
            ])){
                $success_message = "Notification settings updated successfully!";
            } else {
                $error_message = "Something went wrong. Please try again later.";
            }
        } catch(Exception $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}

// Get current user data
$sql = "SELECT * FROM users WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $_SESSION["id"]]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - ClearTrack</title>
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
                    <!-- Profile Settings -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Profile Settings</h5>
                            </div>
                            <div class="card-body">
                                <form method="post">
                                    <input type="hidden" name="update_profile" value="1">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="full_name" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Current Password</label>
                                        <input type="password" name="current_password" class="form-control" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">New Password</label>
                                        <input type="password" name="new_password" class="form-control">
                                        <small class="text-muted">Leave blank to keep current password</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Confirm New Password</label>
                                        <input type="password" name="confirm_password" class="form-control">
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">Update Profile</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Notification Settings -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Notification Settings</h5>
                            </div>
                            <div class="card-body">
                                <form method="post">
                                    <input type="hidden" name="update_notification_settings" value="1">
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input type="checkbox" name="email_notifications" class="form-check-input" 
                                                   id="emailNotifications" <?php echo $user['email_notifications'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="emailNotifications">
                                                Email Notifications
                                            </label>
                                        </div>
                                        <small class="text-muted d-block">
                                            Receive notifications about new orders, project updates, and system alerts via email.
                                        </small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input type="checkbox" name="sms_notifications" class="form-check-input" 
                                                   id="smsNotifications" <?php echo $user['sms_notifications'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="smsNotifications">
                                                SMS Notifications
                                            </label>
                                        </div>
                                        <small class="text-muted d-block">
                                            Receive important alerts and updates via SMS.
                                        </small>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">Update Notification Settings</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- System Information -->
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">System Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <p class="mb-1"><strong>PHP Version:</strong></p>
                                        <p class="text-muted"><?php echo phpversion(); ?></p>
                                    </div>
                                    <div class="col-md-4">
                                        <p class="mb-1"><strong>MySQL Version:</strong></p>
                                        <p class="text-muted"><?php echo $pdo->getAttribute(PDO::ATTR_SERVER_VERSION); ?></p>
                                    </div>
                                    <div class="col-md-4">
                                        <p class="mb-1"><strong>Server Software:</strong></p>
                                        <p class="text-muted"><?php echo $_SERVER['SERVER_SOFTWARE']; ?></p>
                                    </div>
                                </div>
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