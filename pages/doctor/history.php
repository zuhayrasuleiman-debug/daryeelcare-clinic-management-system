<?php
// Task: Show the history of one patient (history.php?patient=...)

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$pageTitle = 'Patient History';

$doctorId = my_doctor_id($pdo);

if (!$doctorId) {
    flash('error', 'Your doctor profile was not found.');
    redirect('/index.php');
}

$patientId = filter_var($_GET['patient'] ?? '', FILTER_VALIDATE_INT);

if (!$patientId || $patientId < 1) {
    flash('error', 'Invalid patient selected.');
    redirect('/pages/doctor/patients.php');
}

// Only allow viewing patients who have at least one appointment with THIS doctor
$stmt = $pdo->prepare("
    SELECT id FROM appointments
    WHERE patient_id = ? AND doctor_id = ?
    LIMIT 1
");
$stmt->execute([$patientId, $doctorId]);
if (!$stmt->fetch()) {
    flash('error', 'You do not have permission to view this patient\'s history.');
    redirect('/pages/doctor/patients.php');
}

$stmt = $pdo->prepare("
    SELECT p.*, u.full_name, u.phone
    FROM patients p
    JOIN users u ON u.id = p.user_id
    WHERE p.id = ?
");
$stmt->execute([$patientId]);
$patient = $stmt->fetch();

// All visits of the patient (also with other doctors, so the doctor sees the whole picture)
$stmt = $pdo->prepare("
    SELECT
        v.id AS visit_id,
        a.appointment_date,
        a.appointment_time,
        a.doctor_id,
        v.diagnosis,
        v.prescription,
        v.notes,
        u.full_name AS doctor_name
    FROM visits v
    JOIN appointments a ON a.id = v.appointment_id
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users u ON u.id = d.user_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$stmt->execute([$patientId]);
$visits = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT l.test_name, l.status, l.result, l.created_at
    FROM lab_results l
    JOIN visits v ON v.id = l.visit_id
    JOIN appointments a ON a.id = v.appointment_id
    WHERE a.patient_id = ?
    ORDER BY l.created_at DESC
");
$stmt->execute([$patientId]);
$labs = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <h1>History: <?= e($patient['full_name']) ?></h1>
    <a class="btn btn-light" href="patients.php">My patients</a>
</div>

<div class="card">
    <dl class="details">
        <div><dt>Phone</dt><dd><?= e($patient['phone']) ?></dd></div>
        <div><dt>Gender</dt><dd><?= e(ucfirst($patient['gender'])) ?></dd></div>
        <div><dt>Age</dt><dd><?= e(age_from_dob($patient['date_of_birth'])) ?></dd></div>
        <div><dt>Blood group</dt><dd><?= e($patient['blood_group'] ?: 'Unknown') ?></dd></div>
        <div><dt>Address</dt><dd><?= e($patient['address'] ?: '—') ?></dd></div>
        <div><dt>Emergency contact</dt><dd><?= e($patient['emergency_contact'] ?: '—') ?></dd></div>
    </dl>
</div>

<div class="section section-head"><h2>Visits</h2></div>
<div class="table-wrap">
<table class="table">
    <tr>
        <th>Date</th>
        <th>Doctor</th>
        <th>Diagnosis</th>
        <th>Prescription</th>
        <th>Notes</th>
        <th></th>
    </tr>
    <?php foreach ($visits as $visit): ?>
        <tr>
            <td>
                <b><?= e(date('d M Y', strtotime($visit['appointment_date']))) ?></b><br>
                <span class="muted"><?= e(date('g:i A', strtotime($visit['appointment_time']))) ?></span>
            </td>
            <td><?= e($visit['doctor_name']) ?></td>
            <td><?= e($visit['diagnosis']) ?></td>
            <td><?= nl2br(e($visit['prescription'] ?: '—')) ?></td>
            <td><?= nl2br(e($visit['notes'] ?: '—')) ?></td>
            <td class="row-actions">
                <?php if ((int) $visit['doctor_id'] === (int) $doctorId): ?>
                    <a class="btn btn-light btn-sm" href="lab-result.php?visit=<?= (int) $visit['visit_id'] ?>">Lab tests</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$visits): ?>
        <tr><td colspan="6" class="muted">No past visits recorded for this patient yet.</td></tr>
    <?php endif; ?>
</table>
</div>

<div class="section section-head"><h2>Lab tests</h2></div>
<div class="table-wrap">
<table class="table">
    <tr><th>Test</th><th>Status</th><th>Result</th><th>Ordered</th></tr>
    <?php foreach ($labs as $l): ?>
        <tr>
            <td><b><?= e($l['test_name']) ?></b></td>
            <td><?= status_badge($l['status']) ?></td>
            <td><?= e($l['result'] ?: '—') ?></td>
            <td class="muted"><?= e(date('d M Y', strtotime($l['created_at']))) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$labs): ?>
        <tr><td colspan="4" class="muted">No lab tests yet.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
