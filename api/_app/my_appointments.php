<?php
/*
 * my_appointments.php - Appointment history of the logged-in user
 * Uses a JOIN to get the service name for each appointment.
 * Pending or approved appointments can be cancelled.
 */
require_once 'includes/config.php';
require_login();

$userId = $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT a.*, s.name AS service_name
     FROM appointments a
     JOIN services s ON a.service_id = s.id
     WHERE a.user_id = ?
     ORDER BY a.appointment_date DESC, a.appointment_time DESC"
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$appointments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'My Appointments';
require_once 'includes/header.php';
?>

<div class="container">
    <div class="page-header flex">
        <div>
            <h1>My Appointments</h1>
            <p>View the status of your bookings and cancel if needed.</p>
        </div>
        <a href="book.php" class="btn btn-primary">+ New Appointment</a>
    </div>

    <?php show_flash(); ?>

    <div class="table-card">
        <?php if (empty($appointments)): ?>
            <div class="empty-state">
                <h3>No appointments yet</h3>
                <p>You have not booked any appointment.</p>
                <a href="book.php" class="btn btn-primary">Book Your First Appointment</a>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Service</th>
                        <th>Date &amp; Time</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Booked On</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $i => $a): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><strong><?= e($a['service_name']) ?></strong></td>
                            <td><?= format_date($a['appointment_date']) ?><br>
                                <span class="small-text"><?= format_time($a['appointment_time']) ?></span></td>
                            <td><?= e($a['reason']) ?></td>
                            <td><?= status_badge($a['status']) ?></td>
                            <td class="small-text"><?= format_date($a['created_at']) ?></td>
                            <td>
                                <?php if (in_array($a['status'], ['pending', 'approved'])): ?>
                                    <form method="POST" action="cancel_appointment.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"
                                                data-confirm="Are you sure you want to cancel this appointment?">Cancel</button>
                                    </form>
                                <?php else: ?>
                                    <span class="small-text">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
