<?php
// Task: Doctor dashboard

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$pageTitle = 'Doctor Dashboard';

$user = current_user();
$doctorId = my_doctor_id($pdo);

if (!$doctorId) {
    flash('error', 'Your doctor profile was not found. Please contact the administrator.');
    redirect('/index.php');
}

// Numbers for the tiles (prepared statements because they use the doctor's id)
function doctor_count(PDO $pdo, string $sql, int $doctorId): int
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$doctorId]);
    return (int) $stmt->fetchColumn();
}

$todayCount = doctor_count($pdo, "SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = CURDATE() AND status IN ('approved', 'completed', 'no_show')", $doctorId);
$waitingToday = doctor_count($pdo, "SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = CURDATE() AND status = 'approved'", $doctorId);
$pendingCount = doctor_count($pdo, "SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date >= CURDATE() AND status = 'pending'", $doctorId);
$labCount = doctor_count($pdo, "
    SELECT COUNT(*) FROM lab_results l
    JOIN visits v ON v.id = l.visit_id
    JOIN appointments a ON a.id = v.appointment_id
    WHERE a.doctor_id = ? AND l.status = 'pending'", $doctorId);

// The next appointments (today and later)
$stmt = $pdo->prepare("
    SELECT a.appointment_date, a.appointment_time, a.reason, a.status, u.full_name AS patient_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users u    ON u.id = p.user_id
    WHERE a.doctor_id = ? AND a.status IN ('pending', 'approved')
      AND TIMESTAMP(a.appointment_date, a.appointment_time) >= NOW() - INTERVAL 1 HOUR
    ORDER BY a.appointment_date, a.appointment_time
    LIMIT 6
");
$stmt->execute([$doctorId]);
$next = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../includes/header.php';
?>
<section class="welcome">
    <div>
        <p class="eyebrow">Doctor dashboard</p>
        <h1>Welcome, <?= e($user['name']) ?></h1>
        <p>You are logged in as <b>doctor</b>. Here is your day.</p>
    </div>
    <span class="chip"><i class="icon ic-calendar"></i> <?= date('l, j F Y') ?></span>
</section>

<div class="section section-head"><h2>My numbers</h2></div>
<div class="tiles">
    <a class="tile stat" href="<?= BASE_URL ?>/pages/doctor/today.php">
        <span class="icon-box"><i class="icon ic-clock"></i></span>
        <b><?= $todayCount ?></b><span>Patients today (<?= $waitingToday ?> still waiting)</span>
    </a>
    <a class="tile stat" href="<?= BASE_URL ?>/pages/doctor/appointments.php">
        <span class="icon-box"><i class="icon ic-clipboard"></i></span>
        <b><?= $pendingCount ?></b><span>Requests to approve</span>
    </a>
    <a class="tile stat" href="<?= BASE_URL ?>/pages/doctor/labs.php">
        <span class="icon-box"><i class="icon ic-file"></i></span>
        <b><?= $labCount ?></b><span>Lab tests waiting for a result</span>
    </a>
</div>

<div class="section section-head"><h2>My work</h2></div>
<div class="tiles">
    <a class="tile" href="<?= BASE_URL ?>/pages/doctor/today.php">
        <span class="icon-box"><i class="icon ic-clock"></i></span>
        <b>Today</b><span>Record visits and no-shows</span><em>Open</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/doctor/patients.php">
        <span class="icon-box"><i class="icon ic-users"></i></span>
        <b>My patients</b><span>Profiles and visit history</span><em>Open</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/doctor/schedule.php">
        <span class="icon-box"><i class="icon ic-calendar"></i></span>
        <b>My schedule</b><span>Working days and hours</span><em>Open</em>
    </a>
</div>

<div class="section section-head"><h2>Next appointments</h2></div>
<div class="table-wrap">
<table class="table">
    <tr><th>Date</th><th>Time</th><th>Patient</th><th>Reason</th><th>Status</th></tr>
    <?php foreach ($next as $a): ?>
        <tr>
            <td><b><?= $a['appointment_date'] === date('Y-m-d') ? 'Today' : e(date('D d M', strtotime($a['appointment_date']))) ?></b></td>
            <td><?= e(date('g:i A', strtotime($a['appointment_time']))) ?></td>
            <td><?= e($a['patient_name']) ?></td>
            <td><?= e($a['reason'] ?: '—') ?></td>
            <td><?= status_badge($a['status']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$next): ?>
        <tr><td colspan="5" class="muted">No upcoming appointments.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
