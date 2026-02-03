<?php
// Dashboard - shows stats, recent movements, and low stock alerts
$page_title = "Dashboard";
require_once '../includes/header.php';
require_login();

// Get dashboard statistics
$total_products = get_total_products($pdo);
$total_suppliers = get_total_suppliers($pdo);
$low_stock_count = get_low_stock_count($pdo);
$inventory_value = get_inventory_value($pdo);

// Get recent stock movements
$stmt = $pdo->query("
    SELECT sm.*, p.product_name, u.full_name 
    FROM stock_movements sm
    JOIN products p ON sm.product_id = p.product_id
    JOIN users u ON sm.performed_by = u.user_id
    ORDER BY sm.movement_date DESC
    LIMIT 10
");
$recent_movements = $stmt->fetchAll();

// Get low stock products
$low_stock_products = check_low_stock_alerts($pdo);
?>

<div class="container">
    <!-- Page Header -->
    <div style="margin-bottom: var(--spacing-xl);">
        <h1 class="fade-in">Dashboard Overview</h1>
        <p style="color: var(--medium-gray); margin-top: 0.5rem;">
            Welcome back, <?php echo clean_output($_SESSION['full_name']); ?>! Here's your inventory summary.
        </p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid slide-up">
        <!-- Total Products -->
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-boxes"></i>
            </div>
            <div class="stat-value"><?php echo number_format($total_products); ?></div>
            <div class="stat-label">Total Products</div>
        </div>

        <!-- Total Suppliers -->
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #1976D2, #1565C0);">
                <i class="fas fa-truck"></i>
            </div>
            <div class="stat-value" style="color: #1976D2;"><?php echo number_format($total_suppliers); ?></div>
            <div class="stat-label">Active Suppliers</div>
        </div>

        <!-- Low Stock Alerts -->
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #F57C00, #E65100);">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-value" style="color: #F57C00;"><?php echo number_format($low_stock_count); ?></div>
            <div class="stat-label">Low Stock Items</div>
        </div>

        <!-- Inventory Value -->
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #2E7D32, #1B5E20);">
                <i class="fas fa-coins"></i>
            </div>
            <div class="stat-value" style="color: #2E7D32; font-size: 1.75rem;">
                <?php echo format_currency($inventory_value); ?>
            </div>
            <div class="stat-label">Total Inventory Value</div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: var(--spacing-lg); margin-top: var(--spacing-xl);">
        <!-- Recent Stock Movements -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-exchange-alt"></i> Recent Stock Movements
                </h3>
                <a href="stock_movements.php" class="btn btn-secondary btn-sm">View All</a>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>By</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recent_movements) > 0): ?>
                            <?php foreach ($recent_movements as $movement): ?>
                                <tr>
                                    <td><?php echo clean_output($movement['product_name']); ?></td>
                                    <td>
                                        <?php
                                        $badge_class = '';
                                        $icon = '';
                                        switch ($movement['movement_type']) {
                                            case 'in':
                                                $badge_class = 'badge-success';
                                                $icon = 'fa-arrow-down';
                                                break;
                                            case 'out':
                                                $badge_class = 'badge-danger';
                                                $icon = 'fa-arrow-up';
                                                break;
                                            case 'adjustment':
                                                $badge_class = 'badge-warning';
                                                $icon = 'fa-sync';
                                                break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <i class="fas <?php echo $icon; ?>"></i>
                                            <?php echo ucfirst($movement['movement_type']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo number_format($movement['quantity']); ?></strong>
                                        <span class="text-muted" style="font-size: 0.85rem;">
                                            (<?php echo number_format($movement['previous_stock']); ?> →
                                            <?php echo number_format($movement['new_stock']); ?>)
                                        </span>
                                    </td>
                                    <td><?php echo clean_output($movement['full_name']); ?></td>
                                    <td><?php echo format_datetime($movement['movement_date']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center" style="padding: 2rem;">
                                    <i class="fas fa-inbox" style="font-size: 2rem; color: var(--medium-gray); display: block; margin-bottom: 0.5rem;"></i>
                                    No stock movements yet
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Low Stock Alerts -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-bell"></i> Low Stock Alerts
                </h3>
                <a href="low_stock.php" class="btn btn-secondary btn-sm">View All</a>
            </div>

            <?php if (count($low_stock_products) > 0): ?>
                <div style="display: flex; flex-direction: column; gap: var(--spacing-sm);">
                    <?php foreach ($low_stock_products as $product): ?>
                        <div style="
                        padding: var(--spacing-md);
                        background: rgba(245, 124, 0, 0.1);
                        border-left: 4px solid #F57C00;
                        border-radius: var(--radius-md);
                    ">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                <strong style="color: var(--white);"><?php echo clean_output($product['product_name']); ?></strong>
                                <span class="badge badge-warning">Low</span>
                            </div>
                            <div style="font-size: 0.875rem; color: var(--light-gray);">
                                Stock: <strong style="color: #FF9800;"><?php echo $product['stock_quantity']; ?></strong> /
                                Reorder: <?php echo $product['reorder_level']; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 2rem; color: var(--medium-gray);">
                    <i class="fas fa-check-circle" style="font-size: 3rem; color: var(--success); display: block; margin-bottom: 1rem;"></i>
                    <p>All products are well stocked!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>