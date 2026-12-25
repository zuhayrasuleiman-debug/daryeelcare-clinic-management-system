<?php
// Task: Admin dashboard

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$pageTitle = 'Admin Dashboard';

$user = current_user();

// 1. Totals for the whole clinic (no user input, so query() is safe)
$totalPatients     = (int) $pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn();
$totalDoctors      = (int) $pdo->query('SELECT COUNT(*) FROM doctors')->fetchColumn();
$totalAppointments = (int) $pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn();
$totalDepartments  = (int) $pdo->query('SELECT COUNT(*) FROM departments WHERE is_active = 1')->fetchColumn();

// 2. Today in numbers
$todayAppointments = (int) $pdo->query("
    SELECT COUNT(*) FROM appointments
    WHERE appointment_date = CURDATE() AND status IN ('approved', 'completed', 'no_show')
")->fetchColumn();

$pendingRequests = (int) $pdo->query("
    SELECT COUNT(*) FROM appointments
    WHERE status = 'pending' AND appointment_date >= CURDATE()
")->fetchColumn();

$todayVisits = (int) $pdo->query("
    SELECT COUNT(*) FROM visits WHERE DATE(created_at) = CURDATE()
")->fetchColumn();

$pendingLabs = (int) $pdo->query("SELECT COUNT(*) FROM lab_results WHERE status = 'pending'")->fetchColumn();

// 3. Recent activity: the newest appointment requests and the newest visits
$recentAppointments = $pdo->query("
    SELECT a.id, a.appointment_date, a.appointment_time, a.status, a.created_at,
           pu.full_name AS patient_name, du.full_name AS doctor_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users pu   ON pu.id = p.user_id
    JOIN doctors d  ON d.id = a.doctor_id
    JOIN users du   ON du.id = d.user_id
    ORDER BY a.created_at DESC, a.id DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

$recentVisits = $pdo->query("
    SELECT v.diagnosis, v.created_at, pu.full_name AS patient_name, du.full_name AS doctor_name
    FROM visits v
    JOIN appointments a ON a.id = v.appointment_id
    JOIN patients p ON p.id = a.patient_id
    JOIN users pu   ON pu.id = p.user_id
    JOIN doctors d  ON d.id = a.doctor_id
    JOIN users du   ON du.id = d.user_id
    ORDER BY v.created_at DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../includes/header.php';
?>
<section class="welcome">
    <div>
        <p class="eyebrow">Admin dashboard</p>
        <h1>Welcome, <?= e($user['name']) ?></h1>
        <p>You are logged in as <b>admin</b>. Manage the clinic below.</p>
    </div>
    <span class="chip"><i class="icon ic-calendar"></i> <?= date('l, j F Y') ?></span>
</section>

<div class="section section-head"><h2>Clinic totals</h2></div>
<div class="tiles">
    <a class="tile stat" href="<?= BASE_URL ?>/pages/admin/patients/index.php">
        <span class="icon-box"><i class="icon ic-user"></i></span>
        <b><?= $totalPatients ?></b><span>Patients</span>
    </a>
    <a class="tile stat" href="<?= BASE_URL ?>/pages/admin/doctors/index.php">
        <span class="icon-box"><i class="icon ic-users"></i></span>
        <b><?= $totalDoctors ?></b><span>Doctors</span>
    </a>
    <a class="tile stat" href="<?= BASE_URL ?>/pages/admin/appointments/index.php">
        <span class="icon-box"><i class="icon ic-calendar"></i></span>
        <b><?= $totalAppointments ?></b><span>Appointments (all time)</span>
    </a>
    <a class="tile stat" href="<?= BASE_URL ?>/pages/admin/departments/index.php">
        <span class="icon-box"><i class="icon ic-building"></i></span>
        <b><?= $totalDepartments ?></b><span>Active departments</span>
    </a>
</div>

<div class="section section-head"><h2>Today in numbers</h2></div>
<div class="tiles">
    <div class="tile stat">
        <span class="icon-box"><i class="icon ic-clock"></i></span>
        <b><?= $todayAppointments ?></b><span>Appointments today</span>
    </div>
    <a class="tile stat" href="<?= BASE_URL ?>/pages/admin/appointments/index.php?status=pending">
        <span class="icon-box"><i class="icon ic-clipboard"></i></span>
        <b><?= $pendingRequests ?></b><span>Requests waiting for approval</span>
    </a>
    <div class="tile stat">
        <span class="icon-box"><i class="icon ic-chart"></i></span>
        <b><?= $todayVisits ?></b><span>Visits recorded today</span>
    </div>
    <a class="tile stat" href="<?= BASE_URL ?>/pages/admin/lab/index.php?status=pending">
        <span class="icon-box"><i class="icon ic-file"></i></span>
        <b><?= $pendingLabs ?></b><span>Lab tests waiting for a result</span>
    </a>
</div>

<div class="section grid-2col">
    <div class="card">
        <h2>Newest appointment requests</h2>
        <div class="table-wrap">
        <table class="table">
            <tr><th>Patient</th><th>Doctor</th><th>Date</th><th>Status</th></tr>
            <?php foreach ($recentAppointments as $a): ?>
                <tr>
                    <td><b><?= e($a['patient_name']) ?></b></td>
                    <td><?= e($a['doctor_name']) ?></td>
                    <td><?= e(date('d M', strtotime($a['appointment_date']))) ?> · <?= e(date('g:i A', strtotime($a['appointment_time']))) ?></td>
                    <td><?= status_badge($a['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recentAppointments): ?>
                <tr><td colspan="4" class="muted">No appointments yet.</td></tr>
            <?php endif; ?>
        </table>
        </div>
    </div>
    <div class="card">
        <h2>Latest visits</h2>
        <div class="table-wrap">
        <table class="table">
            <tr><th>Patient</th><th>Doctor</th><th>Diagnosis</th><th>When</th></tr>
            <?php foreach ($recentVisits as $v): ?>
                <tr>
                    <td><b><?= e($v['patient_name']) ?></b></td>
                    <td><?= e($v['doctor_name']) ?></td>
                    <td><?= e($v['diagnosis']) ?></td>
                    <td class="muted"><?= e(date('d M', strtotime($v['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recentVisits): ?>
                <tr><td colspan="4" class="muted">No visits recorded yet.</td></tr>
            <?php endif; ?>
        </table>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
