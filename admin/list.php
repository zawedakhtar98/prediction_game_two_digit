<?php
// list.php - Shows uploaded videos, optionally from DB if enabled
session_start();
// error_reporting(1);

require  '../connection.php';

$uploadDir = __DIR__ . '/uploads/videos';
$rows = [];

if ($conn) {
    $stmt = $conn->prepare("SELECT * FROM videos ORDER BY id DESC");
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);;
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
    // Sort by modified time desc
    usort($rows, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Uploaded Videos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
</head>

<body>
    <!-- <div class="admin-title">ADMIN PANEL</div> -->

    <?php require('nav.php') ?>
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 m-0">Uploaded Videos</h1>
            <a class="btn btn-outline-light btn-sm bg-primary" href="upload.php">+ Upload New</a>
        </div>

        <?php if (empty($rows)): ?>
            <div class="alert alert-info">No videos uploaded yet.</div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($rows as $r):
                    $publicPath = 'uploads/videos/' . $r['filename'];
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body">
                                <h2 class="h6 mb-2"><?= htmlspecialchars($r['title']) ?></h2>
                                <div class="ratio ratio-16x9 mb-3">
                                    <video controls preload="metadata">
                                        <source src="<?= htmlspecialchars($publicPath) ?>" type="<?= htmlspecialchars($r['mime']) ?>">
                                        Your browser does not support the video tag.
                                    </video>
                                </div>
                                <div class="small text-secondary">
                                    <!-- <div>Size: <?= number_format(($r['size_bytes'] ?? 0) / (1024 * 1024), 2) ?> MB</div> -->
                                    <div>Play Time: <?= ($r['play_time']) ? date('h:i A', strtotime($r['play_time'])) : '-' ?></div>
                                    <div>Uploaded At: <?= date('d-m-Y h:i A', strtotime($r['created_at'])) ?></div>
                                    <div class="text-center mt-4">
                                        <a href="delete_video.php?id=<?php echo $r['id']; ?>" class="btn btn-primary">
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

    <div class="container-fluid bg-primary py-5" id="lucky-draw-video">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="h3 m-0 text-white">Lucky Draw Videos</h3>
            </div>
            <?php

            // $sql = "SELECT id, video FROM bhutan_3d_result WHERE is_video_deleted = ? ORDER BY id DESC";
            $sql = "SELECT id, video FROM bhutan_3d_result WHERE is_video_deleted = 0 AND video IS NOT NULL AND video!='' ORDER BY id DESC";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            $result = $stmt->get_result();
            $lv_result = $result->fetch_all(MYSQLI_ASSOC);


            $stmt->close();
            // print_r(count($lv_result));die;

            ?>
            <?php if (empty($lv_result)): ?>
                <div class="alert alert-info">No videos uploaded yet.</div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($lv_result as $r):
                        $publicPath = 'uploads/videos/' . $r['video'];
                    ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-body">
                                    <div class="ratio ratio-16x9 mb-3">
                                        <video controls preload="metadata">
                                            <source src="<?= htmlspecialchars($publicPath) ?>" type="video/mp4">
                                            Your browser does not support the video tag.
                                        </video>
                                    </div>
                                    <div class="small text-secondary">
                                        <div class="text-center mt-4">
                                            <a href="delete_lucky_video.php?id=<?php echo $r['id']; ?>" class="btn btn-primary">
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
    </div>

</body>

</html>