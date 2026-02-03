<?php
// Update product stock (stock in/out/adjustment)
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$from = isset($_GET['from']) ? clean_input($_GET['from']) : 'products';

if ($product_id <= 0) {
    $_SESSION['error'] = "Invalid product ID";
    header("Location: products.php");
    exit();
}

// Get product
$stmt = $pdo->prepare("SELECT p.*, c.category_name FROM products p 
                       JOIN categories c ON p.category_id = c.category_id WHERE p.product_id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['error'] = "Product not found";
    header("Location: products.php");
    exit();
}

// Handle stock update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verify_csrf_token($_POST['_token'] ?? '')) {
        $_SESSION['error'] = "Invalid security token. Please try again.";
        header("Location: update_stock.php?id=" . $product_id);
        exit();
    }

    $quantity = (int)($_POST['quantity'] ?? 0);
    $type = clean_input($_POST['type'] ?? 'in');
    $reason = clean_input($_POST['reason'] ?? '');
    $redirect_to = $_POST['from'] ?? 'products';

    if ($quantity <= 0) {
        $_SESSION['error'] = "Quantity must be greater than 0";
    } else {
        $current = $product['stock_quantity'];

        if ($type === 'in' || $type === 'returned') {
            $new_stock = $current + $quantity;
        } else {
            // out, damaged
            $new_stock = $current - $quantity;
        }

        if ($new_stock < 0) {
            $_SESSION['error'] = "Not enough stock";
        } else {
            $update = $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE product_id = ?");
            $update->execute([$new_stock, $product_id]);

            $user_id = $_SESSION['user_id'];
            $performer_name = $_SESSION['full_name'] ?? 'Unknown User';
            $insert = $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_stock, new_stock, reason, performed_by, performer_name) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $insert->execute([$product_id, $type, $quantity, $current, $new_stock, $reason, $user_id, $performer_name]);

            $_SESSION['success'] = "Stock updated! New: $new_stock";
            $redirect = ($redirect_to === 'low_stock') ? 'low_stock.php' : 'products.php';
            header("Location: " . $redirect);
            exit();
        }
    }
}

$page_title = "Update Stock";
require_once '../includes/header.php';

$back_link = ($from === 'low_stock') ? 'low_stock.php' : 'products.php';
?>

<div class="container">
    <div style="max-width: 600px; margin: 0 auto;">
        <a href="<?php echo $back_link; ?>" class="btn btn-secondary btn-sm" style="margin-bottom: var(--spacing-lg);">← Back</a>

        <div class="card">
            <div class="card-header">
                <h2>Update Stock: <?php echo clean_output($product['product_name']); ?></h2>
            </div>

            <div style="background: rgba(201, 168, 90, 0.1); padding: var(--spacing-lg); margin-bottom: var(--spacing-lg); border-radius: var(--radius-md);">
                <p style="color: var(--medium-gray);">Current Stock: <strong style="color: var(--primary); font-size: 1.5rem;"><?php echo $product['stock_quantity']; ?></strong></p>
            </div>

            <form method="POST" action="">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="from" value="<?php echo htmlspecialchars($from); ?>">
                <div class="form-group">
                    <label for="type">Movement Type</label>
                    <select name="type" class="form-control" required>
                        <option value="in">Stock In (Add)</option>
                        <option value="out">Stock Out (Remove)</option>
                        <option value="returned">Returned (Add Back)</option>
                        <option value="damaged">Damaged (Remove)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="quantity">Quantity</label>
                    <input type="number" name="quantity" class="form-control" min="1" required>
                </div>

                <div class="form-group">
                    <label for="reason">Reason</label>
                    <textarea name="reason" class="form-control" placeholder="Why are you updating this stock?" rows="3"></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Update Stock</button>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>