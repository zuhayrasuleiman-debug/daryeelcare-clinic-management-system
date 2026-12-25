<?php
// Task: Delete a patient (patients row + users row)
// A patient who has appointments cannot be deleted, because the medical records must be kept.

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/patients/index.php');
}

check_csrf();

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    flash('error', 'Invalid patient selected.');
    redirect('/pages/admin/patients/index.php');
}

// 1. Find the patient (user_id is needed to delete the login account)
$stmt = $pdo->prepare("SELECT id, user_id FROM patients WHERE id = ?");
$stmt->execute([$id]);
$patient = $stmt->fetch();

if (!$patient) {
    flash('error', 'Patient not found or already deleted.');
    redirect('/pages/admin/patients/index.php');
}

// 2. Does the patient have appointments?
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
$stmt->execute([$id]);

if ($stmt->fetchColumn() > 0) {
    flash('error', 'This patient has appointments, so the medical records must be kept. Block the account instead.');
    redirect('/pages/admin/patients/index.php');
}

// 3. Delete both rows together (transaction): all or nothing
try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("DELETE FROM patients WHERE id = ?");
    $stmt->execute([$id]);

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$patient['user_id']]);

    $pdo->commit();
    flash('success', 'Patient deleted successfully.');
} catch (PDOException $e) {
    $pdo->rollBack();
    flash('error', 'The patient could not be deleted. Please try again.');
}

redirect('/pages/admin/patients/index.php');
