<?php
// includes/auth.php
// Starts the session safely and protects pages by login and by role.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,     // JavaScript cannot read the session cookie
        'samesite' => 'Lax',    // the cookie is not sent from other websites' forms
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// Session expiry: if the user did nothing for SESSION_TIMEOUT seconds, log them out.
if (isset($_SESSION['user_id'])) {
    $last = $_SESSION['last_activity'] ?? time();
    if (time() - $last > SESSION_TIMEOUT) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('error', 'Your session expired. Please log in again.');
    } else {
        $_SESSION['last_activity'] = time();
    }
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'   => $_SESSION['user_id'],
        'name' => $_SESSION['full_name'],
        'role' => $_SESSION['role'],
    ];
}

// Put at the top of every private page.
function require_login(): void
{
    if (!is_logged_in()) {
        if (empty($_SESSION['flash'])) {
            flash('error', 'Please log in first.');
        }
        redirect('/pages/login.php');
    }
}

// Put at the top of a page that only one role may open.
function require_role(string $role): void
{
    require_login();
    if ($_SESSION['role'] !== $role) {
        flash('error', 'You do not have permission to open that page.');
        redirect(dashboard_path($_SESSION['role']));
    }
}
