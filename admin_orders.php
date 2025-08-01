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

// Handle order actions
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST["approve_order"])){
        $order_id = (int)$_POST["order_id"];
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // Update order status
            $sql = "UPDATE orders SET status = 'approved' WHERE id = :order_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':order_id' => $order_id]);
            
            // Update project status
            $sql = "UPDATE projects p 
                    JOIN orders o ON p.id = o.project_id 
                    SET p.status = 'approved' 
                    WHERE o.id = :order_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':order_id' => $order_id]);
            
            // Deduct inventory
            $sql = "SELECT inventory_id, quantity FROM order_items WHERE order_id = :order_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':order_id' => $order_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach($items as $item){
                $sql = "UPDATE inventory 
                        SET quantity = quantity - :quantity 
                        WHERE id = :id AND quantity >= :quantity";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':quantity' => $item['quantity'],
                    ':id' => $item['inventory_id']
                ]);
                
                if($stmt->rowCount() == 0){
                    throw new Exception("Insufficient stock for one or more items.");
                }
            }
            
            $pdo->commit();
            $notification->notifyOrderApproval($order_id);
            $success_message = "Order approved successfully!";
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $error_message = $e->getMessage();
        }
    }
    
    if(isset($_POST["reject_order"])){
        $order_id = (int)$_POST["order_id"];
        $rejection_reason = trim($_POST["rejection_reason"]);
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // Update order status
            $sql = "UPDATE orders 
                    SET status = 'rejected', rejection_reason = :reason 
                    WHERE id = :order_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':order_id' => $order_id,
                ':reason' => $rejection_reason
            ]);
            
            // Update project status
            $sql = "UPDATE projects p 
                    JOIN orders o ON p.id = o.project_id 
                    SET p.status = 'cancelled' 
                    WHERE o.id = :order_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':order_id' => $order_id]);
            
            $pdo->commit();
            $success_message = "Order rejected successfully!";
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $error_message = $e->getMessage();
        }
    }
}

// Get orders with client and project details
$sql = "SELECT o.*, 
               u.full_name as client_name, 
               u.email as client_email,
               p.title as project_title,
               p.description as project_description
        FROM orders o 
        JOIN users u ON o.client_id = u.id 
        LEFT JOIN projects p ON o.project_id = p.id 
        ORDER BY 
            CASE o.status 
                WHEN 'pending' THEN 1 
                WHEN 'approved' THEN 2 
                ELSE 3 
            END,
            o.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to get order items for orders without projects
function getOrderItems($pdo, $order_id) {
    $sql = "SELECT oi.*, 
                   COALESCE(i.item_name, 'Unknown Item') as item_name, 
                   COALESCE(i.category, 'General') as category 
            FROM order_items oi 
            LEFT JOIN inventory i ON oi.inventory_id = i.id 
            WHERE oi.order_id = ? 
            LIMIT 3";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$order_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management - ClearTrack</title>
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

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="mb-0">Order Management</h4>
                    <div class="d-flex align-items-center gap-3">
                        <small class="text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            Total Orders: <?php echo count($orders); ?>
                        </small>
                        <button class="btn btn-outline-primary btn-sm" onclick="window.location.reload()">
                            <i class="bi bi-arrow-clockwise me-1"></i>
                            Refresh
                        </button>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Project</th>
                                        <th>Client</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($orders)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4">
                                                <div class="text-muted">
                                                    <i class="bi bi-cart-x" style="font-size: 3rem;"></i>
                                                    <h5 class="mt-3">No Orders Found</h5>
                                                    <p>There are currently no orders in the system.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($orders as $order): ?>
                                            <tr>
                                                <td>#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                                <td>
                                                    <?php if($order['project_title']): ?>
                                                        <strong><?php echo htmlspecialchars($order['project_title']); ?></strong>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php echo htmlspecialchars(substr($order['project_description'], 0, 50)) . '...'; ?>
                                                        </small>
                                                    <?php else: ?>
                                                        <span class="text-muted">
                                                            <i class="bi bi-bag-fill me-1"></i>
                                                            Direct Order
                                                        </span>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php 
                                                            $items = getOrderItems($pdo, $order['id']);
                                                            if(!empty($items)) {
                                                                $item_names = array_map(function($item) {
                                                                    return $item['item_name'] . ' (×' . $item['quantity'] . ')';
                                                                }, $items);
                                                                echo htmlspecialchars(implode(', ', array_slice($item_names, 0, 2)));
                                                                if(count($items) > 2) echo ' +' . (count($items) - 2) . ' more';
                                                            } else {
                                                                echo 'No items found';
                                                            }
                                                            ?>
                                                        </small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php echo htmlspecialchars($order['client_name']); ?>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($order['client_email']); ?></small>
                                                </td>
                                                <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        switch($order['status']) {
                                                            case 'pending': echo 'warning'; break;
                                                            case 'approved': echo 'success'; break;
                                                            case 'processing': echo 'info'; break;
                                                            case 'completed': echo 'success'; break;
                                                            case 'cancelled': echo 'secondary'; break;
                                                            default: echo 'secondary';
                                                        }
                                                ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-primary" 
                                                        data-bs-toggle="modal" data-bs-target="#viewOrderModal"
                                                        data-order-id="<?php echo $order['id']; ?>">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                
                                                <?php if($order['status'] === 'pending'): ?>
                                                    <button type="button" class="btn btn-sm btn-success" 
                                                            data-bs-toggle="modal" data-bs-target="#approveOrderModal"
                                                            data-order-id="<?php echo $order['id']; ?>"
                                                            data-project-title="<?php echo htmlspecialchars($order['project_title']); ?>">
                                                        <i class="bi bi-check-lg"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-danger" 
                                                            data-bs-toggle="modal" data-bs-target="#rejectOrderModal"
                                                            data-order-id="<?php echo $order['id']; ?>"
                                                            data-project-title="<?php echo htmlspecialchars($order['project_title']); ?>">
                                                        <i class="bi bi-x-lg"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- View Order Modal -->
    <div class="modal fade" id="viewOrderModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="orderDetails">Loading...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Approve Order Modal -->
    <div class="modal fade" id="approveOrderModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Approve Order</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="approve_order" value="1">
                        <input type="hidden" name="order_id" id="approve_order_id">
                        <p>Are you sure you want to approve the order for project: <strong id="approve_project_title"></strong>?</p>
                        <p>This will:</p>
                        <ul>
                            <li>Update the order status to 'approved'</li>
                            <li>Update the project status to 'approved'</li>
                            <li>Deduct items from inventory</li>
                            <li>Send notification to the client</li>
                        </ul>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Approve Order</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reject Order Modal -->
    <div class="modal fade" id="rejectOrderModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reject Order</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="reject_order" value="1">
                        <input type="hidden" name="order_id" id="reject_order_id">
                        <p>Are you sure you want to reject the order for project: <strong id="reject_project_title"></strong>?</p>
                        
                        <div class="mb-3">
                            <label class="form-label">Rejection Reason</label>
                            <textarea name="rejection_reason" class="form-control" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Reject Order</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // View order modal
        document.getElementById('viewOrderModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const orderId = button.getAttribute('data-order-id');
            const modalBody = this.querySelector('#orderDetails');
            
            // Load order details via AJAX
            fetch('get_order_details.php?id=' + orderId)
                .then(response => response.text())
                .then(html => {
                    modalBody.innerHTML = html;
                })
                .catch(error => {
                    modalBody.innerHTML = 'Error loading order details.';
                });
        });

        // Approve order modal
        document.getElementById('approveOrderModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const orderId = button.getAttribute('data-order-id');
            const projectTitle = button.getAttribute('data-project-title');
            
            document.getElementById('approve_order_id').value = orderId;
            document.getElementById('approve_project_title').textContent = projectTitle;
        });

        // Reject order modal
        document.getElementById('rejectOrderModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const orderId = button.getAttribute('data-order-id');
            const projectTitle = button.getAttribute('data-project-title');
            
            document.getElementById('reject_order_id').value = orderId;
            document.getElementById('reject_project_title').textContent = projectTitle;
        });
    </script>
</body>
</html> 