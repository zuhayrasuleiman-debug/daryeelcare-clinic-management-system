<?php
// Task: Record or correct the result of a lab test

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Record Lab Result';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT l.*, pu.full_name AS patient_name, du.full_name AS doctor_name, v.diagnosis
    FROM lab_results l
    JOIN visits v       ON v.id = l.visit_id
    JOIN appointments a ON a.id = v.appointment_id
    JOIN patients p     ON p.id = a.patient_id
    JOIN users pu       ON pu.id = p.user_id
    JOIN doctors d      ON d.id = a.doctor_id
    JOIN users du       ON du.id = d.user_id
    WHERE l.id = ?
');
$stmt->execute([$id]);
$lab = $stmt->fetch();

if (!$lab) {
    flash('error', 'Lab test not found.');
    redirect('/pages/admin/lab/index.php');
}

$errors = [];
$result = (string) $lab['result'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $result = trim($_POST['result'] ?? '');

    if ($result === '') {
        $errors[] = 'Please write the result.';
    } elseif (mb_strlen($result) > 255) {
        $errors[] = 'The result must not be longer than 255 characters.';
    }

    $newFile = null;
    if (!$errors && isset($_FILES['lab_file'])) {
        $newFile = save_lab_file($_FILES['lab_file'], $errors);
    }

    if (!$errors) {
        // Keep the old file unless a new one was uploaded
        $stmt = $pdo->prepare("
            UPDATE lab_results
            SET result = ?, status = 'completed', file_path = COALESCE(?, file_path), result_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$result, $newFile, $id]);

        if ($newFile && $lab['file_path']) {
            delete_lab_file($lab['file_path']);   // the old file is replaced
        }
        flash('success', 'The result of "' . $lab['test_name'] . '" was saved.');
        redirect('/pages/admin/lab/index.php');
    }
    delete_lab_file($newFile);
}

require __DIR__ . '/../../../includes/header.php';
?>
<div class="card form-card">
    <h1>Record Lab Result</h1>
    <p class="muted">
        <b><?= e($lab['test_name']) ?></b> for <?= e($lab['patient_name']) ?><br>
        Ordered by <?= e($lab['doctor_name']) ?> on <?= e(date('d M Y', strtotime($lab['created_at']))) ?> · Diagnosis: <?= e($lab['diagnosis']) ?>
    </p>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <label>Result
            <input name="result" maxlength="255" value="<?= e($result) ?>" placeholder="e.g. Negative / Haemoglobin 12.5 g/dL" required>
        </label>
        <label>Lab file (optional — PDF, JPG or PNG, max 5 MB)
            <input type="file" name="lab_file" accept=".pdf,.jpg,.jpeg,.png">
        </label>
        <?php if ($lab['file_path']): ?>
            <p class="muted">A file is already saved: <a href="<?= BASE_URL ?>/pages/lab-file.php?id=<?= (int) $id ?>" target="_blank">view it</a>. A new file replaces it.</p>
        <?php endif; ?>
        <button class="btn btn-primary">Save result</button>
        <a class="btn btn-light" href="index.php">Cancel</a>
    </form>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
