<?php
require 'helpers.php';
require_login();
require 'db.php';

$name = '';
$studentCount = null;
$sessionsToday = null;

try {
    $stmt = $mysqli->prepare('SELECT name FROM faculty WHERE id = ?');
    $stmt->bind_param('i', $_SESSION['faculty_id']);
    $stmt->execute();
    $stmt->bind_result($name);
    $stmt->fetch();
    $stmt->close();

    $studentCount = (int) $mysqli->query('SELECT COUNT(*) FROM students')->fetch_row()[0];
    $sessionsToday = (int) $mysqli->query(
        'SELECT COUNT(DISTINCT class, section, topic) FROM attendance WHERE DATE(marked_at) = CURDATE()'
    )->fetch_row()[0];
} catch (mysqli_sql_exception $ex) {
    error_log('Dashboard query failed: ' . $ex->getMessage());
}

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$first = $name !== '' ? explode(' ', trim($name))[0] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Face Attendance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Figtree:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="base.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="dashboard.php"><span class="brand-mark frame" aria-hidden="true"></span>Face Attendance</a>
        <div class="topbar-right">
            <a class="btn btn-ghost btn-sm" href="logout.php">Log out</a>
        </div>
    </header>

    <main class="page">
        <h1 class="page-title"><?= e($greeting) ?><?= $first !== '' ? ', ' . e($first) : '' ?></h1>
        <p class="page-lede">Take attendance for a class, or add a new student first.</p>

        <div class="stats">
            <div class="stat">
                <span class="stat-num"><?= $studentCount === null ? '-' : $studentCount ?></span>
                <span class="stat-label">Students enrolled</span>
            </div>
            <div class="stat">
                <span class="stat-num"><?= $sessionsToday === null ? '-' : $sessionsToday ?></span>
                <span class="stat-label">Sessions taken today</span>
            </div>
        </div>

        <div class="actions">
            <a class="action action-primary" href="mark_attendance.php">
                <h2>Take attendance</h2>
                <p>Open the camera and mark who is present in class.</p>
            </a>
            <a class="action" href="enroll_student.php">
                <h2>Enroll a student</h2>
                <p>Add a student with a photo so the camera can recognise them.</p>
            </a>
        </div>
    </main>
</body>
</html>
