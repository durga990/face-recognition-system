<?php
require 'helpers.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Take attendance - Face Attendance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Figtree:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="base.css">
    <link rel="stylesheet" href="mark_attendance.css">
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
        <h1 class="page-title">Take attendance</h1>
        <p class="page-lede">Tell us which class this is. A camera window opens on this computer.</p>

        <div class="card">
            <form method="post" action="start_attendance.php">
                <div class="field-row">
                    <div class="field">
                        <label for="class">Class</label>
                        <input type="text" id="class" name="class" placeholder="e.g. CSE 3rd year" required autofocus>
                    </div>
                    <div class="field">
                        <label for="section">Section</label>
                        <input type="text" id="section" name="section" placeholder="e.g. A" required>
                    </div>
                </div>
                <div class="field">
                    <label for="topic">Topic <span class="hint">Shown in the email sent to absent students</span></label>
                    <input type="text" id="topic" name="topic" placeholder="e.g. Operating Systems, Unit 2" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Open camera</button>
            </form>
            <p class="camera-note">Class and section must match what you entered when enrolling students. Press <kbd>Q</kbd> in the camera window to finish.</p>
        </div>
    </main>
</body>
</html>
