<?php
// Log out the user and redirect to login page
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Log the logout activity (wrapped in try-catch in case user was deleted)
if (is_logged_in()) {
    try {
        log_activity($pdo, $_SESSION['user_id'], 'User Logout', 'users', $_SESSION['user_id'], 'User logged out');
    } catch (PDOException $e) {
        // User may have been deleted, ignore logging error
    }
}

// Destroy session and redirect
session_unset();
session_destroy();
header("Location: login.php");
exit();
