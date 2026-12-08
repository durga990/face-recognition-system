<?php
require 'helpers.php';
require_login();
require 'db.php';

const MAX_PHOTO_BYTES = 5 * 1024 * 1024;   // 5 MB
$allowedTypes = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'];

$error = '';
$success = false;
$old = ['name' => '', 'email' => '', 'class' => '', 'section' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $key => $_) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $file = $_FILES['photo'] ?? null;

    if ($old['name'] === '' || $old['class'] === '' || $old['section'] === '') {
        $error = 'Fill in name, class and section.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        $error = 'Choose a photo of the student.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > MAX_PHOTO_BYTES) {
        $error = 'The photo could not be uploaded. Use a JPG or PNG under 5 MB.';
    } else {
        // Check the real file contents, not just the extension the browser reports.
        $info = @getimagesize($file['tmp_name']);
        $type = $info[2] ?? null;

        if (!isset($allowedTypes[$type])) {
            $error = 'Only JPG or PNG photos are allowed.';
        } else {
            $dir = __DIR__ . '/uploads/students/';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            // Random name: no clashes, and nothing from the uploaded filename reaches the disk.
            $fileName = bin2hex(random_bytes(8)) . '.' . $allowedTypes[$type];

            try {
                $dup = $mysqli->prepare('SELECT id FROM students WHERE email = ? AND class = ? AND section = ? LIMIT 1');
                $dup->bind_param('sss', $old['email'], $old['class'], $old['section']);
                $dup->execute();
                $dup->store_result();
                $exists = $dup->num_rows > 0;
                $dup->close();

                if ($exists) {
                    $error = 'A student with this email is already enrolled in that class and section.';
                } elseif (!move_uploaded_file($file['tmp_name'], $dir . $fileName)) {
                    $error = 'The photo could not be saved. Check that uploads/students is writable.';
                } else {
                    $stmt = $mysqli->prepare('INSERT INTO students (name, email, class, section, photo) VALUES (?, ?, ?, ?, ?)');
                    $stmt->bind_param('sssss', $old['name'], $old['email'], $old['class'], $old['section'], $fileName);
                    $stmt->execute();
                    $stmt->close();
                    $success = true;
                    $enrolled = $old['name'];
                    $old = ['name' => '', 'email' => '', 'class' => $old['class'], 'section' => $old['section']];
                }
            } catch (mysqli_sql_exception $ex) {
                error_log('Enroll failed: ' . $ex->getMessage());
                $error = 'Could not save the student. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Enroll student - Face Attendance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Figtree:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="base.css">
    <link rel="stylesheet" href="enroll.css">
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
        <h1 class="page-title">Enroll a student</h1>
        <p class="page-lede">The camera recognises a student by this photo, so use a clear one.</p>

        <?php if ($success) : ?>
            <div class="alert alert-ok" role="status"><?= e($enrolled) ?> is enrolled. Class and section are kept so you can add the next student.</div>
        <?php endif; ?>
        <?php if ($error !== '') : ?>
            <div class="alert alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="post" enctype="multipart/form-data" novalidate>
                <div class="field">
                    <label for="name">Student name</label>
                    <input type="text" id="name" name="name" value="<?= e($old['name']) ?>" required autofocus>
                </div>
                <div class="field">
                    <label for="email">Student email <span class="hint">Absence notices are sent here</span></label>
                    <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="class">Class</label>
                        <input type="text" id="class" name="class" value="<?= e($old['class']) ?>" required>
                    </div>
                    <div class="field">
                        <label for="section">Section</label>
                        <input type="text" id="section" name="section" value="<?= e($old['section']) ?>" required>
                    </div>
                </div>

                <div class="field">
                    <label for="photo">Photo <span class="hint">JPG or PNG, up to 5 MB</span></label>
                    <div class="photo-row">
                        <div class="photo-preview frame" id="photoPreview" aria-hidden="true"><span>No photo</span></div>
                        <div class="photo-pick">
                            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png" required>
                            <ul class="tips">
                                <li>One face only, looking at the camera</li>
                                <li>Good light, no sunglasses or mask</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Enroll student</button>
            </form>
        </div>
    </main>

    <script>
        // Show the chosen photo so the teacher can check it before enrolling.
        document.getElementById('photo').addEventListener('change', function () {
            var box = document.getElementById('photoPreview');
            var file = this.files && this.files[0];
            if (!file) { box.style.backgroundImage = ''; box.classList.remove('has-photo'); return; }
            var reader = new FileReader();
            reader.onload = function (e) {
                box.style.setProperty('--photo', 'url(' + e.target.result + ')');
                box.classList.add('has-photo');
            };
            reader.readAsDataURL(file);
        });
    </script>
</body>
</html>
