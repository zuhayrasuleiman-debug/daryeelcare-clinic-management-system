<?php
// Task: Manage departments

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Manage Departments';

// LEFT JOIN so a department with no doctors still shows (with 0)
$departments = $pdo->query('
    SELECT dep.*, COUNT(d.id) AS doctor_count
    FROM departments dep
    LEFT JOIN doctors d ON d.department_id = dep.id
    GROUP BY dep.id
    ORDER BY dep.name
')->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Manage Departments</h1>
        <p>Clinic sections. Each doctor belongs to one department.</p>
    </div>
    <a class="btn btn-primary" href="create.php">+ Add department</a>
</div>

<div class="table-wrap">
<table class="table">
    <tr><th>Name</th><th>Description</th><th>Doctors</th><th>Status</th><th></th></tr>
    <?php foreach ($departments as $d): ?>
        <tr>
            <td><b><?= e($d['name']) ?></b></td>
            <td><?= e($d['description']) ?></td>
            <td>
                <a href="<?= BASE_URL ?>/pages/admin/doctors/index.php?department=<?= (int) $d['id'] ?>">
                    <?= (int) $d['doctor_count'] ?> doctor<?= $d['doctor_count'] == 1 ? '' : 's' ?>
                </a>
            </td>
            <td>
                <?php if ($d['is_active']): ?>
                    <span class="status on">Active</span>
                <?php else: ?>
                    <span class="status off">Inactive</span>
                <?php endif; ?>
            </td>
            <td class="row-actions">
                <a class="btn btn-light btn-sm" href="edit.php?id=<?= $d['id'] ?>">Edit</a>
                <form method="post" action="toggle.php" class="inline"
                      onsubmit="return confirm('Change the status of this department?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                    <button class="btn btn-light btn-sm"><?= $d['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                </form>
                <form method="post" action="delete.php" class="inline"
                      onsubmit="return confirm('Delete this department?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$departments): ?>
        <tr><td colspan="5" class="muted">No departments yet. Click "Add department".</td></tr>
    <?php endif; ?>
</table>
</div>
<p class="muted" style="margin-top:12px">An inactive department is hidden from patients when they book, and new doctors cannot be added to it.</p>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
