<?php
// Task: Cancel the patient's own appointment

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

$pageTitle = 'Cancel Appointment';

$patientId = my_patient_id($pdo);

if (!$patientId) {
    flash('error', 'Your patient profile was not found.');
    redirect('/index.php');
}

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    flash('error', 'Invalid appointment.');
    redirect('/pages/patient/my-appointments.php');
}

$stmt = $pdo->prepare("
    SELECT a.id, a.appointment_date, a.appointment_time, a.reason, a.status, u.full_name AS doctor_name
    FROM appointments a
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users u ON u.id = d.user_id
    WHERE a.id = ? AND a.patient_id = ?
");
$stmt->execute([$id, $patientId]);
$appointment = $stmt->fetch();

if (!$appointment) {
    flash('error', 'Appointment not found.');
    redirect('/pages/patient/my-appointments.php');
}

$appointmentDateTime = strtotime(
    $appointment['appointment_date'] . ' ' . $appointment['appointment_time']
);

if (!in_array($appointment['status'], ['pending', 'approved'], true) || $appointmentDateTime <= time()) {
    flash('error', 'This appointment can no longer be cancelled.');
    redirect('/pages/patient/my-appointments.php');
}

$errors = [];
$cancelReason = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $cancelReason = trim($_POST['cancel_reason'] ?? '');

    if ($cancelReason === '') {
        $errors[] = 'Please provide a cancellation reason.';
    } elseif (mb_strlen($cancelReason) > 255) {
        $errors[] = 'The cancellation reason must not exceed 255 characters.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            UPDATE appointments
            SET status = 'cancelled',
                status_note = ?,
                slot_active = NULL
            WHERE id = ?
              AND patient_id = ?
              AND status IN ('pending', 'approved')
              AND TIMESTAMP(appointment_date, appointment_time) > NOW()
        ");

        $stmt->execute([$cancelReason, $id, $patientId]);

        if ($stmt->rowCount() > 0) {
            flash('success', 'Your appointment has been cancelled.');
        } else {
            flash('error', 'The appointment could not be cancelled. It may have already changed.');
        }

        redirect('/pages/patient/my-appointments.php');
    }
}

require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>Cancel Appointment</h1>
    <p>Please confirm the appointment you want to cancel.</p>
</div>

<div class="card form-card">
    <?php if ($errors): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p>
        <strong>Date:</strong>
        <?= e(date('d M Y', strtotime($appointment['appointment_date']))) ?>
    </p>

    <p>
        <strong>Doctor:</strong>
        <?= e($appointment['doctor_name']) ?>
    </p>

    <p>
        <strong>Time:</strong>
        <?= e(date('g:i A', strtotime($appointment['appointment_time']))) ?>
    </p>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">

        <label>
            Reason for Cancellation
            <textarea name="cancel_reason" rows="3" maxlength="255" required><?= e($cancelReason) ?></textarea>
        </label>

        <button type="submit" class="btn btn-primary">
            Confirm Cancellation
        </button>

        <a href="<?= BASE_URL ?>/pages/patient/my-appointments.php"
           class="btn btn-light">
            Go Back
        </a>
    </form>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
