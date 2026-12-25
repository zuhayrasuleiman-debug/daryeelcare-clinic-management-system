<?php
// Task: Add a doctor (one row in users + one row in doctors)

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Add Doctor';

// Only active departments can get new doctors (for the drop-down list)
$departments = $pdo->query('SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$old = ['full_name' => '', 'phone' => '', 'email' => '', 'department_id' => '', 'specialization' => '', 'room' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($old as $key => $v) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';

    // 1. Validate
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
    if (strlen($password) < 8) {
        $errors[] = 'The first password must have at least 8 characters.';
    }
    $check = $pdo->prepare('SELECT id FROM users WHERE phone = ?');
    $check->execute([$old['phone']]);
    if ($check->fetch()) {
        $errors[] = 'This phone number already has an account.';
    }

    // 2. Save both rows together (transaction): all or nothing
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('INSERT INTO users (full_name, phone, email, password_hash, role) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$old['full_name'], $old['phone'], $old['email'] ?: null, password_hash($password, PASSWORD_DEFAULT), 'doctor']);
            $userId = $pdo->lastInsertId();

            $stmt = $pdo->prepare('INSERT INTO doctors (user_id, department_id, specialization, room) VALUES (?, ?, ?, ?)');
            $stmt->execute([$userId, $old['department_id'], $old['specialization'] ?: null, $old['room'] ?: null]);
            $doctorId = $pdo->lastInsertId();

            $pdo->commit();
            flash('success', $old['full_name'] . ' was added. Now add the working days of this doctor.');
            redirect('/pages/admin/schedules/create.php?doctor_id=' . $doctorId);
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'The doctor could not be saved. Please try again.';
        }
    }
}

require __DIR__ . '/../../../includes/header.php';
?>
<div class="card form-card">
    <h1>Add Doctor</h1>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>
        <label>Full name
            <input name="full_name" value="<?= e($old['full_name']) ?>" placeholder="e.g. Dr. Hodan Yusuf" required>
        </label>
        <div class="grid2">
            <label>Phone (to log in)
                <input name="phone" value="<?= e($old['phone']) ?>" placeholder="06xxxxxxxx" required>
            </label>
            <label>First password
                <input type="password" name="password" placeholder="At least 8 characters" required>
            </label>
        </div>
        <label>Email (optional)
            <input type="email" name="email" value="<?= e($old['email']) ?>">
        </label>
        <label>Department
            <select name="department_id" required>
                <option value="">Choose…</option>
                <?php foreach ($departments as $dep): ?>
                    <option value="<?= $dep['id'] ?>" <?= $old['department_id'] == $dep['id'] ? 'selected' : '' ?>>
                        <?= e($dep['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="grid2">
            <label>Specialization
                <input name="specialization" value="<?= e($old['specialization']) ?>" placeholder="e.g. Children's doctor">
            </label>
            <label>Room
                <input name="room" value="<?= e($old['room']) ?>" placeholder="e.g. Room 5">
            </label>
        </div>
        <button class="btn btn-primary">Save</button>
        <a class="btn btn-light" href="index.php">Cancel</a>
    </form>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
