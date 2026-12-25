<?php
// Task: Log in (one page for admin, doctor and patient)
// PART 1: LOGIC

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(dashboard_path($_SESSION['role']));
}

$error = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    // 1. Find the user by phone (prepared statement)
    $stmt = $pdo->prepare('SELECT id, full_name, password_hash, role, is_active FROM users WHERE phone = ?');
    $stmt->execute([$phone]);
    $user = $stmt->fetch();

    // 2. Check the password against the saved hash
    if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = 'The phone number or password is incorrect.';   // same message for both cases
    } elseif ((int) $user['is_active'] !== 1) {
        $error = 'This account is blocked. Please contact the clinic.';
    } else {
        // 3. Success: new session ID, then remember the user
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['last_activity'] = time();

        // 4. Open the pages of the user's role
        redirect(dashboard_path($user['role']));
    }
}

// PART 2: UI
$pageTitle = 'Log in';
require __DIR__ . '/../includes/header.php';
?>
<section class="auth">
    <aside class="auth-side">
        <span class="logo-mark"><i class="icon ic-pulse"></i></span>
        <h2>Welcome back to DaryeelCare</h2>
        <p>One login for patients, doctors and the clinic admin.</p>
        <ul class="ticks">
            <li><i class="icon ic-check"></i> See your appointments</li>
            <li><i class="icon ic-check"></i> Doctors see their day</li>
            <li><i class="icon ic-check"></i> Records kept private</li>
        </ul>
    </aside>
    <div class="auth-form">
        <h1>Log in</h1>
        <p class="muted">Use your phone number and password.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <label>Phone number
                <input type="tel" name="phone" value="<?= e($phone) ?>" placeholder="0610000000" required autofocus>
            </label>
            <label>Password
                <input type="password" name="password" placeholder="Your password" required>
            </label>
            <button type="submit" class="btn btn-primary btn-block">Log in</button>
        </form>
        <p class="switch">New patient? <a href="<?= BASE_URL ?>/pages/register.php">Create an account</a></p>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
