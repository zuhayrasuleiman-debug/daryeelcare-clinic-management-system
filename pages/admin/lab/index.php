<?php
// Task: Manage lab tests (waiting ones first)

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Laboratory';

$status = $_GET['status'] ?? '';

$sql = "SELECT l.id, l.test_name, l.status, l.result, l.file_path, l.created_at, l.result_at,
               p.id AS patient_id, pu.full_name AS patient_name, du.full_name AS doctor_name
        FROM lab_results l
        JOIN visits v       ON v.id = l.visit_id
        JOIN appointments a ON a.id = v.appointment_id
        JOIN patients p     ON p.id = a.patient_id
        JOIN users pu       ON pu.id = p.user_id
        JOIN doctors d      ON d.id = a.doctor_id
        JOIN users du       ON du.id = d.user_id";
$params = [];
if (in_array($status, ['pending', 'completed'], true)) {
    $sql .= ' WHERE l.status = ?';
    $params[] = $status;
}
$sql .= " ORDER BY l.status = 'completed', l.created_at DESC";   // pending first

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$labs = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Laboratory</h1>
        <p>Tests are ordered by doctors during a visit. Record the result when it is ready.</p>
    </div>
</div>

<form method="get" class="filters">
    <label>Status
        <select name="status" onchange="this.form.submit()">
            <option value="">All tests</option>
            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Waiting for result</option>
            <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
        </select>
    </label>
    <label>Quick search
        <input type="search" placeholder="Test, patient, doctor…" data-filter="lab-table">
    </label>
</form>

<div class="table-wrap">
<table class="table" id="lab-table">
    <tr><th>Test</th><th>Patient</th><th>Doctor</th><th>Ordered</th><th>Status</th><th>Result</th><th></th></tr>
    <?php foreach ($labs as $l): ?>
        <tr data-row>
            <td><b><?= e($l['test_name']) ?></b></td>
            <td><a href="<?= BASE_URL ?>/pages/admin/patients/view.php?id=<?= (int) $l['patient_id'] ?>"><?= e($l['patient_name']) ?></a></td>
            <td><?= e($l['doctor_name']) ?></td>
            <td class="muted"><?= e(date('d M Y', strtotime($l['created_at']))) ?></td>
            <td><?= status_badge($l['status']) ?></td>
            <td><?= e($l['result'] ?: '—') ?></td>
            <td class="row-actions">
                <?php if ($l['file_path']): ?>
                    <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/pages/lab-file.php?id=<?= (int) $l['id'] ?>" target="_blank">File</a>
                <?php endif; ?>
                <a class="btn <?= $l['status'] === 'pending' ? 'btn-primary' : 'btn-light' ?> btn-sm" href="edit.php?id=<?= (int) $l['id'] ?>">
                    <?= $l['status'] === 'pending' ? 'Record result' : 'Edit' ?>
                </a>
                <?php if ($l['status'] === 'pending'): ?>
                    <form method="post" action="delete.php" class="inline"
                          onsubmit="return confirm('Delete this lab test?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$labs): ?>
        <tr><td colspan="7" class="muted">No lab tests found.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
