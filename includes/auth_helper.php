<?php
// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Role definitions
define('ROLE_PUBLIC', 'public');
define('ROLE_CLIENT', 'client');
define('ROLE_ADMIN', 'admin');

// Access levels
define('ACCESS_PUBLIC', 0);
define('ACCESS_CLIENT', 1);
define('ACCESS_ADMIN', 2);

/**
 * Check if user has required access level
 */
function checkAccess($required_level) {
    if (!isset($_SESSION['loggedin']) || !$_SESSION['loggedin']) {
        return $required_level === ACCESS_PUBLIC;
    }

    $user_level = getRoleLevel($_SESSION['role']);
    return $user_level >= $required_level;
}

/**
 * Get numeric access level for role
 */
function getRoleLevel($role) {
    switch ($role) {
        case ROLE_ADMIN:
            return ACCESS_ADMIN;
        case ROLE_CLIENT:
            return ACCESS_CLIENT;
        default:
            return ACCESS_PUBLIC;
    }
}

/**
 * Ensure user has required access level or redirect
 */
function requireAccess($required_level, $redirect_url = 'login.php') {
    if (!checkAccess($required_level)) {
        $_SESSION['error_message'] = "Access denied. You don't have permission to view this page.";
        header("Location: " . $redirect_url);
        exit;
    }
}

/**
 * Check if user owns a resource
 */
function isResourceOwner($resource_user_id) {
    return isset($_SESSION['id']) && $_SESSION['id'] === $resource_user_id;
}

/**
 * Check if user can access a specific resource
 */
function canAccessResource($resource_user_id, $required_level = ACCESS_CLIENT) {
    return checkAccess(ACCESS_ADMIN) || (checkAccess($required_level) && isResourceOwner($resource_user_id));
}

/**
 * Get current user's role
 */
function getCurrentRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : ROLE_PUBLIC;
}

/**
 * Check if current user is admin
 */
function isAdmin() {
    return getCurrentRole() === ROLE_ADMIN;
}

/**
 * Check if current user is client
 */
function isClient() {
    return getCurrentRole() === ROLE_CLIENT;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
} 