<?php
// Add new product form (Admin only)
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();
require_admin();

// Get categories for dropdown
$categories_result = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verify_csrf_token($_POST['_token'] ?? '')) {
        $_SESSION['error'] = "Invalid security token. Please try again.";
        header("Location: add_product.php");
        exit();
    }

    $product_name = clean_input($_POST['product_name'] ?? '');
    $brand = clean_input($_POST['brand'] ?? '');
    $volume = clean_input($_POST['volume'] ?? '');
    $alcohol_content = !empty($_POST['alcohol_content']) ? (float)$_POST['alcohol_content'] : null;
    $unit_price = (float)($_POST['unit_price'] ?? 0);
    $selling_price = (float)($_POST['selling_price'] ?? 0);
    $stock_quantity = (int)($_POST['stock_quantity'] ?? 0);
    $supplier_id = (int)($_POST['supplier_id'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $image_url = null;

    $errors = [];

    if (empty($product_name)) {
        $errors['product_name'] = "Product name is required";
    }
    if ($category_id <= 0) {
        $errors['category_id'] = "Please select a category";
    }
    if ($supplier_id <= 0) {
        $errors['supplier_id'] = "Please select a supplier";
    }
    if ($unit_price <= 0) {
        $errors['unit_price'] = "Cost price must be greater than 0";
    }
    if ($selling_price <= 0) {
        $errors['selling_price'] = "Selling price must be greater than 0";
    }
    if ($selling_price < $unit_price) {
        $errors['selling_price'] = "Selling price cannot be lower than cost price";
    }

    if (empty($errors)) {
        // Handle image upload
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5MB

            $file_type = $_FILES['product_image']['type'];
            $file_size = $_FILES['product_image']['size'];

            if (!in_array($file_type, $allowed_types)) {
                $errors['product_image'] = "Invalid image type. Allowed: JPG, PNG, GIF, WebP";
            } elseif ($file_size > $max_size) {
                $errors['product_image'] = "Image too large. Maximum size: 5MB";
            } else {
                $upload_dir = '../uploads/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
                // Generate filename from product name and volume
                $filename = generate_image_filename($product_name, $volume, $ext);
                $target_path = $upload_dir . $filename;

                if (move_uploaded_file($_FILES['product_image']['tmp_name'], $target_path)) {
                    $image_url = 'uploads/products/' . $filename;
                }
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("INSERT INTO products (product_name, brand, category_id, supplier_id, volume, alcohol_content, unit_price, selling_price, stock_quantity, reorder_level, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 10, ?)");

            if ($stmt->execute([$product_name, $brand, $category_id, $supplier_id, $volume, $alcohol_content, $unit_price, $selling_price, $stock_quantity, $image_url])) {
                $_SESSION['success'] = "Product added successfully!";
                header("Location: add_product.php");
                exit();
            } else {
                $errors['general'] = "Error adding product";
            }
        }
    }
}

$page_title = "Add Product";
require_once '../includes/header.php';

$suppliers_result = $pdo->query("SELECT * FROM suppliers WHERE status = 'active' ORDER BY supplier_name")->fetchAll();
$categories_result = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();
?>

<div class="container" style="max-width: 700px;">
    <div style="margin-bottom: var(--spacing-lg);">
        <a href="products.php" class="btn btn-secondary btn-sm">← Back to Products</a>
    </div>

    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-plus-circle"></i> Add New Product</h2>
        </div>

        <form method="POST" action="" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <!-- Image Upload -->
            <div class="form-group">
                <label><i class="fas fa-image"></i> Product Image</label>
                <div class="image-upload-area" onclick="document.getElementById('product_image').click()">
                    <button type="button" class="remove-image-btn" onclick="removeImage(event)" title="Remove image">
                        <i class="fas fa-times"></i>
                    </button>
                    <div id="image-placeholder">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to upload image</p>
                        <p style="font-size: 0.75rem; margin-top: 0.5rem;">JPG, PNG, GIF, WebP (Max 5MB)</p>
                    </div>
                    <img id="image-preview" class="image-preview" style="display: none;">
                    <input type="file" name="product_image" id="product_image" accept="image/*">
                </div>
            </div>

            <div class="form-group">
                <label for="product_name">Product Name <span class="required">*</span></label>
                <input type="text" name="product_name" class="form-control <?php echo isset($errors['product_name']) ? 'is-invalid' : ''; ?>" value="<?php echo isset($product_name) ? htmlspecialchars($product_name) : ''; ?>" placeholder="Enter product name">
                <?php if (isset($errors['product_name'])): ?>
                    <div class="field-error"><?php echo $errors['product_name']; ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="brand"><i class="fas fa-tag"></i> Brand</label>
                <input type="text" name="brand" class="form-control" value="<?php echo isset($brand) ? htmlspecialchars($brand) : ''; ?>" placeholder="e.g. Johnnie Walker, Absolut">
            </div>

            <div class="form-group">
                <label for="category_id"><i class="fas fa-folder"></i> Category <span class="required">*</span></label>
                <select name="category_id" class="form-control <?php echo isset($errors['category_id']) ? 'is-invalid' : ''; ?>">
                    <option value="">Select Category</option>
                    <?php foreach ($categories_result as $cat): ?>
                        <option value="<?php echo $cat['category_id']; ?>" <?php echo (isset($category_id) && $category_id == $cat['category_id']) ? 'selected' : ''; ?>><?php echo clean_output($cat['category_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?>
                    <div class="field-error"><?php echo $errors['category_id']; ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="supplier_id"><i class="fas fa-truck"></i> Supplier <span class="required">*</span></label>
                <select name="supplier_id" class="form-control <?php echo isset($errors['supplier_id']) ? 'is-invalid' : ''; ?>">
                    <option value="">Select Supplier</option>
                    <?php foreach ($suppliers_result as $sup): ?>
                        <option value="<?php echo $sup['supplier_id']; ?>" <?php echo (isset($supplier_id) && $supplier_id == $sup['supplier_id']) ? 'selected' : ''; ?>><?php echo clean_output($sup['supplier_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['supplier_id'])): ?>
                    <div class="field-error"><?php echo $errors['supplier_id']; ?></div>
                <?php endif; ?>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="volume"><i class="fas fa-flask"></i> Volume (ml)</label>
                    <input type="text" name="volume" class="form-control" value="<?php echo isset($volume) ? htmlspecialchars($volume) : ''; ?>" placeholder="e.g. 750, 1000">
                </div>
                <div class="form-group">
                    <label for="alcohol_content"><i class="fas fa-percent"></i> Alcohol %</label>
                    <input type="number" name="alcohol_content" class="form-control" step="0.1" min="0" max="100" value="<?php echo isset($alcohol_content) ? $alcohol_content : ''; ?>" placeholder="e.g. 40">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="unit_price">Cost Price <span class="required">*</span></label>
                    <input type="number" name="unit_price" class="form-control <?php echo isset($errors['unit_price']) ? 'is-invalid' : ''; ?>" step="0.01" min="0" value="<?php echo isset($unit_price) ? $unit_price : ''; ?>" placeholder="Enter cost price">
                    <?php if (isset($errors['unit_price'])): ?>
                        <div class="field-error"><?php echo $errors['unit_price']; ?></div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="selling_price">Selling Price <span class="required">*</span></label>
                    <input type="number" name="selling_price" class="form-control <?php echo isset($errors['selling_price']) ? 'is-invalid' : ''; ?>" step="0.01" min="0" value="<?php echo isset($selling_price) ? $selling_price : ''; ?>" placeholder="Enter selling price">
                    <?php if (isset($errors['selling_price'])): ?>
                        <div class="field-error"><?php echo $errors['selling_price']; ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="stock_quantity"><i class="fas fa-boxes"></i> Initial Stock Quantity</label>
                <input type="number" name="stock_quantity" class="form-control" min="0" value="<?php echo isset($stock_quantity) ? $stock_quantity : '0'; ?>" placeholder="Enter initial stock quantity">
            </div>

            <div style="display: flex; gap: var(--spacing-sm);">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Product</button>
                <button type="button" onclick="confirmCancel()" class="btn btn-secondary">Cancel</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>