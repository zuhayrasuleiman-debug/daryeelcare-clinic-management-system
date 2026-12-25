<?php
// Task: Record the visit of one appointment (visit.php?appointment=...)

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$pageTitle = 'Record Visit';

$doctorId = my_doctor_id($pdo);

if (!$doctorId) {
    flash('error', 'Your doctor profile was not found. Please contact the administrator.');
    redirect('/pages/doctor/today.php');
}

$appointmentId = filter_var($_GET['appointment'] ?? $_POST['appointment_id'] ?? '', FILTER_VALIDATE_INT);

if (!$appointmentId || $appointmentId < 1) {
    flash('error', 'Invalid appointment selected.');
    redirect('/pages/doctor/today.php');
}

$stmt = $pdo->prepare("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.reason,
        a.status,
        a.patient_id,
        u.full_name AS patient_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users u ON u.id = p.user_id
    WHERE a.id = ? AND a.doctor_id = ?
");
$stmt->execute([$appointmentId, $doctorId]);
$appointment = $stmt->fetch();

if (!$appointment) {
    flash('error', 'Appointment not found.');
    redirect('/pages/doctor/today.php');
}

if ($appointment['status'] !== 'approved') {
    flash('error', 'Only approved appointments can have a visit recorded.');
    redirect('/pages/doctor/today.php');
}

if ($appointment['appointment_date'] > date('Y-m-d')) {
    flash('error', 'You can record the visit on the day of the appointment.');
    redirect('/pages/doctor/appointments.php');
}

$stmt = $pdo->prepare('SELECT id FROM visits WHERE appointment_id = ?');
$stmt->execute([$appointmentId]);
if ($stmt->fetch()) {
    flash('error', 'A visit has already been recorded for this appointment.');
    redirect('/pages/doctor/today.php');
}

$errors = [];
$old = [
    'diagnosis' => '',
    'prescription' => '',
    'notes' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    foreach ($old as $key => $v) {
        $old[$key] = trim($_POST[$key] ?? '');
    }

    if ($old['diagnosis'] === '') {
        $errors[] = 'Please enter a diagnosis.';
    } elseif (mb_strlen($old['diagnosis']) > 255) {
        $errors[] = 'Diagnosis must not exceed 255 characters.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO visits (appointment_id, diagnosis, prescription, notes)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $appointmentId,
                $old['diagnosis'],
                $old['prescription'] !== '' ? $old['prescription'] : null,
                $old['notes'] !== '' ? $old['notes'] : null,
            ]);

            $visitId = $pdo->lastInsertId();

            $stmt = $pdo->prepare("
                UPDATE appointments
                SET status = 'completed'
                WHERE id = ? AND doctor_id = ? AND status = 'approved'
            ");
            $stmt->execute([$appointmentId, $doctorId]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Appointment status changed.');
            }

            $pdo->commit();
            flash('success', 'Visit recorded successfully. You can now order lab tests for this visit.');
            redirect('/pages/doctor/lab-result.php?visit=' . $visitId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'The visit could not be saved. Please try again.';
        }
    }
}

require __DIR__ . '/../../includes/header.php';
?>
<div class="card form-card">
    <h1>Record Visit</h1>
    <p class="muted">
        <b><?= e($appointment['patient_name']) ?></b> ·
        <?= e(date('d M Y', strtotime($appointment['appointment_date']))) ?> at
        <?= e(date('g:i A', strtotime($appointment['appointment_time']))) ?>
        <?php if ($appointment['reason']): ?>
            · Reason: <?= e($appointment['reason']) ?>
        <?php endif; ?>
    </p>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="appointment_id" value="<?= (int) $appointmentId ?>">

        <label>Diagnosis
            <input name="diagnosis" maxlength="255" value="<?= e($old['diagnosis']) ?>"
                   placeholder="e.g. Acute malaria" required>
        </label>

        <label>Prescription
            <textarea name="prescription" rows="4"
                      placeholder="Medicines and dosage..."><?= e($old['prescription']) ?></textarea>
        </label>

        <label>Notes
            <textarea name="notes" rows="3"
                      placeholder="Additional clinical notes (optional)"><?= e($old['notes']) ?></textarea>
        </label>

        <button type="submit" class="btn btn-primary">Save visit</button>
        <a class="btn btn-light" href="history.php?patient=<?= (int) $appointment['patient_id'] ?>" target="_blank">Patient history</a>
        <a class="btn btn-light" href="today.php">Cancel</a>
    </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
