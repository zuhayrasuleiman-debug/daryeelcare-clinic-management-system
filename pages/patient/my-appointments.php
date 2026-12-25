<?php
// Task: Show the patient's appointments

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

$pageTitle = 'My Appointments';

$patientId = my_patient_id($pdo);

if (!$patientId) {
    flash('error', 'Your patient profile was not found.');
    redirect('/index.php');
}

$stmt = $pdo->prepare("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.reason,
        a.status,
        a.status_note,
        u.full_name AS doctor_name,
        dep.name AS department_name
    FROM appointments a
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users u ON u.id = d.user_id
    JOIN departments dep ON dep.id = d.department_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$stmt->execute([$patientId]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>My Appointments</h1>
    <a href="<?= BASE_URL ?>/pages/patient/book.php" class="btn btn-primary">+ Book Appointment</a>
</div>

<p class="muted">A new booking is <b>pending</b> until the clinic or the doctor approves it.</p>

<div class="table-wrap">
<table class="table">
    <tr>
        <th>Doctor</th>
        <th>Department</th>
        <th>Date</th>
        <th>Time</th>
        <th>Reason</th>
        <th>Status</th>
        <th></th>
    </tr>
    <?php foreach ($appointments as $appointment): ?>
        <?php
        $appointmentDateTime = strtotime(
            $appointment['appointment_date'] . ' ' . $appointment['appointment_time']
        );
        $canCancel = in_array($appointment['status'], ['pending', 'approved'], true) && $appointmentDateTime > time();
        ?>
        <tr>
            <td><b><?= e($appointment['doctor_name']) ?></b></td>
            <td><?= e($appointment['department_name']) ?></td>
            <td><?= e(date('d M Y', strtotime($appointment['appointment_date']))) ?></td>
            <td><?= e(date('g:i A', strtotime($appointment['appointment_time']))) ?></td>
            <td><?= e($appointment['reason'] ?: '—') ?></td>
            <td>
                <?= status_badge($appointment['status']) ?>
                <?php if ($appointment['status_note'] && in_array($appointment['status'], ['rejected', 'cancelled'], true)): ?>
                    <br><span class="muted"><?= e($appointment['status_note']) ?></span>
                <?php endif; ?>
            </td>
            <td class="row-actions">
                <?php if ($canCancel): ?>
                    <a class="btn btn-light btn-sm"
                       href="<?= BASE_URL ?>/pages/patient/cancel.php?id=<?= (int) $appointment['id'] ?>">
                        Cancel
                    </a>
                <?php else: ?>
                    <span class="muted">—</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$appointments): ?>
        <tr><td colspan="7" class="muted">You have no appointments yet. Click "+ Book Appointment".</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
