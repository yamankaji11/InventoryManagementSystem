<?php
// View single product details and stock movements
$page_title = "View Product";
require_once '../includes/header.php';
require_login();

// Get product ID
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    $_SESSION['error'] = "Invalid product ID";
    header("Location: products.php");
    exit();
}

// Get product details
$stmt = $pdo->prepare("
    SELECT p.*, c.category_name, s.supplier_name
    FROM products p
    JOIN categories c ON p.category_id = c.category_id
    JOIN suppliers s ON p.supplier_id = s.supplier_id
    WHERE p.product_id = ?
");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['error'] = "Product not found";
    header("Location: products.php");
    exit();
}

// Get recent stock movements for this product
$stmt = $pdo->prepare("
    SELECT sm.*, u.full_name
    FROM stock_movements sm
    JOIN users u ON sm.performed_by = u.user_id
    WHERE sm.product_id = ?
    ORDER BY sm.movement_date DESC
    LIMIT 10
");
$stmt->execute([$product_id]);
$movements = $stmt->fetchAll();
?>

<div class="container" style="max-width: 1200px;">
    <div style="margin-bottom: var(--spacing-lg);">
        <a href="products.php" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i>
            Back to Products
        </a>
    </div>

    <!-- Product Details Card -->
    <div class="card" style="margin-bottom: var(--spacing-lg);">
        <div class="card-header">
            <h2><?php echo clean_output($product['product_name']); ?></h2>
            <div style="display: flex; gap: var(--spacing-sm);">
                <a href="update_stock.php?id=<?php echo $product['product_id']; ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-exchange-alt"></i>
                    Update Stock
                </a>
                <?php if (is_admin()): ?>
                    <a href="edit_product.php?id=<?php echo $product['product_id']; ?>" class="btn btn-secondary btn-sm">
                        <i class="fas fa-edit"></i>
                        Edit Product
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: auto 1fr 1fr; gap: var(--spacing-xl);">
            <!-- Product Image -->
            <div style="width: 200px;">
                <?php if ($product['image_url']): ?>
                    <img src="../<?php echo clean_output($product['image_url']); ?>"
                        alt="<?php echo clean_output($product['product_name']); ?>"
                        style="width: 100%; height: 200px; object-fit: contain; border-radius: var(--radius-md); border: 1px solid var(--glass-border); background: var(--secondary-light);">
                <?php else: ?>
                    <div style="width: 100%; height: 200px; background: var(--secondary-light); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);">
                        <i class="fas fa-wine-bottle" style="font-size: 4rem; color: var(--medium-gray);"></i>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Left Column -->
            <div>
                <div style="display: grid; gap: var(--spacing-md);">
                    <div>
                        <p class="text-muted" style="font-size: 0.875rem; margin-bottom: 0.25rem;">Brand</p>
                        <p style="font-size: 1.125rem; font-weight: 600;"><?php echo clean_output($product['brand']); ?></p>
                    </div>

                    <div>
                        <p class="text-muted" style="font-size: 0.875rem; margin-bottom: 0.25rem;">Category</p>
                        <span class="badge badge-primary"><?php echo clean_output($product['category_name']); ?></span>
                    </div>

                    <div>
                        <p class="text-muted" style="font-size: 0.875rem; margin-bottom: 0.25rem;">Supplier</p>
                        <p style="font-size: 1.125rem; font-weight: 600;"><?php echo clean_output($product['supplier_name']); ?></p>
                    </div>

                    <?php if ($product['volume']): ?>
                        <div>
                            <p class="text-muted" style="font-size: 0.875rem; margin-bottom: 0.25rem;">Volume</p>
                            <p style="font-size: 1.125rem; font-weight: 600;"><?php echo clean_output($product['volume']); ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if ($product['alcohol_content']): ?>
                        <div>
                            <p class="text-muted" style="font-size: 0.875rem; margin-bottom: 0.25rem;">Alcohol Content</p>
                            <p style="font-size: 1.125rem; font-weight: 600;"><?php echo number_format($product['alcohol_content'], 2); ?>%</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Column -->
            <div>
                <div style="display: grid; gap: var(--spacing-md);">
                    <div style="background: rgba(201, 168, 90, 0.1); padding: var(--spacing-lg); border-radius: var(--radius-md); border: 1px solid rgba(201, 168, 90, 0.2);">
                        <p class="text-muted" style="font-size: 0.875rem; margin-bottom: 0.5rem;">Current Stock</p>
                        <p style="font-size: 3rem; font-weight: 700; color: var(--primary); margin: 0;">
                            <?php echo number_format($product['stock_quantity']); ?>
                        </p>
                        <p style="font-size: 0.875rem; color: var(--medium-gray); margin-top: 0.5rem;">
                            Reorder Level: <?php echo number_format($product['reorder_level']); ?>
                        </p>
                        <?php if ($product['stock_quantity'] <= $product['reorder_level']): ?>
                            <span class="badge badge-warning" style="margin-top: var(--spacing-sm);">
                                <i class="fas fa-exclamation-triangle"></i>
                                Low Stock Alert
                            </span>
                        <?php endif; ?>
                    </div>

                    <div>
                        <p class="text-muted" style="font-size: 0.875rem; margin-bottom: 0.25rem;">Unit Price (Cost)</p>
                        <p style="font-size: 1.5rem; font-weight: 700; color: var(--info);">
                            <?php echo format_currency($product['unit_price']); ?>
                        </p>
                    </div>

                    <div>
                        <p class="text-muted" style="font-size: 0.875rem; margin-bottom: 0.25rem;">Selling Price</p>
                        <p style="font-size: 1.5rem; font-weight: 700; color: var(--success);">
                            <?php echo format_currency($product['selling_price']); ?>
                        </p>
                    </div>

                    <div>
                        <p class="text-muted" style="font-size: 0.875rem; margin-bottom: 0.25rem;">Profit per Unit</p>
                        <p style="font-size: 1.25rem; font-weight: 600; color: var(--primary);">
                            <?php echo format_currency($product['selling_price'] - $product['unit_price']); ?>
                        </p>
                    </div>

                    <div>
                        <p class="text-muted" style="font-size: 0.875rem; margin-bottom: 0.25rem;">Total Inventory Value</p>
                        <p style="font-size: 1.25rem; font-weight: 600; color: var(--success);">
                            <?php echo format_currency($product['stock_quantity'] * $product['selling_price']); ?>
                        </p>
                    </div>


                </div>
            </div>
        </div>

        <?php if ($product['description']): ?>
            <div style="margin-top: var(--spacing-lg); padding-top: var(--spacing-lg); border-top: 1px solid rgba(255, 255, 255, 0.1);">
                <p class="text-muted" style="font-size: 0.875rem; margin-bottom: 0.5rem;">Description</p>
                <p style="line-height: 1.8;"><?php echo nl2br(clean_output($product['description'])); ?></p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Stock Movement History -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-history"></i> Stock Movement History
            </h3>
        </div>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Stock Change</th>
                        <th>Reason</th>
                        <th>Performed By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($movements) > 0): ?>
                        <?php foreach ($movements as $mov): ?>
                            <tr>
                                <td><?php echo format_datetime($mov['movement_date']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $mov['movement_type'] === 'in' ? 'success' : ($mov['movement_type'] === 'out' ? 'danger' : 'warning'); ?>">
                                        <i class="fas fa-<?php echo $mov['movement_type'] === 'in' ? 'arrow-down' : ($mov['movement_type'] === 'out' ? 'arrow-up' : 'sync'); ?>"></i>
                                        <?php echo ucfirst($mov['movement_type']); ?>
                                    </span>
                                </td>
                                <td><strong><?php echo number_format($mov['quantity']); ?></strong></td>
                                <td>
                                    <?php echo number_format($mov['previous_stock']); ?> →
                                    <strong><?php echo number_format($mov['new_stock']); ?></strong>
                                </td>
                                <td><?php echo clean_output($mov['reason'] ?: 'N/A'); ?></td>
                                <td><?php echo clean_output($mov['full_name']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center" style="padding: 2rem;">
                                <i class="fas fa-inbox" style="font-size: 2rem; color: var(--medium-gray); display: block; margin-bottom: 0.5rem;"></i>
                                No stock movements recorded yet
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>