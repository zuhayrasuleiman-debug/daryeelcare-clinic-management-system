<?php
// Task: View one appointment and change its status

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT a.*, pu.full_name AS patient_name, pu.phone AS patient_phone, p.id AS patient_id,
           du.full_name AS doctor_name, dep.name AS department, d.room,
           v.id AS visit_id, v.diagnosis, v.prescription, v.notes
    FROM appointments a
    JOIN patients p      ON p.id = a.patient_id
    JOIN users pu        ON pu.id = p.user_id
    JOIN doctors d       ON d.id = a.doctor_id
    JOIN users du        ON du.id = d.user_id
    JOIN departments dep ON dep.id = d.department_id
    LEFT JOIN visits v   ON v.appointment_id = a.id
    WHERE a.id = ?
');
$stmt->execute([$id]);
$a = $stmt->fetch();

if (!$a) {
    flash('error', 'Appointment not found.');
    redirect('/pages/admin/appointments/index.php');
}

$isFutureOrToday = $a['appointment_date'] >= date('Y-m-d');
$canApprove = $a['status'] === 'pending' && $isFutureOrToday;
$canReject  = $a['status'] === 'pending';
$canCancel  = in_array($a['status'], ['pending', 'approved'], true);
$canNoShow  = $a['status'] === 'approved' && $a['appointment_date'] <= date('Y-m-d');
$canMove    = in_array($a['status'], ['pending', 'approved'], true);

$pageTitle = 'Appointment #' . $a['id'];
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Appointment #<?= (int) $a['id'] ?> <?= status_badge($a['status']) ?></h1>
        <p>Booked on <?= e(date('d M Y, g:i A', strtotime($a['created_at']))) ?></p>
    </div>
    <div class="row-actions">
        <a class="btn btn-light" href="index.php">All appointments</a>
        <?php if ($canMove): ?>
            <a class="btn btn-light" href="edit.php?id=<?= (int) $a['id'] ?>">Change doctor / time</a>
        <?php endif; ?>
    </div>
</div>

<div class="grid-2col">
    <div class="card">
        <h2>Details</h2>
        <dl class="details">
            <div><dt>Date</dt><dd><?= e(date('l, d M Y', strtotime($a['appointment_date']))) ?></dd></div>
            <div><dt>Time</dt><dd><?= e(date('g:i A', strtotime($a['appointment_time']))) ?></dd></div>
            <div><dt>Patient</dt><dd><a href="<?= BASE_URL ?>/pages/admin/patients/view.php?id=<?= (int) $a['patient_id'] ?>"><?= e($a['patient_name']) ?></a> · <?= e($a['patient_phone']) ?></dd></div>
            <div><dt>Doctor</dt><dd><a href="<?= BASE_URL ?>/pages/admin/doctors/view.php?id=<?= (int) $a['doctor_id'] ?>"><?= e($a['doctor_name']) ?></a></dd></div>
            <div><dt>Department</dt><dd><?= e($a['department']) ?><?= $a['room'] ? ' · ' . e($a['room']) : '' ?></dd></div>
            <div><dt>Reason</dt><dd><?= e($a['reason'] ?: '—') ?></dd></div>
            <?php if ($a['status_note']): ?>
                <div><dt>Note</dt><dd><?= e($a['status_note']) ?></dd></div>
            <?php endif; ?>
        </dl>
    </div>

    <div class="card">
        <h2>Actions</h2>
        <?php if (!$canApprove && !$canReject && !$canCancel && !$canNoShow): ?>
            <p class="muted">This appointment is <?= e(str_replace('_', ' ', $a['status'])) ?>. No more changes are possible.</p>
        <?php endif; ?>

        <?php if ($canApprove): ?>
            <form method="post" action="status.php">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                <input type="hidden" name="action" value="approve">
                <button class="btn btn-primary btn-block">Approve appointment</button>
            </form>
        <?php endif; ?>

        <?php if ($canReject): ?>
            <form method="post" action="status.php" style="margin-top:18px">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                <input type="hidden" name="action" value="reject">
                <label>Reason for rejecting
                    <input name="note" maxlength="255" placeholder="e.g. Doctor is away, please choose another day" required>
                </label>
                <button class="btn btn-danger btn-block">Reject appointment</button>
            </form>
        <?php endif; ?>

        <?php if ($canCancel): ?>
            <form method="post" action="status.php" style="margin-top:18px"
                  onsubmit="return confirm('Cancel this appointment?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                <input type="hidden" name="action" value="cancel">
                <label>Cancellation note (optional)
                    <input name="note" maxlength="255" placeholder="e.g. Patient called to cancel">
                </label>
                <button class="btn btn-light btn-block">Cancel appointment</button>
            </form>
        <?php endif; ?>

        <?php if ($canNoShow): ?>
            <form method="post" action="status.php" style="margin-top:18px"
                  onsubmit="return confirm('Mark this patient as no-show?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                <input type="hidden" name="action" value="no_show">
                <button class="btn btn-light btn-block">Mark as no-show</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($a['visit_id']): ?>
    <div class="card">
        <h2>Visit record</h2>
        <p><b>Diagnosis:</b> <?= e($a['diagnosis']) ?></p>
        <p><b>Prescription:</b><br><?= nl2br(e($a['prescription'] ?: '—')) ?></p>
        <p><b>Notes:</b><br><?= nl2br(e($a['notes'] ?: '—')) ?></p>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
