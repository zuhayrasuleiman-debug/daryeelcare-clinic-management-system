<?php
// Task: Delete a department
// A department that still has doctors cannot be deleted (foreign key doctors.department_id).

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/departments/index.php');
}

check_csrf();

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    flash('error', 'Invalid department selected.');
    redirect('/pages/admin/departments/index.php');
}

// 1. Does the department still have doctors?
$stmt = $pdo->prepare("SELECT COUNT(*) FROM doctors WHERE department_id = ?");
$stmt->execute([$id]);

if ($stmt->fetchColumn() > 0) {
    flash('error', 'This department still has doctors. Move the doctors first, or deactivate the department.');
    redirect('/pages/admin/departments/index.php');
}

// 2. Delete it
$stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
$stmt->execute([$id]);

if ($stmt->rowCount() > 0) {
    flash('success', 'Department deleted successfully.');
} else {
    flash('error', 'Department not found or already deleted.');
}

redirect('/pages/admin/departments/index.php');
