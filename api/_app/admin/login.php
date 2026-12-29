<?php
/*
 * admin/login.php - Separate login page for the ADMIN only
 * URL: /appointment-system/admin/
 * 1. Finds the account by email AND role = 'admin' (normal users cannot log in here).
 * 2. Checks the password with password_verify().
 * 3. Saves admin_id and admin_name in the session (separate from the user login).
 */
require_once '../includes/config.php';

if (is_admin()) {
    redirect('admin/index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ? AND role = 'admin'");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];

            set_flash('success', 'Welcome back, ' . $admin['name'] . '!');
            redirect('admin/index.php');
        } else {
            $error = 'Invalid admin email or password.';
        }
    }
}

$pageTitle = 'Admin Login';
require_once '../includes/header.php';
?>

<div class="container">
    <div class="form-card">
        <span class="badge badge-admin">Admin Panel</span>
        <h1 style="margin-top:10px">Admin Login</h1>
        <p class="subtitle">Only administrators can login here</p>

        <?php show_flash(); ?>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

        <form method="POST" class="validate-form" novalidate>
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Admin Email</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="Enter admin email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Admin password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login to Admin Panel</button>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
