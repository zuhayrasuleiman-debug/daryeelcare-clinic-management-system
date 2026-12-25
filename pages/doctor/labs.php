<?php
// Task: Show the lab tests this doctor ordered (waiting ones first)

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$pageTitle = 'Laboratory';

$doctorId = my_doctor_id($pdo);
if (!$doctorId) {
    flash('error', 'Your doctor profile was not found.');
    redirect('/index.php');
}

$stmt = $pdo->prepare("
    SELECT l.id, l.visit_id, l.test_name, l.status, l.result, l.file_path, l.created_at,
           a.patient_id, u.full_name AS patient_name
    FROM lab_results l
    JOIN visits v       ON v.id = l.visit_id
    JOIN appointments a ON a.id = v.appointment_id
    JOIN patients p     ON p.id = a.patient_id
    JOIN users u        ON u.id = p.user_id
    WHERE a.doctor_id = ?
    ORDER BY l.status = 'completed', l.created_at DESC
");
$stmt->execute([$doctorId]);
$labs = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Laboratory</h1>
        <p>Tests you ordered. Waiting tests are shown first.</p>
    </div>
</div>

<div class="table-wrap">
<table class="table">
    <tr><th>Test</th><th>Patient</th><th>Ordered</th><th>Status</th><th>Result</th><th></th></tr>
    <?php foreach ($labs as $l): ?>
        <tr>
            <td><b><?= e($l['test_name']) ?></b></td>
            <td><a href="history.php?patient=<?= (int) $l['patient_id'] ?>"><?= e($l['patient_name']) ?></a></td>
            <td class="muted"><?= e(date('d M Y', strtotime($l['created_at']))) ?></td>
            <td><?= status_badge($l['status']) ?></td>
            <td><?= e($l['result'] ?: '—') ?></td>
            <td class="row-actions">
                <?php if ($l['file_path']): ?>
                    <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/pages/lab-file.php?id=<?= (int) $l['id'] ?>" target="_blank">File</a>
                <?php endif; ?>
                <a class="btn <?= $l['status'] === 'pending' ? 'btn-primary' : 'btn-light' ?> btn-sm" href="lab-edit.php?id=<?= (int) $l['id'] ?>">
                    <?= $l['status'] === 'pending' ? 'Record result' : 'Edit' ?>
                </a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$labs): ?>
        <tr><td colspan="6" class="muted">You have not ordered any lab tests yet.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
