<?php
// Task: Edit a patient (users row + patients row)

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Edit Patient';

$bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT p.*, u.full_name, u.phone
    FROM patients p JOIN users u ON u.id = p.user_id
    WHERE p.id = ?
');
$stmt->execute([$id]);
$patient = $stmt->fetch();

if (!$patient) {
    flash('error', 'Patient not found.');
    redirect('/pages/admin/patients/index.php');
}

$errors = [];
$old = [];
foreach (['full_name', 'phone', 'gender', 'date_of_birth', 'blood_group', 'address', 'emergency_contact'] as $key) {
    $old[$key] = (string) $patient[$key];   // the form starts with the saved values
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($old as $key => $v) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $newPassword = $_POST['new_password'] ?? '';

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
    if ($newPassword !== '' && strlen($newPassword) < 8) {
        $errors[] = 'The new password must have at least 8 characters.';
    }
    $check = $pdo->prepare('SELECT id FROM users WHERE phone = ? AND id <> ?');
    $check->execute([$old['phone'], $patient['user_id']]);
    if ($check->fetch()) {
        $errors[] = 'Another account already uses this phone number.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?');
            $stmt->execute([$old['full_name'], $old['phone'], $patient['user_id']]);

            if ($newPassword !== '') {
                $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $patient['user_id']]);
            }

            $stmt = $pdo->prepare('
                UPDATE patients
                SET gender = ?, date_of_birth = ?, blood_group = ?, address = ?, emergency_contact = ?
                WHERE id = ?
            ');
            $stmt->execute([
                $old['gender'],
                $old['date_of_birth'] ?: null,
                $old['blood_group'] ?: null,
                $old['address'] ?: null,
                $old['emergency_contact'] ?: null,
                $id,
            ]);
            $pdo->commit();

            flash('success', 'The details of ' . $old['full_name'] . ' were updated.');
            redirect('/pages/admin/patients/view.php?id=' . $id);
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'The patient could not be saved. Please try again.';
        }
    }
}

require __DIR__ . '/../../../includes/header.php';
?>
<div class="card form-card">
    <h1>Edit Patient</h1>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>
        <label>Full name
            <input name="full_name" value="<?= e($old['full_name']) ?>" required>
        </label>
        <div class="grid2">
            <label>Phone (to log in)
                <input name="phone" value="<?= e($old['phone']) ?>" required>
            </label>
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
                    <option value="">Unknown</option>
                    <?php foreach ($bloodGroups as $bg): ?>
                        <option value="<?= $bg ?>" <?= $old['blood_group'] === $bg ? 'selected' : '' ?>><?= $bg ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <label>Address
            <input name="address" value="<?= e($old['address']) ?>">
        </label>
        <label>Emergency contact
            <input name="emergency_contact" value="<?= e($old['emergency_contact']) ?>" placeholder="06xxxxxxxx">
        </label>
        <label>New password (leave empty to keep the old one)
            <input type="password" name="new_password" autocomplete="new-password">
        </label>
        <button class="btn btn-primary">Save changes</button>
        <a class="btn btn-light" href="view.php?id=<?= (int) $id ?>">Cancel</a>
    </form>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
