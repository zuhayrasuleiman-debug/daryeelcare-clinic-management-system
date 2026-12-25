<?php
// Task: Add a department

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Add Department';

$errors = [];
$name = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // 1. Validate
    if (mb_strlen($name) < 3 || mb_strlen($name) > 80) {
        $errors[] = 'Enter a name of 3 to 80 letters.';
    }
    if (mb_strlen($description) > 255) {
        $errors[] = 'The description must not be longer than 255 characters.';
    }
    $check = $pdo->prepare('SELECT id FROM departments WHERE name = ?');
    $check->execute([$name]);
    if ($check->fetch()) {
        $errors[] = 'A department with this name already exists.';
    }

    // 2. Save, then go back to the list
    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO departments (name, description) VALUES (?, ?)');
        $stmt->execute([$name, $description !== '' ? $description : null]);
        flash('success', 'Department "' . $name . '" was added.');
        redirect('/pages/admin/departments/index.php');
    }
}

require __DIR__ . '/../../../includes/header.php';
?>
<div class="card form-card">
    <h1>Add Department</h1>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>
        <label>Name
            <input name="name" value="<?= e($name) ?>" placeholder="e.g. Paediatrics" required>
        </label>
        <label>Description
            <textarea name="description" rows="3" maxlength="255"><?= e($description) ?></textarea>
        </label>
        <button class="btn btn-primary">Save</button>
        <a class="btn btn-light" href="index.php">Cancel</a>
    </form>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
