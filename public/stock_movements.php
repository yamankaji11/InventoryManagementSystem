<?php
// Stock movements history and quick stock update
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();

// Handle stock update - must be before header.php to allow redirects
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verify_csrf_token($_POST['_token'] ?? '')) {
        $_SESSION['error'] = "Invalid security token. Please try again.";
        header("Location: stock_movements.php");
        exit();
    }

    $product_id = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $type = clean_input($_POST['movement_type'] ?? '');
    $reason = clean_input($_POST['reason'] ?? '');

    $valid_types = ['in', 'out', 'returned', 'damaged'];

    if ($product_id <= 0) {
        $_SESSION['error'] = "Please select a product";
    } elseif ($quantity <= 0) {
        $_SESSION['error'] = "Quantity must be greater than 0";
    } elseif (!in_array($type, $valid_types)) {
        $_SESSION['error'] = "Invalid movement type";
    } else {
        // Get current stock
        $stmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE product_id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();

        if (!$product) {
            $_SESSION['error'] = "Product not found";
        } else {
            $current = $product['stock_quantity'];

            // Calculate new stock based on movement type
            if ($type === 'in' || $type === 'returned') {
                $new_stock = $current + $quantity;
            } else {
                $new_stock = $current - $quantity;
            }

            if ($new_stock < 0) {
                $_SESSION['error'] = "Cannot reduce stock below 0. Current stock is $current";
            } else {
                // Update product stock
                $update = $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE product_id = ?");
                $update->execute([$new_stock, $product_id]);

                // Record movement
                $user_id = $_SESSION['user_id'];
                $performer_name = $_SESSION['full_name'] ?? 'Unknown User';
                $insert = $pdo->prepare("INSERT INTO stock_movements (product_id, movement_type, quantity, previous_stock, new_stock, reason, performed_by, performer_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $insert->execute([$product_id, $type, $quantity, $current, $new_stock, $reason, $user_id, $performer_name]);

                $_SESSION['success'] = "Stock updated successfully! New stock: $new_stock";
                header("Location: stock_movements.php");
                exit();
            }
        }
    }
}

$page_title = "Manage Stock";
require_once '../includes/header.php';

// Get products for dropdown
$products = $pdo->query("
    SELECT p.product_id, p.product_name, p.brand, p.stock_quantity, p.reorder_level, c.category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.category_id 
    ORDER BY p.product_name
")->fetchAll();

// Get recent movements (admins see all, users see only their own)
if (is_admin()) {
    $movements = $pdo->query("
        SELECT sm.*, p.product_name, p.brand, u.full_name 
        FROM stock_movements sm
        JOIN products p ON sm.product_id = p.product_id
        JOIN users u ON sm.performed_by = u.user_id
        ORDER BY sm.movement_date DESC
        LIMIT 50
    ")->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT sm.*, p.product_name, p.brand, u.full_name 
        FROM stock_movements sm
        JOIN products p ON sm.product_id = p.product_id
        JOIN users u ON sm.performed_by = u.user_id
        WHERE sm.performed_by = ?
        ORDER BY sm.movement_date DESC
        LIMIT 50
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $movements = $stmt->fetchAll();
}
?>

<div class="container">
    <div class="page-header">
        <i class="fas fa-boxes" style="font-size: 1.75rem; color: var(--primary);"></i>
        <h1>Manage Stock</h1>
    </div>

    <div class="manage-stock-grid">
        <!-- Stock Update Form -->
        <div class="stock-form-card">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-edit"></i> Update Stock</h3>
                </div>

                <div class="form-body">
                    <form method="POST" action="" id="stockForm">
                        <?php echo csrf_field(); ?>
                        <!-- Product Selection with Search -->
                        <div class="form-group">
                            <label><i class="fas fa-wine-bottle"></i> Select Product</label>
                            <div class="product-search-wrapper">
                                <input type="text" id="productSearchInput" class="form-control" placeholder="Search products..." autocomplete="off">
                                <div id="productSearchResults" class="product-search-results"></div>
                            </div>
                            <input type="hidden" name="product_id" id="productSelect" required>
                            <div id="selectedProduct" class="selected-product" style="display: none;">
                                <span id="selectedProductName"></span>
                                <button type="button" class="clear-product" onclick="clearSelectedProduct()">&times;</button>
                            </div>
                        </div>

                        <!-- Current Stock Display -->
                        <div id="currentStockDisplay" class="current-stock-badge" style="display: none;">
                            <span class="label">Current Stock</span>
                            <span class="value" id="currentStockValue">0</span>
                        </div>

                        <!-- Movement Type -->
                        <div class="form-group">
                            <label><i class="fas fa-arrows-alt-v"></i> Action</label>
                            <div class="movement-types">
                                <button type="button" class="movement-type-btn stock-in" data-type="in" onclick="selectType('in')">
                                    <i class="fas fa-arrow-down"></i>
                                    Stock In
                                </button>
                                <button type="button" class="movement-type-btn stock-out" data-type="out" onclick="selectType('out')">
                                    <i class="fas fa-arrow-up"></i>
                                    Stock Out
                                </button>
                                <button type="button" class="movement-type-btn returned" data-type="returned" onclick="selectType('returned')">
                                    <i class="fas fa-undo"></i>
                                    Returned
                                </button>
                                <button type="button" class="movement-type-btn damaged" data-type="damaged" onclick="selectType('damaged')">
                                    <i class="fas fa-heart-broken"></i>
                                    Damaged
                                </button>
                            </div>
                            <input type="hidden" name="movement_type" id="movementType" required>
                        </div>

                        <!-- Quantity -->
                        <div class="form-group">
                            <label><i class="fas fa-sort-numeric-up"></i> <span id="quantityLabel">Quantity</span></label>
                            <input type="number" name="quantity" id="quantityInput" class="form-control" min="1" required placeholder="Enter quantity">
                        </div>

                        <!-- Stock Preview -->
                        <div class="stock-preview" id="stockPreview">
                            <div class="change">
                                <span id="previewCurrent">0</span>
                                <i class="fas fa-long-arrow-alt-right arrow"></i>
                                <strong id="previewNew" style="color: var(--primary);">0</strong>
                            </div>
                        </div>

                        <!-- Reason -->
                        <div class="form-group">
                            <label><i class="fas fa-clipboard"></i> Notes (Optional)</label>
                            <textarea name="reason" id="reasonInput" class="form-control" rows="2" placeholder="Add any notes..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            <i class="fas fa-check"></i> Update Stock
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Movement History -->
        <div class="history-card card">
            <div class="card-header">
                <h3><i class="fas fa-history"></i> <?= is_admin() ? 'Stock Movement History' : 'Your Activity' ?></h3>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Product</th>
                            <th>Type</th>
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
                            ?>
                                <tr>
                                    <td style="white-space: nowrap; font-size: 0.85rem;">
                                        <?= date('M d, Y', strtotime($mov['movement_date'])) ?><br>
                                        <small style="color: var(--medium-gray);"><?= date('h:i A', strtotime($mov['movement_date'])) ?></small>
                                    </td>
                                    <td class="product-info">
                                        <strong><?= htmlspecialchars($mov['product_name']) ?></strong><br>
                                        <small><?= htmlspecialchars($mov['brand']) ?></small>
                                    </td>
                                    <td>
                                        <span class="movement-badge <?= $mov['movement_type'] ?>">
                                            <?php
                                            $icons = ['in' => 'arrow-down', 'out' => 'arrow-up', 'returned' => 'undo', 'damaged' => 'heart-broken', 'adjustment' => 'sliders-h'];
                                            $icon = $icons[$mov['movement_type']] ?? 'exchange-alt';
                                            ?>
                                            <i class="fas fa-<?= $icon ?>"></i>
                                            <?= ucfirst($mov['movement_type']) ?>
                                        </span>
                                    </td>
                                    <td class="stock-change">
                                        <?= $mov['previous_stock'] ?> → <?= $mov['new_stock'] ?><br>
                                        <span class="delta <?= $deltaClass ?>"><?= $deltaSign . $delta ?></span>
                                    </td>
                                    <td style="max-width: 150px; font-size: 0.85rem;"><?= htmlspecialchars($mov['reason'] ?: '—') ?></td>
                                    <?php if (is_admin()): ?>
                                        <td style="font-size: 0.85rem;"><?= htmlspecialchars($mov['full_name']) ?></td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?= is_admin() ? 6 : 5 ?>">
                                    <div class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <p>No stock movements recorded yet</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        let currentStock = 0;
        let selectedType = '';
        let selectedProductId = null;

        // Products data from PHP
        const products = [
            <?php
            foreach ($products as $p):
            ?> {
                    id: <?= $p['product_id'] ?>,
                    name: "<?= htmlspecialchars(addslashes($p['product_name']), ENT_QUOTES) ?>",
                    brand: "<?= htmlspecialchars(addslashes($p['brand'] ?? ''), ENT_QUOTES) ?>",
                    category: "<?= htmlspecialchars(addslashes($p['category_name']), ENT_QUOTES) ?>",
                    stock: <?= $p['stock_quantity'] ?>,
                    reorder: <?= $p['reorder_level'] ?>
                },
            <?php endforeach; ?>
        ];

        // Product search functionality
        const searchInput = document.getElementById('productSearchInput');
        const searchResults = document.getElementById('productSearchResults');
        const productSelect = document.getElementById('productSelect');
        const selectedProductDiv = document.getElementById('selectedProduct');
        const selectedProductName = document.getElementById('selectedProductName');

        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();

            if (query.length < 1) {
                searchResults.classList.remove('show');
                searchResults.innerHTML = '';
                return;
            }

            const filtered = products.filter(p =>
                p.name.toLowerCase().includes(query) ||
                p.brand.toLowerCase().includes(query) ||
                p.category.toLowerCase().includes(query)
            );

            if (filtered.length === 0) {
                searchResults.innerHTML = '<div class="product-search-empty">No products found</div>';
            } else {
                searchResults.innerHTML = filtered.map(p => `
                    <div class="product-search-item" onclick="selectProduct(${p.id}, '${p.name.replace(/'/g, "\\'")}', '${p.brand.replace(/'/g, "\\'")}', ${p.stock})">
                        <div class="name">${p.name}</div>
                        <div class="meta">${p.brand ? p.brand + ' • ' : ''}${p.category} • Stock: ${p.stock}</div>
                    </div>
                `).join('');
            }

            searchResults.classList.add('show');
        });

        // Close search results when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.product-search-wrapper')) {
                searchResults.classList.remove('show');
            }
        });

        function selectProduct(id, name, brand, stock) {
            selectedProductId = id;
            currentStock = stock;

            productSelect.value = id;
            selectedProductName.textContent = brand ? `${name} (${brand})` : name;
            selectedProductDiv.style.display = 'flex';
            searchInput.style.display = 'none';
            searchResults.classList.remove('show');

            document.getElementById('currentStockValue').textContent = stock;
            document.getElementById('currentStockDisplay').style.display = 'flex';

            updatePreview();
        }

        function clearSelectedProduct() {
            selectedProductId = null;
            currentStock = 0;
            productSelect.value = '';
            selectedProductDiv.style.display = 'none';
            searchInput.style.display = 'block';
            searchInput.value = '';
            document.getElementById('currentStockDisplay').style.display = 'none';
            updatePreview();
        }

        function selectType(type) {
            selectedType = type;
            document.getElementById('movementType').value = type;

            // Update button states
            document.querySelectorAll('.movement-type-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            document.querySelector(`[data-type="${type}"]`).classList.add('active');

            // Update label based on type
            const label = document.getElementById('quantityLabel');
            label.textContent = 'Quantity';

            updatePreview();
        }

        document.getElementById('quantityInput').addEventListener('input', updatePreview);

        function updatePreview() {
            const quantity = parseInt(document.getElementById('quantityInput').value) || 0;
            const preview = document.getElementById('stockPreview');
            const previewCurrent = document.getElementById('previewCurrent');
            const previewNew = document.getElementById('previewNew');

            if (quantity > 0 && selectedType && currentStock >= 0) {
                let newStock;

                if (selectedType === 'in' || selectedType === 'returned') {
                    newStock = currentStock + quantity;
                } else {
                    newStock = currentStock - quantity;
                }

                previewCurrent.textContent = currentStock;
                previewNew.textContent = newStock;

                if (newStock < 0) {
                    previewNew.style.color = '#f44336';
                } else if (newStock > currentStock) {
                    previewNew.style.color = '#4caf50';
                } else {
                    previewNew.style.color = 'var(--primary)';
                }

                preview.classList.add('show');
            } else {
                preview.classList.remove('show');
            }
        }

        // Form validation
        document.getElementById('stockForm').addEventListener('submit', function(e) {
            if (!selectedProductId) {
                e.preventDefault();
                alert('Please select a product');
                return false;
            }

            if (!selectedType) {
                e.preventDefault();
                alert('Please select an action type');
                return false;
            }

            const quantity = parseInt(document.getElementById('quantityInput').value) || 0;
            let newStock;

            if (selectedType === 'in' || selectedType === 'returned') {
                newStock = currentStock + quantity;
            } else {
                newStock = currentStock - quantity;
            }

            if (newStock < 0) {
                e.preventDefault();
                alert('Cannot reduce stock below 0. Current stock is ' + currentStock);
                return false;
            }
        });
    </script>
    <?php require_once '../includes/footer.php'; ?>