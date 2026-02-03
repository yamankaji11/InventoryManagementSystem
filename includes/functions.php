<?php
// Helper functions for the inventory system

if (session_status() === PHP_SESSION_NONE) session_start();

// === SECURITY ===
function clean_output($data)
{
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

function clean_input($data)
{
    return htmlspecialchars(trim(stripslashes($data ?? '')), ENT_QUOTES, 'UTF-8');
}

function generate_csrf_token()
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_field($name = '_token')
{
    return '<input type="hidden" name="' . $name . '" value="' . generate_csrf_token() . '">';
}

// === AUTHENTICATION ===
function is_logged_in()
{
    return isset($_SESSION['user_id'], $_SESSION['username']);
}

function is_admin()
{
    return ($_SESSION['role'] ?? '') === 'admin';
}

function require_login()
{
    if (!is_logged_in()) {
        $_SESSION['error'] = "Please login to access this page.";
        header("Location: login.php");
        exit();
    }
}

function require_admin()
{
    require_login();
    if (!is_admin()) {
        $_SESSION['error'] = "Access denied. Admin privileges required.";
        header("Location: index.php");
        exit();
    }
}

// === DATABASE HELPERS ===
function log_activity($pdo, $user_id, $action, $table_name = null, $record_id = null, $details = null)
{
    // Get the user's name for permanent storage
    $user_name = 'System';
    if ($user_id) {
        $stmt = $pdo->prepare("SELECT full_name FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user_name = $stmt->fetchColumn() ?: 'Unknown User';
    }

    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, user_name, action, table_name, record_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)");
    return $stmt->execute([$user_id, $user_name, $action, $table_name, $record_id, $details, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
}

function get_low_stock_count($pdo)
{
    return $pdo->query("SELECT COUNT(*) FROM products WHERE stock_quantity <= reorder_level")->fetchColumn();
}

function get_total_products($pdo)
{
    return $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
}

function get_total_suppliers($pdo)
{
    return $pdo->query("SELECT COUNT(*) FROM suppliers WHERE status = 'active'")->fetchColumn();
}

function get_inventory_value($pdo)
{
    return $pdo->query("SELECT COALESCE(SUM(stock_quantity * unit_price), 0) FROM products")->fetchColumn();
}

function check_low_stock_alerts($pdo)
{
    return $pdo->query("SELECT product_name, stock_quantity, reorder_level FROM products WHERE stock_quantity <= reorder_level LIMIT 5")->fetchAll();
}

// === UI HELPERS ===
function display_alert()
{
    $types = [
        'success' => ['class' => 'alert-success', 'icon' => 'fa-check-circle'],
        'error' => ['class' => 'alert-error', 'icon' => 'fa-exclamation-circle'],
        'warning' => ['class' => 'alert-warning', 'icon' => 'fa-exclamation-triangle']
    ];

    foreach ($types as $key => $config) {
        if (isset($_SESSION[$key])) {
            echo '<div class="alert ' . $config['class'] . ' alert-dismissible fade-in">
                    <i class="fas ' . $config['icon'] . '"></i> ' . clean_output($_SESSION[$key]) . '
                    <button type="button" class="close-btn" onclick="this.parentElement.remove()">×</button>
                  </div>';
            unset($_SESSION[$key]);
        }
    }
}

// === FORMATTERS ===
function format_currency($amount)
{
    return 'NPR ' . number_format($amount, 2);
}

function format_datetime($datetime)
{
    return date('M d, Y h:i A', strtotime($datetime));
}

// === VALIDATORS ===
function validate_email($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// === FILE UPLOAD ===
function upload_product_image($file, $product_name, $volume = '')
{
    $target_dir = "../uploads/products/";
    if (!file_exists($target_dir)) mkdir($target_dir, 0755, true);

    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

    if (!getimagesize($file["tmp_name"])) {
        return ["success" => false, "message" => "File is not an image."];
    }
    if ($file["size"] > 5000000) {
        return ["success" => false, "message" => "File is too large. Max size is 5MB."];
    }
    if (!in_array($ext, ["jpg", "jpeg", "png", "gif"])) {
        return ["success" => false, "message" => "Only JPG, JPEG, PNG & GIF files are allowed."];
    }

    // Generate filename from product name and volume
    $filename = generate_image_filename($product_name, $volume, $ext);

    if (move_uploaded_file($file["tmp_name"], $target_dir . $filename)) {
        return ["success" => true, "filename" => "uploads/products/" . $filename];
    }
    return ["success" => false, "message" => "Error uploading file."];
}

// Generate image filename from product name and volume
function generate_image_filename($product_name, $volume = '', $ext = 'jpg')
{
    // Convert to lowercase, replace spaces and special chars with hyphens
    $name = strtolower(trim($product_name));
    $name = preg_replace('/[^a-z0-9]+/', '-', $name);
    $name = trim($name, '-');

    // Add volume if provided
    if (!empty($volume)) {
        $vol = strtolower(trim($volume));
        $vol = preg_replace('/[^a-z0-9]+/', '', $vol);
        $name .= '-' . $vol;
    }

    return $name . '.' . $ext;
}
