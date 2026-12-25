<?php
// Task: Edit a doctor schedule

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Edit Doctor Schedule';

$days = day_names();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    flash('error', 'Invalid schedule ID.');
    redirect('/pages/admin/schedules/index.php');
}

$stmt = $pdo->prepare("
    SELECT s.*, u.full_name
    FROM doctor_schedules s
    JOIN doctors d ON d.id = s.doctor_id
    JOIN users u ON u.id = d.user_id
    WHERE s.id = ?
");
$stmt->execute([$id]);
$schedule = $stmt->fetch();

if (!$schedule) {
    flash('error', 'Schedule not found.');
    redirect('/pages/admin/schedules/index.php');
}

$doctors = $pdo->query("
    SELECT d.id, u.full_name
    FROM doctors d
    JOIN users u ON u.id = d.user_id
    ORDER BY u.full_name
")->fetchAll(PDO::FETCH_ASSOC);

$old = [
    'doctor_id' => $schedule['doctor_id'],
    'day_of_week' => $schedule['day_of_week'],
    'start_time' => substr($schedule['start_time'], 0, 5),
    'end_time' => substr($schedule['end_time'], 0, 5),
    'slot_minutes' => $schedule['slot_minutes']
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    foreach ($old as $key => $value) {
        $old[$key] = trim($_POST[$key] ?? $value);
    }

    $doctorId = filter_var($old['doctor_id'], FILTER_VALIDATE_INT);
    $day = filter_var($old['day_of_week'], FILTER_VALIDATE_INT);
    $slot = filter_var($old['slot_minutes'], FILTER_VALIDATE_INT);

    if (!$doctorId || !in_array($doctorId, array_column($doctors, 'id'))) {
        $errors[] = 'Please select a valid doctor.';
    }

    if (!$day || !array_key_exists($day, $days)) {
        $errors[] = 'Please select a valid working day.';
    }

    if (
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $old['start_time']) ||
        !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $old['end_time'])
    ) {
        $errors[] = 'Please enter valid working hours.';
    } elseif ($old['start_time'] >= $old['end_time']) {
        $errors[] = 'End time must be later than start time.';
    }

    if ($slot === false || $slot < 5 || $slot > 120) {
        $errors[] = 'Slot length must be between 5 and 120 minutes.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            SELECT id
            FROM doctor_schedules
            WHERE doctor_id = ?
              AND day_of_week = ?
              AND id <> ?
        ");
        $stmt->execute([$doctorId, $day, $id]);

        if ($stmt->fetch()) {
            $errors[] = 'This doctor already has a schedule for that day.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("
                UPDATE doctor_schedules
                SET doctor_id = ?,
                    day_of_week = ?,
                    start_time = ?,
                    end_time = ?,
                    slot_minutes = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $doctorId,
                $day,
                $old['start_time'],
                $old['end_time'],
                $slot,
                $id
            ]);

            flash('success', 'Doctor schedule updated successfully.');
            redirect('/pages/admin/schedules/index.php');

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'This doctor already has a schedule for that day.';
            } else {
                throw $e;
            }
        }
    }
}

require __DIR__ . '/../../../includes/header.php';
?>

<div class="page-head">
    <h1>Edit Doctor Schedule</h1>
    <p>Update the doctor's working hours and appointment settings.</p>
</div>

<div class="card form-card">

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>

        <label>
            Select Doctor
            <select name="doctor_id" required>
                <option value="">Choose a doctor</option>

                <?php foreach ($doctors as $doctor): ?>
                    <option
                        value="<?= e($doctor['id']) ?>"
                        <?= (string)$old['doctor_id'] === (string)$doctor['id'] ? 'selected' : '' ?>
                    >
                        <?= e($doctor['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Working Day
            <select name="day_of_week" required>
                <?php foreach ($days as $number => $name): ?>
                    <option
                        value="<?= $number ?>"
                        <?= (string)$old['day_of_week'] === (string)$number ? 'selected' : '' ?>
                    >
                        <?= e($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div class="grid2">
            <label>
                Start Time
                <input
                    type="time"
                    name="start_time"
                    value="<?= e($old['start_time']) ?>"
                    required
                >
            </label>

            <label>
                End Time
                <input
                    type="time"
                    name="end_time"
                    value="<?= e($old['end_time']) ?>"
                    required
                >
            </label>
        </div>

        <label>
            Appointment Slot Length (Minutes)
            <input
                type="number"
                name="slot_minutes"
                min="5"
                max="120"
                value="<?= e($old['slot_minutes']) ?>"
                required
            >
        </label>

        <button type="submit" class="btn btn-primary">
            Update Schedule
        </button>

        <a href="<?= BASE_URL ?>/pages/admin/schedules/index.php"
           class="btn btn-light">
            Cancel
        </a>
    </form>
</div>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>
