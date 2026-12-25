<?php
// Task: Open an uploaded lab file, but only for people who may see it
// The uploads folder itself is closed to the browser (uploads/.htaccess), so every file goes through this check.

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

$stmt = $pdo->prepare('
    SELECT l.file_path, a.patient_id, a.doctor_id
    FROM lab_results l
    JOIN visits v       ON v.id = l.visit_id
    JOIN appointments a ON a.id = v.appointment_id
    WHERE l.id = ?
');
$stmt->execute([$id ?: 0]);
$lab = $stmt->fetch();

if (!$lab || !$lab['file_path']) {
    http_response_code(404);
    exit('File not found.');
}

// Who may open it: the admin, the doctor of that visit, or the patient himself/herself
$allowed = false;
if ($_SESSION['role'] === 'admin') {
    $allowed = true;
} elseif ($_SESSION['role'] === 'doctor') {
    $allowed = (int) my_doctor_id($pdo) === (int) $lab['doctor_id'];
} elseif ($_SESSION['role'] === 'patient') {
    $allowed = (int) my_patient_id($pdo) === (int) $lab['patient_id'];
}

if (!$allowed) {
    http_response_code(403);
    exit('You do not have permission to open this file.');
}

$path = __DIR__ . '/../uploads/' . basename($lab['file_path']);
if (!is_file($path)) {
    http_response_code(404);
    exit('File not found.');
}

$types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'];
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="lab-result-' . (int) $id . '.' . $ext . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
