<?php
/*
 * login.php - Login page for USERS (the admin has a separate page: admin/login.php)
 * 1. Finds the user by email (prepared statement).
 * 2. Checks the password with password_verify().
 * 3. Saves user_id and user_name in the session.
 */
require_once 'includes/config.php';

if (is_logged_in()) {
    redirect('my_appointments.php');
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
        $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // password_verify() compares the typed password with the stored hash
        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
        } elseif ($user['role'] === 'admin') {
            $error = 'This is an admin account. Please use the Admin Login page (/admin/).';
        } else {
            session_regenerate_id(true); // new session id after login (security)
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];

            set_flash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect('my_appointments.php');
        }
    }
}

$pageTitle = 'Login';
require_once 'includes/header.php';
?>

<div class="container">
    <div class="form-card">
        <h1>Welcome Back</h1>
        <p class="subtitle">Login to book and manage your appointments</p>

        <?php show_flash(); ?>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

        <form method="POST" class="validate-form" novalidate>
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Your password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>

        <p class="form-footer">Don't have an account? <a href="register.php">Register here</a></p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
