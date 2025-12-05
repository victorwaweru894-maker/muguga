<?php
/**
 * Admin Logout
 * Secure session termination
 */

session_start();

// Log the logout action
if (isset($_SESSION['admin_id'])) {
    $log_entry = date('Y-m-d H:i:s') . ' | Admin ID: ' . $_SESSION['admin_id'] . ' | Action: LOGOUT' . PHP_EOL;
    @file_put_contents(__DIR__ . '/logs/admin-actions.log', $log_entry, FILE_APPEND | LOCK_EX);
}

// Destroy session
session_destroy();

// Redirect to login
header('Location: login.php?logout=1');
exit;
?>
