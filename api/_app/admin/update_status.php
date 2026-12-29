<?php
/*
 * admin/update_status.php - Approve or reject an appointment
 * Receives a POST request from the Approve / Reject buttons.
 * Only PENDING appointments can be changed.
 */
require_once '../includes/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/appointments.php');
}
verify_csrf();

$appointmentId = (int)($_POST['id'] ?? 0);
$newStatus     = $_POST['status'] ?? '';
$return        = $_POST['return'] ?? 'all';

// Where to go back after the update (only known values are allowed)
$backTo = ($return === 'dashboard')
    ? 'admin/index.php'
    : 'admin/appointments.php?status=' . (in_array($return, ['all', 'pending', 'approved', 'rejected', 'cancelled'], true) ? $return : 'all');

if (!in_array($newStatus, ['approved', 'rejected'], true)) {
    set_flash('error', 'Invalid status.');
    redirect($backTo);
}

$stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE id = ? AND status = 'pending'");
$stmt->bind_param('si', $newStatus, $appointmentId);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    set_flash('success', 'Appointment #' . $appointmentId . ' has been ' . $newStatus . '.');
} else {
    set_flash('error', 'Appointment not found or it is no longer pending.');
}
$stmt->close();

redirect($backTo);
