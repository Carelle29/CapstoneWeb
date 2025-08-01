<?php
session_start();

// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "connection.php";

// Get available inventory items
$sql = "SELECT * FROM inventory WHERE quantity > 0 ORDER BY item_name";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$inventory_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$project_title = $project_description = "";
$project_err = "";
$order_items = [];
$success_message = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    // Validate project title
    if(empty(trim($_POST["project_title"]))){
        $project_err = "Please enter a project title.";
    } else {
        $project_title = trim($_POST["project_title"]);
        $project_description = trim($_POST["project_description"]);
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // Create project
            $sql = "INSERT INTO projects (client_id, title, description, status) VALUES (:client_id, :title, :description, 'pending')";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(":client_id", $_SESSION["id"], PDO::PARAM_INT);
            $stmt->bindParam(":title", $project_title, PDO::PARAM_STR);
            $stmt->bindParam(":description", $project_description, PDO::PARAM_STR);
            $stmt->execute();
            
            $project_id = $pdo->lastInsertId();
            
            // Create order
            $sql = "INSERT INTO orders (project_id, client_id, status) VALUES (:project_id, :client_id, 'pending')";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(":project_id", $project_id, PDO::PARAM_INT);
            $stmt->bindParam(":client_id", $_SESSION["id"], PDO::PARAM_INT);
            $stmt->execute();
            
            $order_id = $pdo->lastInsertId();
            
            // Add order items
            $total_amount = 0;
            foreach($_POST["items"] as $item){
                if(!empty($item["quantity"]) && $item["quantity"] > 0){
                    $sql = "INSERT INTO order_items (order_id, inventory_id, quantity, unit_price) VALUES (:order_id, :inventory_id, :quantity, :unit_price)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindParam(":order_id", $order_id, PDO::PARAM_INT);
                    $stmt->bindParam(":inventory_id", $item["id"], PDO::PARAM_INT);
                    $stmt->bindParam(":quantity", $item["quantity"], PDO::PARAM_INT);
                    $stmt->bindParam(":unit_price", $item["price"], PDO::PARAM_STR);
                    $stmt->execute();
                    
                    $total_amount += ($item["quantity"] * $item["price"]);
                }
            }
            
            // Update order total
            $sql = "UPDATE orders SET total_amount = :total_amount WHERE id = :order_id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(":total_amount", $total_amount, PDO::PARAM_STR);
            $stmt->bindParam(":order_id", $order_id, PDO::PARAM_INT);
            $stmt->execute();
            
            $pdo->commit();
            $success_message = "Project and order created successfully!";
            
            // Clear form data
            $project_title = $project_description = "";
            
        } catch(PDOException $e) {
            $pdo->rollBack();
            $project_err = "Something went wrong. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Order - ClearTrack</title>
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
                        <a class="nav-link active" href="order.php">New Order</a>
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
        <?php if(!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Create New Project & Order</h5>
            </div>
            <div class="card-body">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" id="orderForm">
                    <div class="mb-3">
                        <label for="project_title" class="form-label">Project Title</label>
                        <input type="text" name="project_title" class="form-control <?php echo (!empty($project_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $project_title; ?>" required>
                        <span class="invalid-feedback"><?php echo $project_err; ?></span>
                    </div>
                    
                    <div class="mb-3">
                        <label for="project_description" class="form-label">Project Description</label>
                        <textarea name="project_description" class="form-control" rows="3"><?php echo $project_description; ?></textarea>
                    </div>

                    <h6 class="mb-3">Order Items</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered" id="orderItems">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Available Quantity</th>
                                    <th>Unit Price</th>
                                    <th>Order Quantity</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($inventory_items as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item["item_name"]); ?></td>
                                        <td><?php echo $item["quantity"]; ?></td>
                                        <td>
                                            <div class="input-group">
                                                <span class="input-group-text">₱</span>
                                                <input type="number" class="form-control unit-price" value="0" step="0.01" min="0">
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control order-quantity" 
                                                   name="items[<?php echo $item['id']; ?>][quantity]" 
                                                   value="0" min="0" max="<?php echo $item["quantity"]; ?>">
                                            <input type="hidden" name="items[<?php echo $item['id']; ?>][id]" 
                                                   value="<?php echo $item['id']; ?>">
                                            <input type="hidden" class="item-price" 
                                                   name="items[<?php echo $item['id']; ?>][price]" value="0">
                                        </td>
                                        <td class="item-total">₱0.00</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="text-end"><strong>Grand Total:</strong></td>
                                    <td id="grandTotal">₱0.00</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">Submit Order</button>
                        <a href="home.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const orderItems = document.getElementById('orderItems');
            
            // Update totals when quantity or price changes
            orderItems.addEventListener('input', function(e) {
                if (e.target.classList.contains('order-quantity') || e.target.classList.contains('unit-price')) {
                    const row = e.target.closest('tr');
                    const quantity = parseInt(row.querySelector('.order-quantity').value) || 0;
                    const unitPrice = parseFloat(row.querySelector('.unit-price').value) || 0;
                    const total = quantity * unitPrice;
                    
                    // Update item total
                    row.querySelector('.item-total').textContent = `₱${total.toFixed(2)}`;
                    row.querySelector('.item-price').value = unitPrice;
                    
                    // Update grand total
                    updateGrandTotal();
                }
            });
            
            function updateGrandTotal() {
                const totals = Array.from(document.querySelectorAll('.item-total'))
                    .map(el => parseFloat(el.textContent.replace('₱', '')) || 0);
                const grandTotal = totals.reduce((sum, current) => sum + current, 0);
                document.getElementById('grandTotal').textContent = `₱${grandTotal.toFixed(2)}`;
            }
        });
    </script>
</body>
</html> 