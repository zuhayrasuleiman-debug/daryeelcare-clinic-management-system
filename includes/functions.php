<?php
// includes/functions.php
// Small helper functions used by many pages.

// Escape text before printing it in HTML (stops XSS).
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Send the browser to another page of our project and stop.
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

// Flash message: saved now, shown once on the next page.
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="alert alert-' . e($f['type']) . '">' . e($f['message']) . '</div>';
}

// CSRF protection: every form carries a secret token.
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function check_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
        http_response_code(403);
        exit('Invalid request. Please go back, refresh the page and try again.');
    }
}

// The dashboard of each role.
function dashboard_path(string $role): string
{
    return '/pages/' . $role . '/dashboard.php';
}

// Days of the week as MySQL/PHP date('N') numbers them: 1 = Monday ... 7 = Sunday.
function day_names(): array
{
    return [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
}

// A coloured label for an appointment or lab status.
function status_badge(string $status): string
{
    $colours = [
        'pending'   => 'wait',
        'approved'  => 'on',
        'completed' => 'done',
        'rejected'  => 'bad',
        'cancelled' => 'off',
        'no_show'   => 'bad',
    ];
    $class = $colours[$status] ?? 'off';
    return '<span class="status ' . $class . '">' . e(ucwords(str_replace('_', ' ', $status))) . '</span>';
}

// The doctors.id of the logged-in doctor (or false).
function my_doctor_id(PDO $pdo)
{
    $stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetchColumn();
}

// The patients.id of the logged-in patient (or false).
function my_patient_id(PDO $pdo)
{
    $stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetchColumn();
}

// Check that a text is a real date in the form YYYY-MM-DD.
function valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

// The free times ('09:00', '09:20', ...) of one doctor on one date.
// Returns null when the doctor does not work on that day of the week.
// $ignoreAppointmentId lets an appointment that is being moved keep its own time.
function available_slots(PDO $pdo, int $doctorId, string $date, int $ignoreAppointmentId = 0): ?array
{
    $day = (int) date('N', strtotime($date));

    $stmt = $pdo->prepare('SELECT start_time, end_time, slot_minutes FROM doctor_schedules WHERE doctor_id = ? AND day_of_week = ?');
    $stmt->execute([$doctorId, $day]);
    $schedule = $stmt->fetch();

    if (!$schedule) {
        return null;
    }

    // Times already taken by an active appointment (pending, approved, completed, no-show)
    $stmt = $pdo->prepare('
        SELECT appointment_time FROM appointments
        WHERE doctor_id = ? AND appointment_date = ? AND slot_active = 1 AND id <> ?
    ');
    $stmt->execute([$doctorId, $date, $ignoreAppointmentId]);
    $taken = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $taken[] = substr($row['appointment_time'], 0, 5);
    }

    $free = [];
    $start = strtotime($date . ' ' . $schedule['start_time']);
    $end = strtotime($date . ' ' . $schedule['end_time']);
    $step = (int) $schedule['slot_minutes'] * 60;

    // The whole slot must fit before the end of the working day
    for ($time = $start; $time + $step <= $end; $time += $step) {
        $slot = date('H:i', $time);
        if ($time <= time()) {
            continue;                 // a time that has already passed today
        }
        if (!in_array($slot, $taken, true)) {
            $free[] = $slot;
        }
    }
    return $free;
}

// Age in years from a date of birth (or a dash).
function age_from_dob(?string $dob): string
{
    if (!$dob) {
        return '—';
    }
    return (string) (new DateTime($dob))->diff(new DateTime('today'))->y;
}

// Save an uploaded lab file (PDF, JPG or PNG, max 5 MB) in the uploads folder.
// Returns the new random file name, or null when no file was chosen.
// Problems are added to $errors.
function save_lab_file(array $file, array &$errors): ?string
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'The file could not be uploaded. Please try again.';
        return null;
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        $errors[] = 'The file must be 5 MB or smaller.';
        return null;
    }

    // Check the real type of the file, not only its name
    $allowedTypes = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedTypes[$mime])) {
        $errors[] = 'Only PDF, JPG and PNG files are allowed.';
        return null;
    }

    $uploadDir = __DIR__ . '/../uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // A random name, so nobody can guess it and an old file is never overwritten
    $name = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $name)) {
        $errors[] = 'Could not save the uploaded file.';
        return null;
    }
    return $name;
}

// Delete a file from the uploads folder (used when saving the database row failed).
function delete_lab_file(?string $name): void
{
    if ($name) {
        $path = __DIR__ . '/../uploads/' . basename($name);
        if (is_file($path)) {
            unlink($path);
        }
    }
}
