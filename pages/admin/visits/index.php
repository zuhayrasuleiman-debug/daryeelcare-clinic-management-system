<?php
// Task: View all patient visits recorded by the doctors

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Patient Visits';

$doctorId = filter_var($_GET['doctor'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$from     = $_GET['from'] ?? '';
$to       = $_GET['to'] ?? '';

$where = [];
$params = [];
if ($doctorId) {
    $where[] = 'a.doctor_id = ?';
    $params[] = $doctorId;
}
if ($from !== '' && valid_date($from)) {
    $where[] = 'a.appointment_date >= ?';
    $params[] = $from;
}
if ($to !== '' && valid_date($to)) {
    $where[] = 'a.appointment_date <= ?';
    $params[] = $to;
}

$sql = 'SELECT v.id, v.diagnosis, v.prescription, a.id AS appointment_id, a.appointment_date, a.appointment_time,
               p.id AS patient_id, pu.full_name AS patient_name, du.full_name AS doctor_name,
               (SELECT COUNT(*) FROM lab_results l WHERE l.visit_id = v.id) AS lab_count
        FROM visits v
        JOIN appointments a ON a.id = v.appointment_id
        JOIN patients p     ON p.id = a.patient_id
        JOIN users pu       ON pu.id = p.user_id
        JOIN doctors d      ON d.id = a.doctor_id
        JOIN users du       ON du.id = d.user_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY a.appointment_date DESC, a.appointment_time DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$visits = $stmt->fetchAll(PDO::FETCH_ASSOC);

$doctors = $pdo->query('SELECT d.id, u.full_name FROM doctors d JOIN users u ON u.id = d.user_id ORDER BY u.full_name')->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Patient Visits</h1>
        <p>Doctors record a visit when they see the patient. <?= count($visits) ?> visit<?= count($visits) === 1 ? '' : 's' ?> shown.</p>
    </div>
</div>

<form method="get" class="filters">
    <label>Doctor
        <select name="doctor">
            <option value="">All doctors</option>
            <?php foreach ($doctors as $doc): ?>
                <option value="<?= $doc['id'] ?>" <?= $doctorId == $doc['id'] ? 'selected' : '' ?>><?= e($doc['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>From
        <input type="date" name="from" value="<?= e($from) ?>">
    </label>
    <label>To
        <input type="date" name="to" value="<?= e($to) ?>">
    </label>
    <button class="btn btn-light">Filter</button>
    <a class="btn btn-light" href="index.php">Clear</a>
</form>

<div class="table-wrap">
<table class="table">
    <tr><th>Date</th><th>Patient</th><th>Doctor</th><th>Diagnosis</th><th>Prescription</th><th>Lab tests</th><th></th></tr>
    <?php foreach ($visits as $v): ?>
        <tr>
            <td><b><?= e(date('d M Y', strtotime($v['appointment_date']))) ?></b><br><span class="muted"><?= e(date('g:i A', strtotime($v['appointment_time']))) ?></span></td>
            <td><a href="<?= BASE_URL ?>/pages/admin/patients/view.php?id=<?= (int) $v['patient_id'] ?>"><?= e($v['patient_name']) ?></a></td>
            <td><?= e($v['doctor_name']) ?></td>
            <td><?= e($v['diagnosis']) ?></td>
            <td><?= nl2br(e($v['prescription'] ?: '—')) ?></td>
            <td><?= (int) $v['lab_count'] ?></td>
            <td class="row-actions"><a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/pages/admin/appointments/view.php?id=<?= (int) $v['appointment_id'] ?>">Open</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$visits): ?>
        <tr><td colspan="7" class="muted">No visits found.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
