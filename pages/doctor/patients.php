<?php
// Task: Show the patients of this doctor

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$pageTitle = 'My Patients';

$doctorId = my_doctor_id($pdo);
if (!$doctorId) {
    flash('error', 'Your doctor profile was not found.');
    redirect('/index.php');
}

// GROUP BY: one row per patient, with the number of visits and the last appointment date
$stmt = $pdo->prepare("
    SELECT p.id, p.gender, p.date_of_birth, p.blood_group, u.full_name, u.phone,
           SUM(a.status = 'completed') AS visit_count,
           MAX(a.appointment_date) AS last_date
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users u    ON u.id = p.user_id
    WHERE a.doctor_id = ?
    GROUP BY p.id, p.gender, p.date_of_birth, p.blood_group, u.full_name, u.phone
    ORDER BY u.full_name
");
$stmt->execute([$doctorId]);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>My Patients</h1>
        <p>Patients who booked with you. Open one to see the full history.</p>
    </div>
</div>

<form class="filters" onsubmit="return false">
    <label>Quick search
        <input type="search" placeholder="Name or phone…" data-filter="patient-table">
    </label>
</form>

<div class="table-wrap">
<table class="table" id="patient-table">
    <tr><th>Name</th><th>Phone</th><th>Gender</th><th>Age</th><th>Blood group</th><th>Visits with you</th><th>Last appointment</th><th></th></tr>
    <?php foreach ($patients as $p): ?>
        <tr data-row>
            <td><b><?= e($p['full_name']) ?></b></td>
            <td><?= e($p['phone']) ?></td>
            <td><?= e(ucfirst($p['gender'])) ?></td>
            <td><?= e(age_from_dob($p['date_of_birth'])) ?></td>
            <td><?= e($p['blood_group'] ?: '—') ?></td>
            <td><?= (int) $p['visit_count'] ?></td>
            <td><?= e(date('d M Y', strtotime($p['last_date']))) ?></td>
            <td class="row-actions"><a class="btn btn-light btn-sm" href="history.php?patient=<?= (int) $p['id'] ?>">History</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$patients): ?>
        <tr><td colspan="8" class="muted">No patients yet.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
