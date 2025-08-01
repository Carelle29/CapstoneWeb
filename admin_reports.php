<?php
session_start();

// Check if user is logged in and is admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin"){
    header("location: login.php");
    exit;
}

require_once "connection.php";

// Get date range from request
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Project Statistics
$sql = "SELECT 
            COUNT(*) as total_projects,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_projects,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as ongoing_projects,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_projects
        FROM projects
        WHERE created_at BETWEEN :start_date AND DATE_ADD(:end_date, INTERVAL 1 DAY)";
$stmt = $pdo->prepare($sql);
$stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$project_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Revenue Statistics
$sql = "SELECT 
            COUNT(*) as total_orders,
            SUM(total_amount) as total_revenue,
            AVG(total_amount) as avg_order_value
        FROM orders
        WHERE status = 'completed'
        AND created_at BETWEEN :start_date AND DATE_ADD(:end_date, INTERVAL 1 DAY)";
$stmt = $pdo->prepare($sql);
$stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$revenue_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Monthly Revenue Trend
$sql = "SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            SUM(total_amount) as revenue
        FROM orders
        WHERE status = 'completed'
        AND created_at BETWEEN :start_date AND DATE_ADD(:end_date, INTERVAL 1 DAY)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month";
$stmt = $pdo->prepare($sql);
$stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$revenue_trend = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top Selling Items
$sql = "SELECT 
            i.item_name,
            SUM(oi.quantity) as total_quantity,
            SUM(oi.quantity * oi.unit_price) as total_revenue
        FROM order_items oi
        JOIN inventory i ON oi.inventory_id = i.id
        JOIN orders o ON oi.order_id = o.id
        WHERE o.status = 'completed'
        AND o.created_at BETWEEN :start_date AND DATE_ADD(:end_date, INTERVAL 1 DAY)
        GROUP BY i.id
        ORDER BY total_quantity DESC
        LIMIT 5";
$stmt = $pdo->prepare($sql);
$stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
$top_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format data for charts
$months = [];
$revenues = [];
foreach($revenue_trend as $trend){
    $months[] = date('M Y', strtotime($trend['month'] . '-01'));
    $revenues[] = $trend['revenue'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - ClearTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include 'components/admin_navbar.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-3">
                <?php include 'components/admin_sidebar.php'; ?>
            </div>
            
            <div class="col-md-9">
                <!-- Date Range Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="get" class="row g-3 align-items-center">
                            <div class="col-auto">
                                <label class="form-label">Start Date</label>
                                <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                            </div>
                            <div class="col-auto">
                                <label class="form-label">End Date</label>
                                <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                            </div>
                            <div class="col-auto">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" class="btn btn-primary d-block">Apply Filter</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h6 class="card-title text-muted">Total Projects</h6>
                                <h2 class="mb-0"><?php echo $project_stats['total_projects']; ?></h2>
                                <small class="text-muted">
                                    <?php echo $project_stats['completed_projects']; ?> Completed
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h6 class="card-title text-muted">Total Revenue</h6>
                                <h2 class="mb-0">₱<?php echo number_format($revenue_stats['total_revenue'], 2); ?></h2>
                                <small class="text-muted">
                                    <?php echo $revenue_stats['total_orders']; ?> Orders
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h6 class="card-title text-muted">Avg Order Value</h6>
                                <h2 class="mb-0">₱<?php echo number_format($revenue_stats['avg_order_value'], 2); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h6 class="card-title text-muted">Project Status</h6>
                                <div class="d-flex justify-content-around mt-3">
                                    <div class="text-warning">
                                        <h4 class="mb-0"><?php echo $project_stats['pending_projects']; ?></h4>
                                        <small>Pending</small>
                                    </div>
                                    <div class="text-primary">
                                        <h4 class="mb-0"><?php echo $project_stats['ongoing_projects']; ?></h4>
                                        <small>Ongoing</small>
                                    </div>
                                    <div class="text-success">
                                        <h4 class="mb-0"><?php echo $project_stats['completed_projects']; ?></h4>
                                        <small>Done</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Monthly Revenue Trend</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="revenueChart" height="300"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Top Selling Items</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Qty</th>
                                                <th>Revenue</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($top_items as $item): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                                    <td><?php echo $item['total_quantity']; ?></td>
                                                    <td>₱<?php echo number_format($item['total_revenue'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Export Buttons -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Export Reports</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-auto">
                                <a href="export_report.php?type=projects&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                                   class="btn btn-primary">
                                    <i class="bi bi-file-earmark-spreadsheet"></i> Export Projects Report
                                </a>
                            </div>
                            <div class="col-auto">
                                <a href="export_report.php?type=orders&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                                   class="btn btn-success">
                                    <i class="bi bi-file-earmark-spreadsheet"></i> Export Orders Report
                                </a>
                            </div>
                            <div class="col-auto">
                                <a href="export_report.php?type=inventory&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                                   class="btn btn-info">
                                    <i class="bi bi-file-earmark-spreadsheet"></i> Export Inventory Report
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Revenue Chart
        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($months); ?>,
                datasets: [{
                    label: 'Monthly Revenue',
                    data: <?php echo json_encode($revenues); ?>,
                    borderColor: '#0d6efd',
                    tension: 0.1,
                    fill: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₱' + value.toLocaleString();
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return '₱' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html> 