<?php
/*
 * cancel_appointment.php - Cancels one of the user's appointments
 * This page has no HTML. It only receives a POST request from the
 * "Cancel" button, updates the database and goes back to My Appointments.
 * The WHERE user_id = ? part makes sure users can only cancel THEIR OWN appointments.
 */
require_once 'includes/config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('my_appointments.php');
}
verify_csrf();

$appointmentId = (int)($_POST['id'] ?? 0);
$userId        = $_SESSION['user_id'];

$stmt = $conn->prepare(
    "UPDATE appointments SET status = 'cancelled'
     WHERE id = ? AND user_id = ? AND status IN ('pending', 'approved')"
);
$stmt->bind_param('ii', $appointmentId, $userId);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    set_flash('success', 'Your appointment has been cancelled.');
} else {
    set_flash('error', 'This appointment could not be cancelled.');
}
$stmt->close();

redirect('my_appointments.php');
