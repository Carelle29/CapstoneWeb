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

// Handle appointment actions
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST["update_status"])){
        $appointment_id = (int)$_POST["appointment_id"];
        $new_status = trim($_POST["new_status"]);
        $notes = trim($_POST["notes"]);
        
        try {
            $sql = "UPDATE appointments 
                    SET status = :status, notes = :notes 
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            if($stmt->execute([
                ':status' => $new_status,
                ':notes' => $notes,
                ':id' => $appointment_id
            ])){
                // Send notification to client
                $notification->notifyAppointmentUpdate($appointment_id);
                $success_message = "Appointment status updated successfully!";
            } else {
                $error_message = "Something went wrong. Please try again later.";
            }
        } catch(Exception $e) {
            $error_message = $e->getMessage();
        }
    }
}

// Get all appointments with client and project details
$sql = "SELECT a.*, 
               u.full_name as client_name,
               u.email as client_email,
               u.phone as client_phone,
               p.title as project_title,
               p.status as project_status
        FROM appointments a
        JOIN users u ON a.client_id = u.id
        LEFT JOIN projects p ON a.project_id = p.id
        ORDER BY a.appointment_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments Management - ClearTrack</title>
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
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Appointments Management</h5>
                        <div class="d-flex align-items-center gap-3">
                            <small class="text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                Total Appointments: <?php echo count($appointments); ?>
                            </small>
                            <button class="btn btn-outline-primary btn-sm" onclick="window.location.reload()">
                                <i class="bi bi-arrow-clockwise me-1"></i>
                                Refresh
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date & Time</th>
                                        <th>Client</th>
                                        <th>Project</th>
                                        <th>Status</th>
                                        <th>Notes</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($appointments)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">
                                                <div class="text-muted">
                                                    <i class="bi bi-calendar-x" style="font-size: 3rem;"></i>
                                                    <h5 class="mt-3">No Appointments Found</h5>
                                                    <p>There are currently no appointments scheduled.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($appointments as $appointment): ?>
                                            <tr>
                                                <td>
                                                    <?php 
                                                        $datetime = $appointment['appointment_date'] . ' ' . $appointment['appointment_time'];
                                                        echo date('M j, Y', strtotime($appointment['appointment_date'])) . '<br>';
                                                        echo '<small class="text-muted">' . date('g:i A', strtotime($appointment['appointment_time'])) . '</small>';
                                                    ?>
                                                </td>
                                            <td>
                                                <?php echo htmlspecialchars($appointment['client_name']); ?><br>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($appointment['client_phone']); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php if($appointment['project_title']): ?>
                                                    <?php echo htmlspecialchars($appointment['project_title']); ?><br>
                                                    <span class="badge bg-<?php 
                                                        switch($appointment['project_status']) {
                                                            case 'pending': echo 'warning'; break;
                                                            case 'approved': echo 'success'; break;
                                                            case 'in_progress': echo 'info'; break;
                                                            case 'completed': echo 'success'; break;
                                                            case 'cancelled': echo 'secondary'; break;
                                                            default: echo 'secondary';
                                                        }
                                                    ?>">
                                                        <?php echo ucfirst($appointment['project_status']); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">
                                                        <i class="bi bi-calendar-check me-1"></i>
                                                        General Appointment
                                                    </span>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?php echo ucfirst($appointment['type']); ?> - <?php echo htmlspecialchars($appointment['purpose']); ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    switch($appointment['status']) {
                                                        case 'scheduled': echo 'primary'; break;
                                                        case 'completed': echo 'success'; break;
                                                        case 'cancelled': echo 'danger'; break;
                                                        default: echo 'secondary';
                                                    }
                                                ?>">
                                                    <?php echo ucfirst($appointment['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if(!empty($appointment['notes'])): ?>
                                                    <?php echo htmlspecialchars($appointment['notes']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">
                                                        <em>No notes</em>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-primary" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#updateStatusModal"
                                                        data-appointment-id="<?php echo $appointment['id']; ?>"
                                                        data-current-status="<?php echo $appointment['status']; ?>"
                                                        data-current-notes="<?php echo htmlspecialchars($appointment['notes'] ?? ''); ?>">
                                                    Update Status
                                                </button>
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

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Appointment Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="update_status" value="1">
                        <input type="hidden" name="appointment_id" id="appointment_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="new_status" class="form-select" required>
                                <option value="scheduled">Scheduled</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" id="notes" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update Status Modal
        document.getElementById('updateStatusModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const appointmentId = button.getAttribute('data-appointment-id');
            const currentStatus = button.getAttribute('data-current-status');
            const currentNotes = button.getAttribute('data-current-notes');
            
            document.getElementById('appointment_id').value = appointmentId;
            document.querySelector('select[name="new_status"]').value = currentStatus;
            document.getElementById('notes').value = currentNotes;
        });
    </script>
</body>
</html> 