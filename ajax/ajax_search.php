<?php
// AJAX endpoint for product search
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Check login
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Get search parameters
$query = isset($_GET['q']) ? clean_input($_GET['q']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$supplier = isset($_GET['supplier']) ? (int)$_GET['supplier'] : 0;
$stock = isset($_GET['stock']) ? clean_input($_GET['stock']) : '';
$sort = isset($_GET['sort']) ? clean_input($_GET['sort']) : 'recent';

// Build query
$sql = "
    SELECT 
        p.product_id as id,
        p.product_name as name,
        p.brand,
        p.volume,
        p.image_url,
        c.category_name as category,
        s.supplier_name as supplier,
        p.selling_price as price,
        p.stock_quantity as stock,
        p.reorder_level as reorder
    FROM products p
    JOIN categories c ON p.category_id = c.category_id
    JOIN suppliers s ON p.supplier_id = s.supplier_id
    WHERE 1=1
";

$params = [];

// Search filter - allow single character search
if (strlen($query) >= 1) {
    $search_param = "%{$query}%";
    $sql .= " AND (p.product_name LIKE ? OR p.brand LIKE ?)";
    $params[] = $search_param;
    $params[] = $search_param;
}

// Category filter
if ($category > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category;
}

// Supplier filter
if ($supplier > 0) {
    $sql .= " AND p.supplier_id = ?";
    $params[] = $supplier;
}

// Stock filter
if ($stock === 'low') {
    $sql .= " AND p.stock_quantity > 0 AND p.stock_quantity <= p.reorder_level";
} elseif ($stock === 'normal') {
    $sql .= " AND p.stock_quantity > p.reorder_level";
} elseif ($stock === 'out') {
    $sql .= " AND p.stock_quantity = 0";
}

// Sorting
switch ($sort) {
    case 'name_desc':
        $sql .= " ORDER BY p.product_name DESC";
        break;
    case 'price_asc':
        $sql .= " ORDER BY p.selling_price ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY p.selling_price DESC";
        break;
    case 'stock_asc':
        $sql .= " ORDER BY p.stock_quantity ASC";
        break;
    case 'stock_desc':
        $sql .= " ORDER BY p.stock_quantity DESC";
        break;
    case 'name_asc':
        $sql .= " ORDER BY p.product_name ASC";
        break;
    case 'recent':
    default:
        $sql .= " ORDER BY p.product_id DESC";
        break;
}

// Limit results to prevent performance issues
$sql .= " LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

header('Content-Type: application/json');
echo json_encode($results);
