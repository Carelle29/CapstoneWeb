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
    echo "Project ID is required";
    exit;
}

require_once "connection.php";

$project_id = (int)$_GET['id'];

// Get project details with client info
$sql = "SELECT p.*, 
               u.full_name as client_name,
               u.email as client_email,
               u.phone as client_phone,
               u.address as client_address,
               o.total_amount as order_amount,
               o.status as order_status,
               o.created_at as order_date
        FROM projects p 
        JOIN users u ON p.client_id = u.id 
        LEFT JOIN orders o ON p.id = o.project_id 
        WHERE p.id = :project_id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':project_id' => $project_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$project){
    http_response_code(404);
    echo "Project not found";
    exit;
}

// Get project status history
$sql = "SELECT psh.*, u.full_name as changed_by_name 
        FROM project_status_history psh 
        JOIN users u ON psh.changed_by = u.id 
        WHERE psh.project_id = :project_id 
        ORDER BY psh.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':project_id' => $project_id]);
$status_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get project notes
$sql = "SELECT pn.*, u.full_name as created_by_name 
        FROM project_notes pn 
        JOIN users u ON pn.created_by = u.id 
        WHERE pn.project_id = :project_id 
        ORDER BY pn.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':project_id' => $project_id]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get appointments
$sql = "SELECT a.*, u.full_name as assigned_to_name 
        FROM appointments a 
        LEFT JOIN users u ON a.assigned_to = u.id 
        WHERE a.project_id = :project_id 
        ORDER BY a.appointment_date, a.appointment_time";
$stmt = $pdo->prepare($sql);
$stmt->execute([':project_id' => $project_id]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="row">
    <div class="col-md-6">
        <h6 class="fw-bold mb-3">Project Information</h6>
        <table class="table table-sm">
            <tr>
                <th style="width: 150px;">Project Title</th>
                <td><?php echo htmlspecialchars($project['title']); ?></td>
            </tr>
            <tr>
                <th>Description</th>
                <td><?php echo nl2br(htmlspecialchars($project['description'])); ?></td>
            </tr>
            <tr>
                <th>Status</th>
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
            </tr>
            <tr>
                <th>Timeline</th>
                <td>
                    Start: <?php echo date('M j, Y', strtotime($project['start_date'])); ?>
                    <br>
                    End: <?php echo date('M j, Y', strtotime($project['end_date'])); ?>
                </td>
            </tr>
            <tr>
                <th>Created</th>
                <td><?php echo date('M j, Y g:i A', strtotime($project['created_at'])); ?></td>
            </tr>
            <?php if($project['status_notes']): ?>
                <tr>
                    <th>Status Notes</th>
                    <td><?php echo nl2br(htmlspecialchars($project['status_notes'])); ?></td>
                </tr>
            <?php endif; ?>
        </table>

        <h6 class="fw-bold mb-3 mt-4">Client Information</h6>
        <table class="table table-sm">
            <tr>
                <th style="width: 150px;">Name</th>
                <td><?php echo htmlspecialchars($project['client_name']); ?></td>
            </tr>
            <tr>
                <th>Email</th>
                <td><?php echo htmlspecialchars($project['client_email']); ?></td>
            </tr>
            <tr>
                <th>Phone</th>
                <td><?php echo htmlspecialchars($project['client_phone']); ?></td>
            </tr>
            <tr>
                <th>Address</th>
                <td><?php echo nl2br(htmlspecialchars($project['client_address'])); ?></td>
            </tr>
        </table>

        <?php if($project['order_amount']): ?>
            <h6 class="fw-bold mb-3 mt-4">Order Information</h6>
            <table class="table table-sm">
                <tr>
                    <th style="width: 150px;">Amount</th>
                    <td>₱<?php echo number_format($project['order_amount'], 2); ?></td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td>
                        <span class="badge bg-<?php 
                            echo match($project['order_status']) {
                                'pending' => 'warning',
                                'approved' => 'success',
                                'rejected' => 'danger',
                                'cancelled' => 'secondary',
                                default => 'secondary'
                            };
                        ?>">
                            <?php echo ucfirst($project['order_status']); ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <th>Order Date</th>
                    <td><?php echo date('M j, Y g:i A', strtotime($project['order_date'])); ?></td>
                </tr>
            </table>
        <?php endif; ?>
    </div>
    
    <div class="col-md-6">
        <h6 class="fw-bold mb-3">Status History</h6>
        <div class="table-responsive" style="max-height: 200px;">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Changed By</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($status_history as $history): ?>
                        <tr>
                            <td><?php echo date('M j, Y g:i A', strtotime($history['created_at'])); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo match($history['status']) {
                                        'pending' => 'warning',
                                        'approved' => 'info',
                                        'in_progress' => 'primary',
                                        'completed' => 'success',
                                        'cancelled' => 'danger',
                                        default => 'secondary'
                                    };
                                ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $history['status'])); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($history['changed_by_name']); ?></td>
                            <td><?php echo htmlspecialchars($history['notes']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h6 class="fw-bold mb-3 mt-4">Appointments</h6>
        <div class="table-responsive" style="max-height: 200px;">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Type</th>
                        <th>Assigned To</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($appointments as $appointment): ?>
                        <tr>
                            <td>
                                <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?>
                                <br>
                                <small class="text-muted">
                                    <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                </small>
                            </td>
                            <td><?php echo ucfirst($appointment['type']); ?></td>
                            <td><?php echo htmlspecialchars($appointment['assigned_to_name']); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo match($appointment['status']) {
                                        'scheduled' => 'primary',
                                        'completed' => 'success',
                                        'cancelled' => 'danger',
                                        default => 'secondary'
                                    };
                                ?>">
                                    <?php echo ucfirst($appointment['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h6 class="fw-bold mb-3 mt-4">Project Notes</h6>
        <div class="table-responsive" style="max-height: 200px;">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Note</th>
                        <th>Created By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($notes as $note): ?>
                        <tr>
                            <td><?php echo date('M j, Y g:i A', strtotime($note['created_at'])); ?></td>
                            <td><?php echo nl2br(htmlspecialchars($note['note'])); ?></td>
                            <td><?php echo htmlspecialchars($note['created_by_name']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div> 