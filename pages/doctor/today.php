<?php
// Task: Show today's appointments of this doctor, in time order

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$pageTitle = "Today's Appointments";

$doctorId = my_doctor_id($pdo);

if (!$doctorId) {
    flash('error', 'Your doctor profile was not found. Please contact the administrator.');
    redirect('/index.php');
}

$stmt = $pdo->prepare("
    SELECT
        a.id,
        a.patient_id,
        a.appointment_time,
        a.reason,
        a.status,
        u.full_name AS patient_name,
        v.id AS visit_id
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users u ON u.id = p.user_id
    LEFT JOIN visits v ON v.appointment_id = a.id
    WHERE a.doctor_id = ?
      AND a.appointment_date = CURDATE()
      AND a.status NOT IN ('cancelled', 'rejected')
    ORDER BY a.appointment_time ASC
");
$stmt->execute([$doctorId]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>Today's Appointments</h1>
    <span class="chip"><i class="icon ic-calendar"></i> <?= date('l, j F Y') ?></span>
</div>

<div class="table-wrap">
<table class="table">
    <tr>
        <th>Time</th>
        <th>Patient</th>
        <th>Reason</th>
        <th>Status</th>
        <th></th>
    </tr>
    <?php foreach ($appointments as $a): ?>
        <tr>
            <td><b><?= e(date('g:i A', strtotime($a['appointment_time']))) ?></b></td>
            <td><?= e($a['patient_name']) ?></td>
            <td><?= e($a['reason'] ?: '—') ?></td>
            <td><?= status_badge($a['status']) ?></td>
            <td class="row-actions">
                <?php if ($a['status'] === 'approved'): ?>
                    <a class="btn btn-primary btn-sm"
                       href="visit.php?appointment=<?= (int) $a['id'] ?>">Record visit</a>
                    <form method="post" action="status.php" class="inline"
                          onsubmit="return confirm('Mark this appointment as no-show?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <input type="hidden" name="action" value="no_show">
                        <input type="hidden" name="back" value="today">
                        <button type="submit" class="btn btn-light btn-sm">No-show</button>
                    </form>
                <?php elseif ($a['status'] === 'pending'): ?>
                    <form method="post" action="status.php" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="back" value="today">
                        <button type="submit" class="btn btn-light btn-sm">Approve</button>
                    </form>
                <?php elseif ($a['status'] === 'completed' && !empty($a['visit_id'])): ?>
                    <a class="btn btn-light btn-sm"
                       href="lab-result.php?visit=<?= (int) $a['visit_id'] ?>">Lab tests</a>
                <?php endif; ?>
                <a class="btn btn-light btn-sm"
                   href="history.php?patient=<?= (int) $a['patient_id'] ?>">History</a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$appointments): ?>
        <tr><td colspan="5" class="muted">No appointments scheduled for today.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
