<?php
require_once 'connection.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Get dashboard data from both databases
$dashboard_data = $admin_manager->getDashboardData();
$db_status = $db_manager->getDatabaseStatus();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ClearTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100">
    <?php include 'components/admin_navbar.php'; ?>
    
    <div class="flex">
        <?php include 'components/admin_sidebar.php'; ?>
        
        <div class="flex-1 p-8">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Admin Dashboard</h1>
                <p class="text-gray-600">Manage your business across both web and mobile platforms</p>
            </div>

            <!-- Database Status -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-2 rounded-full <?= $db_status['web_db'] === 'connected' ? 'bg-green-100' : 'bg-red-100' ?>">
                            <svg class="w-6 h-6 <?= $db_status['web_db'] === 'connected' ? 'text-green-600' : 'text-red-600' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900">Web Database</h3>
                            <p class="text-sm text-gray-600"><?= ucfirst($db_status['web_db']) ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-2 rounded-full <?= $db_status['flutter_db'] === 'connected' ? 'bg-green-100' : 'bg-red-100' ?>">
                            <svg class="w-6 h-6 <?= $db_status['flutter_db'] === 'connected' ? 'text-green-600' : 'text-red-600' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900">Flutter Database</h3>
                            <p class="text-sm text-gray-600"><?= ucfirst($db_status['flutter_db']) ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-2 rounded-full <?= $db_status['dual_mode'] ? 'bg-blue-100' : 'bg-yellow-100' ?>">
                            <svg class="w-6 h-6 <?= $db_status['dual_mode'] ? 'text-blue-600' : 'text-yellow-600' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900">Dual Mode</h3>
                            <p class="text-sm text-gray-600"><?= $db_status['dual_mode'] ? 'Active' : 'Single DB' ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <?php
                $total_users = 0;
                $total_orders = 0;
                $total_appointments = 0;
                $total_revenue = 0;

                // Count Flutter data
                if (isset($dashboard_data['flutter'])) {
                    $total_users += count($dashboard_data['flutter']['users']);
                    $total_orders += count($dashboard_data['flutter']['orders']);
                    $total_appointments += count($dashboard_data['flutter']['appointments']);
                    foreach ($dashboard_data['flutter']['orders'] as $order) {
                        $total_revenue += $order['total_amount'] ?? 0;
                    }
                }

                // Count Web data
                if (isset($dashboard_data['web'])) {
                    $total_users += count($dashboard_data['web']['users']);
                    $total_orders += count($dashboard_data['web']['orders']);
                    foreach ($dashboard_data['web']['orders'] as $order) {
                        $total_revenue += $order['total_amount'] ?? 0;
                    }
                }
                ?>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-2 rounded-full bg-blue-100">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900"><?= $total_users ?></h3>
                            <p class="text-sm text-gray-600">Total Users</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-2 rounded-full bg-green-100">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900"><?= $total_orders ?></h3>
                            <p class="text-sm text-gray-600">Total Orders</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-2 rounded-full bg-purple-100">
                            <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900"><?= $total_appointments ?></h3>
                            <p class="text-sm text-gray-600">Appointments</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center">
                        <div class="p-2 rounded-full bg-yellow-100">
                            <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-gray-900">₱<?= number_format($total_revenue, 2) ?></h3>
                            <p class="text-sm text-gray-600">Total Revenue</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Recent Orders -->
                <div class="bg-white rounded-lg shadow">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Recent Orders</h3>
                    </div>
                    <div class="p-6">
                        <?php
                        $recent_orders = [];
                        if (isset($dashboard_data['flutter']['orders'])) {
                            foreach (array_slice($dashboard_data['flutter']['orders'], 0, 5) as $order) {
                                $order['source'] = 'Flutter App';
                                $recent_orders[] = $order;
                            }
                        }
                        if (isset($dashboard_data['web']['orders'])) {
                            foreach (array_slice($dashboard_data['web']['orders'], 0, 5) as $order) {
                                $order['source'] = 'Web App';
                                $recent_orders[] = $order;
                            }
                        }
                        usort($recent_orders, function($a, $b) {
                            return strtotime($b['created_at']) - strtotime($a['created_at']);
                        });
                        $recent_orders = array_slice($recent_orders, 0, 5);
                        ?>

                        <?php if (empty($recent_orders)): ?>
                            <p class="text-gray-500 text-center py-4">No recent orders</p>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($recent_orders as $order): ?>
                                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                        <div>
                                            <h4 class="font-medium text-gray-900">
                                                Order #<?= $order['id'] ?>
                                            </h4>
                                            <p class="text-sm text-gray-600">
                                                <?= $order['client_name'] ?? 'Unknown Client' ?>
                                            </p>
                                            <p class="text-xs text-gray-500">
                                                <?= $order['source'] ?> • <?= date('M d, Y', strtotime($order['created_at'])) ?>
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <p class="font-medium text-gray-900">
                                                ₱<?= number_format($order['total_amount'] ?? 0, 2) ?>
                                            </p>
                                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                                <?= $order['status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                                                   ($order['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800') ?>">
                                                <?= ucfirst($order['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Users -->
                <div class="bg-white rounded-lg shadow">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Recent Users</h3>
                    </div>
                    <div class="p-6">
                        <?php
                        $recent_users = [];
                        if (isset($dashboard_data['flutter']['users'])) {
                            foreach (array_slice($dashboard_data['flutter']['users'], 0, 5) as $user) {
                                $user['source'] = 'Flutter App';
                                $recent_users[] = $user;
                            }
                        }
                        if (isset($dashboard_data['web']['users'])) {
                            foreach (array_slice($dashboard_data['web']['users'], 0, 5) as $user) {
                                $user['source'] = 'Web App';
                                $recent_users[] = $user;
                            }
                        }
                        usort($recent_users, function($a, $b) {
                            return strtotime($b['created_at']) - strtotime($a['created_at']);
                        });
                        $recent_users = array_slice($recent_users, 0, 5);
                        ?>

                        <?php if (empty($recent_users)): ?>
                            <p class="text-gray-500 text-center py-4">No recent users</p>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($recent_users as $user): ?>
                                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                        <div class="flex items-center">
                                            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                                <span class="text-blue-600 font-medium">
                                                    <?= strtoupper(substr($user['full_name'] ?? $user['name'] ?? 'U', 0, 1)) ?>
                                                </span>
                                            </div>
                                            <div class="ml-4">
                                                <h4 class="font-medium text-gray-900">
                                                    <?= $user['full_name'] ?? $user['name'] ?? 'Unknown User' ?>
                                                </h4>
                                                <p class="text-sm text-gray-600">
                                                    <?= $user['email'] ?>
                                                </p>
                                                <p class="text-xs text-gray-500">
                                                    <?= $user['source'] ?> • <?= date('M d, Y', strtotime($user['created_at'])) ?>
                                                </p>
                                            </div>
                                        </div>
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                            <?= ($user['role'] ?? 'client') === 'admin' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' ?>">
                                            <?= ucfirst($user['role'] ?? 'client') ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="mt-8 bg-white rounded-lg shadow">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">Quick Actions</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <a href="admin_orders.php" class="flex items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">
                            <svg class="w-6 h-6 text-blue-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <span class="font-medium text-gray-900">Manage Orders</span>
                        </a>

                        <a href="admin_clients.php" class="flex items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors">
                            <svg class="w-6 h-6 text-green-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                            </svg>
                            <span class="font-medium text-gray-900">Manage Clients</span>
                        </a>

                        <a href="admin_appointments.php" class="flex items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors">
                            <svg class="w-6 h-6 text-purple-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                            <span class="font-medium text-gray-900">Appointments</span>
                        </a>

                        <a href="admin_messages.php" class="flex items-center p-4 bg-yellow-50 rounded-lg hover:bg-yellow-100 transition-colors">
                            <svg class="w-6 h-6 text-yellow-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                            </svg>
                            <span class="font-medium text-gray-900">Messages</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add any JavaScript for interactivity here
        console.log('Enhanced Admin Dashboard Loaded');
    </script>
</body>
</html> 