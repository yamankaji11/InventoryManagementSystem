<?php
// Login page
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Already logged in? Go to dashboard
if (is_logged_in()) {
    header("Location: index.php");
    exit();
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    $csrf_token = $_POST['_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $_SESSION['error'] = "CSRF token validation failed";
        header("Location: login.php");
        exit();
    }

    $username = clean_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $_SESSION['error'] = "Please enter both username and password";
    } else {
        // Get user
        $stmt = $pdo->prepare("SELECT user_id, username, password_hash, full_name, role, status FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if ($user) {
            // Check password
            if (password_verify($password, $user['password_hash'])) {
                // Check if active
                if ($user['status'] === 'inactive') {
                    $_SESSION['error'] = "Your account has been deactivated. Please contact the administrator.";
                } else {
                    // Login success
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['role'] = $user['role'];

                    log_activity($pdo, $user['user_id'], 'User Login', 'users', $user['user_id'], 'Successful login');

                    $_SESSION['success'] = "Welcome back, " . $user['full_name'] . "!";
                    header("Location: index.php");
                    exit();
                }
            } else {
                $_SESSION['error'] = "Invalid username or password";
            }
        } else {
            $_SESSION['error'] = "Invalid username or password";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Om Valley Liquors</title>

    <!-- Theme initialization (prevents flash) -->
    <script>
        (function() {
            const theme = localStorage.getItem('theme') || 'dark';
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
    <div class="login-wrapper">
        <div class="login-container">
            <div class="login-card">
                <div class="login-header">
                    <div class="login-logo-container">
                        <div class="login-logo-ring"></div>
                        <span class="login-logo">🥃</span>
                    </div>
                    <h1 class="login-title">Om Valley Liquors</h1>
                    <p class="login-subtitle">Inventory Management System</p>
                </div>

                <!-- Display alerts -->
                <?php display_alert(); ?>

                <form method="POST" action="" class="login-form" data-validate>
                    <?php echo csrf_field(); ?>
                    <div class="form-group">
                        <label for="username">Username or Email</label>
                        <div class="input-with-icon">
                            <i class="fas fa-user"></i>
                            <input
                                type="text"
                                id="username"
                                name="username"
                                class="form-control"
                                placeholder="Enter your username or email"
                                required
                                autofocus>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-with-icon">
                            <i class="fas fa-lock"></i>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                placeholder="Enter your password"
                                required>
                            <button type="button" class="password-toggle" onclick="toggleLoginPassword()">
                                <i class="fas fa-eye" id="login-password-toggle"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="login-btn">
                        <i class="fas fa-sign-in-alt"></i>
                        Sign In
                    </button>
                </form>

                <div class="login-footer">
                    <p>&copy; <?php echo date('Y'); ?> Om Valley Liquors. All rights reserved.</p>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
</body>

</html>