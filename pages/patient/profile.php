<?php
// Task: Show and update the patient's details and password

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

$pageTitle = 'My Profile';

$bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

$stmt = $pdo->prepare('
    SELECT p.*, u.full_name, u.phone, u.password_hash, u.created_at
    FROM patients p JOIN users u ON u.id = p.user_id
    WHERE u.id = ?
');
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();

if (!$patient) {
    flash('error', 'Your patient profile was not found.');
    redirect('/index.php');
}

$errors = [];
$passwordErrors = [];
$old = [];
foreach (['full_name', 'gender', 'date_of_birth', 'blood_group', 'address', 'emergency_contact'] as $key) {
    $old[$key] = (string) $patient[$key];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'details') {
        // 1. Update personal details (the phone number is the login, only the clinic changes it)
        foreach ($old as $key => $v) {
            $old[$key] = trim($_POST[$key] ?? '');
        }
        if (mb_strlen($old['full_name']) < 3 || mb_strlen($old['full_name']) > 100) {
            $errors[] = 'Enter your full name (at least 3 letters).';
        }
        if (!in_array($old['gender'], ['male', 'female'], true)) {
            $errors[] = 'Choose your gender.';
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

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('UPDATE users SET full_name = ? WHERE id = ?');
                $stmt->execute([$old['full_name'], $_SESSION['user_id']]);

                $stmt = $pdo->prepare('
                    UPDATE patients SET gender = ?, date_of_birth = ?, blood_group = ?, address = ?, emergency_contact = ?
                    WHERE id = ?
                ');
                $stmt->execute([
                    $old['gender'],
                    $old['date_of_birth'] ?: null,
                    $old['blood_group'] ?: null,
                    $old['address'] ?: null,
                    $old['emergency_contact'] ?: null,
                    $patient['id'],
                ]);
                $pdo->commit();

                $_SESSION['full_name'] = $old['full_name'];   // the new name shows in the top bar
                flash('success', 'Your details were saved.');
                redirect('/pages/patient/profile.php');
            } catch (PDOException $e) {
                $pdo->rollBack();
                $errors[] = 'Your details could not be saved. Please try again.';
            }
        }
    } elseif ($action === 'password') {
        // 2. Change password: the old password must be right
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $patient['password_hash'])) {
            $passwordErrors[] = 'Your current password is not correct.';
        }
        if (strlen($new) < 8) {
            $passwordErrors[] = 'The new password must have at least 8 characters.';
        }
        if ($new !== $confirm) {
            $passwordErrors[] = 'The two new passwords are not the same.';
        }

        if (!$passwordErrors) {
            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            session_regenerate_id(true);
            flash('success', 'Your password was changed.');
            redirect('/pages/patient/profile.php');
        }
    }
}

require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>My Profile</h1>
        <p>Phone (login): <b><?= e($patient['phone']) ?></b> · patient since <?= e(date('d M Y', strtotime($patient['created_at']))) ?></p>
    </div>
</div>

<div class="grid-2col">
    <div class="card">
        <h2>Personal details</h2>
        <?php foreach ($errors as $error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endforeach; ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="details">
            <label>Full name
                <input name="full_name" value="<?= e($old['full_name']) ?>" required>
            </label>
            <div class="grid2">
                <label>Gender
                    <select name="gender" required>
                        <option value="male" <?= $old['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
                        <option value="female" <?= $old['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </label>
                <label>Date of birth
                    <input type="date" name="date_of_birth" value="<?= e($old['date_of_birth']) ?>" max="<?= date('Y-m-d') ?>">
                </label>
                <label>Blood group
                    <select name="blood_group">
                        <option value="">I don't know</option>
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
                <input name="address" value="<?= e($old['address']) ?>">
            </label>
            <button class="btn btn-primary">Save details</button>
        </form>
    </div>

    <div class="card">
        <h2>Change password</h2>
        <?php foreach ($passwordErrors as $error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endforeach; ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <label>Current password
                <input type="password" name="current_password" required autocomplete="current-password">
            </label>
            <label>New password
                <input type="password" name="new_password" required autocomplete="new-password" placeholder="At least 8 characters">
            </label>
            <label>Confirm new password
                <input type="password" name="confirm_password" required autocomplete="new-password">
            </label>
            <button class="btn btn-primary">Change password</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
