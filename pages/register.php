<?php
// Task: Register a new patient account
// PART 1: LOGIC (runs first, before any HTML)

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(dashboard_path($_SESSION['role']));
}

$errors = [];
$old = ['full_name' => '', 'phone' => '', 'gender' => '', 'date_of_birth' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    // 1. Read and clean the input
    foreach ($old as $key => $v) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // 2. Validate (never trust the user's input)
    if (mb_strlen($old['full_name']) < 3 || mb_strlen($old['full_name']) > 100) {
        $errors[] = 'Enter your full name (3 to 100 letters).';
    }
    if (!preg_match('/^0[0-9]{9}$/', $old['phone'])) {
        $errors[] = 'Enter a phone number of 10 digits, starting with 0.';
    }
    if (!in_array($old['gender'], ['male', 'female'], true)) {
        $errors[] = 'Choose your gender.';
    }
    if ($old['date_of_birth'] !== '' && (!valid_date($old['date_of_birth']) || $old['date_of_birth'] > date('Y-m-d'))) {
        $errors[] = 'Enter a valid date of birth (not in the future).';
    }
    if (mb_strlen($old['address']) > 150) {
        $errors[] = 'The address is too long.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'The password must have at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords are not the same.';
    }

    // 3. Is the phone number already registered?
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE phone = ?');
        $stmt->execute([$old['phone']]);
        if ($stmt->fetch()) {
            $errors[] = 'This phone number already has an account. Please log in.';
        }
    }

    // 4. Save: one row in users + one row in patients, together (transaction)
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO users (full_name, phone, password_hash, role) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $old['full_name'],
                $old['phone'],
                password_hash($password, PASSWORD_DEFAULT),   // never save the real password
                'patient',
            ]);
            $userId = $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO patients (user_id, gender, date_of_birth, address) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $old['gender'],
                $old['date_of_birth'] ?: null,
                $old['address'] ?: null,
            ]);

            $pdo->commit();
            flash('success', 'Your account is ready. Please log in.');
            redirect('/pages/login.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Something went wrong. Please try again.';
        }
    }
}

// PART 2: UI (HTML)
$pageTitle = 'Register';
require __DIR__ . '/../includes/header.php';
?>
<section class="auth wide">
    <aside class="auth-side">
        <span class="logo-mark"><i class="icon ic-pulse"></i></span>
        <h2>Create your patient account</h2>
        <p>It takes one minute. Then you can book a doctor online.</p>
        <ul class="ticks">
            <li><i class="icon ic-check"></i> Book a fixed time</li>
            <li><i class="icon ic-check"></i> Cancel when plans change</li>
            <li><i class="icon ic-check"></i> See your visit history</li>
        </ul>
    </aside>
    <div class="auth-form">
        <h1>Register</h1>
        <p class="muted">Doctors and staff are added by the clinic admin.</p>

        <?php if ($errors): ?>
            <div class="alert alert-error"><ul>
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="grid2">
                <label>Full name
                    <input type="text" name="full_name" value="<?= e($old['full_name']) ?>" placeholder="e.g. Hodan Ali Warsame" required>
                </label>
                <label>Phone number
                    <input type="tel" name="phone" value="<?= e($old['phone']) ?>" placeholder="0610000000" required>
                </label>
                <label>Gender
                    <select name="gender" required>
                        <option value="">Choose…</option>
                        <option value="male" <?= $old['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
                        <option value="female" <?= $old['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </label>
                <label>Date of birth
                    <input type="date" name="date_of_birth" value="<?= e($old['date_of_birth']) ?>" max="<?= date('Y-m-d') ?>">
                </label>
            </div>
            <label>Address
                <input type="text" name="address" value="<?= e($old['address']) ?>" placeholder="Hodan District, Mogadishu">
            </label>
            <div class="grid2">
                <label>Password
                    <input type="password" name="password" placeholder="At least 8 characters" required>
                </label>
                <label>Confirm password
                    <input type="password" name="confirm_password" placeholder="Type it again" required>
                </label>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Create account</button>
        </form>
        <p class="switch">Already have an account? <a href="<?= BASE_URL ?>/pages/login.php">Log in</a></p>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
