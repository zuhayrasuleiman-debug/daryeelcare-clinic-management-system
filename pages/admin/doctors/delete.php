<?php
// Task: Delete a doctor (doctors row + users row)
// The working days are deleted by the database (ON DELETE CASCADE in doctor_schedules).

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/doctors/index.php');
}

check_csrf();

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    flash('error', 'Invalid doctor selected.');
    redirect('/pages/admin/doctors/index.php');
}

// 1. Find the doctor (user_id is needed to delete the login account)
$stmt = $pdo->prepare("SELECT id, user_id FROM doctors WHERE id = ?");
$stmt->execute([$id]);
$doctor = $stmt->fetch();

if (!$doctor) {
    flash('error', 'Doctor not found or already deleted.');
    redirect('/pages/admin/doctors/index.php');
}

// 2. Does the doctor have appointments?
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ?");
$stmt->execute([$id]);

if ($stmt->fetchColumn() > 0) {
    flash('error', 'This doctor has appointments, so the medical records must be kept. Deactivate the doctor instead.');
    redirect('/pages/admin/doctors/index.php');
}

// 3. Delete both rows together (transaction): all or nothing
try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("DELETE FROM doctors WHERE id = ?");
    $stmt->execute([$id]);

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$doctor['user_id']]);

    $pdo->commit();
    flash('success', 'Doctor deleted successfully.');
} catch (PDOException $e) {
    $pdo->rollBack();
    flash('error', 'The doctor could not be deleted. Please try again.');
}

redirect('/pages/admin/doctors/index.php');
