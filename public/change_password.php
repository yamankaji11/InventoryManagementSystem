<?php
// Change password form
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

require_login();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verify_csrf_token($_POST['_token'] ?? '')) {
        $_SESSION['error'] = "Invalid security token. Please try again.";
        header("Location: change_password.php");
        exit();
    }

    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($current)) {
        $errors['current_password'] = "Current password is required";
    }

    if (empty($new)) {
        $errors['new_password'] = "New password is required";
    } elseif (strlen($new) < 6) {
        $errors['new_password'] = "Password must be at least 6 characters";
    }

    if (empty($confirm)) {
        $errors['confirm_password'] = "Please confirm your password";
    } elseif ($new !== $confirm) {
        $errors['confirm_password'] = "Passwords don't match";
    }

    if (empty($errors) && !empty($current)) {
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!password_verify($current, $user['password_hash'])) {
            $errors['current_password'] = "Current password is incorrect";
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET password_hash=? WHERE user_id=?");
            if ($update->execute([$hash, $_SESSION['user_id']])) {
                $_SESSION['success'] = "Password changed successfully!";
                header("Location: index.php");
                exit();
            }
        }
    }
}

$page_title = "Change Password";
require_once '../includes/header.php';
?>

<div class="container" style="max-width: 600px;">
    <a href="index.php" class="btn btn-secondary btn-sm" style="margin-bottom: var(--spacing-lg);">← Back</a>

    <div class="card">
        <div class="card-header">
            <h2>Change Password</h2>
        </div>

        <form method="POST" action="">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="current_password">Current Password</label>
                <div class="password-wrapper">
                    <input type="password" id="current_password" name="current_password"
                        class="form-control <?php echo isset($errors['current_password']) ? 'is-invalid' : ''; ?>"
                        value="">
                    <button type="button" class="toggle-password" onclick="togglePassword('current_password', this)">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <?php if (isset($errors['current_password'])): ?>
                    <div class="invalid-feedback"><?php echo $errors['current_password']; ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="new_password">New Password</label>
                <div class="password-wrapper">
                    <input type="password" id="new_password" name="new_password"
                        class="form-control <?php echo isset($errors['new_password']) ? 'is-invalid' : ''; ?>"
                        minlength="6" value="">
                    <button type="button" class="toggle-password" onclick="togglePassword('new_password', this)">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <?php if (isset($errors['new_password'])): ?>
                    <div class="invalid-feedback"><?php echo $errors['new_password']; ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <div class="password-wrapper">
                    <input type="password" id="confirm_password" name="confirm_password"
                        class="form-control <?php echo isset($errors['confirm_password']) ? 'is-invalid' : ''; ?>"
                        minlength="6" value="">
                    <button type="button" class="toggle-password" onclick="togglePassword('confirm_password', this)">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <?php if (isset($errors['confirm_password'])): ?>
                    <div class="invalid-feedback"><?php echo $errors['confirm_password']; ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary">Change Password</button>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>