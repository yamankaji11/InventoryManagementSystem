<?php
// Supplier management page (Admin only)
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();
require_admin();

// Delete supplier
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // Check if supplier has linked products
    $check = $pdo->prepare("SELECT COUNT(*) as count FROM products WHERE supplier_id = ?");
    $check->execute([$id]);
    $count = $check->fetch()['count'];

    if ($count > 0) {
        $_SESSION['error'] = "Cannot delete supplier - $count product(s) are linked to this supplier";
        header("Location: suppliers.php");
        exit();
    }

    // Get logo path before deleting
    $stmt = $pdo->prepare("SELECT logo_url FROM suppliers WHERE supplier_id = ?");
    $stmt->execute([$id]);
    $supplier = $stmt->fetch();

    // Delete supplier
    $stmt = $pdo->prepare("DELETE FROM suppliers WHERE supplier_id = ?");
    if ($stmt->execute([$id])) {
        // Delete logo file if exists
        if ($supplier && $supplier['logo_url'] && file_exists('../' . $supplier['logo_url'])) {
            unlink('../' . $supplier['logo_url']);
        }
        $_SESSION['success'] = "Supplier deleted successfully";
    } else {
        $_SESSION['error'] = "Cannot delete supplier";
    }
    header("Location: suppliers.php");
    exit();
}

// Create or Update supplier
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verify_csrf_token($_POST['_token'] ?? '')) {
        $_SESSION['error'] = "Invalid security token. Please try again.";
        header("Location: suppliers.php");
        exit();
    }

    $supplier_id = isset($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : 0;
    $name = clean_input($_POST['supplier_name'] ?? '');
    $contact = clean_input($_POST['contact_person'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');
    $address = clean_input($_POST['address'] ?? '');
    $city = clean_input($_POST['city'] ?? '');
    $logo_url = null;

    // If updating, get existing logo
    if ($supplier_id > 0) {
        $stmt = $pdo->prepare("SELECT logo_url FROM suppliers WHERE supplier_id = ?");
        $stmt->execute([$supplier_id]);
        $existing = $stmt->fetch();
        $logo_url = $existing['logo_url'] ?? null;
    }

    if (empty($name)) {
        $errors['supplier_name'] = "Supplier name is required";
    }
    if (empty($phone) || $phone === '+977-') {
        $errors['phone'] = "Phone number is required";
    }

    if (empty($errors)) {
        // Handle logo upload
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'];
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
            $max_size = 2 * 1024 * 1024; // 2MB

            $file_type = $_FILES['logo']['type'];
            $file_size = $_FILES['logo']['size'];
            $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed_exts)) {
                $_SESSION['error'] = "Invalid image type. Allowed: JPG, PNG, GIF, WebP, SVG";
            } elseif ($file_size > $max_size) {
                $_SESSION['error'] = "Logo too large. Maximum size: 2MB";
            } else {
                $upload_dir = '../uploads/suppliers/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                // Delete old logo if updating
                if ($supplier_id > 0 && $logo_url && file_exists('../' . $logo_url)) {
                    unlink('../' . $logo_url);
                }

                $filename = 'supplier_' . time() . '_' . uniqid() . '.' . $ext;
                $target_path = $upload_dir . $filename;

                if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_path)) {
                    $logo_url = 'uploads/suppliers/' . $filename;
                } else {
                    $_SESSION['error'] = "Failed to upload logo. Please try again.";
                }
            }
        }

        // Handle logo removal
        if (isset($_POST['remove_logo']) && $_POST['remove_logo'] === '1') {
            if ($logo_url && file_exists('../' . $logo_url)) {
                unlink('../' . $logo_url);
            }
            $logo_url = null;
        }

        if (!isset($_SESSION['error'])) {
            if ($supplier_id > 0) {
                // Update existing supplier
                $stmt = $pdo->prepare("UPDATE suppliers SET supplier_name=?, contact_person=?, email=?, phone=?, logo_url=?, address=?, city=? WHERE supplier_id=?");
                if ($stmt->execute([$name, $contact, $email, $phone, $logo_url, $address, $city, $supplier_id])) {
                    $_SESSION['success'] = "Supplier updated successfully";
                    header("Location: suppliers.php");
                    exit();
                } else {
                    $_SESSION['error'] = "Error updating supplier";
                }
            } else {
                // Insert new supplier
                $stmt = $pdo->prepare("INSERT INTO suppliers (supplier_name, contact_person, email, phone, logo_url, address, city, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
                if ($stmt->execute([$name, $contact, $email, $phone, $logo_url, $address, $city])) {
                    $_SESSION['success'] = "Supplier added successfully";
                    header("Location: suppliers.php");
                    exit();
                } else {
                    $_SESSION['error'] = "Error adding supplier";
                }
            }
        }
    }
}

$page_title = "Suppliers";
require_once '../includes/header.php';

$suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY supplier_name")->fetchAll();
?>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-lg);">
        <div>
            <h1><i class="fas fa-truck" style="color: var(--primary);"></i> Suppliers</h1>
            <p style="color: var(--medium-gray); margin-top: 0.25rem;">Manage your product suppliers and distributors</p>
        </div>
        <button onclick="openModal('addSupplierModal')" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Supplier
        </button>
    </div>

    <?php if (count($suppliers) > 0): ?>
        <div class="suppliers-grid">
            <?php foreach ($suppliers as $supplier): ?>
                <div class="supplier-card">
                    <div class="supplier-header">
                        <?php if (!empty($supplier['logo_url'])): ?>
                            <img src="../<?= htmlspecialchars($supplier['logo_url']) ?>"
                                alt="<?= htmlspecialchars($supplier['supplier_name']) ?>"
                                class="supplier-logo">
                        <?php else: ?>
                            <div class="supplier-logo-placeholder">
                                <i class="fas fa-building"></i>
                            </div>
                        <?php endif; ?>
                        <div class="supplier-info">
                            <h3><?= htmlspecialchars($supplier['supplier_name']) ?></h3>
                            <?php if ($supplier['contact_person']): ?>
                                <span class="contact"><i class="fas fa-user"></i> <?= htmlspecialchars($supplier['contact_person']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="supplier-details">
                        <?php if ($supplier['email']): ?>
                            <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($supplier['email']) ?></p>
                        <?php endif; ?>
                        <?php if ($supplier['phone']): ?>
                            <p><i class="fas fa-phone"></i> <?= htmlspecialchars($supplier['phone']) ?></p>
                        <?php endif; ?>
                        <?php if ($supplier['city']): ?>
                            <p><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($supplier['city']) ?></p>
                        <?php endif; ?>
                        <?php if (!$supplier['email'] && !$supplier['phone'] && !$supplier['city']): ?>
                            <p style="color: var(--medium-gray); font-style: italic;">No contact details</p>
                        <?php endif; ?>
                    </div>

                    <div class="supplier-actions">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="editSupplier(<?= htmlspecialchars(json_encode($supplier)) ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <a href="suppliers.php?delete=<?= $supplier['supplier_id'] ?>"
                            class="btn btn-danger btn-sm"
                            onclick="return confirm('Are you sure you want to delete this supplier?')">
                            <i class="fas fa-trash"></i> Delete
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 3rem;">
            <i class="fas fa-truck" style="font-size: 4rem; color: var(--medium-gray); margin-bottom: 1rem;"></i>
            <h3 style="color: var(--medium-gray);">No Suppliers Yet</h3>
            <p style="color: var(--medium-gray);">Add your first supplier to get started</p>
            <button onclick="openModal('addSupplierModal')" class="btn btn-primary" style="margin-top: 1rem;">
                <i class="fas fa-plus"></i> Add First Supplier
            </button>
        </div>
    <?php endif; ?>
</div>

<!-- Add Supplier Modal -->
<div id="addSupplierModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="fas fa-truck"></i> Add New Supplier</h3>
            <button type="button" class="close-btn" onclick="closeModal('addSupplierModal')">&times;</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <div class="modal-body">
                <!-- Logo Upload -->
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Company Logo</label>
                    <div class="logo-upload-area" onclick="document.getElementById('supplier_logo').click()">
                        <button type="button" class="remove-logo-btn" onclick="removeAddLogo(event)"><i class="fas fa-times"></i></button>
                        <div id="logo-placeholder">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p>Click to upload logo</p>
                            <p style="font-size: 0.75rem; margin-top: 0.25rem;">JPG, PNG, SVG (Max 2MB)</p>
                        </div>
                        <img id="logo-preview" class="logo-preview" style="display: none;">
                        <input type="file" name="logo" id="supplier_logo" accept="image/*">
                    </div>
                </div>

                <div class="form-group">
                    <label for="supplier_name">Supplier Name *</label>
                    <input type="text" name="supplier_name" id="add_supplier_name" class="form-control <?php echo isset($errors['supplier_name']) && $supplier_id == 0 ? 'is-invalid' : ''; ?>" value="<?php echo isset($name) && $supplier_id == 0 ? htmlspecialchars($name) : ''; ?>" required placeholder="e.g. Nepal Distillery">
                    <?php if (isset($errors['supplier_name']) && $supplier_id == 0): ?>
                        <div class="invalid-feedback"><?php echo $errors['supplier_name']; ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="contact_person">Contact Person</label>
                    <input type="text" name="contact_person" class="form-control" placeholder="e.g. John Smith">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="email@company.com">
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone <span class="required">*</span></label>
                        <input type="text" name="phone" id="add_phone" class="form-control <?php echo isset($errors['phone']) && $supplier_id == 0 ? 'is-invalid' : ''; ?>" value="<?php echo isset($phone) && $supplier_id == 0 ? htmlspecialchars($phone) : '+977-'; ?>" placeholder="+977-1-XXXXXXX" required>
                        <?php if (isset($errors['phone']) && $supplier_id == 0): ?>
                            <div class="invalid-feedback"><?php echo $errors['phone']; ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="address">Address</label>
                        <input type="text" name="address" class="form-control" placeholder="Street address">
                    </div>
                    <div class="form-group">
                        <label for="city">City</label>
                        <input type="text" name="city" class="form-control" placeholder="Kathmandu">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addSupplierModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Supplier</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Supplier Modal -->
<div id="editSupplierModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Supplier</h3>
            <button type="button" class="close-btn" onclick="closeModal('editSupplierModal')">&times;</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="supplier_id" id="edit_supplier_id">
            <div class="modal-body">
                <!-- Logo Upload -->
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Company Logo</label>
                    <div class="logo-upload-area" onclick="document.getElementById('edit_supplier_logo').click()">
                        <button type="button" class="remove-logo-btn" onclick="removeEditLogo(event)"><i class="fas fa-times"></i></button>
                        <div id="edit-logo-placeholder">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p>Click to upload logo</p>
                            <p style="font-size: 0.75rem; margin-top: 0.25rem;">JPG, PNG, SVG (Max 2MB)</p>
                        </div>
                        <img id="edit-logo-preview" class="logo-preview" style="display: none;">
                        <input type="file" name="logo" id="edit_supplier_logo" accept="image/*">
                        <input type="hidden" name="remove_logo" id="remove_logo" value="0">
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_supplier_name">Supplier Name *</label>
                    <input type="text" name="supplier_name" id="edit_supplier_name" class="form-control" required>
                    <div class="invalid-feedback" id="edit_supplier_name_error"></div>
                </div>

                <div class="form-group">
                    <label for="edit_contact_person">Contact Person</label>
                    <input type="text" name="contact_person" id="edit_contact_person" class="form-control">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="edit_email">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_phone">Phone *</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control" required>
                        <div class="invalid-feedback" id="edit_phone_error"></div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="edit_address">Address</label>
                        <input type="text" name="address" id="edit_address" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_city">City</label>
                        <input type="text" name="city" id="edit_city" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editSupplierModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Supplier</button>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>