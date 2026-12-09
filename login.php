<?php
session_start();
require 'helpers.php';

if (!empty($_SESSION['faculty_id'])) {
    header('Location: dashboard.php');
    exit;
}

require 'db.php';

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $mysqli->prepare('SELECT id, password_hash FROM faculty WHERE username = ?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $stmt->bind_result($facultyId, $hash);

    $valid = false;
    if ($stmt->fetch()) {
        $valid = password_verify($password, $hash);
    }
    $stmt->close();

    if ($valid) {
        session_regenerate_id(true);
        $_SESSION['faculty_id'] = $facultyId;
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Incorrect username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in - Face Attendance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Figtree:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="base.css">
</head>
<body>
    <main class="auth">
        <div class="auth-card card">
            <a class="brand" href="index.php"><span class="brand-mark frame" aria-hidden="true"></span>Face Attendance</a>
            <h1>Log in</h1>
            <p class="sub">Use your faculty account to take attendance.</p>

            <?php if ($error !== '') : ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <div class="field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Log in</button>
            </form>

            <p class="auth-foot">No account yet? <a href="register.php">Create one</a></p>
        </div>
    </main>
</body>
</html>
