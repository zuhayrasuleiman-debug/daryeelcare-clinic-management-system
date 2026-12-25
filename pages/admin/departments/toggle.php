<?php
// Task: Activate or deactivate a department

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

// Only a POST form with a valid token may change data (Chapter 7)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/departments/index.php');
}
check_csrf();

$id = (int) ($_POST['id'] ?? 0);

// 1 becomes 0 (deactivate), 0 becomes 1 (activate). The row is never removed.
$stmt = $pdo->prepare('UPDATE departments SET is_active = 1 - is_active WHERE id = ?');
$stmt->execute([$id]);

flash('success', 'The department status was changed.');
redirect('/pages/admin/departments/index.php');
