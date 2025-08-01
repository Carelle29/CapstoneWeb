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

// Handle client actions
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST["delete_client"])){
        $client_id = (int)$_POST["client_id"];
        
        try {
            $pdo->beginTransaction();
            
            // Delete related records first
            $sql = "DELETE FROM appointments WHERE client_id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $client_id]);
            
            $sql = "DELETE FROM messages WHERE sender_id = :id OR receiver_id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $client_id]);
            
            $sql = "DELETE FROM notifications WHERE user_id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $client_id]);
            
            $sql = "DELETE FROM feedback WHERE client_id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $client_id]);
            
            // Delete orders and related items
            $sql = "DELETE oi FROM order_items oi 
                    INNER JOIN orders o ON oi.order_id = o.id 
                    WHERE o.client_id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $client_id]);
            
            $sql = "DELETE FROM orders WHERE client_id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $client_id]);
            
            // Delete projects and related updates
            $sql = "DELETE FROM project_updates WHERE project_id IN (SELECT id FROM projects WHERE client_id = :id)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $client_id]);
            
            $sql = "DELETE FROM projects WHERE client_id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $client_id]);
            
            // Finally, delete the client
            $sql = "DELETE FROM users WHERE id = :id AND role = 'client'";
            $stmt = $pdo->prepare($sql);
            if($stmt->execute([':id' => $client_id])){
                $pdo->commit();
                $success_message = "Client and all related data deleted successfully!";
            }
        } catch(Exception $e) {
            $pdo->rollBack();
            $error_message = "Error: " . $e->getMessage();
        }
    }
    
    if(isset($_POST["update_client"])){
        $client_id = (int)$_POST["client_id"];
        $full_name = trim($_POST["full_name"]);
        $email = trim($_POST["email"]);
        $phone = trim($_POST["phone"]);
        
        if(empty($full_name) || empty($email)){
            $error_message = "Name and email are required.";
        } else {
            try {
                $sql = "UPDATE users 
                        SET full_name = :full_name,
                            email = :email,
                            phone = :phone
                        WHERE id = :id AND role = 'client'";
                $stmt = $pdo->prepare($sql);
                if($stmt->execute([
                    ':full_name' => $full_name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':id' => $client_id
                ])){
                    $success_message = "Client information updated successfully!";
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
}

// Get all clients with their project counts and latest activity
$sql = "SELECT u.*,
               COUNT(DISTINCT p.id) as project_count,
               COUNT(DISTINCT o.id) as order_count,
               COUNT(DISTINCT a.id) as appointment_count,
               MAX(GREATEST(COALESCE(p.created_at, '1970-01-01'),
                          COALESCE(o.created_at, '1970-01-01'),
                          COALESCE(a.created_at, '1970-01-01'))) as latest_activity
        FROM users u
        LEFT JOIN projects p ON u.id = p.client_id
        LEFT JOIN orders o ON u.id = o.client_id
        LEFT JOIN appointments a ON u.id = a.client_id
        WHERE u.role = 'client'
        GROUP BY u.id
        ORDER BY u.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Management - ClearTrack</title>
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

                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Client Management</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Contact Info</th>
                                        <th>Projects</th>
                                        <th>Orders</th>
                                        <th>Appointments</th>
                                        <th>Latest Activity</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($clients as $client): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($client['full_name']); ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($client['email']); ?><br>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($client['phone'] ?? 'No phone'); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary">
                                                    <?php echo $client['project_count']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?php echo $client['order_count']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-success">
                                                    <?php echo $client['appointment_count']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php 
                                                    if($client['latest_activity'] && $client['latest_activity'] != '1970-01-01') {
                                                        echo date('M j, Y', strtotime($client['latest_activity']));
                                                    } else {
                                                        echo 'No activity';
                                                    }
                                                ?>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-primary" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editClientModal"
                                                        data-client-id="<?php echo $client['id']; ?>"
                                                        data-client-name="<?php echo htmlspecialchars($client['full_name']); ?>"
                                                        data-client-email="<?php echo htmlspecialchars($client['email']); ?>"
                                                        data-client-phone="<?php echo htmlspecialchars($client['phone'] ?? ''); ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <a href="admin_projects.php?client_id=<?php echo $client['id']; ?>" 
                                                   class="btn btn-sm btn-info">
                                                    <i class="bi bi-folder"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-danger"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteClientModal"
                                                        data-client-id="<?php echo $client['id']; ?>"
                                                        data-client-name="<?php echo htmlspecialchars($client['full_name']); ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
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

    <!-- Edit Client Modal -->
    <div class="modal fade" id="editClientModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Client Information</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="update_client" value="1">
                        <input type="hidden" name="client_id" id="edit_client_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" id="edit_phone" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Client</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Client Modal -->
    <div class="modal fade" id="deleteClientModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete <strong id="delete_client_name"></strong>?</p>
                    <p class="text-danger">
                        Warning: This will permanently delete:
                        <ul>
                            <li>All client projects and updates</li>
                            <li>All orders and order items</li>
                            <li>All appointments</li>
                            <li>All messages and notifications</li>
                            <li>All feedback</li>
                        </ul>
                        This action cannot be undone.
                    </p>
                </div>
                <form method="post">
                    <input type="hidden" name="delete_client" value="1">
                    <input type="hidden" name="client_id" id="delete_client_id">
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Client</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Edit Client Modal
        document.getElementById('editClientModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const clientId = button.getAttribute('data-client-id');
            const clientName = button.getAttribute('data-client-name');
            const clientEmail = button.getAttribute('data-client-email');
            const clientPhone = button.getAttribute('data-client-phone');
            
            document.getElementById('edit_client_id').value = clientId;
            document.getElementById('edit_full_name').value = clientName;
            document.getElementById('edit_email').value = clientEmail;
            document.getElementById('edit_phone').value = clientPhone;
        });

        // Delete Client Modal
        document.getElementById('deleteClientModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const clientId = button.getAttribute('data-client-id');
            const clientName = button.getAttribute('data-client-name');
            
            document.getElementById('delete_client_id').value = clientId;
            document.getElementById('delete_client_name').textContent = clientName;
        });
    </script>
</body>
</html> 