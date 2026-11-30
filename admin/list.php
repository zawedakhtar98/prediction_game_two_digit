<?php
// list.php - Shows uploaded videos, optionally from DB if enabled
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../connection.php';

// Automatically sweep and delete videos that played full 2+ minutes ago
if ($conn) {
    cleanup_played_videos($conn);
}

// Handle AJAX check for video list updates / deletions
if (isset($_GET['action']) && $_GET['action'] === 'check_updates') {
    header('Content-Type: application/json; charset=utf-8');
    $video_ids = [];
    if ($conn) {
        $stmt = $conn->prepare("SELECT id FROM videos ORDER BY id DESC");
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $video_ids[] = (int)$r['id'];
        }
        $stmt->close();
    }
    echo json_encode([
        'status' => true,
        'count'  => count($video_ids),
        'ids'    => $video_ids
    ]);
    exit;
}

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

    <style>
        .badge-live-sync {
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            padding: 0.35rem 0.75rem;
            background: rgba(22, 163, 74, 0.12);
            color: #4ade80;
            border: 1px solid rgba(74, 222, 128, 0.25);
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .pulse-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background-color: #22c55e;
            box-shadow: 0 0 8px #22c55e;
            animation: pulse-ring 1.8s infinite;
        }

        @keyframes pulse-ring {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
            }

            70% {
                transform: scale(1.1);
                box-shadow: 0 0 0 6px rgba(34, 197, 94, 0);
            }

            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(34, 197, 94, 0);
            }
        }

        .video-card-transition {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
    </style>
</head>

<body>
    <!-- Left Navigation and Header Container -->
    <?php require('nav.php'); ?>

    <!-- Flash Notifications -->
    <div id="flash-alert-container">
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
                <span class="me-2">✅</span>
                <div>Video deleted successfully from server and database.</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
                <span class="me-2">⚠️</span>
                <div><?= htmlspecialchars($_GET['error']) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Section 1: Scheduled Videos -->
    <div class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h2 class="h5 m-0 fw-bold">Videos Library</h2>

                </div>
                <div class="small text-secondary">Videos assigned to time slots for automatic live broadcast (auto-deleted 2 minutes after full play)</div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary px-3" onclick="location.reload();" title="Refresh List Now">
                    🔄 Refresh
                </button>
                <a class="btn btn-save" href="upload.php">+ Upload Video</a>
            </div>
        </div>

        <?php if (empty($rows)): ?>
            <div class="alert alert-info" id="no-videos-alert">No videos uploaded yet. Use the "Upload Video" button above to add one.</div>
        <?php else: ?>
            <div class="row g-4" id="videos-grid-container">
                <?php foreach ($rows as $r):
                    $publicPath = 'uploads/videos/' . $r['filename'];
                ?>
                    <div class="col-md-6 col-xl-4 video-card-wrapper video-card-transition" id="video-card-<?= $r['id'] ?>" data-video-id="<?= $r['id'] ?>">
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
                                <div class="small d-flex flex-column gap-1">
                                    <div class="d-flex justify-content-between">
                                        <span>Scheduled Play Time:</span>
                                        <strong class="text-warning"><?= ($r['play_time']) ? date('h:i A', strtotime($r['play_time'])) : '-' ?></strong>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span>Uploaded At:</span>
                                        <span><?= date('d-m-Y h:i A', strtotime($r['created_at'])) ?></span>
                                    </div>
                                    <div class="text-center mt-3 pt-2 border-top" style="border-color: var(--admin-border) !important;">
                                        <a href="delete_video.php?id=<?= $r['id'] ?>"
                                            onclick="return handleDeleteVideoClick(event, <?= (int)$r['id'] ?>);"
                                            class="btn btn-sm btn-danger px-4"
                                            id="btn-delete-<?= $r['id'] ?>">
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

    <!-- Auto-Refresh & Instant Deletion Script -->
    <script>
        (function() {
            // Initial active video IDs rendered on page
            let activeVideoIds = <?= json_encode(array_map('intval', array_column($rows, 'id'))) ?>;
            let isPollingEnabled = true;

            // 1. Periodic background polling: detects automatic deletion (e.g. 2 minutes post-playback)
            function pollForVideoDeletions() {
                if (!isPollingEnabled || document.hidden) return;

                fetch('list.php?action=check_updates', {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data && data.status && Array.isArray(data.ids)) {
                            const serverIds = data.ids.map(Number);
                            const localIds = activeVideoIds.map(Number);

                            // Detect if any video that was previously present on list.php has been deleted
                            const anyVideoDeleted = localIds.some(id => !serverIds.includes(id));
                            const totalCountChanged = serverIds.length !== localIds.length;

                            if (anyVideoDeleted || totalCountChanged) {
                                console.log('Video deletion detected. Auto-refreshing admin list.php...');
                                isPollingEnabled = false;

                                // Visual indication before reload
                                const flashContainer = document.getElementById('flash-alert-container');
                                if (flashContainer) {
                                    flashContainer.innerHTML = `
                                    <div class="alert alert-info alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
                                        <span class="spinner-border spinner-border-sm me-2"></span>
                                        <div>Video update detected. Auto-refreshing list...</div>
                                    </div>
                                `;
                                }

                                setTimeout(function() {
                                    window.location.reload();
                                }, 500);
                            }
                        }
                    })
                    .catch(err => console.warn('Sync check warning:', err));
            }

            // Poll every 3 seconds for fast detection
            setInterval(pollForVideoDeletions, 3000);

            // Re-check immediately when tab becomes visible
            document.addEventListener('visibilitychange', function() {
                if (!document.hidden) {
                    pollForVideoDeletions();
                }
            });

            // 2. Manual video deletion handler with instant feedback and auto-refresh
            window.handleDeleteVideoClick = function(event, videoId) {
                if (event) {
                    event.preventDefault();
                }

                if (!confirm('Are you sure you want to permanently delete this video?')) {
                    return false;
                }

                const btn = document.getElementById('btn-delete-' + videoId);
                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Deleting...';
                }

                // Send AJAX deletion request
                fetch('delete_video.php?id=' + encodeURIComponent(videoId) + '&format=json', {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data && data.status) {
                            // Smoothly fade out the deleted card
                            const cardEl = document.getElementById('video-card-' + videoId);
                            if (cardEl) {
                                cardEl.style.opacity = '0';
                                cardEl.style.transform = 'scale(0.9)';
                            }

                            // Auto-refresh the page to update the list cleanly
                            setTimeout(function() {
                                window.location.href = 'list.php?deleted=1&t=' + Date.now();
                            }, 350);
                        } else {
                            alert(data && data.msg ? data.msg : 'Error deleting video.');
                            if (btn) {
                                btn.disabled = false;
                                btn.textContent = 'Delete Video';
                            }
                        }
                    })
                    .catch(err => {
                        console.error('Delete request error:', err);
                        // Fallback to standard navigation
                        window.location.href = 'delete_video.php?id=' + encodeURIComponent(videoId);
                    });

                return false;
            };
        })();
    </script>
</body>

</html>