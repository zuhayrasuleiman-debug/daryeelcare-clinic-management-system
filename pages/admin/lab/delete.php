<?php
// Task: Delete a lab test
// Only a test that is still waiting can be deleted. A saved result is a medical record.

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/lab/index.php');
}

check_csrf();

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    flash('error', 'Invalid lab test selected.');
    redirect('/pages/admin/lab/index.php');
}

// 1. Find the test (the uploaded file must be deleted too)
$stmt = $pdo->prepare("SELECT file_path FROM lab_results WHERE id = ? AND status = 'pending'");
$stmt->execute([$id]);
$lab = $stmt->fetch();

if (!$lab) {
    flash('error', 'Only a lab test that is waiting for a result can be deleted.');
    redirect('/pages/admin/lab/index.php');
}

// 2. Delete the row, then the file
$stmt = $pdo->prepare("DELETE FROM lab_results WHERE id = ? AND status = 'pending'");
$stmt->execute([$id]);

if ($stmt->rowCount() > 0) {
    delete_lab_file($lab['file_path']);
    flash('success', 'Lab test deleted successfully.');
} else {
    flash('error', 'Lab test not found or already deleted.');
}

redirect('/pages/admin/lab/index.php');
