<?php
// Task: View one patient: profile, appointments, visit history and lab tests

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT p.*, u.full_name, u.phone, u.is_active, u.created_at
    FROM patients p JOIN users u ON u.id = p.user_id
    WHERE p.id = ?
');
$stmt->execute([$id]);
$patient = $stmt->fetch();

if (!$patient) {
    flash('error', 'Patient not found.');
    redirect('/pages/admin/patients/index.php');
}

// All appointments of this patient
$stmt = $pdo->prepare('
    SELECT a.id, a.appointment_date, a.appointment_time, a.reason, a.status, u.full_name AS doctor_name, dep.name AS department
    FROM appointments a
    JOIN doctors d       ON d.id = a.doctor_id
    JOIN users u         ON u.id = d.user_id
    JOIN departments dep ON dep.id = d.department_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
');
$stmt->execute([$id]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Visits (history)
$stmt = $pdo->prepare('
    SELECT v.id, v.diagnosis, v.prescription, v.notes, a.appointment_date, u.full_name AS doctor_name
    FROM visits v
    JOIN appointments a ON a.id = v.appointment_id
    JOIN doctors d      ON d.id = a.doctor_id
    JOIN users u        ON u.id = d.user_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC
');
$stmt->execute([$id]);
$visits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lab tests
$stmt = $pdo->prepare('
    SELECT l.id, l.test_name, l.status, l.result, l.file_path, l.created_at
    FROM lab_results l
    JOIN visits v       ON v.id = l.visit_id
    JOIN appointments a ON a.id = v.appointment_id
    WHERE a.patient_id = ?
    ORDER BY l.created_at DESC
');
$stmt->execute([$id]);
$labs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = $patient['full_name'];
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= e($patient['full_name']) ?></h1>
        <p>Patient since <?= e(date('d M Y', strtotime($patient['created_at']))) ?></p>
    </div>
    <div class="row-actions">
        <a class="btn btn-light" href="edit.php?id=<?= (int) $id ?>">Edit details</a>
        <form method="post" action="toggle.php" class="inline"
              onsubmit="return confirm('Change the status of this patient account?')">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <button class="btn btn-light"><?= $patient['is_active'] ? 'Block account' : 'Unblock account' ?></button>
        </form>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/pages/admin/appointments/create.php?patient_id=<?= (int) $id ?>">+ Book appointment</a>
    </div>
</div>

<div class="card">
    <h2>Profile</h2>
    <dl class="details">
        <div><dt>Phone</dt><dd><?= e($patient['phone']) ?></dd></div>
        <div><dt>Gender</dt><dd><?= e(ucfirst($patient['gender'])) ?></dd></div>
        <div><dt>Date of birth</dt><dd><?= $patient['date_of_birth'] ? e(date('d M Y', strtotime($patient['date_of_birth']))) . ' (' . e(age_from_dob($patient['date_of_birth'])) . ' years)' : '—' ?></dd></div>
        <div><dt>Blood group</dt><dd><?= e($patient['blood_group'] ?: 'Unknown') ?></dd></div>
        <div><dt>Address</dt><dd><?= e($patient['address'] ?: '—') ?></dd></div>
        <div><dt>Emergency contact</dt><dd><?= e($patient['emergency_contact'] ?: '—') ?></dd></div>
        <div><dt>Account</dt><dd><?= $patient['is_active'] ? '<span class="status on">Active</span>' : '<span class="status off">Blocked</span>' ?></dd></div>
    </dl>
</div>

<div class="section section-head"><h2>Appointments</h2></div>
<div class="table-wrap">
<table class="table">
    <tr><th>Date</th><th>Doctor</th><th>Reason</th><th>Status</th><th></th></tr>
    <?php foreach ($appointments as $a): ?>
        <tr>
            <td><b><?= e(date('d M Y', strtotime($a['appointment_date']))) ?></b><br><span class="muted"><?= e(date('g:i A', strtotime($a['appointment_time']))) ?></span></td>
            <td><?= e($a['doctor_name']) ?><br><span class="muted"><?= e($a['department']) ?></span></td>
            <td><?= e($a['reason'] ?: '—') ?></td>
            <td><?= status_badge($a['status']) ?></td>
            <td class="row-actions"><a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/pages/admin/appointments/view.php?id=<?= (int) $a['id'] ?>">Open</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$appointments): ?>
        <tr><td colspan="5" class="muted">No appointments yet.</td></tr>
    <?php endif; ?>
</table>
</div>

<div class="section section-head"><h2>Visit history</h2></div>
<div class="table-wrap">
<table class="table">
    <tr><th>Date</th><th>Doctor</th><th>Diagnosis</th><th>Prescription</th><th>Notes</th></tr>
    <?php foreach ($visits as $v): ?>
        <tr>
            <td><b><?= e(date('d M Y', strtotime($v['appointment_date']))) ?></b></td>
            <td><?= e($v['doctor_name']) ?></td>
            <td><?= e($v['diagnosis']) ?></td>
            <td><?= nl2br(e($v['prescription'] ?: '—')) ?></td>
            <td><?= nl2br(e($v['notes'] ?: '—')) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$visits): ?>
        <tr><td colspan="5" class="muted">No visits recorded yet.</td></tr>
    <?php endif; ?>
</table>
</div>

<div class="section section-head"><h2>Laboratory</h2></div>
<div class="table-wrap">
<table class="table">
    <tr><th>Test</th><th>Status</th><th>Result</th><th>Ordered</th><th></th></tr>
    <?php foreach ($labs as $l): ?>
        <tr>
            <td><b><?= e($l['test_name']) ?></b></td>
            <td><?= status_badge($l['status']) ?></td>
            <td><?= e($l['result'] ?: '—') ?></td>
            <td class="muted"><?= e(date('d M Y', strtotime($l['created_at']))) ?></td>
            <td class="row-actions">
                <?php if ($l['file_path']): ?>
                    <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/pages/lab-file.php?id=<?= (int) $l['id'] ?>" target="_blank">View file</a>
                <?php endif; ?>
                <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/pages/admin/lab/edit.php?id=<?= (int) $l['id'] ?>">Record result</a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$labs): ?>
        <tr><td colspan="5" class="muted">No lab tests yet.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
