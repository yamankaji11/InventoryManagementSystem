<?php
// AJAX endpoint to check if username/email is already taken
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Check login
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$username = isset($_GET['username']) ? clean_input($_GET['username']) : '';
$email = isset($_GET['email']) ? clean_input($_GET['email']) : '';
$exclude = isset($_GET['exclude']) ? (int)$_GET['exclude'] : 0;

if (!empty($username)) {
    // Check username
    if ($exclude > 0) {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ? AND user_id != ?");
        $stmt->execute([$username, $exclude]);
    } else {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt->execute([$username]);
    }

    $result = $stmt->fetchAll();
    echo json_encode(['available' => count($result) === 0, 'field' => 'username']);
} elseif (!empty($email)) {
    // Check email
    if ($exclude > 0) {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $stmt->execute([$email, $exclude]);
    } else {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
    }

    $result = $stmt->fetchAll();
    echo json_encode(['available' => count($result) === 0, 'field' => 'email']);
} else {
    echo json_encode(['error' => 'No username or email provided']);
}
