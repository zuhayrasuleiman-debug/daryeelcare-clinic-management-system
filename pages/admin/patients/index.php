<?php
// Task: Manage patients (list with a search box)

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Manage Patients';

// Search by name or phone: index.php?q=hassan
$q = trim($_GET['q'] ?? '');

$sql = 'SELECT p.id, p.gender, p.date_of_birth, p.address, u.full_name, u.phone, u.is_active,
               (SELECT COUNT(*) FROM appointments a WHERE a.patient_id = p.id) AS appointment_count
        FROM patients p
        JOIN users u ON u.id = p.user_id';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE u.full_name LIKE ? OR u.phone LIKE ?';
    $params = ['%' . $q . '%', '%' . $q . '%'];
}
$sql .= ' ORDER BY u.full_name';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Manage Patients</h1>
        <p><?= count($patients) ?> patient<?= count($patients) === 1 ? '' : 's' ?><?= $q !== '' ? ' found for "' . e($q) . '"' : '' ?></p>
    </div>
    <a class="btn btn-primary" href="create.php">+ Register patient</a>
</div>

<form method="get" class="filters">
    <label>Search by name or phone
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="e.g. Faadumo or 0610…">
    </label>
    <button class="btn btn-light">Search</button>
    <?php if ($q !== ''): ?><a class="btn btn-light" href="index.php">Clear</a><?php endif; ?>
</form>

<div class="table-wrap">
<table class="table">
    <tr><th>Name</th><th>Phone</th><th>Gender</th><th>Age</th><th>Address</th><th>Appointments</th><th>Status</th><th></th></tr>
    <?php foreach ($patients as $p): ?>
        <tr>
            <td><b><?= e($p['full_name']) ?></b></td>
            <td><?= e($p['phone']) ?></td>
            <td><?= e(ucfirst($p['gender'])) ?></td>
            <td><?= e(age_from_dob($p['date_of_birth'])) ?></td>
            <td><?= e($p['address'] ?: '—') ?></td>
            <td><?= (int) $p['appointment_count'] ?></td>
            <td><?= $p['is_active'] ? '<span class="status on">Active</span>' : '<span class="status off">Blocked</span>' ?></td>
            <td class="row-actions">
                <a class="btn btn-light btn-sm" href="view.php?id=<?= $p['id'] ?>">View</a>
                <a class="btn btn-light btn-sm" href="edit.php?id=<?= $p['id'] ?>">Edit</a>
                <form method="post" action="delete.php" class="inline"
                      onsubmit="return confirm('Delete this patient and the login account?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$patients): ?>
        <tr><td colspan="8" class="muted">No patients found.</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
