<?php
// AJAX endpoint to update product stock
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Check login
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Get POST data
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
$type = isset($_POST['type']) ? clean_input($_POST['type']) : '';
$reason = isset($_POST['reason']) ? clean_input($_POST['reason']) : '';

// Validate input
if ($product_id <= 0 || $quantity <= 0 || !in_array($type, ['in', 'out', 'returned', 'damaged', 'adjustment'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit();
}

// Get current stock
$stmt = $pdo->prepare("SELECT stock_quantity, product_name FROM products WHERE product_id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Product not found']);
    exit();
}

$current_stock = $product['stock_quantity'];
$product_name = $product['product_name'];

// Calculate new stock
if ($type === 'in' || $type === 'returned') {
    $new_stock = $current_stock + $quantity;
} else {
    // out, damaged, adjustment (subtract)
    $new_stock = $current_stock - $quantity;
}

// Check if new stock is valid
if ($new_stock < 0) {
    echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
    exit();
}

// Update stock
$update_stmt = $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE product_id = ?");
$update_stmt->execute([$new_stock, $product_id]);

// Record movement
$movement_stmt = $pdo->prepare("
    INSERT INTO stock_movements (product_id, movement_type, quantity, previous_stock, new_stock, reason, performed_by, performer_name)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
$user_id = $_SESSION['user_id'];
$performer_name = $_SESSION['full_name'] ?? 'Unknown User';
$movement_stmt->execute([$product_id, $type, $quantity, $current_stock, $new_stock, $reason, $user_id, $performer_name]);

// Log activity
log_activity($pdo, $user_id, 'Stock Update', 'products', $product_id, "Updated stock for {$product_name}: {$current_stock} → {$new_stock}");

echo json_encode([
    'success' => true,
    'message' => 'Stock updated successfully',
    'new_stock' => $new_stock,
    'previous_stock' => $current_stock
]);
