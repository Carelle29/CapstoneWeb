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

// Handle profile update
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST["update_profile"])){
        $full_name = trim($_POST["full_name"]);
        $email = trim($_POST["email"]);
        $phone = trim($_POST["phone"]);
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
                                phone = :phone,
                                password = :password
                            WHERE id = :id";
                    $params = [
                        ':full_name' => $full_name,
                        ':email' => $email,
                        ':phone' => $phone,
                        ':password' => password_hash($new_password, PASSWORD_DEFAULT),
                        ':id' => $_SESSION["id"]
                    ];
                } else {
                    $sql = "UPDATE users 
                            SET full_name = :full_name,
                                email = :email,
                                phone = :phone
                            WHERE id = :id";
                    $params = [
                        ':full_name' => $full_name,
                        ':email' => $email,
                        ':phone' => $phone,
                        ':id' => $_SESSION["id"]
                    ];
                }
                
                $stmt = $pdo->prepare($sql);
                if($stmt->execute($params)){
                    $_SESSION["full_name"] = $full_name;
                    $success_message = "Profile updated successfully!";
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
}

// Get current user data
$sql = "SELECT * FROM users WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $_SESSION["id"]]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent activity
$sql = "SELECT 'project' as type, id, title as name, status, created_at
        FROM projects 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        UNION ALL
        SELECT 'order' as type, id, CONCAT('Order #', id) as name, status, created_at
        FROM orders 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        UNION ALL
        SELECT 'stock' as type, sa.id, 
               CONCAT(i.item_name, ' (', sa.adjustment_type, ': ', sa.quantity, ')') as name,
               sa.adjustment_type as status, sa.created_at
        FROM stock_adjustments sa
        JOIN inventory i ON sa.inventory_id = i.id
        WHERE sa.adjusted_by = :user_id
        AND sa.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ORDER BY created_at DESC
        LIMIT 10";
$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $_SESSION["id"]]);
$recent_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$sql = "SELECT 
            (SELECT COUNT(*) FROM projects WHERE status = 'in_progress') as active_projects,
            (SELECT COUNT(*) FROM orders WHERE status = 'pending') as pending_orders,
            (SELECT COUNT(*) FROM inventory WHERE quantity <= 10) as low_stock_items";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - ClearTrack</title>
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
                    <!-- Profile Information -->
                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <div class="mb-3">
                                    <i class="bi bi-person-circle" style="font-size: 4rem;"></i>
                                </div>
                                <h5 class="card-title"><?php echo htmlspecialchars($user['full_name']); ?></h5>
                                <p class="text-muted mb-1"><?php echo htmlspecialchars($user['email']); ?></p>
                                <p class="text-muted mb-3"><?php echo htmlspecialchars($user['phone'] ?? 'No phone number'); ?></p>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                                    Edit Profile
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="col-md-8 mb-4">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted">Active Projects</h6>
                                        <h2 class="mb-0"><?php echo $stats['active_projects']; ?></h2>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted">Pending Orders</h6>
                                        <h2 class="mb-0"><?php echo $stats['pending_orders']; ?></h2>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h6 class="text-muted">Low Stock Items</h6>
                                        <h2 class="mb-0"><?php echo $stats['low_stock_items']; ?></h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Recent Activity</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Type</th>
                                                <th>Details</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($recent_activity as $activity): ?>
                                                <tr>
                                                    <td><?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            echo match($activity['type']) {
                                                                'project' => 'primary',
                                                                'order' => 'info',
                                                                'stock' => 'success',
                                                                default => 'secondary'
                                                            };
                                                        ?>">
                                                            <?php echo ucfirst($activity['type']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($activity['name']); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            echo match($activity['status']) {
                                                                'pending' => 'warning',
                                                                'approved' => 'info',
                                                                'in_progress' => 'primary',
                                                                'completed' => 'success',
                                                                'cancelled' => 'danger',
                                                                'addition' => 'success',
                                                                'deduction' => 'danger',
                                                                default => 'secondary'
                                                            };
                                                        ?>">
                                                            <?php echo ucfirst($activity['status']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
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
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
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
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 