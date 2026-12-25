<?php
// Task: Manage the doctor's own working days
// READ the list, CREATE or UPDATE one day (same form), DELETE one day.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$pageTitle = 'My Schedule';

$doctorId = my_doctor_id($pdo);
if (!$doctorId) {
    flash('error', 'Your doctor profile was not found.');
    redirect('/index.php');
}

$days = day_names();
$errors = [];
$old = ['day_of_week' => '', 'start_time' => '08:00', 'end_time' => '14:00', 'slot_minutes' => '20'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete') {
        // DELETE: only a row of THIS doctor
        $stmt = $pdo->prepare('DELETE FROM doctor_schedules WHERE id = ? AND doctor_id = ?');
        $stmt->execute([(int) ($_POST['id'] ?? 0), $doctorId]);
        flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'The working day was removed.' : 'Working day not found.');
        redirect('/pages/doctor/schedule.php');
    }

    foreach ($old as $key => $v) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $day  = filter_var($old['day_of_week'], FILTER_VALIDATE_INT);
    $slot = filter_var($old['slot_minutes'], FILTER_VALIDATE_INT);

    if (!$day || !isset($days[$day])) {
        $errors[] = 'Please choose a day.';
    }
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $old['start_time']) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $old['end_time'])) {
        $errors[] = 'Please enter valid start and end times.';
    } elseif ($old['start_time'] >= $old['end_time']) {
        $errors[] = 'The start time must be before the end time.';
    }
    if ($slot === false || $slot < 5 || $slot > 120) {
        $errors[] = 'Slot length must be between 5 and 120 minutes.';
    }

    if (!$errors) {
        // One row per doctor and day: insert it, or update it if the day already exists
        $stmt = $pdo->prepare('
            INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_minutes)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE start_time = VALUES(start_time), end_time = VALUES(end_time), slot_minutes = VALUES(slot_minutes)
        ');
        $stmt->execute([$doctorId, $day, $old['start_time'], $old['end_time'], $slot]);
        flash('success', $days[$day] . ' was saved.');
        redirect('/pages/doctor/schedule.php');
    }
}

$stmt = $pdo->prepare('SELECT * FROM doctor_schedules WHERE doctor_id = ? ORDER BY day_of_week');
$stmt->execute([$doctorId]);
$schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>My Schedule</h1>
        <p>Patients can only book the days and hours listed here.</p>
    </div>
</div>

<div class="grid-2col">
    <div>
        <div class="table-wrap">
        <table class="table">
            <tr><th>Day</th><th>Hours</th><th>Slot</th><th></th></tr>
            <?php foreach ($schedules as $s): ?>
                <tr>
                    <td><b><?= e($days[(int) $s['day_of_week']]) ?></b></td>
                    <td><?= e(substr($s['start_time'], 0, 5)) ?> – <?= e(substr($s['end_time'], 0, 5)) ?></td>
                    <td><?= (int) $s['slot_minutes'] ?> min</td>
                    <td class="row-actions">
                        <form method="post" class="inline" onsubmit="return confirm('Remove this working day? Patients will not be able to book it.')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                            <button class="btn btn-light btn-sm">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$schedules): ?>
                <tr><td colspan="4" class="muted">No working days yet.</td></tr>
            <?php endif; ?>
        </table>
        </div>
    </div>

    <div class="card">
        <h2>Add or change a day</h2>
        <p class="muted">If the day is already in your schedule, its hours are replaced.</p>
        <?php foreach ($errors as $error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endforeach; ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <label>Day
                <select name="day_of_week" required>
                    <option value="">Choose a day</option>
                    <?php foreach ($days as $n => $name): ?>
                        <option value="<?= $n ?>" <?= (string) $old['day_of_week'] === (string) $n ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="grid2">
                <label>Start time
                    <input type="time" name="start_time" value="<?= e($old['start_time']) ?>" required>
                </label>
                <label>End time
                    <input type="time" name="end_time" value="<?= e($old['end_time']) ?>" required>
                </label>
            </div>
            <label>Slot length (minutes)
                <input type="number" name="slot_minutes" min="5" max="120" value="<?= e($old['slot_minutes']) ?>" required>
            </label>
            <button class="btn btn-primary">Save day</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
