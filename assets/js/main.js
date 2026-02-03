// Main JavaScript for Inventory System
document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initSidebar();
    initModals();
    initAlerts();
    initLoginPage();
});

// === THEME ===
function initTheme() {
    const savedTheme = localStorage.getItem('theme') || 'dark';
    document.documentElement.setAttribute('data-theme', savedTheme);
    updateThemeUI(savedTheme);
}

function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    updateThemeUI(newTheme);
}

function updateThemeUI(theme) {
    const icon = document.getElementById('themeIcon');
    const text = document.getElementById('themeText');
    if (icon && text) {
        if (theme === 'light') {
            icon.classList.remove('fa-moon');
            icon.classList.add('fa-sun');
            text.textContent = 'Light Mode';
        } else {
            icon.classList.remove('fa-sun');
            icon.classList.add('fa-moon');
            text.textContent = 'Dark Mode';
        }
    }
}

// === SIDEBAR ===
function initSidebar() {
    const burger = document.getElementById('burgerMenu');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (!burger || !sidebar) return;

    const isMobile = () => window.innerWidth <= 968;

    if (!isMobile()) {
        sidebar.classList.add('open');
        burger.classList.add('active');
    }

    burger.addEventListener('click', () => sidebar.classList.contains('open') ? closeSidebar() : openSidebar());
    overlay?.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', e => e.key === 'Escape' && closeSidebar());

    sidebar.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', () => isMobile() && closeSidebar());
    });

    window.addEventListener('resize', () => {
        if (!isMobile()) {
            overlay?.classList.remove('active');
            document.body.style.overflow = '';
            document.body.classList.remove('sidebar-collapsed');
        }
    });
}

function openSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    document.getElementById('burgerMenu')?.classList.add('active');
    sidebar?.classList.add('open');
    sidebar?.classList.remove('collapsed');
    document.body.classList.remove('sidebar-collapsed');
    if (window.innerWidth <= 968) {
        overlay?.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    document.getElementById('burgerMenu')?.classList.remove('active');
    sidebar?.classList.remove('open');
    sidebar?.classList.add('collapsed');
    if (window.innerWidth > 968) document.body.classList.add('sidebar-collapsed');
    overlay?.classList.remove('active');
    document.body.style.overflow = '';
}

// === MODALS ===
function initModals() {
    window.addEventListener('click', e => e.target.classList.contains('modal') && closeModal(e.target.id));
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            const modal = document.querySelector('.modal.show');
            if (modal) closeModal(modal.id);
        }
    });
}

function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) { modal.classList.add('show'); document.body.style.overflow = 'hidden'; }
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) { modal.classList.remove('show'); document.body.style.overflow = ''; }
}

// === ALERTS ===
function initAlerts() {
    setTimeout(() => {
        document.querySelectorAll('.alert-dismissible').forEach(alert => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);

    document.querySelectorAll('.alert-dismissible .close-btn').forEach(btn => {
        btn.addEventListener('click', () => btn.parentElement.remove());
    });
}

function showNotification(type, message, duration = 5000) {
    const icons = { success: 'fa-check-circle', error: 'fa-exclamation-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible`;
    notification.innerHTML = `<i class="fas ${icons[type]}"></i> ${escapeHtml(message)} <button type="button" class="close-btn" onclick="this.parentElement.remove()">×</button>`;
    notification.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;min-width:300px;max-width:500px;animation:slideDown 0.3s ease';
    document.body.appendChild(notification);
    setTimeout(() => notification.remove(), duration);
}

// === UTILITIES ===
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function confirmDelete(name, url) {
    if (confirm(`Are you sure you want to delete "${name}"?\n\nThis action cannot be undone.`)) {
        window.location.href = url;
    }
}

// === LOGIN PAGE ===
function initLoginPage() {
    const loginForm = document.querySelector('.login-form');
    if (!loginForm) return;

    loginForm.querySelectorAll('.form-control').forEach(input => {
        input.addEventListener('focus', () => input.parentElement.classList.add('focused'));
        input.addEventListener('blur', () => input.parentElement.classList.remove('focused'));
    });
}

function toggleLoginPassword() {
    const field = document.getElementById('password');
    const icon = document.getElementById('login-password-toggle');
    if (field && icon) {
        const show = field.type === 'password';
        field.type = show ? 'text' : 'password';
        icon.classList.toggle('fa-eye', !show);
        icon.classList.toggle('fa-eye-slash', show);
    }
}

/* =============================================
   PAGE-SPECIFIC SCRIPTS
   ============================================= */

// === CHANGE PASSWORD PAGE ===
function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// === ADD/EDIT PRODUCT PAGE ===
let formChanged = false;

function initProductFormChangeTracking() {
    const productForm = document.querySelector('form[action*="product"]');
    if (!productForm) return;
    
    productForm.querySelectorAll('input, select, textarea').forEach(el => {
        el.addEventListener('change', () => formChanged = true);
        el.addEventListener('input', () => formChanged = true);
    });
    
    // Reset on submit
    productForm.addEventListener('submit', () => formChanged = false);
}

function initProductImageUpload() {
    const imageInput = document.getElementById('product_image');
    if (!imageInput) return;

    imageInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            formChanged = true;
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById('image-preview');
                const placeholder = document.getElementById('image-placeholder');
                const uploadArea = document.querySelector('.image-upload-area');
                const removeImageInput = document.getElementById('remove_image');

                if (preview) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                if (placeholder) placeholder.style.display = 'none';
                if (uploadArea) uploadArea.classList.add('has-image');
                if (removeImageInput) removeImageInput.value = '0';

                // Reset any inline style on remove button so CSS can control it
                const removeBtn = document.querySelector('.remove-image-btn');
                if (removeBtn) removeBtn.style.display = '';
            };
            reader.readAsDataURL(file);
        }
    });
}

function removeImage(e) {
    e.stopPropagation();
    const preview = document.getElementById('image-preview');
    const placeholder = document.getElementById('image-placeholder');
    const uploadArea = document.querySelector('.image-upload-area');
    const imageInput = document.getElementById('product_image');
    const removeImageInput = document.getElementById('remove_image');

    if (preview) {
        preview.src = '';
        preview.style.display = 'none';
    }
    if (placeholder) placeholder.style.display = 'block';
    if (uploadArea) uploadArea.classList.remove('has-image');
    if (imageInput) imageInput.value = '';
    if (removeImageInput) removeImageInput.value = '1';
}

function initProductFormValidation() {
    const sellingPriceInput = document.querySelector('[name="selling_price"]');
    if (!sellingPriceInput) return;

    sellingPriceInput.addEventListener('blur', function() {
        const costPrice = parseFloat(document.querySelector('[name="unit_price"]').value) || 0;
        const sellingPrice = parseFloat(this.value) || 0;

        if (sellingPrice > 0 && sellingPrice < costPrice) {
            this.classList.add('is-invalid');
            let errorDiv = this.parentElement.querySelector('.field-error');
            if (!errorDiv) {
                errorDiv = document.createElement('div');
                errorDiv.className = 'field-error';
                this.parentElement.appendChild(errorDiv);
            }
            errorDiv.textContent = 'Selling price cannot be lower than cost price';
        }
    });
}

function confirmCancel() {
    if (formChanged) {
        if (confirm('You have unsaved changes. Are you sure you want to cancel?')) {
            window.location.href = 'products.php';
        }
    } else {
        window.location.href = 'products.php';
    }
}

// === PRODUCTS PAGE ===
function toggleProductActions(row) {
    const productId = row.dataset.productId;
    const actionsRow = document.getElementById('actions-' + productId);

    // Close other open rows
    document.querySelectorAll('.product-row.expanded').forEach(r => {
        if (r !== row) {
            r.classList.remove('expanded');
            const otherId = r.dataset.productId;
            const otherActions = document.getElementById('actions-' + otherId);
            if (otherActions) otherActions.classList.remove('show');
        }
    });

    // Toggle current row
    row.classList.toggle('expanded');
    if (actionsRow) actionsRow.classList.toggle('show');
}

function toggleAdvancedFilters() {
    const filters = document.getElementById('advancedFilters');
    if (filters) {
        filters.style.display = filters.style.display === 'none' ? 'block' : 'none';
    }
}

function applyFilters() {
    const query = document.getElementById('productSearchInput')?.value.trim() || '';
    if (typeof window.performProductSearch === 'function') {
        window.performProductSearch(query);
    }
}

function resetFilters() {
    const filterCategory = document.getElementById('filterCategory');
    const filterSupplier = document.getElementById('filterSupplier');
    const filterStock = document.getElementById('filterStock');
    const filterSort = document.getElementById('filterSort');
    const searchInput = document.getElementById('productSearchInput');

    if (filterCategory) filterCategory.value = '';
    if (filterSupplier) filterSupplier.value = '';
    if (filterStock) filterStock.value = '';
    if (filterSort) filterSort.value = 'recent';
    if (searchInput) searchInput.value = '';

    if (typeof window.performProductSearch === 'function') {
        window.performProductSearch('');
    }
}

// === SUPPLIERS PAGE ===
function editSupplier(supplier) {
    document.getElementById('edit_supplier_id').value = supplier.supplier_id;
    document.getElementById('edit_supplier_name').value = supplier.supplier_name || '';
    document.getElementById('edit_contact_person').value = supplier.contact_person || '';
    document.getElementById('edit_email').value = supplier.email || '';
    document.getElementById('edit_phone').value = supplier.phone || '';
    document.getElementById('edit_address').value = supplier.address || '';
    document.getElementById('edit_city').value = supplier.city || '';

    // Handle logo preview
    const editLogoPreview = document.getElementById('edit-logo-preview');
    const editLogoPlaceholder = document.getElementById('edit-logo-placeholder');
    const editUploadArea = document.querySelector('#editSupplierModal .logo-upload-area');

    if (supplier.logo_url) {
        if (editLogoPreview) {
            editLogoPreview.src = '../' + supplier.logo_url;
            editLogoPreview.style.display = 'block';
        }
        if (editLogoPlaceholder) editLogoPlaceholder.style.display = 'none';
        if (editUploadArea) editUploadArea.classList.add('has-image');
    } else {
        if (editLogoPreview) editLogoPreview.style.display = 'none';
        if (editLogoPlaceholder) editLogoPlaceholder.style.display = 'block';
        if (editUploadArea) editUploadArea.classList.remove('has-image');
    }

    openModal('editSupplierModal');
}

function removeAddLogo(e) {
    e.stopPropagation();
    const preview = document.getElementById('logo-preview');
    const placeholder = document.getElementById('logo-placeholder');
    const uploadArea = document.querySelector('#addSupplierModal .logo-upload-area');
    const logoInput = document.getElementById('supplier_logo');

    if (preview) {
        preview.src = '';
        preview.style.display = 'none';
    }
    if (placeholder) placeholder.style.display = 'block';
    if (uploadArea) uploadArea.classList.remove('has-image');
    if (logoInput) logoInput.value = '';
}

function removeEditLogo(e) {
    e.stopPropagation();
    const preview = document.getElementById('edit-logo-preview');
    const placeholder = document.getElementById('edit-logo-placeholder');
    const uploadArea = document.querySelector('#editSupplierModal .logo-upload-area');
    const logoInput = document.getElementById('edit_supplier_logo');
    const removeLogo = document.getElementById('remove_logo');

    if (preview) {
        preview.src = '';
        preview.style.display = 'none';
    }
    if (placeholder) placeholder.style.display = 'block';
    if (uploadArea) uploadArea.classList.remove('has-image');
    if (logoInput) logoInput.value = '';
    if (removeLogo) removeLogo.value = '1';
}

function initSupplierLogoUpload() {
    // Logo preview for add form
    const addLogoInput = document.getElementById('supplier_logo');
    if (addLogoInput) {
        addLogoInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    const preview = document.getElementById('logo-preview');
                    const placeholder = document.getElementById('logo-placeholder');
                    const uploadArea = document.querySelector('#addSupplierModal .logo-upload-area');

                    if (preview) {
                        preview.src = event.target.result;
                        preview.style.display = 'block';
                    }
                    if (placeholder) placeholder.style.display = 'none';
                    if (uploadArea) uploadArea.classList.add('has-image');
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // Logo preview for edit form
    const editLogoInput = document.getElementById('edit_supplier_logo');
    if (editLogoInput) {
        editLogoInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    const preview = document.getElementById('edit-logo-preview');
                    const placeholder = document.getElementById('edit-logo-placeholder');
                    const uploadArea = document.querySelector('#editSupplierModal .logo-upload-area');
                    const removeLogo = document.getElementById('remove_logo');

                    if (preview) {
                        preview.src = event.target.result;
                        preview.style.display = 'block';
                    }
                    if (placeholder) placeholder.style.display = 'none';
                    if (uploadArea) uploadArea.classList.add('has-image');
                    if (removeLogo) removeLogo.value = '0';
                };
                reader.readAsDataURL(file);
            }
        });
    }
}

function initSupplierFormValidation() {
    // Form validation for Add Supplier
    const addForm = document.querySelector('#addSupplierModal form');
    if (addForm) {
        addForm.addEventListener('submit', function(e) {
            let valid = true;
            const name = document.getElementById('add_supplier_name');
            const phone = document.getElementById('add_phone');

            if (name) name.classList.remove('is-invalid');
            if (phone) phone.classList.remove('is-invalid');

            if (name && !name.value.trim()) {
                name.classList.add('is-invalid');
                let feedback = name.parentElement.querySelector('.invalid-feedback');
                if (!feedback) {
                    feedback = document.createElement('div');
                    feedback.className = 'invalid-feedback';
                    name.parentElement.appendChild(feedback);
                }
                feedback.textContent = 'Supplier name is required';
                valid = false;
            }

            if (phone && (!phone.value.trim() || phone.value.trim() === '+977-')) {
                phone.classList.add('is-invalid');
                let feedback = phone.parentElement.querySelector('.invalid-feedback');
                if (!feedback) {
                    feedback = document.createElement('div');
                    feedback.className = 'invalid-feedback';
                    phone.parentElement.appendChild(feedback);
                }
                feedback.textContent = 'Phone number is required';
                valid = false;
            }

            if (!valid) e.preventDefault();
        });
    }

    // Form validation for Edit Supplier
    const editForm = document.querySelector('#editSupplierModal form');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            let valid = true;
            const name = document.getElementById('edit_supplier_name');
            const phone = document.getElementById('edit_phone');

            if (name) name.classList.remove('is-invalid');
            if (phone) phone.classList.remove('is-invalid');

            if (name && !name.value.trim()) {
                name.classList.add('is-invalid');
                const errorDiv = document.getElementById('edit_supplier_name_error');
                if (errorDiv) errorDiv.textContent = 'Supplier name is required';
                valid = false;
            }

            if (phone && (!phone.value.trim() || phone.value.trim() === '+977-')) {
                phone.classList.add('is-invalid');
                const errorDiv = document.getElementById('edit_phone_error');
                if (errorDiv) errorDiv.textContent = 'Phone number is required';
                valid = false;
            }

            if (!valid) e.preventDefault();
        });
    }
}

// Initialize page-specific scripts on DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    initProductFormChangeTracking();
    initProductImageUpload();
    initProductFormValidation();
    initSupplierLogoUpload();
    initSupplierFormValidation();
});
