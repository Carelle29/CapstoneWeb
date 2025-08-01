<?php
// Test script for dual database connection
require_once 'includes/database_manager.php';

echo "<h2>ClearTrack Dual Database Connection Test</h2>";

// Initialize database manager
$db_manager = new DatabaseManager();
$status = $db_manager->getDatabaseStatus();

echo "<h3>Database Status:</h3>";
echo "<ul>";
echo "<li>Flutter DB: " . ($status['flutter_db'] === 'connected' ? '✅ Connected' : '❌ Disconnected') . "</li>";
echo "<li>Web DB: " . ($status['web_db'] === 'connected' ? '✅ Connected' : '❌ Disconnected') . "</li>";
echo "<li>Dual Mode: " . ($status['dual_mode'] ? '✅ Active' : '❌ Inactive') . "</li>";
echo "</ul>";

// Test Flutter DB if connected
if ($status['flutter_db'] === 'connected') {
    echo "<h3>Flutter Database Test:</h3>";
    try {
        $flutter_adapter = new FlutterDatabaseAdapter($db_manager->getFlutterDB());
        $users = $flutter_adapter->getUsers();
        echo "<p>✅ Flutter DB Query Successful - Found " . count($users) . " users</p>";
        
        if (!empty($users)) {
            echo "<p>Sample user: " . $users[0]['full_name'] . " (" . $users[0]['email'] . ")</p>";
        }
    } catch (Exception $e) {
        echo "<p>❌ Flutter DB Query Failed: " . $e->getMessage() . "</p>";
    }
}

// Test Web DB if connected
if ($status['web_db'] === 'connected') {
    echo "<h3>Web Database Test:</h3>";
    try {
        $web_pdo = $db_manager->getWebDB();
        $stmt = $web_pdo->query("SELECT COUNT(*) as count FROM users");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p>✅ Web DB Query Successful - Found " . $result['count'] . " users</p>";
        
        // Get sample user
        $stmt = $web_pdo->query("SELECT full_name, email FROM users LIMIT 1");
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            echo "<p>Sample user: " . $user['full_name'] . " (" . $user['email'] . ")</p>";
        }
    } catch (Exception $e) {
        echo "<p>❌ Web DB Query Failed: " . $e->getMessage() . "</p>";
    }
}

// Test unified admin features
if ($status['dual_mode']) {
    echo "<h3>Unified Admin Features Test:</h3>";
    try {
        $admin_manager = new AdminFeatureManager();
        $all_users = $admin_manager->getAllUsers();
        echo "<p>✅ Unified User Query Successful - Found " . count($all_users) . " total users across both databases</p>";
        
        $all_orders = $admin_manager->getAllOrders();
        echo "<p>✅ Unified Order Query Successful - Found " . count($all_orders) . " total orders across both databases</p>";
        
    } catch (Exception $e) {
        echo "<p>❌ Unified Admin Features Failed: " . $e->getMessage() . "</p>";
    }
}

echo "<hr>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ul>";
if ($status['flutter_db'] !== 'connected') {
    echo "<li>❌ Create and import flutter_auth_db database</li>";
}
if ($status['web_db'] !== 'connected') {
    echo "<li>❌ Create and import cleartrackk_db database</li>";
}
if ($status['dual_mode']) {
    echo "<li>✅ Both databases are ready!</li>";
    echo "<li>✅ You can now use admin features with both app and web data</li>";
    echo "<li>✅ Access admin dashboard: <a href='admin_dashboard_enhanced.php'>admin_dashboard_enhanced.php</a></li>";
} else {
    echo "<li>⚠️ Complete database setup to enable dual mode</li>";
}
echo "</ul>";
?> 