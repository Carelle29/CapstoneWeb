<?php
session_start();

// Check if user is logged in and is admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin"){
    http_response_code(403);
    echo "Access denied";
    exit;
}

if(!isset($_GET['id'])){
    http_response_code(400);
    echo "Order ID is required";
    exit;
}

require_once "connection.php";

$order_id = (int)$_GET['id'];

// Get order details with client and project info
$sql = "SELECT o.*, 
               u.full_name as client_name,
               u.email as client_email,
               u.phone as client_phone,
               p.title as project_title,
               p.description as project_description,
               p.start_date,
               p.end_date
        FROM orders o 
        JOIN users u ON o.client_id = u.id 
        JOIN projects p ON o.project_id = p.id 
        WHERE o.id = :order_id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':order_id' => $order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$order){
    http_response_code(404);
    echo "Order not found";
    exit;
}

// Get order items with inventory details
$sql = "SELECT oi.*, i.item_name, i.description as item_description 
        FROM order_items oi 
        JOIN inventory i ON oi.inventory_id = i.id 
        WHERE oi.order_id = :order_id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':order_id' => $order_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row">
    <div class="col-md-6">
        <h6 class="fw-bold mb-3">Project Information</h6>
        <table class="table table-sm">
            <tr>
                <th style="width: 150px;">Project Title</th>
                <td><?php echo htmlspecialchars($order['project_title']); ?></td>
            </tr>
            <tr>
                <th>Description</th>
                <td><?php echo nl2br(htmlspecialchars($order['project_description'])); ?></td>
            </tr>
            <tr>
                <th>Start Date</th>
                <td><?php echo date('M j, Y', strtotime($order['start_date'])); ?></td>
            </tr>
            <tr>
                <th>End Date</th>
                <td><?php echo date('M j, Y', strtotime($order['end_date'])); ?></td>
            </tr>
        </table>

        <h6 class="fw-bold mb-3 mt-4">Client Information</h6>
        <table class="table table-sm">
            <tr>
                <th style="width: 150px;">Name</th>
                <td><?php echo htmlspecialchars($order['client_name']); ?></td>
            </tr>
            <tr>
                <th>Email</th>
                <td><?php echo htmlspecialchars($order['client_email']); ?></td>
            </tr>
            <tr>
                <th>Phone</th>
                <td><?php echo htmlspecialchars($order['client_phone']); ?></td>
            </tr>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6 class="fw-bold mb-3">Order Information</h6>
        <table class="table table-sm">
            <tr>
                <th style="width: 150px;">Order ID</th>
                <td>#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></td>
            </tr>
            <tr>
                <th>Status</th>
                <td>
                    <span class="badge bg-<?php 
                        echo match($order['status']) {
                            'pending' => 'warning',
                            'approved' => 'success',
                            'rejected' => 'danger',
                            'cancelled' => 'secondary',
                            default => 'secondary'
                        };
                    ?>">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </td>
            </tr>
            <tr>
                <th>Order Date</th>
                <td><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></td>
            </tr>
            <?php if($order['status'] === 'rejected'): ?>
                <tr>
                    <th>Rejection Reason</th>
                    <td class="text-danger"><?php echo htmlspecialchars($order['rejection_reason']); ?></td>
                </tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<h6 class="fw-bold mb-3 mt-4">Order Items</h6>
<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Description</th>
                <th class="text-end">Quantity</th>
                <th class="text-end">Unit Price</th>
                <th class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($items as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td><?php echo htmlspecialchars($item['item_description']); ?></td>
                    <td class="text-end"><?php echo $item['quantity']; ?></td>
                    <td class="text-end">₱<?php echo number_format($item['unit_price'], 2); ?></td>
                    <td class="text-end">₱<?php echo number_format($item['quantity'] * $item['unit_price'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
            <tr class="table-light fw-bold">
                <td colspan="4" class="text-end">Subtotal</td>
                <td class="text-end">₱<?php echo number_format($order['subtotal'], 2); ?></td>
            </tr>
            <?php if($order['discount_amount'] > 0): ?>
                <tr class="table-light">
                    <td colspan="4" class="text-end">Discount</td>
                    <td class="text-end">-₱<?php echo number_format($order['discount_amount'], 2); ?></td>
                </tr>
            <?php endif; ?>
            <tr class="table-light">
                <td colspan="4" class="text-end">Tax (<?php echo $order['tax_rate']; ?>%)</td>
                <td class="text-end">₱<?php echo number_format($order['tax_amount'], 2); ?></td>
            </tr>
            <tr class="table-light fw-bold">
                <td colspan="4" class="text-end">Total Amount</td>
                <td class="text-end">₱<?php echo number_format($order['total_amount'], 2); ?></td>
            </tr>
        </tbody>
    </table>
</div>

<?php if(!empty($order['notes'])): ?>
    <div class="mt-4">
        <h6 class="fw-bold mb-2">Additional Notes</h6>
        <p class="mb-0"><?php echo nl2br(htmlspecialchars($order['notes'])); ?></p>
    </div>
<?php endif; ?> 