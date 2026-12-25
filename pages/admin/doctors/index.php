<?php
// Task: Manage doctors

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Manage Doctors';

// Optional filter from the departments page: index.php?department=2
$departmentId = filter_var($_GET['department'] ?? '', FILTER_VALIDATE_INT) ?: 0;

$sql = 'SELECT d.id, u.full_name, u.phone, u.is_active, d.specialization, d.room, dep.name AS department,
               (SELECT COUNT(*) FROM doctor_schedules s WHERE s.doctor_id = d.id) AS work_days
        FROM doctors d
        JOIN users u         ON u.id = d.user_id
        JOIN departments dep ON dep.id = d.department_id';
$params = [];
if ($departmentId) {
    $sql .= ' WHERE d.department_id = ?';
    $params[] = $departmentId;
}
$sql .= ' ORDER BY u.full_name';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

$departments = $pdo->query('SELECT id, name FROM departments ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Manage Doctors</h1>
        <p>Every doctor has a login, a department and working days.</p>
    </div>
    <a class="btn btn-primary" href="create.php">+ Add doctor</a>
</div>

<form method="get" class="filters">
    <label>Department
        <select name="department" onchange="this.form.submit()">
            <option value="">All departments</option>
            <?php foreach ($departments as $dep): ?>
                <option value="<?= $dep['id'] ?>" <?= $departmentId == $dep['id'] ? 'selected' : '' ?>><?= e($dep['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Quick search
        <input type="search" placeholder="Name, phone…" data-filter="doctor-table">
    </label>
</form>

<div class="table-wrap">
<table class="table" id="doctor-table">
    <tr><th>Name</th><th>Phone</th><th>Department</th><th>Specialization</th><th>Work days</th><th>Status</th><th></th></tr>
    <?php foreach ($doctors as $d): ?>
        <tr data-row>
            <td><b><?= e($d['full_name']) ?></b><?php if ($d['room']): ?><br><span class="muted"><?= e($d['room']) ?></span><?php endif; ?></td>
            <td><?= e($d['phone']) ?></td>
            <td><?= e($d['department']) ?></td>
            <td><?= e($d['specialization']) ?></td>
            <td><?= (int) $d['work_days'] ?> / 7</td>
            <td>
                <?php if ($d['is_active']): ?>
                    <span class="status on">Active</span>
                <?php else: ?>
                    <span class="status off">Inactive</span>
                <?php endif; ?>
            </td>
            <td class="row-actions">
                <a class="btn btn-light btn-sm" href="view.php?id=<?= $d['id'] ?>">View</a>
                <a class="btn btn-light btn-sm" href="edit.php?id=<?= $d['id'] ?>">Edit</a>
                <form method="post" action="toggle.php" class="inline"
                      onsubmit="return confirm('Change the status of this doctor?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                    <button class="btn btn-light btn-sm"><?= $d['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                </form>
                <form method="post" action="delete.php" class="inline"
                      onsubmit="return confirm('Delete this doctor and the working days?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$doctors): ?>
        <tr><td colspan="7" class="muted">No doctors found. Click "Add doctor".</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
