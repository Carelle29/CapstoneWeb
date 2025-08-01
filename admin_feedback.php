<?php
session_start();

// Check if user is logged in and is admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin"){
    header("location: login.php");
    exit;
}

require_once "connection.php";

// Get all feedback with client details
$sql = "SELECT f.*,
               u.full_name as client_name,
               u.email as client_email
        FROM feedback f
        JOIN users u ON f.client_id = u.id
        ORDER BY f.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$feedback_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate average rating
$sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_feedback FROM feedback";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get rating distribution
$sql = "SELECT rating, COUNT(*) as count 
        FROM feedback 
        GROUP BY rating 
        ORDER BY rating DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$rating_distribution = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format distribution for chart
$ratings = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0]; // Initialize array with zeros for ratings 1-5
foreach($rating_distribution as $dist){
    $ratings[$dist['rating']] = (int)$dist['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Management - ClearTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .rating-stars .bi-star-fill {
            color: #ffc107 !important;
        }
        .rating-stars .bi-star {
            color: #e9ecef !important;
        }
        .chart-container {
            position: relative;
            height: 200px;
        }
        .chart-empty-state {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <?php include 'components/admin_navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-3">
                <?php include 'components/admin_sidebar.php'; ?>
            </div>
            
            <div class="col-md-9">
                <!-- Feedback Statistics -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <h6 class="card-title text-muted">Average Rating</h6>
                                <h2 class="mb-0">
                                    <?php echo $stats['avg_rating'] ? number_format($stats['avg_rating'], 1) : '0.0'; ?>
                                    <small class="text-muted">/ 5</small>
                                </h2>
                                <div class="mt-2 rating-stars">
                                    <?php
                                        $avg = $stats['avg_rating'] ? round($stats['avg_rating']) : 0;
                                        for($i = 1; $i <= 5; $i++){
                                            if($i <= $avg){
                                                echo '<i class="bi bi-star-fill"></i>';
                                            } else {
                                                echo '<i class="bi bi-star"></i>';
                                            }
                                        }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <h6 class="card-title text-muted">Total Feedback</h6>
                                <h2 class="mb-0"><?php echo $stats['total_feedback']; ?></h2>
                                <?php if(isset($_GET['debug'])): ?>
                                    <small class="text-muted d-block mt-2">
                                        Debug: <?php echo json_encode($ratings); ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <h6 class="card-title text-muted text-center mb-3">Rating Distribution</h6>
                                <div class="chart-container">
                                    <canvas id="ratingDistribution"></canvas>
                                    <?php if(array_sum($ratings) == 0): ?>
                                        <div class="chart-empty-state">
                                            <i class="bi bi-bar-chart" style="font-size: 2rem;"></i>
                                            <p class="small mt-2 mb-0">No ratings yet</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Feedback List -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Client Feedback</h5>
                        <div class="d-flex align-items-center gap-3">
                            <small class="text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                Total Feedback: <?php echo count($feedback_items); ?>
                            </small>
                            <button class="btn btn-outline-success btn-sm" onclick="addSampleFeedback()">
                                <i class="bi bi-plus-circle me-1"></i>
                                Add Sample
                            </button>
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
                                        <th>Date</th>
                                        <th>Client</th>
                                        <th>Rating</th>
                                        <th>Comment</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($feedback_items)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-5">
                                                <div class="text-muted">
                                                    <i class="bi bi-chat-heart" style="font-size: 3rem;"></i>
                                                    <h5 class="mt-3">No Feedback Yet</h5>
                                                    <p>No client feedback has been submitted yet.</p>
                                                    <button class="btn btn-outline-success btn-sm" onclick="addSampleFeedback()">
                                                        <i class="bi bi-plus-circle me-1"></i>
                                                        Add Sample Feedback
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($feedback_items as $feedback): ?>
                                            <tr>
                                                <td><?php echo date('M j, Y', strtotime($feedback['created_at'])); ?></td>
                                                <td>
                                                    <?php echo htmlspecialchars($feedback['client_name']); ?><br>
                                                    <small class="text-muted">
                                                        <?php echo htmlspecialchars($feedback['client_email']); ?>
                                                    </small>
                                                </td>

                                            <td>
                                                <div class="rating-stars">
                                                    <?php
                                                        for($i = 1; $i <= 5; $i++){
                                                            if($i <= $feedback['rating']){
                                                                echo '<i class="bi bi-star-fill"></i>';
                                                            } else {
                                                                echo '<i class="bi bi-star"></i>';
                                                            }
                                                        }
                                                    ?>
                                                    <small class="text-muted ms-2">(<?php echo $feedback['rating']; ?>/5)</small>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if(!empty($feedback['comment'])): ?>
                                                    <?php echo nl2br(htmlspecialchars($feedback['comment'])); ?>
                                                <?php else: ?>
                                                    <span class="text-muted"><em>No comment provided</em></span>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add sample feedback for testing
        function addSampleFeedback() {
            if(confirm('Add sample feedback data for testing?')) {
                fetch('add_sample_feedback.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({action: 'add_sample'})
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        alert('Sample feedback added successfully!');
                        window.location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to add sample feedback');
                });
            }
        }
    </script>
    <script>
        // Rating Distribution Chart
        const ctx = document.getElementById('ratingDistribution').getContext('2d');
        const ratingsData = <?php echo json_encode(array_values(array_reverse($ratings, true))); ?>;
        const hasData = ratingsData.some(value => value > 0);
        
        console.log('Ratings data:', ratingsData);
        console.log('Has data:', hasData);
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['5★', '4★', '3★', '2★', '1★'],
                datasets: [{
                    label: 'Number of Ratings',
                    data: ratingsData,
                    backgroundColor: [
                        '#28a745',
                        '#5cb85c',
                        '#ffc107',
                        '#ff9800',
                        '#dc3545'
                    ],
                    borderWidth: 1,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: !hasData,
                        text: 'No rating data available'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>
</body>
</html> 