<?php
// includes/db.php
// Opens ONE connection to MySQL with PDO. Every page that needs the database includes this file.
require_once __DIR__ . '/config.php';

$dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // stop on any SQL error
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows come back as ['column' => value]
    PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements (stops SQL injection)
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    // MySQL uses the same clock as PHP, so CURDATE() and date('Y-m-d') give the same day
    $pdo->exec("SET time_zone = '" . date('P') . "'");
} catch (PDOException $e) {
    if (DEV_MODE) {
        exit('Database connection failed: ' . $e->getMessage());
    }
    exit('Sorry, the system is not available right now. Please try again later.');
}
