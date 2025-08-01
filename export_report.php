<?php
session_start();

// Check if user is logged in and is admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin"){
    header("location: login.php");
    exit;
}

require_once "connection.php";

// Get parameters
$type = $_GET['type'] ?? '';
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

switch($type){
    case 'projects':
        $headers = ['Project ID', 'Title', 'Client', 'Status', 'Start Date', 'End Date', 'Created At'];
        
        // Get data
        $sql = "SELECT p.*, u.full_name as client_name
                FROM projects p
                JOIN users u ON p.client_id = u.id
                WHERE p.created_at BETWEEN :start_date AND DATE_ADD(:end_date, INTERVAL 1 DAY)
                ORDER BY p.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $rows = [];
        foreach($data as $row){
            $rows[] = [
                $row['id'],
                $row['title'],
                $row['client_name'],
                ucfirst($row['status']),
                $row['start_date'],
                $row['end_date'],
                date('Y-m-d H:i:s', strtotime($row['created_at']))
            ];
        }
        
        $filename = 'projects_report_'.date('Y-m-d').'.csv';
        break;
        
    case 'orders':
        $headers = ['Order ID', 'Project', 'Client', 'Status', 'Total Amount', 'Created At'];
        
        // Get data
        $sql = "SELECT o.*, p.title as project_title, u.full_name as client_name
                FROM orders o
                JOIN projects p ON o.project_id = p.id
                JOIN users u ON o.client_id = u.id
                WHERE o.created_at BETWEEN :start_date AND DATE_ADD(:end_date, INTERVAL 1 DAY)
                ORDER BY o.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $rows = [];
        foreach($data as $row){
            $rows[] = [
                $row['id'],
                $row['project_title'],
                $row['client_name'],
                ucfirst($row['status']),
                $row['total_amount'],
                date('Y-m-d H:i:s', strtotime($row['created_at']))
            ];
        }
        
        $filename = 'orders_report_'.date('Y-m-d').'.csv';
        break;
        
    case 'inventory':
        $headers = ['Item ID', 'Item Name', 'Description', 'Quantity', 'Unit', 'Unit Price', 'Reorder Level', 'Last Updated'];
        
        // Get data
        $sql = "SELECT * FROM inventory ORDER BY item_name";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $rows = [];
        foreach($data as $row){
            $rows[] = [
                $row['id'],
                $row['item_name'],
                $row['description'],
                $row['quantity'],
                $row['unit'],
                $row['unit_price'],
                10, // Fixed reorder level
                date('Y-m-d H:i:s', strtotime($row['updated_at']))
            ];
        }
        
        $filename = 'inventory_report_'.date('Y-m-d').'.csv';
        break;
        
    default:
        header("location: admin_reports.php");
        exit;
}

// Set headers for download
header('Content-Type: text/csv');
header('Content-Disposition: attachment;filename="'.$filename.'"');
header('Cache-Control: max-age=0');

// Create output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for proper Excel handling
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Write headers
fputcsv($output, $headers);

// Write data rows
foreach($rows as $row){
    fputcsv($output, $row);
}

fclose($output); 