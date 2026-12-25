<?php
// Task: View one doctor: details, working days and upcoming appointments

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT d.*, u.full_name, u.phone, u.email, u.is_active, u.created_at, dep.name AS department
    FROM doctors d
    JOIN users u         ON u.id = d.user_id
    JOIN departments dep ON dep.id = d.department_id
    WHERE d.id = ?
');
$stmt->execute([$id]);
$doctor = $stmt->fetch();

if (!$doctor) {
    flash('error', 'Doctor not found.');
    redirect('/pages/admin/doctors/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM doctor_schedules WHERE doctor_id = ? ORDER BY day_of_week');
$stmt->execute([$id]);
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT a.id, a.appointment_date, a.appointment_time, a.reason, a.status, u.full_name AS patient_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users u    ON u.id = p.user_id
    WHERE a.doctor_id = ? AND a.appointment_date >= CURDATE() AND a.status IN ('pending', 'approved')
    ORDER BY a.appointment_date, a.appointment_time
");
$stmt->execute([$id]);
$upcoming = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'completed'");
$stmt->execute([$id]);
$visitCount = (int) $stmt->fetchColumn();

$days = day_names();
$pageTitle = $doctor['full_name'];
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= e($doctor['full_name']) ?></h1>
        <p><?= e($doctor['department']) ?><?= $doctor['specialization'] ? ' · ' . e($doctor['specialization']) : '' ?></p>
    </div>
    <div class="row-actions">
        <a class="btn btn-light" href="index.php">All doctors</a>
        <a class="btn btn-primary" href="edit.php?id=<?= (int) $id ?>">Edit doctor</a>
    </div>
</div>

<div class="grid-2col">
    <div class="card">
        <h2>Details</h2>
        <dl class="details">
            <div><dt>Phone</dt><dd><?= e($doctor['phone']) ?></dd></div>
            <div><dt>Email</dt><dd><?= e($doctor['email'] ?: '—') ?></dd></div>
            <div><dt>Room</dt><dd><?= e($doctor['room'] ?: '—') ?></dd></div>
            <div><dt>Status</dt><dd><?= $doctor['is_active'] ? '<span class="status on">Active</span>' : '<span class="status off">Inactive</span>' ?></dd></div>
            <div><dt>Visits completed</dt><dd><?= $visitCount ?></dd></div>
            <div><dt>Added on</dt><dd><?= e(date('d M Y', strtotime($doctor['created_at']))) ?></dd></div>
        </dl>
    </div>
    <div class="card">
        <div class="page-head" style="margin-bottom:8px">
            <h2 style="margin:0">Working days</h2>
            <a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/pages/admin/schedules/create.php?doctor_id=<?= (int) $id ?>">+ Add day</a>
        </div>
        <div class="table-wrap">
        <table class="table">
            <tr><th>Day</th><th>Hours</th><th>Slot</th><th></th></tr>
            <?php foreach ($schedules as $s): ?>
                <tr>
                    <td><b><?= e($days[(int) $s['day_of_week']]) ?></b></td>
                    <td><?= e(substr($s['start_time'], 0, 5)) ?> – <?= e(substr($s['end_time'], 0, 5)) ?></td>
                    <td><?= (int) $s['slot_minutes'] ?> min</td>
                    <td class="row-actions"><a class="btn btn-light btn-sm" href="<?= BASE_URL ?>/pages/admin/schedules/edit.php?id=<?= (int) $s['id'] ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$schedules): ?>
                <tr><td colspan="4" class="muted">No working days yet. Patients cannot book this doctor until you add one.</td></tr>
            <?php endif; ?>
        </table>
        </div>
    </div>
</div>

<div class="section section-head"><h2>Upcoming appointments</h2></div>
<div class="table-wrap">
<table class="table">
    <tr><th>Date</th><th>Time</th><th>Patient</th><th>Reason</th><th>Status</th></tr>
    <?php foreach ($upcoming as $a): ?>
        <tr>
            <td><b><?= e(date('D d M Y', strtotime($a['appointment_date']))) ?></b></td>
            <td><?= e(date('g:i A', strtotime($a['appointment_time']))) ?></td>
            <td><?= e($a['patient_name']) ?></td>
            <td><?= e($a['reason'] ?: '—') ?></td>
            <td><?= status_badge($a['status']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$upcoming): ?>
        <tr><td colspan="5" class="muted">No upcoming appointments.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
