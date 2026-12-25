<?php
// Task: Log out (only by POST with a CSRF token)

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}
check_csrf();

$_SESSION = [];                 // 1. forget who the user was
session_regenerate_id(true);    // 2. delete the old session on the server and give the browser a new, empty one

flash('success', 'You have logged out.');   // saved in the new session, so the login page can show it
redirect('/pages/login.php');
