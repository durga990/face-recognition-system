<?php
require 'helpers.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: mark_attendance.php');
    exit;
}

$class   = trim($_POST['class'] ?? '');
$section = trim($_POST['section'] ?? '');
$topic   = trim($_POST['topic'] ?? '');

if ($class === '' || $section === '' || $topic === '') {
    header('Location: mark_attendance.php');
    exit;
}

// Release the session lock: otherwise every other tab of this site would freeze while the camera is open.
session_write_close();

// The camera stays open until the teacher presses Q, which can be longer than PHP's default 30 s limit.
set_time_limit(0);
ignore_user_abort(true);
chdir(__DIR__);

// escapeshellarg() on EACH argument keeps names with spaces intact and blocks command injection.
$cmd = escapeshellarg(python_binary()) . ' attendance.py '
     . escapeshellarg($class) . ' ' . escapeshellarg($section) . ' ' . escapeshellarg($topic)
     . ' 2>&1';   // 2>&1 so Python errors show up on this page instead of vanishing

$lines = [];
$code = 0;
exec($cmd, $lines, $code);
$output = trim(implode("\n", $lines));

$present = $total = null;
if (preg_match('/^RESULT present=(\d+) total=(\d+)$/m', $output, $m)) {
    $present = (int) $m[1];
    $total = (int) $m[2];
}
$ok = ($code === 0 && $present !== null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Attendance result - Face Attendance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Figtree:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="base.css">
    <link rel="stylesheet" href="start_attendance.css">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="dashboard.php"><span class="brand-mark frame" aria-hidden="true"></span>Face Attendance</a>
        <div class="topbar-right">
            <a class="btn btn-ghost btn-sm" href="logout.php">Log out</a>
        </div>
    </header>

    <main class="page page-narrow">
        <a class="back-link" href="dashboard.php">&larr; Dashboard</a>

        <?php if ($ok) : ?>
            <h1 class="page-title">Attendance saved</h1>
            <p class="page-lede"><?= e($class) ?> - <?= e($section) ?> &middot; <?= e($topic) ?></p>
            <div class="result">
                <span class="result-num"><?= $present ?></span>
                <span class="result-of">of <?= $total ?> present</span>
            </div>
        <?php else : ?>
            <h1 class="page-title">Attendance did not finish</h1>
            <div class="alert alert-error" role="alert">Nothing was saved. Read the log below to see why, fix it, then try again.</div>
        <?php endif; ?>

        <?php if ($output !== '') : ?>
            <h2 class="log-title">Log</h2>
            <pre class="log"><?= e($output) ?></pre>
        <?php endif; ?>

        <div class="after">
            <a class="btn btn-primary" href="mark_attendance.php"><?= $ok ? 'Take another' : 'Try again' ?></a>
            <a class="btn btn-ghost" href="dashboard.php">Back to dashboard</a>
        </div>
    </main>
</body>
</html>
