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

// Handle project actions
if($_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST["update_status"])){
        $project_id = (int)$_POST["project_id"];
        $new_status = trim($_POST["new_status"]);
        $status_notes = trim($_POST["status_notes"]);
        
        // Start transaction
        $pdo->beginTransaction();
        
        try {
            // Update project status
            $sql = "UPDATE projects 
                    SET status = :status,
                        status_notes = :notes,
                        updated_at = NOW() 
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':status' => $new_status,
                ':notes' => $status_notes,
                ':id' => $project_id
            ]);
            
            // Log status change
            $sql = "INSERT INTO project_status_history (project_id, status, notes, changed_by) 
                    VALUES (:project_id, :status, :notes, :user_id)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':project_id' => $project_id,
                ':status' => $new_status,
                ':notes' => $status_notes,
                ':user_id' => $_SESSION["id"]
            ]);
            
            $pdo->commit();
            $notification->notifyProjectStatusChange($project_id, $new_status);
            $success_message = "Project status updated successfully!";
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $error_message = $e->getMessage();
        }
    }
    
    if(isset($_POST["update_dates"])){
        $project_id = (int)$_POST["project_id"];
        $start_date = trim($_POST["start_date"]);
        $end_date = trim($_POST["end_date"]);
        
        if(strtotime($end_date) < strtotime($start_date)){
            $error_message = "End date cannot be earlier than start date.";
        } else {
            $sql = "UPDATE projects 
                    SET start_date = :start_date,
                        end_date = :end_date,
                        updated_at = NOW() 
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            if($stmt->execute([
                ':start_date' => $start_date,
                ':end_date' => $end_date,
                ':id' => $project_id
            ])){
                $success_message = "Project dates updated successfully!";
            } else {
                $error_message = "Something went wrong. Please try again later.";
            }
        }
    }
    
    if(isset($_POST["add_note"])){
        $project_id = (int)$_POST["project_id"];
        $note = trim($_POST["note"]);
        
        $sql = "INSERT INTO project_notes (project_id, note, created_by) 
                VALUES (:project_id, :note, :user_id)";
        $stmt = $pdo->prepare($sql);
        if($stmt->execute([
            ':project_id' => $project_id,
            ':note' => $note,
            ':user_id' => $_SESSION["id"]
        ])){
            $success_message = "Note added successfully!";
        } else {
            $error_message = "Something went wrong. Please try again later.";
        }
    }
}

// Get projects with client details and latest status
$sql = "SELECT p.*, 
               u.full_name as client_name,
               u.email as client_email,
               o.total_amount as order_amount,
               o.status as order_status,
               (SELECT COUNT(*) FROM appointments a WHERE a.project_id = p.id) as total_appointments,
               (SELECT COUNT(*) FROM appointments a WHERE a.project_id = p.id AND a.status = 'completed') as completed_appointments
        FROM projects p 
        JOIN users u ON p.client_id = u.id 
        LEFT JOIN orders o ON p.id = o.project_id 
        ORDER BY 
            CASE p.status 
                WHEN 'pending' THEN 1
                WHEN 'approved' THEN 2
                WHEN 'in_progress' THEN 3
                WHEN 'completed' THEN 4
                ELSE 5
            END,
            p.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Management - ClearTrack</title>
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
                    <h4 class="mb-0">Project Management</h4>
                </div>

                <!-- Projects Table -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Project</th>
                                        <th>Client</th>
                                        <th>Timeline</th>
                                        <th>Progress</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($projects as $project): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($project['title']); ?></strong>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars(substr($project['description'], 0, 50)) . '...'; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($project['client_name']); ?>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($project['client_email']); ?></small>
                                            </td>
                                            <td>
                                                <small>
                                                    Start: <?php echo date('M j, Y', strtotime($project['start_date'])); ?>
                                                    <br>
                                                    End: <?php echo date('M j, Y', strtotime($project['end_date'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php 
                                                    $progress = $project['total_appointments'] > 0 
                                                        ? round(($project['completed_appointments'] / $project['total_appointments']) * 100) 
                                                        : 0;
                                                ?>
                                                <div class="progress" style="height: 5px;">
                                                    <div class="progress-bar" role="progressbar" 
                                                         style="width: <?php echo $progress; ?>%"></div>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo $project['completed_appointments']; ?>/<?php echo $project['total_appointments']; ?> appointments
                                                </small>
                                            </td>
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
                                                <?php if($project['order_status'] === 'pending'): ?>
                                                    <br>
                                                    <small class="text-warning">Order pending approval</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-primary" 
                                                        data-bs-toggle="modal" data-bs-target="#viewProjectModal"
                                                        data-project-id="<?php echo $project['id']; ?>">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-info" 
                                                        data-bs-toggle="modal" data-bs-target="#updateStatusModal"
                                                        data-project-id="<?php echo $project['id']; ?>"
                                                        data-project-title="<?php echo htmlspecialchars($project['title']); ?>"
                                                        data-current-status="<?php echo $project['status']; ?>">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-success" 
                                                        data-bs-toggle="modal" data-bs-target="#addNoteModal"
                                                        data-project-id="<?php echo $project['id']; ?>"
                                                        data-project-title="<?php echo htmlspecialchars($project['title']); ?>">
                                                    <i class="bi bi-journal-plus"></i>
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

    <!-- View Project Modal -->
    <div class="modal fade" id="viewProjectModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Project Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="projectDetails">Loading...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Project Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="update_status" value="1">
                        <input type="hidden" name="project_id" id="status_project_id">
                        
                        <p>Updating status for project: <strong id="status_project_title"></strong></p>
                        
                        <div class="mb-3">
                            <label class="form-label">New Status</label>
                            <select name="new_status" class="form-control" required>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status Notes</label>
                            <textarea name="status_notes" class="form-control" rows="3" required></textarea>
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

    <!-- Add Note Modal -->
    <div class="modal fade" id="addNoteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Project Note</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="add_note" value="1">
                        <input type="hidden" name="project_id" id="note_project_id">
                        
                        <p>Adding note for project: <strong id="note_project_title"></strong></p>
                        
                        <div class="mb-3">
                            <label class="form-label">Note</label>
                            <textarea name="note" class="form-control" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add Note</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // View project modal
        document.getElementById('viewProjectModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const projectId = button.getAttribute('data-project-id');
            const modalBody = this.querySelector('#projectDetails');
            
            // Load project details via AJAX
            fetch('get_project_details.php?id=' + projectId)
                .then(response => response.text())
                .then(html => {
                    modalBody.innerHTML = html;
                })
                .catch(error => {
                    modalBody.innerHTML = 'Error loading project details.';
                });
        });

        // Update status modal
        document.getElementById('updateStatusModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const projectId = button.getAttribute('data-project-id');
            const projectTitle = button.getAttribute('data-project-title');
            const currentStatus = button.getAttribute('data-current-status');
            
            document.getElementById('status_project_id').value = projectId;
            document.getElementById('status_project_title').textContent = projectTitle;
            this.querySelector('select[name="new_status"]').value = currentStatus;
        });

        // Add note modal
        document.getElementById('addNoteModal').addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const projectId = button.getAttribute('data-project-id');
            const projectTitle = button.getAttribute('data-project-title');
            
            document.getElementById('note_project_id').value = projectId;
            document.getElementById('note_project_title').textContent = projectTitle;
        });
    </script>
</body>
</html> 