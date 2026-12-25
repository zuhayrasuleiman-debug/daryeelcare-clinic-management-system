<?php
// Task: Book an appointment for a patient
// Step 1 (GET): choose patient, doctor and date, then "Show free times".
// Step 2 (POST): choose one free time and save. The appointment is approved at once.

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Book Appointment';

$patients = $pdo->query('
    SELECT p.id, u.full_name, u.phone FROM patients p JOIN users u ON u.id = p.user_id
    WHERE u.is_active = 1 ORDER BY u.full_name
')->fetchAll(PDO::FETCH_ASSOC);

// Only active doctors in active departments can get appointments
$doctors = $pdo->query('
    SELECT d.id, u.full_name, dep.name AS department
    FROM doctors d
    JOIN users u         ON u.id = d.user_id
    JOIN departments dep ON dep.id = d.department_id
    WHERE u.is_active = 1 AND dep.is_active = 1
    ORDER BY dep.name, u.full_name
')->fetchAll(PDO::FETCH_ASSOC);

$patientId = filter_var($_GET['patient_id'] ?? $_POST['patient_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$doctorId  = filter_var($_GET['doctor_id'] ?? $_POST['doctor_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$date      = trim($_GET['appointment_date'] ?? $_POST['appointment_date'] ?? '');
$reason    = trim($_POST['reason'] ?? '');

$today = date('Y-m-d');
$maximumDate = date('Y-m-d', strtotime('+60 days'));

$errors = [];
$freeTimes = null;
$wantTimes = isset($_GET['show_times']) || $_SERVER['REQUEST_METHOD'] === 'POST';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
}

// Check the choices of step 1
if ($wantTimes) {
    if (!in_array($patientId, array_column($patients, 'id'))) {
        $errors[] = 'Please choose a patient.';
    }
    if (!in_array($doctorId, array_column($doctors, 'id'))) {
        $errors[] = 'Please choose a doctor.';
    }
    if (!valid_date($date) || $date < $today || $date > $maximumDate) {
        $errors[] = 'Choose a date from today up to 60 days ahead.';
    }
    if (!$errors) {
        $freeTimes = available_slots($pdo, $doctorId, $date);
        if ($freeTimes === null) {
            $errors[] = 'This doctor does not work on ' . date('l', strtotime($date)) . 's. Choose another date.';
        } elseif (!$freeTimes) {
            $errors[] = 'This doctor has no free time left on that date.';
        }
    }
}

// Step 2: save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$errors) {
    $time = trim($_POST['appointment_time'] ?? '');

    if (!in_array($time, $freeTimes, true)) {
        $errors[] = 'Please choose one of the free times.';
    }
    if (mb_strlen($reason) > 255) {
        $errors[] = 'The reason must not be longer than 255 characters.';
    }

    // The same patient cannot be in two places at the same time
    if (!$errors) {
        $stmt = $pdo->prepare('
            SELECT id FROM appointments
            WHERE patient_id = ? AND appointment_date = ? AND appointment_time = ? AND slot_active = 1
        ');
        $stmt->execute([$patientId, $date, $time]);
        if ($stmt->fetch()) {
            $errors[] = 'This patient already has another appointment at that time.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, status, status_note, slot_active)
                VALUES (?, ?, ?, ?, ?, 'approved', 'Booked by the clinic', 1)
            ");
            $stmt->execute([$patientId, $doctorId, $date, $time, $reason !== '' ? $reason : null]);
            $newId = $pdo->lastInsertId();

            flash('success', 'The appointment was booked and approved.');
            redirect('/pages/admin/appointments/view.php?id=' . $newId);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {      // UNIQUE key: someone took the time a second ago
                $errors[] = 'That time was just booked by someone else. Please choose another time.';
                $freeTimes = available_slots($pdo, $doctorId, $date);
            } else {
                throw $e;
            }
        }
    }
}

require __DIR__ . '/../../../includes/header.php';
?>
<div class="card form-card">
    <h1>Book Appointment</h1>
    <p class="muted">Appointments booked by the clinic are approved at once.</p>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="get">
        <label>Patient
            <select name="patient_id" required>
                <option value="">Choose a patient</option>
                <?php foreach ($patients as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $patientId == $p['id'] ? 'selected' : '' ?>><?= e($p['full_name']) ?> (<?= e($p['phone']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Doctor
            <select name="doctor_id" required>
                <option value="">Choose a doctor</option>
                <?php foreach ($doctors as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $doctorId == $d['id'] ? 'selected' : '' ?>><?= e($d['department']) ?> — <?= e($d['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Date
            <input type="date" name="appointment_date" value="<?= e($date) ?>" min="<?= $today ?>" max="<?= $maximumDate ?>" required>
        </label>
        <button class="btn btn-light" name="show_times" value="1">Show free times</button>
    </form>

    <?php if ($freeTimes): ?>
        <form method="post" style="margin-top:24px">
            <?= csrf_field() ?>
            <input type="hidden" name="patient_id" value="<?= (int) $patientId ?>">
            <input type="hidden" name="doctor_id" value="<?= (int) $doctorId ?>">
            <input type="hidden" name="appointment_date" value="<?= e($date) ?>">

            <h2>Free times on <?= e(date('l, d M Y', strtotime($date))) ?></h2>
            <div class="slots">
                <?php foreach ($freeTimes as $t): ?>
                    <label><input type="radio" name="appointment_time" value="<?= e($t) ?>" required><span><?= e(date('g:i A', strtotime($t))) ?></span></label>
                <?php endforeach; ?>
            </div>
            <label>Reason (optional)
                <input name="reason" maxlength="255" value="<?= e($reason) ?>" placeholder="e.g. Follow-up visit">
            </label>
            <button class="btn btn-primary">Book appointment</button>
            <a class="btn btn-light" href="index.php">Cancel</a>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
