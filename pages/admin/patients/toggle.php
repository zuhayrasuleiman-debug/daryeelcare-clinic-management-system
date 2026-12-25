<?php
// Task: Block or unblock a patient's account (the records are kept)

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/patients/index.php');
}
check_csrf();

$id = (int) ($_POST['id'] ?? 0);

// The status lives in users.is_active. A blocked patient cannot log in (login.php checks it).
$stmt = $pdo->prepare(
    'UPDATE users u JOIN patients p ON p.user_id = u.id
     SET u.is_active = 1 - u.is_active
     WHERE p.id = ?'
);
$stmt->execute([$id]);

flash('success', 'The patient\'s account status was changed.');
redirect('/pages/admin/patients/view.php?id=' . $id);
