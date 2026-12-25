<?php
// Task: Public home page

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// A logged-in user goes straight to their own dashboard.
if (is_logged_in()) {
    redirect(dashboard_path($_SESSION['role']));
}

// The departments come from the database, so a new department shows here by itself
$departments = $pdo->query('SELECT name, description FROM departments WHERE is_active = 1 ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$doctorCount = (int) $pdo->query("SELECT COUNT(*) FROM doctors d JOIN users u ON u.id = d.user_id WHERE u.is_active = 1")->fetchColumn();

$icons = ['ic-pulse', 'ic-smile', 'ic-heart', 'ic-shield', 'ic-users', 'ic-building'];

$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div>
        <span class="chip"><i class="icon ic-pulse"></i> Clinic management system</span>
        <h1>Your clinic, organised. <span>From booking to lab results.</span></h1>
        <p class="lead">Patients book a time with a doctor, the clinic approves it, doctors record the visit and lab results, and every record stays safe in one place.</p>
        <div class="actions">
            <a class="btn btn-primary btn-lg" href="<?= BASE_URL ?>/pages/register.php">Create a patient account</a>
            <a class="btn btn-light btn-lg" href="<?= BASE_URL ?>/pages/login.php">Log in</a>
        </div>
        <div class="stats">
            <div><b><?= count($departments) ?></b><span>departments</span></div>
            <div><b><?= $doctorCount ?></b><span>doctors</span></div>
            <div><b>24/7</b><span>online booking</span></div>
        </div>
    </div>
    <div class="hero-visual">
        <div class="card">
            <div class="appt-top">
                <span class="icon-box"><i class="icon ic-calendar"></i></span>
                <div><small>Next appointment</small><b>Saturday · 10:00</b></div>
                <span class="chip">Approved</span>
            </div>
            <div class="appt-doc">
                <span class="avatar">D</span>
                <div><b>Your doctor</b><span>General Medicine · Room 1</span></div>
            </div>
        </div>
        <div class="card mini">
            <span class="icon-box"><i class="icon ic-clock"></i></span>
            <div><b>Only free times are shown</b><span>No double bookings, no queue at the door.</span></div>
        </div>
        <div class="card mini">
            <span class="icon-box"><i class="icon ic-file"></i></span>
            <div><b>Visits and lab results online</b><span>Only you and your doctor can see them.</span></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <div><p class="eyebrow">Our departments</p><h2>Care for the whole family</h2></div>
    </div>
    <div class="grid3">
        <?php foreach ($departments as $i => $dep): ?>
            <div class="card feature">
                <span class="icon-box"><i class="icon <?= $icons[$i % count($icons)] ?>"></i></span>
                <h3><?= e($dep['name']) ?></h3>
                <p><?= e($dep['description']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
