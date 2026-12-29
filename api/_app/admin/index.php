<?php
/*
 * admin/index.php - Admin Dashboard
 * Shows counts (users, appointments, pending, approved, services)
 * and the latest pending appointments with Approve / Reject buttons.
 */
require_once '../includes/config.php';
require_admin();   // normal users are sent away

// Helper: run a COUNT query and return the number
function count_rows($conn, $sql)
{
    return (int)$conn->query($sql)->fetch_row()[0];
}

$totalUsers        = count_rows($conn, "SELECT COUNT(*) FROM users WHERE role = 'user'");
$totalAppointments = count_rows($conn, "SELECT COUNT(*) FROM appointments");
$pendingCount      = count_rows($conn, "SELECT COUNT(*) FROM appointments WHERE status = 'pending'");
$approvedCount     = count_rows($conn, "SELECT COUNT(*) FROM appointments WHERE status = 'approved'");
$totalServices     = count_rows($conn, "SELECT COUNT(*) FROM services");

// Latest 5 pending appointments
$pending = $conn->query(
    "SELECT a.*, s.name AS service_name
     FROM appointments a JOIN services s ON a.service_id = s.id
     WHERE a.status = 'pending'
     ORDER BY a.created_at DESC LIMIT 5"
)->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Admin Dashboard';
require_once '../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>Dashboard</h1>
        <p>Welcome, <?= e($_SESSION['admin_name']) ?>. Here is an overview of the system.</p>
    </div>

    <?php show_flash(); ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="label">Total Users</div>
            <div class="number"><?= $totalUsers ?></div>
        </div>
        <div class="stat-card purple">
            <div class="label">Total Appointments</div>
            <div class="number"><?= $totalAppointments ?></div>
        </div>
        <div class="stat-card orange">
            <div class="label">Pending Appointments</div>
            <div class="number"><?= $pendingCount ?></div>
        </div>
        <div class="stat-card green">
            <div class="label">Approved Appointments</div>
            <div class="number"><?= $approvedCount ?></div>
        </div>
        <div class="stat-card">
            <div class="label">Total Services</div>
            <div class="number"><?= $totalServices ?></div>
        </div>
    </div>

    <div class="section-head">
        <h2>Latest Pending Appointments</h2>
        <a href="appointments.php" class="btn btn-sm btn-outline">View All</a>
    </div>

    <div class="table-card">
        <?php if (empty($pending)): ?>
            <div class="empty-state"><h3>All caught up!</h3><p>There are no pending appointments.</p></div>
        <?php else: ?>
            <table>
                <thead>
                    <tr><th>Name / Email</th><th>Service</th><th>Date &amp; Time</th><th>Reason</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php foreach ($pending as $a): ?>
                    <tr>
                        <td><strong><?= e($a['name']) ?></strong><br><span class="small-text"><?= e($a['email']) ?></span></td>
                        <td><?= e($a['service_name']) ?></td>
                        <td><?= format_date($a['appointment_date']) ?><br><span class="small-text"><?= format_time($a['appointment_time']) ?></span></td>
                        <td><?= e($a['reason']) ?></td>
                        <td>
                            <div class="actions">
                                <form method="POST" action="update_status.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                    <input type="hidden" name="status" value="approved">
                                    <input type="hidden" name="return" value="dashboard">
                                    <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                </form>
                                <form method="POST" action="update_status.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                    <input type="hidden" name="status" value="rejected">
                                    <input type="hidden" name="return" value="dashboard">
                                    <button type="submit" class="btn btn-sm btn-danger" data-confirm="Reject this appointment?">Reject</button>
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
