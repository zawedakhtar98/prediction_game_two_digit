<?php
// list.php - Shows uploaded videos, optionally from DB if enabled
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../connection.php';

$uploadDir = __DIR__ . '/uploads/videos';
$rows = [];

if ($conn) {
    $stmt = $conn->prepare("SELECT * FROM videos ORDER BY id DESC");
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    // No DB: scan directory and make a simple list
    $files = @scandir($uploadDir) ?: [];
    foreach ($files as $f) {
        if ($f === '.' || $f === '..') continue;
        $path = $uploadDir . '/' . $f;
        if (is_file($path)) {
            $rows[] = [
                'id' => null,
                'title' => pathinfo($f, PATHINFO_FILENAME),
                'filename' => $f,
                'mime' => mime_content_type($path) ?: 'video/mp4',
                'size_bytes' => filesize($path),
                'created_at' => date('Y-m-d H:i:s', filemtime($path))
            ];
        }
    }
    usort($rows, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
}

// Fetch Lucky Draw Videos
$lv_result = [];
if ($conn) {
    $sql = "SELECT id, video FROM bhutan_3d_result WHERE is_video_deleted = 0 AND video IS NOT NULL AND video != '' ORDER BY id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();
    $lv_result = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Uploaded Videos Library | Admin Panel</title>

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

    <!-- Section 1: Scheduled Broadcast Videos -->
    <div class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h2 class="h5 m-0 fw-bold">Broadcast Videos Library</h2>
                <div class="small text-secondary">Videos assigned to time slots for automatic live broadcast</div>
            </div>
            <a class="btn btn-save" href="upload.php">+ Upload Video</a>
        </div>

        <?php if (empty($rows)): ?>
            <div class="alert alert-info">No broadcast videos uploaded yet. Use the "Upload Video" button above to add one.</div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($rows as $r):
                    $publicPath = 'uploads/videos/' . $r['filename'];
                ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="card h-100">
                            <div class="heading d-flex justify-content-between align-items-center py-2 px-3" style="font-size: 0.9rem;">
                                <div class="text-truncate" style="max-width: 75%;" title="<?= htmlspecialchars($r['title']) ?>">
                                    <?= htmlspecialchars($r['title']) ?>
                                </div>
                                <span class="badge badge-gold">Scheduled Slot</span>
                            </div>
                            <div class="card-body p-3">
                                <div class="ratio ratio-16x9 mb-3 rounded-2 overflow-hidden" style="border: 1px solid var(--admin-border); background: #000;">
                                    <video controls preload="metadata">
                                        <source src="<?= htmlspecialchars($publicPath) ?>" type="<?= htmlspecialchars($r['mime']) ?>">
                                        Your browser does not support the video tag.
                                    </video>
                                </div>
                                <div class="small d-flex flex-column gap-1 text-secondary">
                                    <div class="d-flex justify-content-between">
                                        <span>Scheduled Play Time:</span>
                                        <strong class="text-warning"><?= ($r['play_time']) ? date('h:i A', strtotime($r['play_time'])) : '-' ?></strong>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span>Uploaded At:</span>
                                        <span><?= date('d-m-Y h:i A', strtotime($r['created_at'])) ?></span>
                                    </div>
                                    <div class="text-center mt-3 pt-2 border-top" style="border-color: var(--admin-border) !important;">
                                        <a href="delete_video.php?id=<?php echo $r['id']; ?>" 
                                           onclick="return confirm('Are you sure you want to permanently delete this video?');" 
                                           class="btn btn-sm btn-danger px-4">
                                            Delete Video
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <!-- Layout Footer and Scripts -->
    <?php require('footer.php'); ?>
</body>

</html>
