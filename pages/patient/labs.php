<?php
// Task: Show the patient's lab tests

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

$pageTitle = 'Lab Results';

$patientId = my_patient_id($pdo);
if (!$patientId) {
    flash('error', 'Your patient profile was not found.');
    redirect('/index.php');
}

$stmt = $pdo->prepare("
    SELECT l.id, l.test_name, l.status, l.result, l.file_path, l.created_at, l.result_at,
           a.appointment_date, u.full_name AS doctor_name
    FROM lab_results l
    JOIN visits v       ON v.id = l.visit_id
    JOIN appointments a ON a.id = v.appointment_id
    JOIN doctors d      ON d.id = a.doctor_id
    JOIN users u        ON u.id = d.user_id
    WHERE a.patient_id = ?
    ORDER BY l.created_at DESC, l.id DESC
");
$stmt->execute([$patientId]);
$labs = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Lab Results</h1>
        <p>Tests your doctors ordered. A test shows "Pending" until the result is ready.</p>
    </div>
    <a class="btn btn-light" href="history.php">Visit history</a>
</div>

<div class="table-wrap">
<table class="table">
    <tr><th>Test</th><th>Visit</th><th>Status</th><th>Result</th><th>File</th></tr>
    <?php foreach ($labs as $l): ?>
        <tr>
            <td><b><?= e($l['test_name']) ?></b></td>
            <td><?= e(date('d M Y', strtotime($l['appointment_date']))) ?><br><span class="muted"><?= e($l['doctor_name']) ?></span></td>
            <td><?= status_badge($l['status']) ?></td>
            <td><?= e($l['result'] ?: 'Waiting for the lab') ?><?php if ($l['result_at']): ?><br><span class="muted"><?= e(date('d M Y', strtotime($l['result_at']))) ?></span><?php endif; ?></td>
            <td>
                <?php if ($l['file_path']): ?>
                    <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/pages/lab-file.php?id=<?= (int) $l['id'] ?>" target="_blank">View file</a>
                <?php else: ?>
                    <span class="muted">No file</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$labs): ?>
        <tr><td colspan="5" class="muted">You don't have any lab tests yet.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
