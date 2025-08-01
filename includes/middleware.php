<?php
require_once 'auth_helper.php';

// Define page access levels
$page_access = [
    // Public pages
    'index.php' => ACCESS_PUBLIC,
    'login.php' => ACCESS_PUBLIC,
    'register.php' => ACCESS_PUBLIC,
    'forgot_password.php' => ACCESS_PUBLIC,
    'reset_password.php' => ACCESS_PUBLIC,
    
    // Client pages
    'home.php' => ACCESS_CLIENT,
    'projects.php' => ACCESS_CLIENT,
    'orders.php' => ACCESS_CLIENT,
    'appointments.php' => ACCESS_CLIENT,
    'messages.php' => ACCESS_CLIENT,
    'profile.php' => ACCESS_CLIENT,
    'settings.php' => ACCESS_CLIENT,
    'feedback.php' => ACCESS_CLIENT,
    
    // Admin pages
    'admin_dashboard.php' => ACCESS_ADMIN,
    'admin_projects.php' => ACCESS_ADMIN,
    'admin_orders.php' => ACCESS_ADMIN,
    'admin_inventory.php' => ACCESS_ADMIN,
    'admin_appointments.php' => ACCESS_ADMIN,
    'admin_clients.php' => ACCESS_ADMIN,
    'admin_messages.php' => ACCESS_ADMIN,
    'admin_profile.php' => ACCESS_ADMIN,
    'admin_settings.php' => ACCESS_ADMIN,
    'admin_reports.php' => ACCESS_ADMIN,
    'admin_feedback.php' => ACCESS_ADMIN
];

// Get current page name
$current_page = basename($_SERVER['PHP_SELF']);

// Check if page exists in access control list
if (isset($page_access[$current_page])) {
    $required_level = $page_access[$current_page];
    
    // Special handling for admin pages
    if (strpos($current_page, 'admin_') === 0 && !isAdmin()) {
        $_SESSION['error_message'] = "Access denied. Administrator privileges required.";
        header("Location: login.php");
        exit;
    }
    
    // Check access level
    if (!checkAccess($required_level)) {
        if (!isLoggedIn()) {
            $_SESSION['error_message'] = "Please log in to access this page.";
            header("Location: login.php");
        } else {
            $_SESSION['error_message'] = "Access denied. You don't have permission to view this page.";
            header("Location: " . (isAdmin() ? 'admin_dashboard.php' : 'home.php'));
        }
        exit;
    }
} 