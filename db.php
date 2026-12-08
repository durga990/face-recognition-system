<?php
// db.php - database connection. Reads config.ini; falls back to XAMPP defaults.
require_once __DIR__ . '/helpers.php';

$cfg = app_config()['db'] ?? [];
$host = $cfg['host']     ?? 'localhost';
$user = $cfg['user']     ?? 'root';
$pass = $cfg['password'] ?? '';
$db   = $cfg['name']     ?? 'class_attendance_system';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $mysqli = new mysqli($host, $user, $pass, $db);
    $mysqli->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    error_log('DB connection failed: ' . $ex->getMessage());
    http_response_code(500);
    die('Cannot connect to the database. Start MySQL in XAMPP, import database.sql, and check config.ini.');
}
