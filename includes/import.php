<?php
require_once dirname(__FILE__) . "/../connection.php";

try {
    // Read SQL file
    $sql = file_get_contents(dirname(__FILE__) . '/cleartrack.sql');

    // Split into individual queries
    $queries = array_filter(array_map('trim', explode(';', $sql)));

    // Execute each query
    foreach ($queries as $query) {
        if (!empty($query)) {
            $pdo->exec($query);
        }
    }

    echo "Database tables created successfully!\n";
    echo "Default admin credentials:\n";
    echo "Email: admin@cleartrack.com\n";
    echo "Password: password\n";

} catch(PDOException $e) {
    die("ERROR: Could not import database. " . $e->getMessage() . "\n");
} 