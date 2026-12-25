<?php
// Task: Assign another doctor or move an appointment to another time

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$pageTitle = 'Change Appointment';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT a.*, u.full_name AS patient_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users u    ON u.id = p.user_id
    WHERE a.id = ?
');
$stmt->execute([$id]);
$appointment = $stmt->fetch();

if (!$appointment) {
    flash('error', 'Appointment not found.');
    redirect('/pages/admin/appointments/index.php');
}
if (!in_array($appointment['status'], ['pending', 'approved'], true)) {
    flash('error', 'Only pending or approved appointments can be changed.');
    redirect('/pages/admin/appointments/view.php?id=' . $id);
}

$doctors = $pdo->query('
    SELECT d.id, u.full_name, dep.name AS department
    FROM doctors d
    JOIN users u         ON u.id = d.user_id
    JOIN departments dep ON dep.id = d.department_id
    WHERE u.is_active = 1 AND dep.is_active = 1
    ORDER BY dep.name, u.full_name
')->fetchAll(PDO::FETCH_ASSOC);

// The form starts with the saved doctor and date
$doctorId = filter_var($_GET['doctor_id'] ?? $_POST['doctor_id'] ?? $appointment['doctor_id'], FILTER_VALIDATE_INT) ?: 0;
$date     = trim($_GET['appointment_date'] ?? $_POST['appointment_date'] ?? $appointment['appointment_date']);

$today = date('Y-m-d');
$maximumDate = date('Y-m-d', strtotime('+60 days'));

$errors = [];
$freeTimes = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
}

if (!in_array($doctorId, array_column($doctors, 'id'))) {
    $errors[] = 'Please choose an active doctor.';
}
if (!valid_date($date) || $date < $today || $date > $maximumDate) {
    $errors[] = 'Choose a date from today up to 60 days ahead.';
}
if (!$errors) {
    // The appointment's own time counts as free, so it can stay where it is
    $freeTimes = available_slots($pdo, $doctorId, $date, $id);
    if ($freeTimes === null) {
        $errors[] = 'This doctor does not work on ' . date('l', strtotime($date)) . 's. Choose another date.';
    } elseif (!$freeTimes) {
        $errors[] = 'This doctor has no free time left on that date.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$errors) {
    $time = trim($_POST['appointment_time'] ?? '');

    if (!in_array($time, $freeTimes, true)) {
        $errors[] = 'Please choose one of the free times.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('
            SELECT id FROM appointments
            WHERE patient_id = ? AND appointment_date = ? AND appointment_time = ? AND slot_active = 1 AND id <> ?
        ');
        $stmt->execute([$appointment['patient_id'], $date, $time, $id]);
        if ($stmt->fetch()) {
            $errors[] = 'The patient already has another appointment at that time.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('
                UPDATE appointments SET doctor_id = ?, appointment_date = ?, appointment_time = ?
                WHERE id = ? AND status IN (\'pending\', \'approved\')
            ');
            $stmt->execute([$doctorId, $date, $time, $id]);

            flash('success', 'The appointment was updated.');
            redirect('/pages/admin/appointments/view.php?id=' . $id);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'That time was just booked by someone else. Please choose another time.';
                $freeTimes = available_slots($pdo, $doctorId, $date, $id);
            } else {
                throw $e;
            }
        }
    }
}

$currentTime = substr($appointment['appointment_time'], 0, 5);
require __DIR__ . '/../../../includes/header.php';
?>
<div class="card form-card">
    <h1>Change Appointment</h1>
    <p class="muted">
        <b><?= e($appointment['patient_name']) ?></b> · now on
        <?= e(date('d M Y', strtotime($appointment['appointment_date']))) ?> at <?= e(date('g:i A', strtotime($appointment['appointment_time']))) ?>
    </p>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="get">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <label>Doctor
            <select name="doctor_id" required>
                <?php foreach ($doctors as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $doctorId == $d['id'] ? 'selected' : '' ?>><?= e($d['department']) ?> — <?= e($d['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Date
            <input type="date" name="appointment_date" value="<?= e($date) ?>" min="<?= $today ?>" max="<?= $maximumDate ?>" required>
        </label>
        <button class="btn btn-light">Show free times</button>
    </form>

    <?php if ($freeTimes): ?>
        <form method="post" style="margin-top:24px">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <input type="hidden" name="doctor_id" value="<?= (int) $doctorId ?>">
            <input type="hidden" name="appointment_date" value="<?= e($date) ?>">

            <h2>Free times on <?= e(date('l, d M Y', strtotime($date))) ?></h2>
            <div class="slots">
                <?php foreach ($freeTimes as $t): ?>
                    <?php $isCurrent = $t === $currentTime && $doctorId == $appointment['doctor_id'] && $date === $appointment['appointment_date']; ?>
                    <label><input type="radio" name="appointment_time" value="<?= e($t) ?>" <?= $isCurrent ? 'checked' : '' ?> required><span><?= e(date('g:i A', strtotime($t))) ?></span></label>
                <?php endforeach; ?>
            </div>
            <button class="btn btn-primary">Save changes</button>
            <a class="btn btn-light" href="view.php?id=<?= (int) $id ?>">Cancel</a>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
