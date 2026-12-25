<?php
// Task: Register a patient (users row + patients row)

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Register Patient';

$bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

$errors = [];
$old = ['full_name' => '', 'phone' => '', 'gender' => '', 'date_of_birth' => '', 'blood_group' => '', 'address' => '', 'emergency_contact' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($old as $key => $v) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';

    // 1. Validate
    if (mb_strlen($old['full_name']) < 3 || mb_strlen($old['full_name']) > 100) {
        $errors[] = 'Enter the patient\'s full name (at least 3 letters).';
    }
    if (!preg_match('/^0[0-9]{9}$/', $old['phone'])) {
        $errors[] = 'Enter a phone number of 10 digits, starting with 0.';
    }
    if (!in_array($old['gender'], ['male', 'female'], true)) {
        $errors[] = 'Choose the gender.';
    }
    if ($old['date_of_birth'] !== '' && (!valid_date($old['date_of_birth']) || $old['date_of_birth'] > date('Y-m-d'))) {
        $errors[] = 'Enter a valid date of birth (not in the future).';
    }
    if ($old['blood_group'] !== '' && !in_array($old['blood_group'], $bloodGroups, true)) {
        $errors[] = 'Choose a valid blood group.';
    }
    if ($old['emergency_contact'] !== '' && !preg_match('/^0[0-9]{9}$/', $old['emergency_contact'])) {
        $errors[] = 'The emergency contact must be 10 digits, starting with 0.';
    }
    if (mb_strlen($old['address']) > 150) {
        $errors[] = 'The address is too long.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'The first password must have at least 8 characters. Give it to the patient.';
    }
    $check = $pdo->prepare('SELECT id FROM users WHERE phone = ?');
    $check->execute([$old['phone']]);
    if ($check->fetch()) {
        $errors[] = 'This phone number already has an account.';
    }

    // 2. Save both rows together (transaction)
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('INSERT INTO users (full_name, phone, password_hash, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$old['full_name'], $old['phone'], password_hash($password, PASSWORD_DEFAULT), 'patient']);
            $userId = $pdo->lastInsertId();

            $stmt = $pdo->prepare('
                INSERT INTO patients (user_id, gender, date_of_birth, blood_group, address, emergency_contact)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $userId,
                $old['gender'],
                $old['date_of_birth'] ?: null,
                $old['blood_group'] ?: null,
                $old['address'] ?: null,
                $old['emergency_contact'] ?: null,
            ]);
            $patientId = $pdo->lastInsertId();

            $pdo->commit();
            flash('success', $old['full_name'] . ' was registered. The patient can log in with the phone number.');
            redirect('/pages/admin/patients/view.php?id=' . $patientId);
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'The patient could not be saved. Please try again.';
        }
    }
}

require __DIR__ . '/../../../includes/header.php';
?>
<div class="card form-card">
    <h1>Register Patient</h1>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>
        <label>Full name
            <input name="full_name" value="<?= e($old['full_name']) ?>" placeholder="e.g. Hodan Ali Warsame" required>
        </label>
        <div class="grid2">
            <label>Phone (to log in)
                <input name="phone" value="<?= e($old['phone']) ?>" placeholder="06xxxxxxxx" required>
            </label>
            <label>First password
                <input type="password" name="password" placeholder="At least 8 characters" required>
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
            <label>Blood group
                <select name="blood_group">
                    <option value="">Unknown</option>
                    <?php foreach ($bloodGroups as $bg): ?>
                        <option value="<?= $bg ?>" <?= $old['blood_group'] === $bg ? 'selected' : '' ?>><?= $bg ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Emergency contact
                <input name="emergency_contact" value="<?= e($old['emergency_contact']) ?>" placeholder="06xxxxxxxx">
            </label>
        </div>
        <label>Address
            <input name="address" value="<?= e($old['address']) ?>" placeholder="District, city">
        </label>
        <button class="btn btn-primary">Save</button>
        <a class="btn btn-light" href="index.php">Cancel</a>
    </form>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
