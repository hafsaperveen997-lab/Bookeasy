<?php
/*
 * register.php - New user registration
 * 1. Shows the registration form.
 * 2. When submitted: validates input, checks the email is not already used,
 *    hashes the password with password_hash() and saves the user.
 */
require_once 'includes/config.php';

// Already logged in? No need to register again.
if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$name = $email = $phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // Read and clean the form values
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // ---- Server-side validation ----
    if ($name === '' || strlen($name) < 3) {
        $errors[] = 'Name must be at least 3 characters.';
    } elseif (!preg_match('/^[a-zA-Z .]+$/', $name)) {
        $errors[] = 'Name can only contain letters, spaces and dots.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+\- ]{7,20}$/', $phone)) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    // ---- Check if email already exists (prepared statement) ----
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'This email is already registered. Please login.';
        }
        $stmt->close();
    }

    // ---- Save the new user ----
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT); // never store plain passwords
        $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssss', $name, $email, $phone, $hashedPassword);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Registration successful! You can now login.');
        redirect('login.php');
    }
}

$pageTitle = 'Register';
require_once 'includes/header.php';
?>

<div class="container">
    <div class="form-card">
        <h1>Create Account</h1>
        <p class="subtitle">Register to start booking appointments</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error"><ul>
                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul></div>
        <?php endif; ?>

        <form method="POST" class="validate-form" novalidate>
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" value="<?= e($name) ?>" placeholder="e.g. Ali Khan" required data-minlength="3">
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" required>
            </div>
            <div class="form-group">
                <label for="phone">Phone (optional)</label>
                <input type="text" id="phone" name="phone" value="<?= e($phone) ?>" placeholder="03XX-XXXXXXX">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Min 6 characters" required data-minlength="6">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat password" required data-match="password">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Register</button>
        </form>

        <p class="form-footer">Already have an account? <a href="login.php">Login here</a></p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
