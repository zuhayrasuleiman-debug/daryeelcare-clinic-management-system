<?php
// Task: Manage doctor schedules

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Manage Doctor Schedules';

$days = day_names();

$stmt = $pdo->query("
    SELECT
        ds.id,
        ds.day_of_week,
        ds.start_time,
        ds.end_time,
        ds.slot_minutes,
        u.full_name
    FROM doctor_schedules ds
    JOIN doctors d ON d.id = ds.doctor_id
    JOIN users u ON u.id = d.user_id
    ORDER BY u.full_name, ds.day_of_week
");

$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <h1>Manage Doctor Schedules</h1>
    <a class="btn btn-primary" href="create.php">+ Add schedule</a>
</div>

<div class="table-wrap">
<table class="table">
    <tr>
        <th>Doctor</th>
        <th>Day</th>
        <th>Start Time</th>
        <th>End Time</th>
        <th>Slot Length</th>
        <th></th>
    </tr>
    <?php foreach ($schedules as $schedule): ?>
        <tr>
            <td><b><?= e($schedule['full_name']) ?></b></td>
            <td><?= e($days[(int) $schedule['day_of_week']] ?? 'Unknown') ?></td>
            <td><?= e(substr($schedule['start_time'], 0, 5)) ?></td>
            <td><?= e(substr($schedule['end_time'], 0, 5)) ?></td>
            <td><?= e($schedule['slot_minutes']) ?> minutes</td>
            <td class="row-actions">
                <a class="btn btn-light btn-sm" href="edit.php?id=<?= (int) $schedule['id'] ?>">Edit</a>
                <form method="post" action="delete.php" class="inline"
                      onsubmit="return confirm('Delete this schedule?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $schedule['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$schedules): ?>
        <tr><td colspan="6" class="muted">No schedules yet. Click "Add schedule".</td></tr>
    <?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
