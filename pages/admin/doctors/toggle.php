<?php
// Task: Activate or deactivate a doctor's account

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/doctors/index.php');
}
check_csrf();

$id = (int) ($_POST['id'] ?? 0);

// The status lives in users.is_active. An inactive doctor cannot log in (login.php checks it).
$stmt = $pdo->prepare(
    'UPDATE users u JOIN doctors d ON d.user_id = u.id
     SET u.is_active = 1 - u.is_active
     WHERE d.id = ?'
);
$stmt->execute([$id]);

flash('success', 'The doctor\'s status was changed.');
redirect('/pages/admin/doctors/index.php');
