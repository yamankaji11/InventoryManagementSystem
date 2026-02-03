<?php
// User management page (Admin only)
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();
require_admin();

// Delete user
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];

    // Can't delete yourself
    if ($delete_id == $_SESSION['user_id']) {
        $_SESSION['error'] = "You cannot delete your own account";
    } else {
        try {
            // Get user info before deleting
            $user_stmt = $pdo->prepare("SELECT username, full_name FROM users WHERE user_id = ?");
            $user_stmt->execute([$delete_id]);
            $deleted_user = $user_stmt->fetch();

            $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->execute([$delete_id]);

            try {
                log_activity($pdo, $_SESSION['user_id'], 'Delete User', 'users', $delete_id, "Deleted user: " . ($deleted_user['username'] ?? 'unknown'));
            } catch (PDOException $e) {
                // Activity logging failed, but user was deleted
            }

            $_SESSION['success'] = "User deleted successfully. Transaction history has been preserved.";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error deleting user";
        }
    }
    header("Location: users.php");
    exit();
}

// Toggle user status (active/inactive)
if (isset($_GET['toggle_status']) && is_numeric($_GET['toggle_status'])) {
    $user_id = (int)$_GET['toggle_status'];

    try {
        $stmt = $pdo->prepare("UPDATE users SET status = IF(status = 'active', 'inactive', 'active') WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $_SESSION['success'] = "User status updated";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating status";
    }
    header("Location: users.php");
    exit();
}

// Create new user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    // Verify CSRF token
    if (!verify_csrf_token($_POST['_token'] ?? '')) {
        $_SESSION['error'] = "Invalid security token. Please try again.";
        header("Location: users.php");
        exit();
    }

    $username = clean_input($_POST['username']);
    $email = clean_input($_POST['email']);
    $full_name = clean_input($_POST['full_name']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = clean_input($_POST['role']);

    // Validate
    if (empty($username) || empty($email) || empty($full_name) || empty($password) || empty($role)) {
        $_SESSION['error'] = "All fields are required";
    } elseif ($password !== $confirm_password) {
        $_SESSION['error'] = "Passwords do not match";
    } elseif (strlen($password) < 6) {
        $_SESSION['error'] = "Password must be at least 6 characters";
    } elseif (!validate_email($email)) {
        $_SESSION['error'] = "Invalid email address";
    } else {
        // Check if username exists
        $check_stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ?");
        $check_stmt->execute([$username]);

        if ($check_stmt->fetch()) {
            $_SESSION['error'] = "Username already exists";
            $_SESSION['error_field'] = 'username';
        } else {
            // Check if email exists
            $check_stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $check_stmt->execute([$email]);

            if ($check_stmt->fetch()) {
                $_SESSION['error'] = "Email already exists";
                $_SESSION['error_field'] = 'email';
            } else {
                // Create user
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $created_by = $_SESSION['user_id'];

                try {
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$username, $email, $password_hash, $full_name, $role, $created_by]);
                    $new_user_id = $pdo->lastInsertId();
                    try {
                        log_activity($pdo, $_SESSION['user_id'], 'Create User', 'users', $new_user_id, "Created user: {$username} ({$role})");
                    } catch (PDOException $e) {
                        // Activity logging failed, but user was created
                    }
                    $_SESSION['success'] = "User created successfully";
                    header("Location: users.php");
                    exit();
                } catch (PDOException $e) {
                    $_SESSION['error'] = "Error creating user";
                }
            }
        }
    }
}

$page_title = "User Management";
require_once '../includes/header.php';

$users_result = $pdo->query("SELECT * FROM users ORDER BY user_id DESC")->fetchAll();
?>

<div class="container">
    <div class="d-flex justify-between align-center" style="margin-bottom: var(--spacing-xl);">
        <div>
            <h1 class="fade-in">User Management</h1>
            <p style="color: var(--medium-gray); margin-top: 0.5rem;">
                Manage system users and assign roles
            </p>
        </div>
        <button onclick="openModal('addUserModal')" class="btn btn-primary">
            <i class="fas fa-user-plus"></i>
            Add User
        </button>
    </div>

    <!-- Users Table -->
    <div class="card">
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users_result as $user): ?>
                        <tr>
                            <td><strong><?php echo clean_output($user['username']); ?></strong></td>
                            <td><?php echo clean_output($user['full_name']); ?></td>
                            <td><?php echo clean_output($user['email']); ?></td>
                            <td>
                                <span class="badge <?php echo $user['role'] === 'admin' ? 'badge-primary' : 'badge-success'; ?>">
                                    <i class="fas fa-<?php echo $user['role'] === 'admin' ? 'crown' : 'user'; ?>"></i>
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?php echo $user['status'] === 'active' ? 'badge-success' : 'badge-danger'; ?>">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 0.5rem;">
                                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                        <a href="?toggle_status=<?php echo $user['user_id']; ?>"
                                            class="btn btn-secondary btn-sm btn-icon"
                                            title="Toggle Status">
                                            <i class="fas fa-<?php echo $user['status'] === 'active' ? 'ban' : 'check'; ?>"></i>
                                        </a>

                                        <button
                                            onclick="confirmDelete('<?php echo clean_output($user['username']); ?>', '?delete=<?php echo $user['user_id']; ?>')"
                                            class="btn btn-danger btn-sm btn-icon"
                                            title="Delete User">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size: 0.85rem;">Current User</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div id="addUserModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus"></i> Add New User</h3>
            <button onclick="closeModal('addUserModal')" class="btn btn-secondary btn-icon">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form method="POST" action="" data-validate id="addUserForm">
            <?php echo csrf_field(); ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="username">Username <span class="required">*</span></label>
                    <input type="text" name="username" id="username" class="form-control <?php echo (isset($_SESSION['error_field']) && $_SESSION['error_field'] === 'username') ? 'is-invalid' : ''; ?>" placeholder="Enter username (min 3 characters)" required>
                    <div id="usernameAvailability"></div>
                </div>

                <div class="form-group">
                    <label for="email">Email <span class="required">*</span></label>
                    <input type="email" name="email" id="email" class="form-control <?php echo (isset($_SESSION['error_field']) && $_SESSION['error_field'] === 'email') ? 'is-invalid' : ''; ?>" placeholder="Enter email address" required>
                    <div id="emailAvailability"></div>
                </div>

                <div class="form-group">
                    <label for="full_name">Full Name <span class="required">*</span></label>
                    <input type="text" name="full_name" id="full_name" class="form-control" placeholder="Enter full name" required>
                </div>

                <div class="form-group">
                    <label for="password">Password <span class="required">*</span></label>
                    <div style="position: relative;">
                        <input type="password" name="password" id="password" class="form-control" placeholder="Enter password (min 6 characters)" required minlength="6" style="padding-right: 40px;">
                        <button type="button" onclick="toggleUserPassword('password')" class="btn btn-icon" style="position: absolute; right: 5px; top: 50%; transform: translateY(-50%); background: transparent; border: none; color: var(--medium-gray);">
                            <i class="fas fa-eye" id="password-toggle-icon"></i>
                        </button>
                    </div>
                    <small class="text-muted">Minimum 6 characters</small>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                    <div style="position: relative;">
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-enter password" required minlength="6" style="padding-right: 40px;">
                        <button type="button" onclick="toggleUserPassword('confirm_password')" class="btn btn-icon" style="position: absolute; right: 5px; top: 50%; transform: translateY(-50%); background: transparent; border: none; color: var(--medium-gray);">
                            <i class="fas fa-eye" id="confirm_password-toggle-icon"></i>
                        </button>
                    </div>
                    <div id="passwordMatch"></div>
                </div>

                <div class="form-group">
                    <label for="role">Role <span class="required">*</span></label>
                    <select name="role" id="role" class="form-control" required>
                        <option value="">Select Role</option>
                        <option value="storekeeper">Storekeeper (Limited Access)</option>
                    </select>
                    <small class="text-muted" style="display: block; margin-top: 0.5rem;">
                        <i class="fas fa-info-circle"></i> Only storekeeper accounts can be created. Contact system administrator for admin access.
                    </small>
                </div>

                <div style="background: rgba(212, 175, 55, 0.1); padding: var(--spacing-md); border-radius: var(--radius-md); margin-top: var(--spacing-md);">
                    <h4 style="font-size: 0.875rem; color: var(--primary); margin-bottom: 0.5rem;">
                        <i class="fas fa-info-circle"></i> Storekeeper Permissions
                    </h4>
                    <ul style="font-size: 0.875rem; color: var(--light-gray); margin-left: 1.5rem;">
                        <li>View all products and inventory</li>
                        <li>Update stock quantities (in/out/adjustment)</li>
                        <li>Search and filter products</li>
                        <li>View low stock alerts and stock movements</li>
                        <li style="color: var(--danger);"><strong>Cannot:</strong> Delete products, manage users, or access admin features</li>
                    </ul>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" onclick="confirmCloseUserModal()" class="btn btn-secondary">Cancel</button>
                <button type="submit" name="create_user" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i>
                    Create User
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let userFormChanged = false;

    document.querySelectorAll('#addUserForm input, #addUserForm select').forEach(el => {
        el.addEventListener('change', () => userFormChanged = true);
        el.addEventListener('input', () => userFormChanged = true);
    });

    function confirmCloseUserModal() {
        if (userFormChanged) {
            if (confirm('You have unsaved changes. Are you sure you want to cancel?')) {
                closeModal('addUserModal');
                userFormChanged = false;
            }
        } else {
            closeModal('addUserModal');
        }
    }

    function toggleUserPassword(fieldId) {
        const field = document.getElementById(fieldId);
        const icon = document.getElementById(fieldId + '-toggle-icon');
        if (!field || !icon) return;
        if (field.type === 'password') {
            field.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            field.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    // Password match check
    document.getElementById('confirm_password')?.addEventListener('input', function() {
        const password = document.getElementById('password').value;
        const confirmPassword = this.value;
        const matchDiv = document.getElementById('passwordMatch');

        if (confirmPassword.length > 0) {
            if (password === confirmPassword) {
                matchDiv.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Passwords match</span>';
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            } else {
                matchDiv.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> Passwords do not match</span>';
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
            }
        } else {
            matchDiv.innerHTML = '';
            this.classList.remove('is-valid', 'is-invalid');
        }
    });

    // Email availability check
    document.getElementById('email')?.addEventListener('blur', function() {
        const email = this.value;
        if (email.length >= 5 && email.includes('@')) {
            fetch(`../ajax/ajax_check_username.php?email=${encodeURIComponent(email)}`)
                .then(response => response.json())
                .then(data => {
                    const resultElement = document.getElementById('emailAvailability');
                    if (data.available) {
                        resultElement.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Email available</span>';
                        document.getElementById('email').classList.remove('is-invalid');
                    } else {
                        resultElement.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> Email already exists</span>';
                        document.getElementById('email').classList.add('is-invalid');
                    }
                });
        }
    });

    // Username availability check
    document.getElementById('username')?.addEventListener('input', function(e) {
        const username = e.target.value;
        if (username.length >= 3) {
            fetch(`../ajax/ajax_check_username.php?username=${encodeURIComponent(username)}`)
                .then(response => response.json())
                .then(data => {
                    const resultElement = document.getElementById('usernameAvailability');
                    if (data.available) {
                        resultElement.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Username available</span>';
                        document.getElementById('username').classList.remove('is-invalid');
                    } else {
                        resultElement.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> Username already taken</span>';
                        document.getElementById('username').classList.add('is-invalid');
                    }
                });
        } else {
            document.getElementById('usernameAvailability').textContent = '';
        }
    });
</script>
<?php
// Clear error field session
unset($_SESSION['error_field']);
?>

<?php require_once '../includes/footer.php'; ?>