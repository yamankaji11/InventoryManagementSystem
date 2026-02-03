<?php
// Import products from CSV file (Admin only)
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    // Verify CSRF token
    if (!verify_csrf_token($_POST['_token'] ?? '')) {
        $_SESSION['error'] = "Invalid security token. Please try again.";
        header("Location: products.php");
        exit();
    }

    $file = $_FILES['csv_file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error'] = "Error uploading file";
        header("Location: products.php");
        exit();
    }

    $file_type = pathinfo($file['name'], PATHINFO_EXTENSION);
    if (strtolower($file_type) !== 'csv') {
        $_SESSION['error'] = "Please upload a CSV file";
        header("Location: products.php");
        exit();
    }

    $handle = fopen($file['tmp_name'], 'r');
    if (!$handle) {
        $_SESSION['error'] = "Could not read file";
        header("Location: products.php");
        exit();
    }

    // Read header row
    $headers = fgetcsv($handle);
    if (!$headers) {
        $_SESSION['error'] = "Empty CSV file";
        fclose($handle);
        header("Location: products.php");
        exit();
    }

    // Normalize headers - remove spaces and special chars, lowercase
    $headers = array_map(function ($h) {
        $h = strtolower(trim($h));
        // Map common variations - replace spaces with underscores
        $h = str_replace(' ', '_', $h);
        $h = str_replace('%', '', $h);

        // Exact mapping for exported column names
        $mapping = [
            'product_id' => 'product_id',
            'product_name' => 'product_name',
            'brand' => 'brand',
            'category' => 'category',
            'supplier' => 'supplier',
            'volume' => 'volume',
            'alcohol_' => 'alcohol_content',
            'cost_price' => 'unit_price',
            'selling_price' => 'selling_price',
            'stock_quantity' => 'stock_quantity',
            'reorder_level' => 'reorder_level',
            'description' => 'description'
        ];

        // Check for exact match first
        if (isset($mapping[$h])) {
            return $mapping[$h];
        }

        // Then check for partial match (e.g., 'alcohol_' matches 'alcohol_content')
        foreach ($mapping as $key => $value) {
            if ($key !== $h && strpos($h, $key) === 0) {
                return $value;
            }
        }
        return $h;
    }, $headers);

    // Required columns
    $required = ['product_name'];
    foreach ($required as $col) {
        if (!in_array($col, $headers)) {
            $_SESSION['error'] = "Missing required column: $col";
            fclose($handle);
            header("Location: products.php");
            exit();
        }
    }

    // Get default category and supplier
    $default_cat = $pdo->query("SELECT category_id FROM categories LIMIT 1")->fetch();
    $default_sup = $pdo->query("SELECT supplier_id FROM suppliers WHERE status = 'active' LIMIT 1")->fetch();

    if (!$default_cat || !$default_sup) {
        $_SESSION['error'] = "Please add at least one category and supplier before importing";
        fclose($handle);
        header("Location: products.php");
        exit();
    }

    $imported = 0;
    $updated = 0;
    $errors = 0;
    $row_num = 1;

    // Prepare statements for insert and update
    $insert_stmt = $pdo->prepare("INSERT INTO products (product_name, brand, category_id, supplier_id, volume, alcohol_content, unit_price, selling_price, stock_quantity, reorder_level, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $update_stmt = $pdo->prepare("UPDATE products SET product_name=?, brand=?, category_id=?, supplier_id=?, volume=?, alcohol_content=?, unit_price=?, selling_price=?, stock_quantity=?, reorder_level=?, description=? WHERE product_id=?");

    while (($row = fgetcsv($handle)) !== false) {
        $row_num++;

        // Map row to associative array
        $data = [];
        foreach ($headers as $index => $header) {
            $data[$header] = isset($row[$index]) ? trim($row[$index]) : '';
        }

        // Get product name
        $product_name = $data['product_name'] ?? '';
        if (empty($product_name)) {
            $errors++;
            continue;
        }

        // Get other fields with defaults
        $brand = $data['brand'] ?? '';
        $volume = $data['volume'] ?? '';
        $alcohol_content = !empty($data['alcohol_content']) ? (float)$data['alcohol_content'] : null;
        $unit_price = !empty($data['unit_price']) ? (float)$data['unit_price'] : 0;
        $selling_price = !empty($data['selling_price']) ? (float)$data['selling_price'] : $unit_price;
        $stock_quantity = !empty($data['stock_quantity']) ? (int)$data['stock_quantity'] : 0;
        $reorder_level = !empty($data['reorder_level']) ? (int)$data['reorder_level'] : 10;
        $description = $data['description'] ?? '';
        $product_id = !empty($data['product_id']) ? (int)$data['product_id'] : 0;

        // Get category ID
        $category_id = $default_cat['category_id'];
        if (!empty($data['category'])) {
            $cat_stmt = $pdo->prepare("SELECT category_id FROM categories WHERE category_name = ?");
            $cat_stmt->execute([$data['category']]);
            if ($cat_row = $cat_stmt->fetch()) {
                $category_id = $cat_row['category_id'];
            }
        }

        // Get supplier ID
        $supplier_id = $default_sup['supplier_id'];
        if (!empty($data['supplier'])) {
            $sup_stmt = $pdo->prepare("SELECT supplier_id FROM suppliers WHERE supplier_name = ?");
            $sup_stmt->execute([$data['supplier']]);
            if ($sup_row = $sup_stmt->fetch()) {
                $supplier_id = $sup_row['supplier_id'];
            }
        }

        // Check if product_id exists and update, otherwise insert
        if ($product_id > 0) {
            // Check if product exists
            $check = $pdo->prepare("SELECT product_id FROM products WHERE product_id = ?");
            $check->execute([$product_id]);
            if ($check->fetch()) {
                // Update existing product
                if ($update_stmt->execute([$product_name, $brand, $category_id, $supplier_id, $volume, $alcohol_content, $unit_price, $selling_price, $stock_quantity, $reorder_level, $description, $product_id])) {
                    $updated++;
                } else {
                    $errors++;
                }
                continue;
            }
        }

        // Insert new product
        if ($insert_stmt->execute([$product_name, $brand, $category_id, $supplier_id, $volume, $alcohol_content, $unit_price, $selling_price, $stock_quantity, $reorder_level, $description])) {
            $imported++;
        } else {
            $errors++;
        }
    }

    fclose($handle);

    $msg_parts = [];
    if ($imported > 0) $msg_parts[] = "$imported new";
    if ($updated > 0) $msg_parts[] = "$updated updated";

    if (count($msg_parts) > 0) {
        $_SESSION['success'] = "Successfully processed: " . implode(', ', $msg_parts) . " products" . ($errors > 0 ? " ($errors errors)" : "");
    } else {
        $_SESSION['error'] = "No products were imported. Please check your CSV format.";
    }

    header("Location: products.php");
    exit();
}

// If not POST, redirect to products
header("Location: products.php");
exit();
