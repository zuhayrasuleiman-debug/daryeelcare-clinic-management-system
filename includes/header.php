<?php
// includes/header.php
// The top of every page: <head>, logo and navigation. The menu changes with the user's role.
require_once __DIR__ . '/auth.php';
$user = current_user();
$pageTitle = $pageTitle ?? APP_NAME;

// The links of the second menu bar, one list for each role
$menus = [
    'admin' => [
        'Dashboard'    => '/pages/admin/dashboard.php',
        'Appointments' => '/pages/admin/appointments/index.php',
        'Patients'     => '/pages/admin/patients/index.php',
        'Doctors'      => '/pages/admin/doctors/index.php',
        'Departments'  => '/pages/admin/departments/index.php',
        'Schedules'    => '/pages/admin/schedules/index.php',
        'Visits'       => '/pages/admin/visits/index.php',
        'Laboratory'   => '/pages/admin/lab/index.php',
    ],
    'doctor' => [
        'Dashboard'    => '/pages/doctor/dashboard.php',
        'Today'        => '/pages/doctor/today.php',
        'Appointments' => '/pages/doctor/appointments.php',
        'My patients'  => '/pages/doctor/patients.php',
        'Laboratory'   => '/pages/doctor/labs.php',
        'My schedule'  => '/pages/doctor/schedule.php',
    ],
    'patient' => [
        'Dashboard'        => '/pages/patient/dashboard.php',
        'Book appointment' => '/pages/patient/book.php',
        'My appointments'  => '/pages/patient/my-appointments.php',
        'Visit history'    => '/pages/patient/history.php',
        'Lab results'      => '/pages/patient/labs.php',
        'My profile'       => '/pages/patient/profile.php',
    ],
];
$currentPath = substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(BASE_URL));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <script src="<?= BASE_URL ?>/assets/js/app.js" defer></script>
</head>
<body>
<header class="topbar">
    <a class="logo" href="<?= BASE_URL ?>/index.php">
        <span class="logo-mark"><i class="icon ic-pulse"></i></span> <?= APP_NAME ?>
    </a>
    <nav>
        <?php if ($user): ?>
            <span class="who">
                <span class="avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
                <span><?= e($user['name']) ?></span>
                <span class="badge badge-<?= e($user['role']) ?>"><?= e($user['role']) ?></span>
            </span>
            <form method="post" action="<?= BASE_URL ?>/pages/logout.php" class="inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-light"><i class="icon ic-logout"></i> Log out</button>
            </form>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/index.php">Home</a>
            <a href="<?= BASE_URL ?>/pages/login.php">Log in</a>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/pages/register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>
<?php if ($user && isset($menus[$user['role']])): ?>
    <nav class="subnav">
        <?php foreach ($menus[$user['role']] as $label => $path): ?>
            <?php $folder = dirname($path); ?>
            <?php $active = $currentPath === $path || ($folder !== '/pages/' . $user['role'] && str_starts_with($currentPath, $folder . '/')); ?>
            <a href="<?= BASE_URL . $path ?>" class="<?= $active ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>
<main class="container">
    <?= show_flash() ?>
