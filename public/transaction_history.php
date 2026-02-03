<?php
// Transaction History - View all stock movements
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();

$page_title = "Transaction History";

// Pagination settings
$per_page = 20;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Filter parameters
$filter_type = isset($_GET['type']) && in_array($_GET['type'], ['in', 'out', 'returned', 'damaged', 'adjustment']) ? $_GET['type'] : '';
$filter_product = isset($_GET['product']) && is_numeric($_GET['product']) ? (int)$_GET['product'] : 0;
$filter_user = isset($_GET['user']) && is_numeric($_GET['user']) ? (int)$_GET['user'] : 0;
$filter_date_from = isset($_GET['date_from']) && !empty($_GET['date_from']) ? $_GET['date_from'] : '';
$filter_date_to = isset($_GET['date_to']) && !empty($_GET['date_to']) ? $_GET['date_to'] : '';
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';

// Build WHERE clause
$where_conditions = [];
$params = [];

// Non-admin users can only see their own movements
if (!is_admin()) {
    $where_conditions[] = "sm.performed_by = ?";
    $params[] = $_SESSION['user_id'];
}

if ($filter_type) {
    $where_conditions[] = "sm.movement_type = ?";
    $params[] = $filter_type;
}

if ($filter_product > 0) {
    $where_conditions[] = "sm.product_id = ?";
    $params[] = $filter_product;
}

if ($filter_user > 0 && is_admin()) {
    $where_conditions[] = "sm.performed_by = ?";
    $params[] = $filter_user;
}

if ($filter_date_from) {
    $where_conditions[] = "DATE(sm.movement_date) >= ?";
    $params[] = $filter_date_from;
}

if ($filter_date_to) {
    $where_conditions[] = "DATE(sm.movement_date) <= ?";
    $params[] = $filter_date_to;
}

if ($search) {
    $where_conditions[] = "(p.product_name LIKE ? OR p.brand LIKE ? OR sm.reason LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Count total records for pagination
$count_sql = "SELECT COUNT(*) as total 
              FROM stock_movements sm
              JOIN products p ON sm.product_id = p.product_id
              $where_clause";

$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_records = $count_stmt->fetch()['total'];
$total_pages = ceil($total_records / $per_page);

// Get movements with pagination
$sql = "SELECT sm.*, p.product_name, p.brand, p.volume, c.category_name
        FROM stock_movements sm
        JOIN products p ON sm.product_id = p.product_id
        LEFT JOIN categories c ON p.category_id = c.category_id
        $where_clause
        ORDER BY sm.movement_date DESC
        LIMIT ? OFFSET ?";

$params[] = $per_page;
$params[] = $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movements = $stmt->fetchAll();

// Get products for filter dropdown
$products_result = $pdo->query("SELECT product_id, product_name, brand FROM products ORDER BY product_name")->fetchAll();

// Get users for filter dropdown (admin only)
if (is_admin()) {
    $users_result = $pdo->query("SELECT user_id, full_name, username FROM users ORDER BY full_name")->fetchAll();
}

// Calculate summary statistics
$summary_sql = "SELECT 
                    SUM(CASE WHEN movement_type = 'in' THEN quantity ELSE 0 END) as total_in,
                    SUM(CASE WHEN movement_type = 'out' THEN quantity ELSE 0 END) as total_out,
                    SUM(CASE WHEN movement_type = 'returned' THEN quantity ELSE 0 END) as total_returned,
                    SUM(CASE WHEN movement_type = 'damaged' THEN quantity ELSE 0 END) as total_damaged,
                    COUNT(*) as total_transactions
                FROM stock_movements sm
                JOIN products p ON sm.product_id = p.product_id
                $where_clause";

// Remove the LIMIT and OFFSET params for summary
$summary_params = array_slice($params, 0, -2);

$summary_stmt = $pdo->prepare($summary_sql);
$summary_stmt->execute($summary_params);
$summary = $summary_stmt->fetch();

require_once '../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>
            <i class="fas fa-history" style="color: var(--primary);"></i>
            Transaction History
        </h1>
        <div class="header-actions">
            <a href="stock_movements.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> New Transaction
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="summary-grid">
        <div class="summary-card">
            <div class="summary-icon total">
                <i class="fas fa-exchange-alt"></i>
            </div>
            <div class="summary-content">
                <h4>Total Transactions</h4>
                <div class="value"><?= number_format($summary['total_transactions'] ?? 0) ?></div>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon in">
                <i class="fas fa-arrow-down"></i>
            </div>
            <div class="summary-content">
                <h4>Stock In</h4>
                <div class="value"><?= number_format($summary['total_in'] ?? 0) ?></div>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon out">
                <i class="fas fa-arrow-up"></i>
            </div>
            <div class="summary-content">
                <h4>Stock Out</h4>
                <div class="value"><?= number_format($summary['total_out'] ?? 0) ?></div>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon returned">
                <i class="fas fa-undo"></i>
            </div>
            <div class="summary-content">
                <h4>Returned</h4>
                <div class="value"><?= number_format($summary['total_returned'] ?? 0) ?></div>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon damaged">
                <i class="fas fa-heart-broken"></i>
            </div>
            <div class="summary-content">
                <h4>Damaged</h4>
                <div class="value"><?= number_format($summary['total_damaged'] ?? 0) ?></div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters-card">
        <h3><i class="fas fa-filter"></i> Filter Transactions</h3>
        <form method="GET" action="">
            <div class="filters-grid">
                <div class="filter-group">
                    <label>Search</label>
                    <input type="text" name="search" placeholder="Product, brand, or notes..." value="<?= clean_output($search) ?>">
                </div>

                <div class="filter-group">
                    <label>Movement Type</label>
                    <select name="type">
                        <option value="">All Types</option>
                        <option value="in" <?= $filter_type === 'in' ? 'selected' : '' ?>>Stock In</option>
                        <option value="out" <?= $filter_type === 'out' ? 'selected' : '' ?>>Stock Out</option>
                        <option value="returned" <?= $filter_type === 'returned' ? 'selected' : '' ?>>Returned</option>
                        <option value="damaged" <?= $filter_type === 'damaged' ? 'selected' : '' ?>>Damaged</option>
                        <option value="adjustment" <?= $filter_type === 'adjustment' ? 'selected' : '' ?>>Adjustment</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Product</label>
                    <select name="product">
                        <option value="">All Products</option>
                        <?php foreach ($products_result as $prod): ?>
                            <option value="<?= $prod['product_id'] ?>" <?= $filter_product == $prod['product_id'] ? 'selected' : '' ?>>
                                <?= clean_output($prod['product_name']) ?> <?= $prod['brand'] ? '(' . clean_output($prod['brand']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (is_admin()): ?>
                    <div class="filter-group">
                        <label>User</label>
                        <select name="user">
                            <option value="">All Users</option>
                            <?php foreach ($users_result as $user): ?>
                                <option value="<?= $user['user_id'] ?>" <?= $filter_user == $user['user_id'] ? 'selected' : '' ?>>
                                    <?= clean_output($user['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="filter-group">
                    <label>Date From</label>
                    <input type="date" name="date_from" value="<?= clean_output($filter_date_from) ?>">
                </div>

                <div class="filter-group">
                    <label>Date To</label>
                    <input type="date" name="date_to" value="<?= clean_output($filter_date_to) ?>">
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="transaction_history.php" class="btn btn-outline">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Transaction Table -->
    <div class="history-table">
        <div class="table-header">
            <h3><i class="fas fa-list"></i> Transactions</h3>
            <span class="record-count">
                Showing <?= min($offset + 1, $total_records) ?>-<?= min($offset + $per_page, $total_records) ?> of <?= number_format($total_records) ?> records
            </span>
        </div>

        <div class="table-container">
            <table class="data-table" id="transactionTable">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Product</th>
                        <th>Type</th>
                        <th>Qty</th>
                        <th>Stock Change</th>
                        <th>Notes</th>
                        <?php if (is_admin()): ?>
                            <th>User</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($movements) > 0): ?>
                        <?php foreach ($movements as $mov):
                            $delta = $mov['new_stock'] - $mov['previous_stock'];
                            $deltaClass = $delta > 0 ? 'positive' : ($delta < 0 ? 'negative' : 'neutral');
                            $deltaSign = $delta > 0 ? '+' : '';
                            $icons = ['in' => 'arrow-down', 'out' => 'arrow-up', 'returned' => 'undo', 'damaged' => 'heart-broken', 'adjustment' => 'sliders-h'];
                            $icon = $icons[$mov['movement_type']] ?? 'exchange-alt';
                        ?>
                            <tr>
                                <td style="white-space: nowrap; font-size: 0.85rem;">
                                    <?= date('M d, Y', strtotime($mov['movement_date'])) ?><br>
                                    <small style="color: var(--medium-gray);"><?= date('h:i A', strtotime($mov['movement_date'])) ?></small>
                                </td>
                                <td class="product-info">
                                    <strong><?= clean_output($mov['product_name']) ?></strong><br>
                                    <small>
                                        <?= clean_output($mov['brand'] ?? '') ?>
                                        <?= $mov['volume'] ? ' • ' . clean_output($mov['volume']) : '' ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="movement-badge <?= $mov['movement_type'] ?>">
                                        <i class="fas fa-<?= $icon ?>"></i>
                                        <?= ucfirst($mov['movement_type']) ?>
                                    </span>
                                </td>
                                <td style="font-weight: 600; text-align: center;">
                                    <?= number_format($mov['quantity']) ?>
                                </td>
                                <td class="stock-change">
                                    <?= $mov['previous_stock'] ?> → <?= $mov['new_stock'] ?><br>
                                    <span class="delta <?= $deltaClass ?>"><?= $deltaSign . $delta ?></span>
                                </td>
                                <td style="max-width: 200px; font-size: 0.85rem;">
                                    <?= clean_output($mov['reason'] ?: '—') ?>
                                </td>
                                <?php if (is_admin()): ?>
                                    <td style="font-size: 0.85rem;">
                                        <?= clean_output($mov['performer_name']) ?>
                                        <?php if (!$mov['performed_by']): ?>
                                            <br><small style="color: var(--medium-gray); font-style: italic;">(deleted)</small>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= is_admin() ? 7 : 6 ?>">
                                <div class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    <p>No transactions found</p>
                                    <small>Try adjusting your filters or add a new transaction</small>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="pagination-wrapper">
                <div class="page-info">
                    Page <?= $page ?> of <?= $total_pages ?>
                </div>
                <div class="pagination">
                    <?php
                    // Build query string for pagination links
                    $query_params = $_GET;
                    unset($query_params['page']);
                    $query_string = http_build_query($query_params);
                    $query_string = $query_string ? '&' . $query_string : '';
                    ?>

                    <?php if ($page > 1): ?>
                        <a href="?page=1<?= $query_string ?>" title="First"><i class="fas fa-angle-double-left"></i></a>
                        <a href="?page=<?= $page - 1 ?><?= $query_string ?>"><i class="fas fa-angle-left"></i> Prev</a>
                    <?php else: ?>
                        <span class="disabled"><i class="fas fa-angle-double-left"></i></span>
                        <span class="disabled"><i class="fas fa-angle-left"></i> Prev</span>
                    <?php endif; ?>

                    <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);

                    if ($start_page > 1) {
                        echo '<span class="disabled">...</span>';
                    }

                    for ($i = $start_page; $i <= $end_page; $i++):
                    ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?><?= $query_string ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($end_page < $total_pages): ?>
                        <span class="disabled">...</span>
                    <?php endif; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?><?= $query_string ?>">Next <i class="fas fa-angle-right"></i></a>
                        <a href="?page=<?= $total_pages ?><?= $query_string ?>" title="Last"><i class="fas fa-angle-double-right"></i></a>
                    <?php else: ?>
                        <span class="disabled">Next <i class="fas fa-angle-right"></i></span>
                        <span class="disabled"><i class="fas fa-angle-double-right"></i></span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>