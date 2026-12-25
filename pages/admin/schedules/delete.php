<?php
// Task: Delete a doctor schedule

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/schedules/index.php');
}

check_csrf();

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    flash('error', 'Invalid schedule selected.');
    redirect('/pages/admin/schedules/index.php');
}

$stmt = $pdo->prepare("DELETE FROM doctor_schedules WHERE id = ?");
$stmt->execute([$id]);

if ($stmt->rowCount() > 0) {
    flash('success', 'Doctor schedule deleted successfully.');
} else {
    flash('error', 'Schedule not found or already deleted.');
}

redirect('/pages/admin/schedules/index.php');
