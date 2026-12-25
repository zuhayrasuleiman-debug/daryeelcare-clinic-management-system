<?php
// Task: Show the doctor's upcoming and past appointments

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$pageTitle = 'My Appointments';

$doctorId = my_doctor_id($pdo);
if (!$doctorId) {
    flash('error', 'Your doctor profile was not found. Please contact the administrator.');
    redirect('/index.php');
}

// Upcoming: today and later, still pending or approved
$stmt = $pdo->prepare("
    SELECT a.id, a.patient_id, a.appointment_date, a.appointment_time, a.reason, a.status, u.full_name AS patient_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users u    ON u.id = p.user_id
    WHERE a.doctor_id = ? AND a.appointment_date >= CURDATE() AND a.status IN ('pending', 'approved')
    ORDER BY a.appointment_date, a.appointment_time
");
$stmt->execute([$doctorId]);
$upcoming = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Past: the last 30 finished appointments
$stmt = $pdo->prepare("
    SELECT a.id, a.patient_id, a.appointment_date, a.appointment_time, a.reason, a.status, u.full_name AS patient_name, v.id AS visit_id
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users u    ON u.id = p.user_id
    LEFT JOIN visits v ON v.appointment_id = a.id
    WHERE a.doctor_id = ? AND (a.appointment_date < CURDATE() OR a.status NOT IN ('pending', 'approved'))
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 30
");
$stmt->execute([$doctorId]);
$past = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>My Appointments</h1>
        <p>Approve new requests, or reject them with a reason the patient will see.</p>
    </div>
</div>

<div class="table-wrap">
<table class="table">
    <tr><th>Date</th><th>Patient</th><th>Reason</th><th>Status</th><th></th></tr>
    <?php foreach ($upcoming as $a): ?>
        <tr>
            <td><b><?= e(date('D d M Y', strtotime($a['appointment_date']))) ?></b><br><span class="muted"><?= e(date('g:i A', strtotime($a['appointment_time']))) ?></span></td>
            <td><a href="history.php?patient=<?= (int) $a['patient_id'] ?>"><?= e($a['patient_name']) ?></a></td>
            <td><?= e($a['reason'] ?: '—') ?></td>
            <td><?= status_badge($a['status']) ?></td>
            <td class="row-actions">
                <?php if ($a['status'] === 'pending'): ?>
                    <form method="post" action="status.php" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="back" value="appointments">
                        <button class="btn btn-primary btn-sm">Approve</button>
                    </form>
                    <form method="post" action="status.php" class="inline"
                          onsubmit="var r = prompt('Why are you rejecting this appointment?'); if (!r) return false; this.note.value = r; return true;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="back" value="appointments">
                        <input type="hidden" name="note" value="">
                        <button class="btn btn-danger btn-sm">Reject</button>
                    </form>
                <?php elseif ($a['appointment_date'] === date('Y-m-d')): ?>
                    <a class="btn btn-light btn-sm" href="visit.php?appointment=<?= (int) $a['id'] ?>">Record visit</a>
                <?php else: ?>
                    <span class="muted">—</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$upcoming): ?>
        <tr><td colspan="5" class="muted">No upcoming appointments.</td></tr>
    <?php endif; ?>
</table>
</div>

<div class="section section-head"><h2>Past appointments</h2></div>
<div class="table-wrap">
<table class="table">
    <tr><th>Date</th><th>Patient</th><th>Reason</th><th>Status</th><th></th></tr>
    <?php foreach ($past as $a): ?>
        <tr>
            <td><b><?= e(date('d M Y', strtotime($a['appointment_date']))) ?></b><br><span class="muted"><?= e(date('g:i A', strtotime($a['appointment_time']))) ?></span></td>
            <td><a href="history.php?patient=<?= (int) $a['patient_id'] ?>"><?= e($a['patient_name']) ?></a></td>
            <td><?= e($a['reason'] ?: '—') ?></td>
            <td><?= status_badge($a['status']) ?></td>
            <td class="row-actions">
                <?php if ($a['visit_id']): ?>
                    <a class="btn btn-light btn-sm" href="lab-result.php?visit=<?= (int) $a['visit_id'] ?>">Lab tests</a>
                <?php elseif ($a['status'] === 'approved'): ?>
                    <a class="btn btn-light btn-sm" href="visit.php?appointment=<?= (int) $a['id'] ?>">Record visit</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$past): ?>
        <tr><td colspan="5" class="muted">No past appointments yet.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
