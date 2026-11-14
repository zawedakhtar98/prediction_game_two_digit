<?php
// upload.php - Admin video upload page (form + handler)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF token bootstrapping
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$errors = [];
$success = null;

require '../connection.php';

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
            $play_time = (!empty($_POST['slots'])) ? date('H:i:s', strtotime($_POST['slots'])) : date('H:i:s', strtotime('9:00:00'));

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
                    if ($conn) {
                        $stmt = $conn->prepare("INSERT INTO videos (title, filename, mime, size_bytes, duration_seconds, play_time) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param('ssssss', $title, $newName, $mime, $size, $_POST['duration_seconds'], $play_time);
                        $stmt->execute();
                        $stmt->close();
                    }
                    $success = "Video uploaded successfully!";
                }
            }
        }
    }
    // Refresh CSRF token after POST
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $csrf = $_SESSION['csrf_token'];
}

$smt = $conn->prepare("SELECT * FROM time_master WHERE is_active = 1 ORDER BY time_slot ASC");
$smt->execute();
$slots = $smt->get_result()->fetch_all(MYSQLI_ASSOC);
$smt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Video | Admin Panel</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Admin Royal Theme CSS -->
    <link rel="stylesheet" href="admin.css">
</head>

<body>
    <!-- Left Navigation and Header Container -->
    <?php require('nav.php'); ?>

    <div class="row justify-content-center">
        <div class="col-xl-7 col-lg-9 col-md-11">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="h5 m-0 fw-bold">Video Upload</h2>
                    <div class="small text-secondary">Assign draw video broadcast to designated time slots</div>
                </div>
                <a class="btn btn-royal-outline" href="list.php">View Video Library</a>
            </div>

            <?php if ($errors): ?>
                <div class="alert alert-danger mb-4">
                    <ul class="mb-0">
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php elseif ($success): ?>
                <div class="alert alert-success mb-4">
                    <strong>Success:</strong> <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <div class="box p-4">
                <form method="post" enctype="multipart/form-data" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="duration_seconds" id="duration_seconds">

                    <div class="mb-4">
                        <label class="form-label">Select Time Slot:</label>
                        <select name="slots" class="form-select form-control" required>
                            <option value="">-- Choose Schedule Slot Time --</option>
                            <?php foreach ($slots as $val): ?>
                                <option value="<?= htmlspecialchars($val['time_slot']) ?>">
                                    <?= htmlspecialchars($val['label']) ?> (<?= date('h:i A', strtotime($val['time_slot'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="small mt-1 text-secondary">The video will automatically stream at this designated slot time.</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Video File (MP4, WebM, MOV):</label>
                        <input class="form-control" type="file" name="video" accept=".mp4,.webm,.mov,.m4v,video/*" required>
                        <div class="small mt-1 text-secondary">Max file size: 100 MB. High-definition format recommended.</div>
                    </div>

                    <button class="btn btn-save w-100 py-2 mt-2" type="submit">
                        Upload &amp; Schedule Broadcast
                    </button>
                </form>
            </div>

            <div class="text-center mt-3">
                <span class="small text-secondary">
                    Server Directory: <code>uploads/videos/</code> &bull; Verified upload storage
                </span>
            </div>
        </div>
    </div>

    <!-- Layout Footer and Scripts -->
    <?php require('footer.php'); ?>

    <script>
        document.querySelector('input[type="file"][name="video"]').addEventListener('change', e => {
            const f = e.target.files[0];
            if (!f) return;
            const v = document.createElement('video');
            v.preload = 'metadata';
            v.onloadedmetadata = () => {
                URL.revokeObjectURL(v.src);
                const durationEl = document.getElementById('duration_seconds');
                if (durationEl) {
                    durationEl.value = Math.round(v.duration || 0);
                }
            };
            v.src = URL.createObjectURL(f);
        });
    </script>
</body>

</html>
