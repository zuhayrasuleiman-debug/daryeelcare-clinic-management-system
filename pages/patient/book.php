<?php
// Task: Book an appointment
// Step 1 (GET): choose department, doctor and date, then "Show available times".
// Step 2 (POST): choose a free time and confirm. The booking is "pending" until it is approved.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

$pageTitle = 'Book Appointment';

$patientId = my_patient_id($pdo);

if (!$patientId) {
    flash('error', 'Your patient profile was not found. Please contact the administrator.');
    redirect('/index.php');
}

$departments = $pdo->query("
    SELECT id, name
    FROM departments
    WHERE is_active = 1
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

$departmentId = $_GET['department_id'] ?? $_POST['department_id'] ?? '';
$doctorId = $_GET['doctor_id'] ?? $_POST['doctor_id'] ?? '';
$date = $_GET['appointment_date'] ?? $_POST['appointment_date'] ?? '';
$reason = trim($_POST['reason'] ?? '');

// The doctors of the chosen department (only active doctors)
$doctors = [];
if ($departmentId !== '') {
    $stmt = $pdo->prepare("
        SELECT d.id, u.full_name, d.specialization
        FROM doctors d
        JOIN users u ON u.id = d.user_id
        JOIN departments dep ON dep.id = d.department_id
        WHERE d.department_id = ? AND u.is_active = 1 AND dep.is_active = 1
        ORDER BY u.full_name
    ");
    $stmt->execute([$departmentId]);
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$errors = [];
$freeTimes = [];
$showTimes = isset($_GET['show_times']) || $_SERVER['REQUEST_METHOD'] === 'POST';

$tomorrow = date('Y-m-d', strtotime('+1 day'));
$maximumDate = date('Y-m-d', strtotime('+30 days'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
}

// 1. Check department, doctor and date, then find the free times
if ($showTimes) {
    $doctorCheck = filter_var($doctorId, FILTER_VALIDATE_INT);

    if (!filter_var($departmentId, FILTER_VALIDATE_INT)) {
        $errors[] = 'Please select a department.';
    }
    if (!$doctorCheck || !in_array($doctorCheck, array_column($doctors, 'id'))) {
        $errors[] = 'Please select a doctor from that department.';
    }
    if (!valid_date($date)) {
        $errors[] = 'Please select a valid appointment date.';
    } elseif ($date < $tomorrow || $date > $maximumDate) {
        $errors[] = 'Appointments must be booked for a future date within the next 30 days.';
    }

    if (!$errors) {
        $slots = available_slots($pdo, $doctorCheck, $date);
        if ($slots === null) {
            $errors[] = 'This doctor does not work on ' . date('l', strtotime($date)) . 's. Please choose another date.';
        } elseif (!$slots) {
            $errors[] = 'No available times remain for this date.';
        } else {
            $freeTimes = $slots;
        }
    }
}

// 2. Save the booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$errors) {
    $selectedTime = trim($_POST['appointment_time'] ?? '');

    if (!in_array($selectedTime, $freeTimes, true)) {
        $errors[] = 'Please choose a valid time from the available slots.';
    }
    if (mb_strlen($reason) > 255) {
        $errors[] = 'The reason must not exceed 255 characters.';
    }

    // A patient cannot have two appointments at the same moment
    if (!$errors) {
        $stmt = $pdo->prepare("
            SELECT id FROM appointments
            WHERE patient_id = ? AND appointment_date = ? AND appointment_time = ? AND slot_active = 1
        ");
        $stmt->execute([$patientId, $date, $selectedTime]);
        if ($stmt->fetch()) {
            $errors[] = 'You already have another appointment at that time.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO appointments
                    (patient_id, doctor_id, appointment_date, appointment_time, reason, status, slot_active)
                VALUES (?, ?, ?, ?, ?, 'pending', 1)
            ");

            $stmt->execute([
                $patientId,
                $doctorCheck,
                $date,
                $selectedTime,
                $reason !== '' ? $reason : null
            ]);

            flash('success', 'Your appointment request was sent. It will show "Approved" when the clinic confirms it.');
            redirect('/pages/patient/my-appointments.php');

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {      // the UNIQUE key: someone booked the same time a moment ago
                $errors[] = 'That appointment time is no longer available. Please select another time.';
                $freeTimes = available_slots($pdo, $doctorCheck, $date) ?? [];
            } else {
                throw $e;
            }
        }
    }
}

require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Book an Appointment</h1>
        <p>Choose a department, doctor and date to find an available time.</p>
    </div>
</div>

<div class="card form-card">
    <?php if ($errors): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <p style="margin:0"><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="get">
        <label>
            Department
            <select name="department_id" required onchange="this.form.doctor_id.value=''; this.form.submit()">
                <option value="">Choose a department</option>
                <?php foreach ($departments as $department): ?>
                    <option value="<?= e($department['id']) ?>"
                        <?= (string)$departmentId === (string)$department['id'] ? 'selected' : '' ?>>
                        <?= e($department['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Doctor
            <select name="doctor_id" required>
                <option value="">Choose a doctor</option>
                <?php foreach ($doctors as $doctor): ?>
                    <option value="<?= e($doctor['id']) ?>"
                        <?= (string)$doctorId === (string)$doctor['id'] ? 'selected' : '' ?>>
                        <?= e($doctor['full_name']) ?><?= $doctor['specialization'] ? ' — ' . e($doctor['specialization']) : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Appointment Date
            <input type="date" name="appointment_date"
                min="<?= e($tomorrow) ?>"
                max="<?= e($maximumDate) ?>"
                value="<?= e($date) ?>" required>
        </label>

        <button type="submit" name="show_times" value="1" class="btn btn-primary">
            Show Available Times
        </button>
    </form>

    <?php if ($freeTimes): ?>
        <form method="post" style="margin-top:28px">
            <?= csrf_field() ?>
            <input type="hidden" name="department_id" value="<?= e($departmentId) ?>">
            <input type="hidden" name="doctor_id" value="<?= e($doctorId) ?>">
            <input type="hidden" name="appointment_date" value="<?= e($date) ?>">

            <h2>Available times on <?= e(date('l, d M Y', strtotime($date))) ?></h2>
            <div class="slots">
                <?php foreach ($freeTimes as $time): ?>
                    <label>
                        <input type="radio" name="appointment_time" value="<?= e($time) ?>" required>
                        <span><?= e(date('g:i A', strtotime($time))) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <label>
                Reason for Appointment
                <input type="text" name="reason" maxlength="255" value="<?= e($reason) ?>"
                    placeholder="Briefly describe why you need an appointment">
            </label>

            <button type="submit" class="btn btn-primary">
                Confirm Booking
            </button>
        </form>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
