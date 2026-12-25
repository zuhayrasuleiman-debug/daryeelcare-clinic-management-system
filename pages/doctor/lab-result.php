<?php
// Task: Order a lab test for a visit (lab-result.php?visit=...)
// If the result is already known, the doctor can write it now; otherwise it stays "pending".

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$pageTitle = 'Lab Tests';

$doctorId = my_doctor_id($pdo);

if (!$doctorId) {
    flash('error', 'Your doctor profile was not found. Please contact the administrator.');
    redirect('/index.php');
}

$visitId = filter_var($_GET['visit'] ?? $_POST['visit_id'] ?? '', FILTER_VALIDATE_INT);

if (!$visitId || $visitId < 1) {
    flash('error', 'Invalid visit selected.');
    redirect('/pages/doctor/today.php');
}

// The visit must belong to one of THIS doctor's appointments
$stmt = $pdo->prepare("
    SELECT
        v.id,
        v.diagnosis,
        a.appointment_date,
        a.patient_id,
        u.full_name AS patient_name
    FROM visits v
    JOIN appointments a ON a.id = v.appointment_id
    JOIN patients p ON p.id = a.patient_id
    JOIN users u ON u.id = p.user_id
    WHERE v.id = ? AND a.doctor_id = ?
");
$stmt->execute([$visitId, $doctorId]);
$visit = $stmt->fetch();

if (!$visit) {
    flash('error', 'Visit not found or you do not have access to it.');
    redirect('/pages/doctor/today.php');
}

$errors = [];
$old = [
    'test_name' => '',
    'result' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $old['test_name'] = trim($_POST['test_name'] ?? '');
    $old['result'] = trim($_POST['result'] ?? '');

    if ($old['test_name'] === '') {
        $errors[] = 'Please enter the test name.';
    } elseif (mb_strlen($old['test_name']) > 100) {
        $errors[] = 'Test name must not exceed 100 characters.';
    }

    if (mb_strlen($old['result']) > 255) {
        $errors[] = 'Result must not exceed 255 characters.';
    }

    $storedFileName = null;
    if (!$errors && isset($_FILES['lab_file'])) {
        $storedFileName = save_lab_file($_FILES['lab_file'], $errors);
    }

    if (!$errors) {
        $hasResult = $old['result'] !== '';

        $stmt = $pdo->prepare("
            INSERT INTO lab_results (visit_id, test_name, status, result, file_path, result_at)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $visitId,
            $old['test_name'],
            $hasResult ? 'completed' : 'pending',
            $hasResult ? $old['result'] : null,
            $storedFileName,
            $hasResult ? date('Y-m-d H:i:s') : null,
        ]);

        flash('success', $hasResult ? 'Lab result saved.' : 'Lab test ordered. Record the result when it is ready.');
        redirect('/pages/doctor/lab-result.php?visit=' . $visitId);
    }
    delete_lab_file($storedFileName);
}

$stmt = $pdo->prepare("
    SELECT id, test_name, status, result, file_path, created_at
    FROM lab_results
    WHERE visit_id = ?
    ORDER BY created_at DESC, id DESC
");
$stmt->execute([$visitId]);
$labs = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../includes/header.php';
?>
<div class="card form-card">
    <h1>Order a Lab Test</h1>
    <p class="muted">
        <b><?= e($visit['patient_name']) ?></b> ·
        <?= e(date('d M Y', strtotime($visit['appointment_date']))) ?> ·
        Diagnosis: <?= e($visit['diagnosis']) ?>
    </p>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="visit_id" value="<?= (int) $visitId ?>">

        <label>Test name
            <input name="test_name" maxlength="100" value="<?= e($old['test_name']) ?>"
                   placeholder="e.g. Malaria RDT, Complete Blood Count" required>
        </label>

        <label>Result (leave empty if the lab has not finished yet)
            <input name="result" maxlength="255" value="<?= e($old['result']) ?>"
                   placeholder="e.g. Negative / Normal">
        </label>

        <label>Lab file (optional — PDF, JPG, or PNG, max 5 MB)
            <input type="file" name="lab_file" accept=".pdf,.jpg,.jpeg,.png">
        </label>

        <button type="submit" class="btn btn-primary">Save lab test</button>
        <a class="btn btn-light" href="today.php">Back to Today</a>
    </form>
</div>

<div class="section section-head"><h2>Lab tests of this visit</h2></div>
<div class="table-wrap">
<table class="table">
    <tr>
        <th>Test</th>
        <th>Status</th>
        <th>Result</th>
        <th>File</th>
        <th></th>
    </tr>
    <?php foreach ($labs as $lab): ?>
        <tr>
            <td><b><?= e($lab['test_name']) ?></b><br><span class="muted"><?= e(date('d M Y, g:i A', strtotime($lab['created_at']))) ?></span></td>
            <td><?= status_badge($lab['status']) ?></td>
            <td><?= e($lab['result'] ?: '—') ?></td>
            <td>
                <?php if ($lab['file_path']): ?>
                    <a class="btn btn-light btn-sm"
                       href="<?= BASE_URL ?>/pages/lab-file.php?id=<?= (int) $lab['id'] ?>"
                       target="_blank">View file</a>
                <?php else: ?>
                    <span class="muted">No file</span>
                <?php endif; ?>
            </td>
            <td class="row-actions">
                <a class="btn btn-light btn-sm" href="lab-edit.php?id=<?= (int) $lab['id'] ?>"><?= $lab['status'] === 'pending' ? 'Record result' : 'Edit' ?></a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$labs): ?>
        <tr><td colspan="5" class="muted">No lab tests for this visit yet.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
