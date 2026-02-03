<?php
// Delete a product (Admin only)
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();
require_admin();

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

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

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verify_csrf_token($_POST['_token'] ?? '')) {
        $_SESSION['error'] = "Invalid security token. Please try again.";
        header("Location: products.php");
        exit();
    }

    $delete = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
    if ($delete->execute([$product_id])) {
        $_SESSION['success'] = "Product deleted!";
        header("Location: products.php");
        exit();
    }
}

$page_title = "Delete Product";
require_once '../includes/header.php';
?>

<div class="container" style="max-width: 600px;">
    <a href="products.php" class="btn btn-secondary btn-sm" style="margin-bottom: var(--spacing-lg);">← Back</a>

    <div class="card">
        <div class="card-header" style="background: rgba(198, 40, 40, 0.1);">
            <h2 style="color: var(--danger);">Delete Product</h2>
        </div>

        <div class="alert alert-warning">
            <strong>Warning!</strong> Delete <strong><?php echo clean_output($product['product_name']); ?></strong>?
        </div>

        <form method="POST" action="">
            <?php echo csrf_field(); ?>
            <div style="display: flex; gap: var(--spacing-sm);">
                <button type="submit" class="btn btn-danger">Yes, Delete it</button>
                <a href="products.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>