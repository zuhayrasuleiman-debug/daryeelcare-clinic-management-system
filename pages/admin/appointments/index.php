<?php
// Task: Manage appointments (list with filters for status, doctor and date)

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Manage Appointments';

$statuses = ['pending', 'approved', 'rejected', 'cancelled', 'completed', 'no_show'];

$status   = $_GET['status'] ?? '';
$doctorId = filter_var($_GET['doctor'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$date     = $_GET['date'] ?? '';

// Build the WHERE part step by step. Every value goes in as a ? parameter.
$where = [];
$params = [];
if (in_array($status, $statuses, true)) {
    $where[] = 'a.status = ?';
    $params[] = $status;
}
if ($doctorId) {
    $where[] = 'a.doctor_id = ?';
    $params[] = $doctorId;
}
if ($date !== '' && valid_date($date)) {
    $where[] = 'a.appointment_date = ?';
    $params[] = $date;
}

$sql = 'SELECT a.id, a.appointment_date, a.appointment_time, a.reason, a.status,
               pu.full_name AS patient_name, du.full_name AS doctor_name, dep.name AS department
        FROM appointments a
        JOIN patients p      ON p.id = a.patient_id
        JOIN users pu        ON pu.id = p.user_id
        JOIN doctors d       ON d.id = a.doctor_id
        JOIN users du        ON du.id = d.user_id
        JOIN departments dep ON dep.id = d.department_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY a.appointment_date DESC, a.appointment_time DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$doctors = $pdo->query('SELECT d.id, u.full_name FROM doctors d JOIN users u ON u.id = d.user_id ORDER BY u.full_name')->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Manage Appointments</h1>
        <p>Approve new requests, assign doctors and follow every booking.</p>
    </div>
    <a class="btn btn-primary" href="create.php">+ Book appointment</a>
</div>

<form method="get" class="filters">
    <label>Status
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $s): ?>
                <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $s))) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Doctor
        <select name="doctor">
            <option value="">All doctors</option>
            <?php foreach ($doctors as $doc): ?>
                <option value="<?= $doc['id'] ?>" <?= $doctorId == $doc['id'] ? 'selected' : '' ?>><?= e($doc['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Date
        <input type="date" name="date" value="<?= e($date) ?>">
    </label>
    <button class="btn btn-light">Filter</button>
    <a class="btn btn-light" href="index.php">Clear</a>
</form>

<div class="table-wrap">
<table class="table">
    <tr><th>Date</th><th>Patient</th><th>Doctor</th><th>Reason</th><th>Status</th><th></th></tr>
    <?php foreach ($appointments as $a): ?>
        <tr>
            <td><b><?= e(date('d M Y', strtotime($a['appointment_date']))) ?></b><br><span class="muted"><?= e(date('g:i A', strtotime($a['appointment_time']))) ?></span></td>
            <td><?= e($a['patient_name']) ?></td>
            <td><?= e($a['doctor_name']) ?><br><span class="muted"><?= e($a['department']) ?></span></td>
            <td><?= e($a['reason'] ?: '—') ?></td>
            <td><?= status_badge($a['status']) ?></td>
            <td class="row-actions">
                <?php if ($a['status'] === 'pending'): ?>
                    <form method="post" action="status.php" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="back" value="list">
                        <button class="btn btn-primary btn-sm">Approve</button>
                    </form>
                <?php endif; ?>
                <a class="btn btn-light btn-sm" href="view.php?id=<?= (int) $a['id'] ?>">Open</a>
                <?php if (in_array($a['status'], ['pending', 'approved'], true)): ?>
                    <a class="btn btn-light btn-sm" href="edit.php?id=<?= (int) $a['id'] ?>">Edit</a>
                <?php endif; ?>
                <?php if (in_array($a['status'], ['cancelled', 'rejected'], true)): ?>
                    <form method="post" action="delete.php" class="inline"
                          onsubmit="return confirm('Delete this appointment?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$appointments): ?>
        <tr><td colspan="6" class="muted">No appointments match this filter.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
