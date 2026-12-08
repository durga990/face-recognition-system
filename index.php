<?php
session_start();
if (!empty($_SESSION['faculty_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Face Attendance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Figtree:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="base.css">
    <link rel="stylesheet" href="index.css">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="index.php"><span class="brand-mark frame" aria-hidden="true"></span>Face Attendance</a>
        <a class="btn btn-ghost btn-sm" href="login.php">Log in</a>
    </header>

    <main class="hero page">
        <div class="hero-copy">
            <h1>Point the camera at the class. Attendance marks itself.</h1>
            <p>Enroll each student once with a photo. When class starts, the camera recognises who is in the room, records them as present, and emails everyone who is not.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="login.php">Log in</a>
                <a class="btn btn-ghost" href="register.php">Create faculty account</a>
            </div>
        </div>

        <div class="scan" role="img" aria-label="Illustration: a face detected by the camera and marked present">
            <svg viewBox="0 0 200 250" aria-hidden="true">
                <path d="M16 250C16 192 56 172 100 172s84 20 84 78z" fill="#34306F"/>
                <rect x="86" y="140" width="28" height="40" rx="10" fill="#2A2663"/>
                <ellipse cx="100" cy="100" rx="46" ry="56" fill="#3E3A7E"/>
            </svg>
            <div class="target frame"></div>
            <div class="scan-line"></div>
            <div class="chip">
                <span class="chip-name">Ravi Kumar</span>
                <span class="badge-present">Present</span>
            </div>
        </div>
    </main>

    <section class="steps page" aria-label="How it works">
        <ol>
            <li><strong>Enroll once.</strong> Add a student with a clear front-facing photo.</li>
            <li><strong>Open the camera.</strong> Choose class, section and topic, then start.</li>
            <li><strong>Absentees are told.</strong> Anyone not recognised gets an email.</li>
        </ol>
    </section>
</body>
</html>
