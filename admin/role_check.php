<?php
require_once 'session_init.php';

// Check if the admin is logged in
if (empty($_SESSION['admin_id']) || empty($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

/**
 * Restrict access based on allowed roles.
 * Example usage: allow_roles(['super_admin', 'manager']);
 */
function allow_roles(array $allowed_roles) {
    $userRole = strtolower(trim($_SESSION['role'] ?? ''));

    if (!in_array($userRole, $allowed_roles)) {
        // Optional: log unauthorized access attempt
        error_log("Access denied for role: {$userRole} on " . $_SERVER['REQUEST_URI']);

        // Deny access
        http_response_code(403);
        echo "<!DOCTYPE html>
        <html lang='en'>
        <head><meta charset='UTF-8'><title>Access Denied</title></head>
        <body style='font-family:Arial;text-align:center;padding-top:50px;'>
            <h2 style='color:#b91c1c;'>Access Denied</h2>
            <p>You do not have permission to access this page.</p>
        </body>
        </html>";
        exit;
    }
}
?>
