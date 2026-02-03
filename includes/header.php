<?php
// Header template - includes navigation sidebar
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

// Redirect to login if not logged in
if (!is_logged_in() && basename($_SERVER['PHP_SELF']) != 'login.php') {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? clean_output($page_title) . ' - ' : ''; ?>Om Valley Liquors</title>

    <!-- Theme initialization (prevents flash) -->
    <script>
        (function() {
            const theme = localStorage.getItem('theme') || 'dark';
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../assets/images/favicon.png">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">

    <!-- Additional page-specific styles -->
    <?php if (isset($extra_css)) echo $extra_css; ?>
</head>

<body>
    <div class="page-wrapper">
        <?php if (is_logged_in()): ?>
            <!-- Mobile Burger Menu Button -->
            <button class="burger-menu" id="burgerMenu" aria-label="Toggle navigation menu">
                <span class="burger-line"></span>
                <span class="burger-line"></span>
                <span class="burger-line"></span>
            </button>
            <!-- Overlay for mobile sidebar -->
            <div class="sidebar-overlay" id="sidebarOverlay"></div>
            <!-- Sidebar Navigation -->
            <aside class="sidebar" id="sidebar">
                <a href="index.php" class="sidebar-logo" style="text-decoration: none; color: inherit;">
                    <div class="logo-icon">
                        <i class="fas fa-wine-bottle"></i>
                    </div>
                    <h2>Om Valley Liquors</h2>
                    <p>Inventory Management</p>
                </a>

                <nav>
                    <ul class="nav-menu">
                        <li class="nav-item">
                            <a href="index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                                <i class="fas fa-home"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="products.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">
                                <i class="fas fa-boxes"></i>
                                <span>Products</span>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="low_stock.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'low_stock.php' ? 'active' : ''; ?>">
                                <i class="fas fa-exclamation-triangle"></i>
                                <span>Low Stock Alerts</span>
                                <?php
                                $low_stock_count = get_low_stock_count($pdo);
                                if ($low_stock_count > 0):
                                ?>
                                    <span class="badge badge-danger" style="margin-left: auto;"><?php echo $low_stock_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>

                        <?php if (is_admin()): ?>
                            <li class="nav-item">
                                <a href="suppliers.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'suppliers.php' ? 'active' : ''; ?>">
                                    <i class="fas fa-truck"></i>
                                    <span>Suppliers</span>
                                </a>
                            </li>
                        <?php endif; ?>

                        <li class="nav-item">
                            <a href="stock_movements.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'stock_movements.php' ? 'active' : ''; ?>">
                                <i class="fas fa-boxes"></i>
                                <span>Manage Stock</span>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="transaction_history.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'transaction_history.php' ? 'active' : ''; ?>">
                                <i class="fas fa-history"></i>
                                <span>Transaction History</span>
                            </a>
                        </li>

                        <?php if (is_admin()): ?>
                            <li class="nav-item">
                                <a href="users.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                                    <i class="fas fa-users"></i>
                                    <span>User Management</span>
                                </a>
                            </li>
                        <?php endif; ?>

                        <li class="nav-item" style="margin-top: 2rem;">
                            <a href="change_password.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'change_password.php' ? 'active' : ''; ?>">
                                <i class="fas fa-key"></i>
                                <span>Change Password</span>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="logout.php" class="nav-link">
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Logout</span>
                            </a>
                        </li>
                    </ul>
                </nav>

                <div class="user-info">
                    <div class="user-profile">
                        <div class="user-avatar">
                            <?php
                            $display_name = $_SESSION['full_name'] ?? $_SESSION['username'];
                            // If full_name looks like an email, use username instead
                            if (filter_var($display_name, FILTER_VALIDATE_EMAIL)) {
                                $display_name = $_SESSION['username'];
                            }
                            echo strtoupper(substr(clean_output($display_name), 0, 1));
                            ?>
                        </div>
                        <div class="user-details">
                            <h4><?php echo clean_output($display_name); ?></h4>
                            <span><?php echo strtoupper(clean_output($_SESSION['role'])); ?></span>
                        </div>
                    </div>
                    <!-- Theme Toggle -->
                    <div class="theme-toggle-wrapper">
                        <div class="theme-toggle" id="themeToggle" onclick="toggleTheme()">
                            <span class="theme-toggle-label">
                                <i class="fas fa-moon" id="themeIcon"></i>
                                <span id="themeText">Dark Mode</span>
                            </span>
                            <div class="theme-switch"></div>
                        </div>
                    </div>
                </div>
            </aside>
        <?php endif; ?>

        <!-- Main Content Area -->
        <main class="main-content">
            <!-- Collapsed Header - Shows when sidebar is hidden -->
            <?php if (is_logged_in()): ?>
                <div class="collapsed-header" id="collapsedHeader">
                    <a href="index.php" class="collapsed-logo">
                        <div class="collapsed-logo-icon">
                            <i class="fas fa-wine-bottle"></i>
                        </div>
                        <div class="collapsed-logo-text">
                            <h2>Om Valley Liquors</h2>
                            <p>Inventory Management</p>
                        </div>
                    </a>
                </div>
            <?php endif; ?>
            <!-- Display Alerts -->
            <?php display_alert(); ?>