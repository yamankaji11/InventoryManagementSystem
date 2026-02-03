<?php
// Export all products to CSV file
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();

// Get all active products with full details
$sql = "
    SELECT 
        p.product_id,
        p.product_name,
        p.brand,
        c.category_name,
        s.supplier_name,
        p.volume,
        p.alcohol_content,
        p.unit_price,
        p.selling_price,
        p.stock_quantity,
        p.reorder_level,
        p.description
    FROM products p 
    JOIN categories c ON p.category_id = c.category_id 
    JOIN suppliers s ON p.supplier_id = s.supplier_id 
    ORDER BY p.product_id DESC
";

$result = $pdo->query($sql)->fetchAll();

// Set headers for CSV download
$filename = 'products_export_' . date('Y-m-d_H-i-s') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Create output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// Add CSV header row
fputcsv($output, [
    'Product ID',
    'Product Name',
    'Brand',
    'Category',
    'Supplier',
    'Volume',
    'Alcohol %',
    'Cost Price',
    'Selling Price',
    'Stock Quantity',
    'Reorder Level',
    'Description'
]);

// Add data rows
foreach ($result as $row) {
    fputcsv($output, [
        $row['product_id'],
        $row['product_name'],
        $row['brand'] ?? '',
        $row['category_name'],
        $row['supplier_name'],
        $row['volume'] ?? '',
        $row['alcohol_content'] ?? '',
        $row['unit_price'],
        $row['selling_price'],
        $row['stock_quantity'],
        $row['reorder_level'],
        $row['description'] ?? ''
    ]);
}

fclose($output);
exit();
