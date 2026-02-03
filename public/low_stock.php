<?php
// Shows products that are low on stock
$page_title = "Low Stock Alerts";
require_once '../includes/header.php';
require_login();

$low_stock = $pdo->query("SELECT * FROM low_stock_products ORDER BY shortage DESC")->fetchAll();
?>

<div class="container">
    <h1><i class="fas fa-exclamation-triangle"></i> Low Stock Alerts</h1>
    <div class="card" style="margin-top: 2rem;">
        <div class="table-container">
            <table class="data-table low-stock-table">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Product</th>
                        <th>Brand</th>
                        <th>Current Stock</th>
                        <th>Reorder Level</th>
                        <th>Shortage</th>
                        <th>Supplier</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($low_stock as $item): ?>
                        <tr>
                            <td>
                                <?php if ($item['image_url']): ?>
                                    <img src="../<?php echo clean_output($item['image_url']); ?>" alt="<?php echo clean_output($item['product_name']); ?>" style="width: 50px; height: 50px; object-fit: contain; border-radius: var(--radius-sm); background: var(--secondary-light);">
                                <?php else: ?>
                                    <div style="width: 50px; height: 50px; background: var(--glass-bg); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-wine-bottle" style="color: var(--medium-gray);"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo clean_output($item['product_name']); ?></td>
                            <td><?php echo clean_output($item['brand']); ?></td>
                            <td><strong style="color: var(--danger);"><?php echo $item['stock_quantity']; ?></strong></td>
                            <td><?php echo $item['reorder_level']; ?></td>
                            <td><span class="badge badge-danger"><?php echo $item['shortage']; ?> needed</span></td>
                            <td><?php echo clean_output($item['supplier_name']); ?></td>
                            <td>
                                <a href="update_stock.php?id=<?php echo $item['product_id']; ?>&from=low_stock" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus"></i> Restock
                                </a>
                                <?php if (is_admin()): ?>
                                    <a href="edit_product.php?id=<?php echo $item['product_id']; ?>&from=low_stock" class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>