<?php
/*
 * admin/delete_service.php - Deletes a service
 * Receives a POST request from the Delete button on admin/services.php.
 * Because of "ON DELETE CASCADE" in the database, the appointments of this
 * service are deleted automatically by MySQL.
 */
require_once '../includes/config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/services.php');
}
verify_csrf();

$id = (int)($_POST['id'] ?? 0);

$stmt = $conn->prepare("DELETE FROM services WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    set_flash('success', 'Service deleted successfully.');
} else {
    set_flash('error', 'Service not found.');
}
$stmt->close();

redirect('admin/services.php');
