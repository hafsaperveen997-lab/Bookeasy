<?php
/*
 * admin/users.php - List of registered users
 * Shows every normal user with how many appointments they have booked.
 */
require_once '../includes/config.php';
require_admin();

$users = $conn->query(
    "SELECT u.id, u.name, u.email, u.phone, u.created_at, COUNT(a.id) AS total_appointments
     FROM users u
     LEFT JOIN appointments a ON a.user_id = u.id
     WHERE u.role = 'user'
     GROUP BY u.id
     ORDER BY u.created_at DESC"
)->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Registered Users';
require_once '../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Registered Users</h1>
        <p>Total users: <?= count($users) ?></p>
    </div>

    <div class="table-card">
        <?php if (empty($users)): ?>
            <div class="empty-state"><h3>No users yet</h3><p>Users will appear here after they register.</p></div>
        <?php else: ?>
            <table>
                <thead>
                    <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Appointments</th><th>Registered On</th></tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>#<?= (int)$u['id'] ?></td>
                        <td><strong><?= e($u['name']) ?></strong></td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= $u['phone'] ? e($u['phone']) : '<span class="small-text">-</span>' ?></td>
                        <td><?= (int)$u['total_appointments'] ?></td>
                        <td class="small-text"><?= format_date($u['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
