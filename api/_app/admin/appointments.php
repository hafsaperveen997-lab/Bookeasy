<?php
/*
 * admin/appointments.php - All appointments
 * The admin can filter by status (All / Pending / Approved / Rejected / Cancelled)
 * and approve or reject pending appointments.
 */
require_once '../includes/config.php';
require_admin();

$allowed = ['all', 'pending', 'approved', 'rejected', 'cancelled'];
$filter  = $_GET['status'] ?? 'all';
if (!in_array($filter, $allowed, true)) {
    $filter = 'all';
}

$sql = "SELECT a.*, s.name AS service_name, u.name AS account_name
        FROM appointments a
        JOIN services s ON a.service_id = s.id
        JOIN users u ON a.user_id = u.id";

if ($filter === 'all') {
    $stmt = $conn->prepare($sql . " ORDER BY a.appointment_date DESC, a.appointment_time DESC");
} else {
    $stmt = $conn->prepare($sql . " WHERE a.status = ? ORDER BY a.appointment_date DESC, a.appointment_time DESC");
    $stmt->bind_param('s', $filter);
}
$stmt->execute();
$appointments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'All Appointments';
require_once '../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Appointments</h1>
        <p>Review and manage all appointment requests.</p>
    </div>

    <?php show_flash(); ?>

    <div class="filter-tabs">
        <?php foreach ($allowed as $tab): ?>
            <a href="appointments.php?status=<?= $tab ?>" class="<?= $filter === $tab ? 'active' : '' ?>"><?= ucfirst($tab) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="table-card">
        <?php if (empty($appointments)): ?>
            <div class="empty-state"><h3>No appointments found</h3><p>There are no <?= $filter === 'all' ? '' : e($filter) ?> appointments.</p></div>
        <?php else: ?>
            <table>
                <thead>
                    <tr><th>ID</th><th>Name / Email</th><th>Service</th><th>Date &amp; Time</th><th>Reason</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php foreach ($appointments as $a): ?>
                    <tr>
                        <td>#<?= (int)$a['id'] ?></td>
                        <td><strong><?= e($a['name']) ?></strong><br>
                            <span class="small-text"><?= e($a['email']) ?></span><br>
                            <span class="small-text">Account: <?= e($a['account_name']) ?></span></td>
                        <td><?= e($a['service_name']) ?></td>
                        <td><?= format_date($a['appointment_date']) ?><br><span class="small-text"><?= format_time($a['appointment_time']) ?></span></td>
                        <td><?= e($a['reason']) ?></td>
                        <td><?= status_badge($a['status']) ?></td>
                        <td>
                            <?php if ($a['status'] === 'pending'): ?>
                                <div class="actions">
                                    <form method="POST" action="update_status.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                        <input type="hidden" name="status" value="approved">
                                        <input type="hidden" name="return" value="<?= e($filter) ?>">
                                        <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                    </form>
                                    <form method="POST" action="update_status.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                        <input type="hidden" name="status" value="rejected">
                                        <input type="hidden" name="return" value="<?= e($filter) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" data-confirm="Reject this appointment?">Reject</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="small-text">No action</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
