<?php
// Edit existing product (Admin only)
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();
require_admin();

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$from = isset($_GET['from']) ? clean_input($_GET['from']) : 'products';

if ($product_id <= 0) {
    $_SESSION['error'] = "Invalid product ID";
    header("Location: products.php");
    exit();
}

// Get product
$stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['error'] = "Product not found";
    header("Location: products.php");
    exit();
}

$errors = [];

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verify_csrf_token($_POST['_token'] ?? '')) {
        $_SESSION['error'] = "Invalid security token. Please try again.";
        header("Location: edit_product.php?id=" . $product_id);
        exit();
    }

    $name = clean_input($_POST['product_name'] ?? '');
    $brand = clean_input($_POST['brand'] ?? '');
    $volume = clean_input($_POST['volume'] ?? '');
    $alcohol_content = !empty($_POST['alcohol_content']) ? (float)$_POST['alcohol_content'] : null;
    $unit_price = (float)($_POST['unit_price'] ?? 0);
    $selling_price = (float)($_POST['selling_price'] ?? 0);
    $stock_quantity = (int)($_POST['stock_quantity'] ?? $product['stock_quantity']);
    $image_url = $product['image_url']; // Keep existing image by default

    if (empty($name)) {
        $errors['product_name'] = "Product name is required";
    }
    if ($unit_price <= 0) {
        $errors['unit_price'] = "Cost price must be greater than 0";
    }
    if ($selling_price <= 0) {
        $errors['selling_price'] = "Selling price must be greater than 0";
    } elseif ($selling_price < $unit_price) {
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
                $_SESSION['error'] = "Invalid image type. Allowed: JPG, PNG, GIF, WebP";
            } elseif ($file_size > $max_size) {
                $_SESSION['error'] = "Image too large. Maximum size: 5MB";
            } else {
                $upload_dir = '../uploads/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                // Delete old image if exists
                if ($product['image_url'] && file_exists('../' . $product['image_url'])) {
                    unlink('../' . $product['image_url']);
                }

                $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
                // Generate filename from product name and volume
                $filename = generate_image_filename($name, $volume, $ext);
                $target_path = $upload_dir . $filename;

                if (move_uploaded_file($_FILES['product_image']['tmp_name'], $target_path)) {
                    $image_url = 'uploads/products/' . $filename;
                }
            }
        }

        // Handle image removal
        if (isset($_POST['remove_image']) && $_POST['remove_image'] === '1') {
            if ($product['image_url'] && file_exists('../' . $product['image_url'])) {
                unlink('../' . $product['image_url']);
            }
            $image_url = null;
        }

        if (empty($errors)) {
            $category_id = (int)($_POST['category_id'] ?? $product['category_id']);
            $supplier_id = (int)($_POST['supplier_id'] ?? $product['supplier_id']);
            $update = $pdo->prepare("UPDATE products SET product_name=?, brand=?, category_id=?, supplier_id=?, volume=?, alcohol_content=?, unit_price=?, selling_price=?, stock_quantity=?, image_url=? WHERE product_id=?");
            if ($update->execute([$name, $brand, $category_id, $supplier_id, $volume, $alcohol_content, $unit_price, $selling_price, $stock_quantity, $image_url, $product_id])) {
                $_SESSION['success'] = "Product updated!";
                $redirect = ($from === 'low_stock') ? 'low_stock.php' : 'products.php';
                header("Location: " . $redirect);
                exit();
            }
        }
    }
}

$page_title = "Edit Product";
require_once '../includes/header.php';

$categories_result = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();
$suppliers_result = $pdo->query("SELECT * FROM suppliers WHERE status = 'active' ORDER BY supplier_name")->fetchAll();
?>

<div class="container" style="max-width: 700px;">
    <a href="products.php" class="btn btn-secondary btn-sm" style="margin-bottom: var(--spacing-lg);">← Back</a>

    <div class="card">
        <div class="card-header">
            <h2>Edit Product</h2>
        </div>

        <form method="POST" action="" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="remove_image" id="remove_image" value="0">

            <!-- Image Upload -->
            <div class="form-group">
                <label><i class="fas fa-image"></i> Product Image</label>
                <div class="image-upload-area <?php echo $product['image_url'] ? 'has-image' : ''; ?>" onclick="document.getElementById('product_image').click()">
                    <button type="button" class="remove-image-btn" onclick="removeImage(event)" title="Remove image">
                        <i class="fas fa-times"></i>
                    </button>
                    <div id="image-placeholder" style="<?php echo $product['image_url'] ? 'display:none' : ''; ?>">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to upload image</p>
                        <p style="font-size: 0.75rem; margin-top: 0.5rem;">JPG, PNG, GIF, WebP (Max 5MB)</p>
                    </div>
                    <img id="image-preview" class="image-preview"
                        src="<?php echo $product['image_url'] ? '../' . $product['image_url'] : ''; ?>"
                        style="<?php echo $product['image_url'] ? '' : 'display:none'; ?>">
                    <input type="file" name="product_image" id="product_image" accept="image/*">
                </div>
            </div>

            <div class="form-group">
                <label for="product_name">Product Name *</label>
                <input type="text" name="product_name" class="form-control <?php echo isset($errors['product_name']) ? 'is-invalid' : ''; ?>" value="<?php echo isset($name) ? clean_output($name) : clean_output($product['product_name']); ?>" required>
                <?php if (isset($errors['product_name'])): ?>
                    <div class="invalid-feedback"><?php echo $errors['product_name']; ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="brand"><i class="fas fa-tag"></i> Brand</label>
                <input type="text" name="brand" class="form-control" value="<?php echo clean_output($product['brand']); ?>" placeholder="e.g. Johnnie Walker, Absolut">
            </div>

            <div class="form-group">
                <label for="category_id"><i class="fas fa-folder"></i> Category *</label>
                <select name="category_id" class="form-control" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories_result as $cat): ?>
                        <option value="<?php echo $cat['category_id']; ?>" <?php echo $cat['category_id'] == $product['category_id'] ? 'selected' : ''; ?>><?php echo clean_output($cat['category_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="supplier_id"><i class="fas fa-truck"></i> Supplier *</label>
                <select name="supplier_id" class="form-control" required>
                    <option value="">Select Supplier</option>
                    <?php foreach ($suppliers_result as $sup): ?>
                        <option value="<?php echo $sup['supplier_id']; ?>" <?php echo $sup['supplier_id'] == $product['supplier_id'] ? 'selected' : ''; ?>><?php echo clean_output($sup['supplier_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="volume"><i class="fas fa-flask"></i> Volume (ml)</label>
                    <input type="text" name="volume" class="form-control" value="<?php echo clean_output($product['volume']); ?>" placeholder="e.g. 750, 1000">
                </div>
                <div class="form-group">
                    <label for="alcohol_content"><i class="fas fa-percent"></i> Alcohol %</label>
                    <input type="number" name="alcohol_content" class="form-control" step="0.1" min="0" max="100" value="<?php echo $product['alcohol_content']; ?>" placeholder="e.g. 40">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="unit_price">Cost Price *</label>
                    <input type="number" name="unit_price" id="unit_price" class="form-control <?php echo isset($errors['unit_price']) ? 'is-invalid' : ''; ?>" step="0.01" value="<?php echo isset($unit_price) ? $unit_price : $product['unit_price']; ?>" required>
                    <?php if (isset($errors['unit_price'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['unit_price']; ?></div>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="selling_price">Selling Price *</label>
                    <input type="number" name="selling_price" id="selling_price" class="form-control <?php echo isset($errors['selling_price']) ? 'is-invalid' : ''; ?>" step="0.01" value="<?php echo isset($selling_price) ? $selling_price : $product['selling_price']; ?>" required>
                    <?php if (isset($errors['selling_price'])): ?>
                        <div class="invalid-feedback"><?php echo $errors['selling_price']; ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="stock_quantity"><i class="fas fa-boxes"></i> Stock Quantity</label>
                <input type="number" name="stock_quantity" class="form-control" min="0" value="<?php echo $product['stock_quantity']; ?>">
            </div>

            <div style="display: flex; gap: var(--spacing-sm);">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="products.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>