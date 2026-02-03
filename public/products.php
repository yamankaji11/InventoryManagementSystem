<?php
// Product listing page with search and filters
$page_title = "Products";
require_once '../includes/header.php';
require_login();

// Get categories and suppliers for filters
$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();
$suppliers = $pdo->query("SELECT * FROM suppliers WHERE status = 'active' ORDER BY supplier_name")->fetchAll();

// Get all products initially - sorted by recently added (newest first)
$products = $pdo->query("
    SELECT p.*, c.category_name, s.supplier_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.category_id 
    JOIN suppliers s ON p.supplier_id = s.supplier_id 
    ORDER BY p.product_id DESC 
    LIMIT 50
")->fetchAll();
?>

<div class="container">
    <div class="products-header">
        <h1><i class="fas fa-box" style="color: var(--primary);"></i> Products</h1>
        <?php if (is_admin()): ?>
            <a href="add_product.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add Product
            </a>
        <?php endif; ?>
    </div>

    <!-- Live Search Section -->
    <div class="card search-section" style="margin-bottom: var(--spacing-lg);">
        <div class="live-search-wrapper">
            <i class="fas fa-search search-icon"></i>
            <input type="text"
                id="productSearchInput"
                class="live-search-input"
                placeholder="Search products by name or brand..."
                autocomplete="off">
        </div>

        <!-- Advanced Filters -->
        <div style="margin-top: var(--spacing-md);">
            <button type="button" class="btn btn-secondary btn-sm" onclick="toggleAdvancedFilters()">
                <i class="fas fa-filter"></i> Advanced Filters
            </button>
            <a href="export_products.php" class="btn btn-secondary btn-sm">
                <i class="fas fa-download"></i> Export CSV
            </a>
            <?php if (is_admin()): ?>
                <button type="button" class="btn btn-secondary btn-sm" onclick="openModal('importModal')">
                    <i class="fas fa-upload"></i> Import CSV
                </button>
            <?php endif; ?>
        </div>

        <div id="advancedFilters" style="display: none; margin-top: var(--spacing-md); padding: var(--spacing-md); background: var(--secondary-light); border-radius: var(--radius-md);">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: var(--spacing-md);">
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="font-size: 0.85rem;">Category</label>
                    <select id="filterCategory" class="form-control" style="padding: 0.5rem;">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>"><?php echo clean_output($cat['category_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="font-size: 0.85rem;">Supplier</label>
                    <select id="filterSupplier" class="form-control" style="padding: 0.5rem;">
                        <option value="">All Suppliers</option>
                        <?php foreach ($suppliers as $sup): ?>
                            <option value="<?php echo $sup['supplier_id']; ?>"><?php echo clean_output($sup['supplier_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="font-size: 0.85rem;">Stock Status</label>
                    <select id="filterStock" class="form-control" style="padding: 0.5rem;">
                        <option value="">All</option>
                        <option value="normal">In Stock</option>
                        <option value="low">Low Stock</option>
                        <option value="out">Out of Stock</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label style="font-size: 0.85rem;">Sort By</label>
                    <select id="filterSort" class="form-control" style="padding: 0.5rem;">
                        <option value="recent">Recently Added</option>
                        <option value="name_asc">Name (A-Z)</option>
                        <option value="name_desc">Name (Z-A)</option>
                        <option value="price_asc">Price (Low to High)</option>
                        <option value="price_desc">Price (High to Low)</option>
                        <option value="stock_asc">Stock (Low to High)</option>
                        <option value="stock_desc">Stock (High to Low)</option>
                    </select>
                </div>
            </div>
            <div style="margin-top: var(--spacing-md);">
                <button type="button" class="btn btn-primary btn-sm" onclick="applyFilters()">
                    <i class="fas fa-check"></i> Apply Filters
                </button>
                <button type="button" class="btn btn-secondary btn-sm" onclick="resetFilters()">
                    <i class="fas fa-times"></i> Reset
                </button>
            </div>
        </div>
    </div>

    <!-- Products Table -->
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h3><i class="fas fa-list"></i> Product List</h3>
            <span id="productsCount" class="products-count">
                <strong><?= count($products) ?></strong> products
            </span>
        </div>
        <div class="table-container">
            <table class="data-table" id="productsTable">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Supplier</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th style="width: 40px;"></th>
                    </tr>
                </thead>
                <tbody id="productsTableBody">
                    <?php if (count($products) > 0): ?>
                        <?php foreach ($products as $product): ?>
                            <?php
                            $stockClass = 'success';
                            $stockText = $product['stock_quantity'];
                            if ($product['stock_quantity'] <= 0) {
                                $stockClass = 'danger';
                                $stockText = 'Out';
                            } elseif ($product['stock_quantity'] <= $product['reorder_level']) {
                                $stockClass = 'warning';
                            }
                            ?>
                            <tr class="product-row" onclick="toggleProductActions(this)" data-product-id="<?= $product['product_id'] ?>">
                                <td>
                                    <div class="product-cell">
                                        <?php if ($product['image_url']): ?>
                                            <img src="../<?= htmlspecialchars($product['image_url']) ?>"
                                                alt="<?= htmlspecialchars($product['product_name']) ?>"
                                                class="product-thumbnail">
                                        <?php else: ?>
                                            <div class="product-no-image">
                                                <i class="fas fa-wine-bottle"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="product-info">
                                            <strong><?= htmlspecialchars($product['product_name']) ?></strong>
                                            <small>
                                                <?= htmlspecialchars($product['brand'] ?? '') ?>
                                                <?php if ($product['volume']): ?>| <?= htmlspecialchars($product['volume']) ?><?php endif; ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge-primary"><?= htmlspecialchars($product['category_name']) ?></span></td>
                                <td><?= htmlspecialchars($product['supplier_name']) ?></td>
                                <td style="color: var(--primary); font-weight: 600;">Rs <?= number_format($product['selling_price'], 0) ?></td>
                                <td><span class="badge badge-<?= $stockClass ?>"><?= $stockText ?></span></td>
                                <td class="expand-cell"><i class="fas fa-chevron-down expand-icon"></i></td>
                            </tr>
                            <tr class="actions-row" id="actions-<?= $product['product_id'] ?>">
                                <td colspan="6">
                                    <div class="actions-panel">
                                        <div class="actions-panel-header">
                                            <a href="view_product.php?id=<?= $product['product_id'] ?>" class="view-details-link">
                                                <i class="fas fa-external-link-alt"></i> View Full Details
                                            </a>
                                        </div>
                                        <div class="actions-panel-buttons">
                                            <a href="update_stock.php?id=<?= $product['product_id'] ?>" class="action-btn action-update">
                                                <i class="fas fa-boxes"></i> Update Stock
                                            </a>
                                            <?php if (is_admin()): ?>
                                                <a href="edit_product.php?id=<?= $product['product_id'] ?>" class="action-btn action-edit">
                                                    <i class="fas fa-edit"></i> Edit Product
                                                </a>
                                                <a href="delete_product.php?id=<?= $product['product_id'] ?>" class="action-btn action-delete">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 3rem;">
                                <i class="fas fa-box-open" style="font-size: 3rem; color: var(--medium-gray); display: block; margin-bottom: 1rem;"></i>
                                <p style="color: var(--medium-gray);">No products found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('productSearchInput');
        const tableBody = document.getElementById('productsTableBody');
        const productsCount = document.getElementById('productsCount');
        const isAdmin = <?= is_admin() ? 'true' : 'false' ?>;

        let searchTimeout = null;
        const DEBOUNCE = 300;

        // Live search input - updates main table directly
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value.trim();

            searchTimeout = setTimeout(() => {
                performSearch(query);
            }, DEBOUNCE);
        });

        // Search on Enter key
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(searchTimeout);
                performSearch(this.value.trim());
            }
        });

        function performSearch(query) {
            const category = document.getElementById('filterCategory')?.value || '';
            const supplier = document.getElementById('filterSupplier')?.value || '';
            const stock = document.getElementById('filterStock')?.value || '';
            const sort = document.getElementById('filterSort')?.value || 'recent';

            const params = new URLSearchParams({
                q: query,
                category: category,
                supplier: supplier,
                stock: stock,
                sort: sort
            });

            fetch(`../ajax/ajax_search.php?${params.toString()}`)
                .then(response => response.json())
                .then(data => {
                    renderTable(data);
                })
                .catch(error => {
                    console.error('Search error:', error);
                });
        }

        function renderTable(results) {
            productsCount.innerHTML = `<strong>${results.length}</strong> product${results.length !== 1 ? 's' : ''}`;

            if (results.length === 0) {
                tableBody.innerHTML = `
                <tr>
                    <td colspan="6" style="text-align: center; padding: 3rem;">
                        <i class="fas fa-box-open" style="font-size: 3rem; color: var(--medium-gray); display: block; margin-bottom: 1rem;"></i>
                        <p style="color: var(--medium-gray);">No products match your search</p>
                    </td>
                </tr>
            `;
                return;
            }

            let html = '';
            results.forEach(item => {
                const stockClass = item.stock <= 0 ? 'danger' : (item.stock <= item.reorder ? 'warning' : 'success');
                const stockText = item.stock <= 0 ? 'Out' : item.stock;

                const imageHtml = item.image_url ?
                    `<img src="../${escapeHtml(item.image_url)}" alt="${escapeHtml(item.name)}" class="product-thumbnail">` :
                    `<div class="product-no-image"><i class="fas fa-wine-bottle"></i></div>`;

                html += `
                <tr class="product-row" onclick="toggleProductActions(this)" data-product-id="${item.id}">
                    <td>
                        <div class="product-cell">
                            ${imageHtml}
                            <div class="product-info">
                                <strong>${escapeHtml(item.name)}</strong>
                                <small>${escapeHtml(item.brand || '')} ${item.volume ? '| ' + escapeHtml(item.volume) : ''}</small>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge badge-primary">${escapeHtml(item.category)}</span></td>
                    <td>${escapeHtml(item.supplier)}</td>
                    <td style="color: var(--primary); font-weight: 600;">Rs ${parseFloat(item.price).toLocaleString()}</td>
                    <td><span class="badge badge-${stockClass}">${stockText}</span></td>
                    <td class="expand-cell"><i class="fas fa-chevron-down expand-icon"></i></td>
                </tr>
                <tr class="actions-row" id="actions-${item.id}">
                    <td colspan="6">
                        <div class="actions-panel">
                            <div class="actions-panel-header">
                                <a href="view_product.php?id=${item.id}" class="view-details-link">
                                    <i class="fas fa-external-link-alt"></i> View Full Details
                                </a>
                            </div>
                            <div class="actions-panel-buttons">
                                <a href="update_stock.php?id=${item.id}" class="action-btn action-update">
                                    <i class="fas fa-boxes"></i> Update Stock
                                </a>
                                ${isAdmin ? `
                                <a href="edit_product.php?id=${item.id}" class="action-btn action-edit">
                                    <i class="fas fa-edit"></i> Edit Product
                                </a>
                                <a href="delete_product.php?id=${item.id}" class="action-btn action-delete">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                                ` : ''}
                            </div>
                        </div>
                    </td>
                </tr>
            `;
            });

            tableBody.innerHTML = html;
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Make performSearch accessible globally
        window.performProductSearch = performSearch;
    });
</script>

<!-- Import CSV Modal -->
<div id="importModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-upload"></i> Import Products from CSV</h3>
            <button onclick="closeModal('importModal')" class="btn btn-secondary btn-icon">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" action="import_products.php" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <div class="modal-body">
                <div class="form-group">
                    <label>CSV File <span class="required">*</span></label>
                    <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                    <small class="text-muted">Expected columns: product_name, brand, category, supplier, volume, alcohol_content, unit_price, selling_price, stock_quantity</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="closeModal('importModal')" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-upload"></i> Import
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>