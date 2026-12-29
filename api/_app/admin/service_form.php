<?php
/*
 * admin/service_form.php - Add a new service OR edit an existing one
 * - Opened without ?id  -> "Add Service" (INSERT)
 * - Opened with ?id=5   -> "Edit Service" (loads service 5, then UPDATE)
 * Using one file for both keeps the code short.
 */
require_once '../includes/config.php';
require_admin();

$id     = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];
$service = ['name' => '', 'description' => '', 'duration' => 30, 'price' => ''];

// When editing, load the current values of the service
if ($isEdit) {
    $stmt = $conn->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$found) {
        set_flash('error', 'Service not found.');
        redirect('admin/services.php');
    }
    $service = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $service['name']        = trim($_POST['name'] ?? '');
    $service['description'] = trim($_POST['description'] ?? '');
    $service['duration']    = $_POST['duration'] ?? '';
    $service['price']       = $_POST['price'] ?? '';

    // ---- Validation ----
    if (strlen($service['name']) < 3 || strlen($service['name']) > 100) {
        $errors[] = 'Service name must be between 3 and 100 characters.';
    }
    if (strlen($service['description']) < 10) {
        $errors[] = 'Description must be at least 10 characters.';
    }
    if (filter_var($service['duration'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 5, 'max_range' => 480]]) === false) {
        $errors[] = 'Duration must be a whole number between 5 and 480 minutes.';
    }
    if (!is_numeric($service['price']) || $service['price'] < 0) {
        $errors[] = 'Price must be a number (0 or more).';
    }

    if (empty($errors)) {
        $duration = (int)$service['duration'];
        $price    = (float)$service['price'];

        if ($isEdit) {
            $stmt = $conn->prepare("UPDATE services SET name = ?, description = ?, duration = ?, price = ? WHERE id = ?");
            $stmt->bind_param('ssidi', $service['name'], $service['description'], $duration, $price, $id);
            $message = 'Service updated successfully.';
        } else {
            $stmt = $conn->prepare("INSERT INTO services (name, description, duration, price) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssid', $service['name'], $service['description'], $duration, $price);
            $message = 'Service added successfully.';
        }
        $stmt->execute();
        $stmt->close();

        set_flash('success', $message);
        redirect('admin/services.php');
    }
}

$pageTitle = $isEdit ? 'Edit Service' : 'Add Service';
require_once '../includes/header.php';
?>

<div class="container">
    <div class="form-card wide">
        <h1><?= $isEdit ? 'Edit Service' : 'Add New Service' ?></h1>
        <p class="subtitle"><?= $isEdit ? 'Update the details of this service.' : 'Fill in the details of the new service.' ?></p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error"><ul>
                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul></div>
        <?php endif; ?>

        <form method="POST" class="validate-form" novalidate>
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="name">Service Name</label>
                <input type="text" id="name" name="name" value="<?= e($service['name']) ?>" placeholder="e.g. Dental Checkup" required data-minlength="3">
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" placeholder="Short description of the service" required data-minlength="10"><?= e($service['description']) ?></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="duration">Duration (minutes)</label>
                    <input type="number" id="duration" name="duration" min="5" max="480" value="<?= e($service['duration']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="price">Price (Rs.)</label>
                    <input type="number" id="price" name="price" min="0" step="0.01" value="<?= e($service['price']) ?>" placeholder="e.g. 1500" required>
                </div>
            </div>
            <div class="actions">
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Service' : 'Add Service' ?></button>
                <a href="services.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
