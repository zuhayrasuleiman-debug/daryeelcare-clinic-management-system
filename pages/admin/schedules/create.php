<?php
// Task: Add a doctor schedule

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Add Doctor Schedule';

$days = day_names();

$doctors = $pdo->query("
    SELECT d.id, u.full_name
    FROM doctors d
    JOIN users u ON u.id = d.user_id
    ORDER BY u.full_name
")->fetchAll(PDO::FETCH_ASSOC);

$old = [
    'doctor_id' => $_GET['doctor_id'] ?? '',
    'day_of_week' => '',
    'start_time' => '',
    'end_time' => '',
    'slot_minutes' => '20'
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
        $errors[] = 'Please enter valid start and end times.';
    } elseif ($old['start_time'] >= $old['end_time']) {
        $errors[] = 'The start time must be before the end time.';
    }

    if ($slot === false || $slot < 5 || $slot > 120) {
        $errors[] = 'Slot length must be between 5 and 120 minutes.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("
            SELECT id FROM doctor_schedules
            WHERE doctor_id = ? AND day_of_week = ?
        ");
        $stmt->execute([$doctorId, $day]);

        if ($stmt->fetch()) {
            $errors[] = 'This doctor already has a schedule for that day.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO doctor_schedules
                (doctor_id, day_of_week, start_time, end_time, slot_minutes)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $doctorId,
                $day,
                $old['start_time'],
                $old['end_time'],
                $slot
            ]);

            flash('success', 'Doctor schedule added successfully.');
            redirect('/pages/admin/doctors/view.php?id=' . $doctorId);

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
    <h1>Add Doctor Schedule</h1>
    <p>Set the working day and hours for a doctor.</p>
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
                        <?= $old['doctor_id'] == $doctor['id'] ? 'selected' : '' ?>
                    >
                        <?= e($doctor['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Working Day
            <select name="day_of_week" required>
                <option value="">Choose a day</option>
                <?php foreach ($days as $number => $name): ?>
                    <option
                        value="<?= $number ?>"
                        <?= $old['day_of_week'] == $number ? 'selected' : '' ?>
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
            Save Schedule
        </button>

        <a href="<?= BASE_URL ?>/pages/admin/schedules/index.php"
           class="btn btn-light">
            Cancel
        </a>
    </form>
</div>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>
