<?php
session_start();
require 'helpers.php';
require 'db.php';

$errors = [];
$success = false;
$old = ['name' => '', 'email' => '', 'username' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name']     = trim($_POST['name'] ?? '');
    $old['email']    = trim($_POST['email'] ?? '');
    $old['username'] = trim($_POST['username'] ?? '');
    $password        = $_POST['password'] ?? '';
    $confirm         = $_POST['confirm'] ?? '';

    if ($old['name'] === '') {
        $errors[] = 'Enter your full name.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $old['username'])) {
        $errors[] = 'Username must be 3-30 characters: letters, numbers, dot, dash or underscore.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        try {
            $check = $mysqli->prepare('SELECT id FROM faculty WHERE username = ? OR email = ? LIMIT 1');
            $check->bind_param('ss', $old['username'], $old['email']);
            $check->execute();
            $check->store_result();
            $exists = $check->num_rows > 0;
            $check->close();

            if ($exists) {
                $errors[] = 'That username or email is already registered.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $mysqli->prepare('INSERT INTO faculty (name, email, username, password_hash) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('ssss', $old['name'], $old['email'], $old['username'], $hash);
                $stmt->execute();
                $stmt->close();
                $success = true;
            }
        } catch (mysqli_sql_exception $ex) {
            error_log('Register failed: ' . $ex->getMessage());
            $errors[] = 'Could not create the account. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account - Face Attendance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Figtree:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="base.css">
</head>
<body>
    <main class="auth">
        <div class="auth-card card">
            <a class="brand" href="index.php"><span class="brand-mark frame" aria-hidden="true"></span>Face Attendance</a>
            <h1>Create faculty account</h1>
            <p class="sub">You will use this to enroll students and take attendance.</p>

            <?php if ($success) : ?>
                <div class="alert alert-ok" role="status">Account created. <a href="login.php">Log in</a></div>
            <?php endif; ?>

            <?php if ($errors) : ?>
                <div class="alert alert-error" role="alert">
                    <?php foreach ($errors as $msg) : ?><div><?= e($msg) ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!$success) : ?>
            <form method="post" novalidate>
                <div class="field">
                    <label for="name">Full name</label>
                    <input type="text" id="name" name="name" value="<?= e($old['name']) ?>" autocomplete="name" required autofocus>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email" required>
                </div>
                <div class="field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" autocomplete="username" required>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="8+ characters" autocomplete="new-password" required>
                    </div>
                    <div class="field">
                        <label for="confirm">Confirm password</label>
                        <input type="password" id="confirm" name="confirm" autocomplete="new-password" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Create account</button>
            </form>
            <?php endif; ?>

            <p class="auth-foot">Already registered? <a href="login.php">Log in</a></p>
        </div>
    </main>
</body>
</html>
