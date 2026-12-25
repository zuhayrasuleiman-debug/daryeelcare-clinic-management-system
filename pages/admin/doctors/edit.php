<?php
// Task: Edit a doctor (users row + doctors row)

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Edit Doctor';

// 1. Find the doctor by the id in the link: edit.php?id=1
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT d.id, d.user_id, d.department_id, d.specialization, d.room, u.full_name, u.phone, u.email
     FROM doctors d JOIN users u ON u.id = d.user_id
     WHERE d.id = ?'
);
$stmt->execute([$id]);
$doctor = $stmt->fetch();

if (!$doctor) {
    flash('error', 'Doctor not found.');
    redirect('/pages/admin/doctors/index.php');
}

// Active departments, plus the doctor's current one even if it was deactivated
$stmt = $pdo->prepare('SELECT id, name FROM departments WHERE is_active = 1 OR id = ? ORDER BY name');
$stmt->execute([$doctor['department_id']]);
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$old = [   // the form starts with the saved values
    'full_name'      => $doctor['full_name'],
    'phone'          => $doctor['phone'],
    'email'          => $doctor['email'],
    'department_id'  => $doctor['department_id'],
    'specialization' => $doctor['specialization'],
    'room'           => $doctor['room'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($old as $key => $v) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $newPassword = $_POST['new_password'] ?? '';

    // 2. Validate
    if (mb_strlen($old['full_name']) < 3 || mb_strlen($old['full_name']) > 100) {
        $errors[] = 'Enter the doctor\'s full name.';
    }
    if (!preg_match('/^0[0-9]{9}$/', $old['phone'])) {
        $errors[] = 'Enter a phone number of 10 digits, starting with 0.';
    }
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address, or leave it empty.';
    }
    if (mb_strlen($old['email']) > 100) {
        $errors[] = 'The email address is too long.';
    }
    if (!in_array((int) $old['department_id'], array_column($departments, 'id'))) {
        $errors[] = 'Choose a department.';
    }
    if (mb_strlen($old['specialization']) > 100 || mb_strlen($old['room']) > 20) {
        $errors[] = 'Specialization or room is too long.';
    }
    if ($newPassword !== '' && strlen($newPassword) < 8) {
        $errors[] = 'The new password must have at least 8 characters.';
    }
    $check = $pdo->prepare('SELECT id FROM users WHERE phone = ? AND id <> ?');
    $check->execute([$old['phone'], $doctor['user_id']]);
    if ($check->fetch()) {
        $errors[] = 'Another account already uses this phone number.';
    }

    // 3. Save both rows together
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, email = ? WHERE id = ?');
            $stmt->execute([$old['full_name'], $old['phone'], $old['email'] ?: null, $doctor['user_id']]);

            if ($newPassword !== '') {
                $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $doctor['user_id']]);
            }

            $stmt = $pdo->prepare('UPDATE doctors SET department_id = ?, specialization = ?, room = ? WHERE id = ?');
            $stmt->execute([$old['department_id'], $old['specialization'] ?: null, $old['room'] ?: null, $id]);
            $pdo->commit();

            flash('success', $old['full_name'] . ' was updated.');
            redirect('/pages/admin/doctors/view.php?id=' . $id);
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'The doctor could not be saved. Please try again.';
        }
    }
}

require __DIR__ . '/../../../includes/header.php';
?>
<div class="card form-card">
    <h1>Edit Doctor</h1>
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
            <label>Email (optional)
                <input type="email" name="email" value="<?= e($old['email']) ?>">
            </label>
        </div>
        <label>Department
            <select name="department_id" required>
                <?php foreach ($departments as $dep): ?>
                    <option value="<?= $dep['id'] ?>" <?= $old['department_id'] == $dep['id'] ? 'selected' : '' ?>>
                        <?= e($dep['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="grid2">
            <label>Specialization
                <input name="specialization" value="<?= e($old['specialization']) ?>">
            </label>
            <label>Room
                <input name="room" value="<?= e($old['room']) ?>">
            </label>
        </div>
        <label>New password (leave empty to keep the old one)
            <input type="password" name="new_password" autocomplete="new-password">
        </label>
        <button class="btn btn-primary">Save changes</button>
        <a class="btn btn-light" href="view.php?id=<?= (int) $id ?>">Cancel</a>
    </form>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
