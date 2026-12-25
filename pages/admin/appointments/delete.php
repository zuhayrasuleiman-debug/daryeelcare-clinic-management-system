<?php
// Task: Delete an appointment
// Only cancelled or rejected appointments can be deleted. The others are still needed.

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/appointments/index.php');
}

check_csrf();

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    flash('error', 'Invalid appointment selected.');
    redirect('/pages/admin/appointments/index.php');
}

$stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ? AND status IN ('cancelled', 'rejected')");
$stmt->execute([$id]);

if ($stmt->rowCount() > 0) {
    flash('success', 'Appointment deleted successfully.');
} else {
    flash('error', 'Only cancelled or rejected appointments can be deleted.');
}

redirect('/pages/admin/appointments/index.php');
