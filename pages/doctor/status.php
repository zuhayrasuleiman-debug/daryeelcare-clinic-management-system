<?php
// Task: Approve or reject a request, or mark a patient as no-show
// A doctor can only change HIS or HER OWN appointments (doctor_id = ? in every query).

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$backPages = [
    'today'        => '/pages/doctor/today.php',
    'appointments' => '/pages/doctor/appointments.php',
];
$back = $backPages[$_POST['back'] ?? ''] ?? '/pages/doctor/appointments.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($back);
}
check_csrf();

$id     = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$action = $_POST['action'] ?? '';
$note   = trim($_POST['note'] ?? '');

$doctorId = my_doctor_id($pdo);
if (!$doctorId) {
    flash('error', 'Your doctor profile was not found.');
    redirect('/index.php');
}

if ($action === 'approve') {
    $sql = "UPDATE appointments SET status = 'approved'
            WHERE id = ? AND doctor_id = ? AND status = 'pending' AND appointment_date >= CURDATE()";
    $params = [$id, $doctorId];
    $message = 'The appointment was approved.';
} elseif ($action === 'reject') {
    if ($note === '' || mb_strlen($note) > 255) {
        flash('error', 'Please write a short reason (up to 255 characters) when you reject an appointment.');
        redirect($back);
    }
    $sql = "UPDATE appointments SET status = 'rejected', status_note = ?, slot_active = NULL
            WHERE id = ? AND doctor_id = ? AND status = 'pending'";
    $params = [$note, $id, $doctorId];
    $message = 'The appointment was rejected and the time is free again.';
} elseif ($action === 'no_show') {
    $sql = "UPDATE appointments SET status = 'no_show'
            WHERE id = ? AND doctor_id = ? AND status = 'approved' AND appointment_date <= CURDATE()";
    $params = [$id, $doctorId];
    $message = 'Appointment marked as no-show.';
} else {
    flash('error', 'Unknown action.');
    redirect($back);
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

if ($stmt->rowCount() > 0) {
    flash('success', $message);
} else {
    flash('error', 'Appointment could not be updated. It may have already changed.');
}
redirect($back);
