<?php
// upload.php - Admin video upload page (form + handler)
session_start();
// optional

// CSRF token bootstrapping
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$errors = [];
$success = null;

require  '../connection.php';

// Ensure upload directory exists
$uploadDir = __DIR__ . '/uploads/videos';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0775, true);
}

// Handle POST (file upload)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = "Invalid CSRF token.";
    } else {
        $title = 'Video Title';
        if (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Please select a video file.";
        } else {
            $file = $_FILES['video'];
            $tmpPath = $file['tmp_name'];
            $origName = $file['name'];
            $size = (int)$file['size'];
            $title = $origName;
            $play_time = ($_POST['slots']) ? date('H:i:s', strtotime($_POST['slots'])) : date('H:i:s', strtotime('9:00:00'));

            // Configurable limits
            $maxSize = 100 * 1024 * 1024; // 100 MB
            $allowedExtensions = ['mp4', 'webm', 'mov', 'm4v'];
            $allowedMimes = ['video/mp4', 'video/webm', 'video/quicktime'];

            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExtensions, true)) {
                $errors[] = "Invalid extension. Allowed: " . implode(", ", $allowedExtensions);
            }

            // Detect real MIME
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $tmpPath) : $file['type'];
            if ($finfo) {
                finfo_close($finfo);
            }

            if (!in_array($mime, $allowedMimes, true)) {
                $errors[] = "Invalid file type. Detected: " . htmlspecialchars($mime);
            }
            if ($size <= 0 || $size > $maxSize) {
                $errors[] = "File size must be between 1 byte and " . number_format($maxSize / (1024 * 1024)) . " MB.";
            }

            if (!$errors) {
                // Generate safe unique filename
                $safeBase = preg_replace('/[^a-zA-Z0-9-_]/', '_', pathinfo($origName, PATHINFO_FILENAME));
                $unique = bin2hex(random_bytes(6));
                $newName = $safeBase . '_' . $unique . '.' . $ext;
                $destPath = $uploadDir . '/' . $newName;

                if (!move_uploaded_file($tmpPath, $destPath)) {
                    $errors[] = "Failed to move uploaded file.";
                } else {
                    // (Optional) insert into DB
                    if ($conn) {
                        $stmt = $conn->prepare("INSERT INTO videos (title, filename, mime, size_bytes,duration_seconds,play_time) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param('ssssss', $title, $newName, $mime, $size, $_POST['duration_seconds'], $play_time);
                        $stmt->execute();
                    }
                    $success = "Uploaded successfully!";
                }
            }
        }
    }
    // Refresh CSRF token after POST
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $csrf = $_SESSION['csrf_token'];
}
$smt  = $conn->prepare("SELECT * FROM time_master");
$smt->execute();
$slots = $smt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Upload Video</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
</head>

<body>
    <?php require('nav.php') ?>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 m-0">Upload Video</h1>
                    <a class="btn btn-outline-light btn-sm bg-primary" href="list.php">View All</a>
                </div>

                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $e): ?>
                                <li><?= htmlspecialchars($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php elseif ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <form method="post" enctype="multipart/form-data" novalidate>
                            <div class="mb-3 mt-2">
                                <select name="slots" class="form-control">
                                    <option value=""> Select Time Slots</option>
                                    <?php
                                    foreach ($slots as $val) {
                                        echo "<option value='" . $val['time_slot'] . "'> " . $val['label'] . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="duration_seconds" id="duration_seconds">
                            <div class="mb-3">
                                <!-- <label class="form-label">Video file (MP4/WebM/MOV)</label> -->
                                <input class="form-control" type="file" name="video" accept=".mp4,.webm,.mov,.m4v,video/*" required>
                                <!-- <div class="form-text text-secondary">Max 100 MB</div> -->
                            </div>
                            <button class="btn btn-primary" type="submit">Upload</button>
                        </form>
                    </div>
                </div>

                <p class="mt-3 small text-secondary">Tip: Ensure <code>uploads/videos</code> is writable by the web server.</p>
            </div>
        </div>
    </div>
    <script>
        document.querySelector('input[type="file"][name="video"]').addEventListener('change', e => {
            const f = e.target.files[0];
            if (!f) return;
            const v = document.createElement('video');
            v.preload = 'metadata';
            v.onloadedmetadata = () => {
                URL.revokeObjectURL(v.src);
                document.getElementById('duration_seconds').value = Math.round(v.duration || 0);
            };
            v.src = URL.createObjectURL(f);
        });
    </script>
</body>

</html>