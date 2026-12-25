<?php
// includes/config.example.php
// A safe copy of the settings that is uploaded to GitHub.
// The setup script copies this file to includes/config.php (config.php is NOT uploaded).
// If you set the project up by hand: copy this file, rename the copy to config.php,
// then change the values below if your computer is different.

define('APP_NAME', 'DaryeelCare');
define('BASE_URL', '/daryeelcare_clinic');   // the folder name inside C:\xampp\htdocs

// Database settings (XAMPP default: user root, no password)
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);                // XAMPP default; the setup script changes it if your MySQL uses another port
define('DB_NAME', 'daryeelcare_clinic');
define('DB_USER', 'root');
define('DB_PASS', '');

// Clinic time zone, so PHP and MySQL agree on what "today" is
define('APP_TIMEZONE', 'Africa/Mogadishu');

// Log the user out after this many seconds without any click (30 minutes)
define('SESSION_TIMEOUT', 1800);

// true while we develop on our own computer, false on a real server
define('DEV_MODE', true);

date_default_timezone_set(APP_TIMEZONE);

if (DEV_MODE) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');      // never show errors to visitors
}
