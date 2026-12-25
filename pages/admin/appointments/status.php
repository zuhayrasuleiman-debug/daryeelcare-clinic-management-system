<?php
// Task: Change the status of one appointment
// approve: pending -> approved          reject: pending -> rejected (time becomes free)
// cancel:  pending/approved -> cancelled (time becomes free)
// no_show: approved -> no_show (only on or after the appointment day)

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/appointments/index.php');
}
check_csrf();

$id     = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$action = $_POST['action'] ?? '';
$note   = trim($_POST['note'] ?? '');
$back   = ($_POST['back'] ?? '') === 'list'
    ? '/pages/admin/appointments/index.php'
    : '/pages/admin/appointments/view.php?id=' . $id;

if (mb_strlen($note) > 255) {
    flash('error', 'The note must not be longer than 255 characters.');
    redirect($back);
}

// Each action: the new status, the old statuses it is allowed from, and an extra condition
if ($action === 'approve') {
    $sql = "UPDATE appointments SET status = 'approved', status_note = ?
            WHERE id = ? AND status = 'pending' AND appointment_date >= CURDATE()";
    $message = 'The appointment was approved.';
} elseif ($action === 'reject') {
    if ($note === '') {
        flash('error', 'Please write a reason when you reject an appointment.');
        redirect($back);
    }
    $sql = "UPDATE appointments SET status = 'rejected', status_note = ?, slot_active = NULL
            WHERE id = ? AND status = 'pending'";
    $message = 'The appointment was rejected and the time is free again.';
} elseif ($action === 'cancel') {
    $sql = "UPDATE appointments SET status = 'cancelled', status_note = ?, slot_active = NULL
            WHERE id = ? AND status IN ('pending', 'approved')";
    $message = 'The appointment was cancelled and the time is free again.';
} elseif ($action === 'no_show') {
    $sql = "UPDATE appointments SET status = 'no_show', status_note = ?
            WHERE id = ? AND status = 'approved' AND appointment_date <= CURDATE()";
    $message = 'The appointment was marked as no-show.';
} else {
    flash('error', 'Unknown action.');
    redirect($back);
}

$stmt = $pdo->prepare($sql);
$stmt->execute([$note !== '' ? $note : null, $id]);

if ($stmt->rowCount() > 0) {
    flash('success', $message);
} else {
    flash('error', 'This change is not possible for this appointment (its status or date does not allow it).');
}
redirect($back);
