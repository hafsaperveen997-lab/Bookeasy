<?php
/*
 * admin/services.php - Manage services
 * Lists all services with Edit and Delete buttons, and a button to add a new one.
 * Also shows how many appointments each service has (LEFT JOIN + COUNT).
 */
require_once '../includes/config.php';
require_admin();

$services = $conn->query(
    "SELECT s.*, COUNT(a.id) AS total_bookings
     FROM services s
     LEFT JOIN appointments a ON a.service_id = s.id
     GROUP BY s.id
     ORDER BY s.name"
)->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Manage Services';
require_once '../includes/header.php';
?>

<div class="container">
    <div class="page-header flex">
        <div>
            <h1>Services</h1>
            <p>Add, edit or delete the services users can book.</p>
        </div>
        <a href="service_form.php" class="btn btn-primary">+ Add Service</a>
    </div>

    <?php show_flash(); ?>

    <div class="table-card">
        <?php if (empty($services)): ?>
            <div class="empty-state">
                <h3>No services yet</h3><p>Add your first service so users can start booking.</p>
                <a href="service_form.php" class="btn btn-primary">Add Service</a>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr><th>ID</th><th>Service</th><th>Duration</th><th>Price</th><th>Bookings</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php foreach ($services as $s): ?>
                    <tr>
                        <td>#<?= (int)$s['id'] ?></td>
                        <td><strong><?= e($s['name']) ?></strong><br>
                            <span class="small-text"><?= e(mb_strimwidth($s['description'], 0, 80, '...')) ?></span></td>
                        <td><?= (int)$s['duration'] ?> min</td>
                        <td>Rs. <?= number_format($s['price'], 2) ?></td>
                        <td><?= (int)$s['total_bookings'] ?></td>
                        <td>
                            <div class="actions">
                                <a href="service_form.php?id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                                <form method="POST" action="delete_service.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger"
                                        data-confirm="Delete this service? All its appointments (<?= (int)$s['total_bookings'] ?>) will also be deleted.">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
