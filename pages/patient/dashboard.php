<?php
// Task: Patient dashboard

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

$pageTitle = 'My Dashboard';

$user = current_user();
$patientId = my_patient_id($pdo);

if (!$patientId) {
    flash('error', 'Your patient profile was not found. Please contact the administrator.');
    redirect('/index.php');
}

// The next appointment that is still coming (pending or approved)
$stmt = $pdo->prepare("
    SELECT a.appointment_date, a.appointment_time, a.status, u.full_name AS doctor_name, dep.name AS department, d.room
    FROM appointments a
    JOIN doctors d       ON d.id = a.doctor_id
    JOIN users u         ON u.id = d.user_id
    JOIN departments dep ON dep.id = d.department_id
    WHERE a.patient_id = ? AND a.status IN ('pending', 'approved')
      AND TIMESTAMP(a.appointment_date, a.appointment_time) >= NOW()
    ORDER BY a.appointment_date, a.appointment_time
    LIMIT 1
");
$stmt->execute([$patientId]);
$next = $stmt->fetch();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = 'completed'");
$stmt->execute([$patientId]);
$visitCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM lab_results l
    JOIN visits v ON v.id = l.visit_id
    JOIN appointments a ON a.id = v.appointment_id
    WHERE a.patient_id = ? AND l.status = 'completed'
");
$stmt->execute([$patientId]);
$labCount = (int) $stmt->fetchColumn();

require __DIR__ . '/../../includes/header.php';
?>
<section class="welcome">
    <div>
        <p class="eyebrow">My dashboard</p>
        <h1>Welcome, <?= e($user['name']) ?></h1>
        <p>You are logged in as <b>patient</b>. Your pages are listed below.</p>
    </div>
    <span class="chip"><i class="icon ic-calendar"></i> <?= date('l, j F Y') ?></span>
</section>

<div class="section grid-2col">
    <div class="card">
        <p class="eyebrow">Next appointment</p>
        <?php if ($next): ?>
            <div class="appt-top" style="margin-top:12px">
                <span class="icon-box"><i class="icon ic-calendar"></i></span>
                <div>
                    <small><?= e(date('l, d M Y', strtotime($next['appointment_date']))) ?></small>
                    <b><?= e(date('g:i A', strtotime($next['appointment_time']))) ?></b>
                </div>
                <span style="margin-left:auto"><?= status_badge($next['status']) ?></span>
            </div>
            <div class="appt-doc">
                <span class="avatar"><?= e(strtoupper(substr(str_replace('Dr. ', '', $next['doctor_name']), 0, 1))) ?></span>
                <div><b><?= e($next['doctor_name']) ?></b><span><?= e($next['department']) ?><?= $next['room'] ? ' · ' . e($next['room']) : '' ?></span></div>
            </div>
        <?php else: ?>
            <p class="muted" style="margin-top:12px">You have no upcoming appointment.</p>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/pages/patient/book.php">Book an appointment</a>
        <?php endif; ?>
    </div>
    <div class="tiles" style="margin-top:0">
        <a class="tile stat" href="<?= BASE_URL ?>/pages/patient/history.php">
            <span class="icon-box"><i class="icon ic-clipboard"></i></span>
            <b><?= $visitCount ?></b><span>Visits</span>
        </a>
        <a class="tile stat" href="<?= BASE_URL ?>/pages/patient/labs.php">
            <span class="icon-box"><i class="icon ic-file"></i></span>
            <b><?= $labCount ?></b><span>Lab results ready</span>
        </a>
    </div>
</div>

<div class="section section-head"><h2>My clinic</h2></div>
<div class="tiles">
    <a class="tile" href="<?= BASE_URL ?>/pages/patient/book.php">
        <span class="icon-box"><i class="icon ic-calendar"></i></span>
        <b>Book appointment</b><span>Department, doctor, date, time</span><em>Open</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/patient/my-appointments.php">
        <span class="icon-box"><i class="icon ic-clock"></i></span>
        <b>My appointments</b><span>Status, upcoming and past, cancel</span><em>Open</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/patient/history.php">
        <span class="icon-box"><i class="icon ic-file"></i></span>
        <b>My history</b><span>Diagnosis, prescription, lab results</span><em>Open</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/patient/profile.php">
        <span class="icon-box"><i class="icon ic-user"></i></span>
        <b>My profile</b><span>Personal details and password</span><em>Open</em>
    </a>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
