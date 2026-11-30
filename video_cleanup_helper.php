<?php
/**
 * Video Cleanup & Lifecycle Helper
 * Highly resilient implementation designed for both local development and Linux shared hosting environments.
 * Handles permissions, path resolution, database schema self-healing, and timezone alignment.
 */

if (!function_exists('ensure_video_columns')) {
    /**
     * Self-healing database check: adds `ended_at` column if it does not exist.
     * Prevents fatal errors if database migrations were not run manually on shared hosting.
     *
     * @param mysqli $conn
     */
    function ensure_video_columns($conn)
    {
        if (!$conn || mysqli_connect_errno()) {
            return;
        }

        static $migrated = false;
        if ($migrated) {
            return;
        }
        $migrated = true;

        // Check and add ended_at to `videos` table
        try {
            $chk1 = @$conn->query("SHOW COLUMNS FROM `videos` LIKE 'ended_at'");
            if ($chk1 && $chk1->num_rows === 0) {
                @$conn->query("ALTER TABLE `videos` ADD COLUMN `ended_at` DATETIME NULL AFTER `live`");
            }
        } catch (Throwable $e) {
            // Ignore privilege errors if host restricts ALTER
        }

        // Check and add ended_at to `bhutan_3d_result` table
        try {
            $chk2 = @$conn->query("SHOW COLUMNS FROM `bhutan_3d_result` LIKE 'ended_at'");
            if ($chk2 && $chk2->num_rows === 0) {
                @$conn->query("ALTER TABLE `bhutan_3d_result` ADD COLUMN `ended_at` DATETIME NULL AFTER `live_staus`");
            }
        } catch (Throwable $e) {
            // Ignore privilege errors
        }
    }
}

if (!function_exists('delete_video_file')) {
    /**
     * Resolves and deletes a video file across multiple potential shared hosting paths.
     * Handles directory and file permissions automatically (@chmod 0777/0666).
     *
     * @param string $filename
     * @return bool
     */
    function delete_video_file($filename)
    {
        $filename = trim(basename($filename));
        if (empty($filename)) {
            return false;
        }

        // Potential upload directories depending on where the script is called from
        $candidateDirs = [
            __DIR__ . '/admin/uploads/videos/',
            dirname(__DIR__) . '/admin/uploads/videos/',
            __DIR__ . '/uploads/videos/',
            dirname(__FILE__) . '/admin/uploads/videos/',
        ];

        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            $candidateDirs[] = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\') . '/admin/uploads/videos/';
            $candidateDirs[] = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\') . '/ShreeRashi/admin/uploads/videos/';
        }

        $fileDeleted = false;
        foreach ($candidateDirs as $dir) {
            $normalizedDir = rtrim(str_replace('\\', '/', $dir), '/') . '/';
            $filePath = $normalizedDir . $filename;

            if (file_exists($filePath)) {
                // Attempt to grant write permissions before deletion on shared hosting
                @chmod($filePath, 0666);
                @chmod($normalizedDir, 0777);

                if (@unlink($filePath)) {
                    $fileDeleted = true;
                }
            }
        }

        return $fileDeleted;
    }
}

if (!function_exists('cleanup_played_videos')) {
    /**
     * Sweeps and deletes video files and records that have completed
     * full playback at least 2 minutes (120 seconds) ago.
     *
     * @param mysqli $conn
     * @return array
     */
    function cleanup_played_videos($conn)
    {
        if (!$conn || mysqli_connect_errno()) {
            return ['deleted_videos' => 0, 'deleted_lucky' => 0];
        }

        // Align MySQL session timezone with PHP (+05:30)
        @$conn->query("SET time_zone = '+05:30'");

        // Ensure columns exist
        ensure_video_columns($conn);

        $deleted_videos = 0;
        $deleted_lucky = 0;

        // Check if `ended_at` exists in `videos`
        $has_ended_col = false;
        $chk = @$conn->query("SHOW COLUMNS FROM `videos` LIKE 'ended_at'");
        if ($chk && $chk->num_rows > 0) {
            $has_ended_col = true;
        }

        // 1. Clean up from `videos` table:
        if ($has_ended_col) {
            $sql1 = "SELECT id, filename 
                     FROM `videos` 
                     WHERE filename IS NOT NULL AND filename != '' 
                       AND (
                         (ended_at IS NOT NULL AND TIMESTAMPDIFF(SECOND, ended_at, NOW()) >= 120)
                         OR (play_time IS NOT NULL AND TIMESTAMPDIFF(SECOND, TIMESTAMP(DATE(created_at), play_time), NOW()) >= (duration_seconds + 120))
                         OR (DATE(created_at) < CURRENT_DATE())
                       )";
        } else {
            $sql1 = "SELECT id, filename 
                     FROM `videos` 
                     WHERE filename IS NOT NULL AND filename != '' 
                       AND (
                         (play_time IS NOT NULL AND TIMESTAMPDIFF(SECOND, TIMESTAMP(DATE(created_at), play_time), NOW()) >= (duration_seconds + 120))
                         OR (DATE(created_at) < CURRENT_DATE())
                       )";
        }

        $res1 = @$conn->query($sql1);
        if ($res1 && $res1->num_rows > 0) {
            while ($row = $res1->fetch_assoc()) {
                if (!empty($row['filename'])) {
                    delete_video_file($row['filename']);
                }
                $del = $conn->prepare("DELETE FROM `videos` WHERE id = ?");
                if ($del) {
                    $del->bind_param("i", $row['id']);
                    $del->execute();
                    $del->close();
                    $deleted_videos++;
                }
            }
        }

        // Check if `ended_at` exists in `bhutan_3d_result`
        $has_lucky_ended_col = false;
        $chk2 = @$conn->query("SHOW COLUMNS FROM `bhutan_3d_result` LIKE 'ended_at'");
        if ($chk2 && $chk2->num_rows > 0) {
            $has_lucky_ended_col = true;
        }

        // 2. Clean up from `bhutan_3d_result` table:
        if ($has_lucky_ended_col) {
            $sql2 = "SELECT lr.id, lr.video 
                     FROM `bhutan_3d_result` lr
                     LEFT JOIN `bhutan_3d_time_master` lm ON lm.id = lr.master_id 
                     WHERE lr.video IS NOT NULL AND lr.video != '' 
                       AND (lr.is_video_deleted = 0 OR lr.is_video_deleted IS NULL)
                       AND (
                         (lr.ended_at IS NOT NULL AND TIMESTAMPDIFF(SECOND, lr.ended_at, NOW()) >= 120)
                         OR (lm.time_slot IS NOT NULL AND TIMESTAMPDIFF(SECOND, TIMESTAMP(lr.result_date, lm.time_slot), NOW()) >= (lr.video_duration + 120))
                         OR (lr.result_date < CURRENT_DATE())
                       )";
        } else {
            $sql2 = "SELECT lr.id, lr.video 
                     FROM `bhutan_3d_result` lr
                     LEFT JOIN `bhutan_3d_time_master` lm ON lm.id = lr.master_id 
                     WHERE lr.video IS NOT NULL AND lr.video != '' 
                       AND (lr.is_video_deleted = 0 OR lr.is_video_deleted IS NULL)
                       AND (
                         (lm.time_slot IS NOT NULL AND TIMESTAMPDIFF(SECOND, TIMESTAMP(lr.result_date, lm.time_slot), NOW()) >= (lr.video_duration + 120))
                         OR (lr.result_date < CURRENT_DATE())
                       )";
        }

        $res2 = @$conn->query($sql2);
        if ($res2 && $res2->num_rows > 0) {
            while ($row = $res2->fetch_assoc()) {
                if (!empty($row['video'])) {
                    delete_video_file($row['video']);
                }
                $up = $conn->prepare("UPDATE `bhutan_3d_result` SET is_video_deleted = 1, video = '' WHERE id = ?");
                if ($up) {
                    $up->bind_param("i", $row['id']);
                    $up->execute();
                    $up->close();
                    $deleted_lucky++;
                }
            }
        }

        return ['deleted_videos' => $deleted_videos, 'deleted_lucky' => $deleted_lucky];
    }
}

if (!function_exists('delete_single_video')) {
    /**
     * Delete a specific video by source_id and source_type.
     * When force=true (admin manual delete), deletes immediately without checking any delays or columns.
     *
     * @param mysqli $conn
     * @param int $source_id
     * @param int $source_type 1 for `videos`, 2 for `bhutan_3d_result`
     * @param bool $force
     * @return array
     */
    function delete_single_video($conn, $source_id, $source_type, $force = false)
    {
        if (!$conn || mysqli_connect_errno()) {
            return ['status' => false, 'msg' => 'Database connection unavailable'];
        }

        // Align MySQL session timezone with PHP (+05:30)
        @$conn->query("SET time_zone = '+05:30'");

        $id = (int)$source_id;
        $type = (int)$source_type;

        if ($id <= 0) {
            return ['status' => false, 'msg' => 'Invalid source ID'];
        }

        if ($type === 1) {
            // Source 1: videos table
            // For admin manual deletion ($force = true): only query id & filename so it NEVER fails on missing columns!
            if ($force) {
                $stmt = $conn->prepare("SELECT id, filename FROM `videos` WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $res = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if ($res) {
                        if (!empty($res['filename'])) {
                            delete_video_file($res['filename']);
                        }
                        $del = $conn->prepare("DELETE FROM `videos` WHERE id = ?");
                        if ($del) {
                            $del->bind_param("i", $id);
                            $del->execute();
                            $del->close();
                        }
                        return ['status' => true, 'msg' => 'Video file and record deleted successfully.'];
                    }
                }
                // If not found in DB, return true anyway so the admin list refreshes cleanly
                return ['status' => true, 'msg' => 'Video already deleted.'];
            }

            // Automatic 2-minute post-play deletion ($force = false)
            ensure_video_columns($conn);
            $has_ended_col = false;
            $chk = @$conn->query("SHOW COLUMNS FROM `videos` LIKE 'ended_at'");
            if ($chk && $chk->num_rows > 0) {
                $has_ended_col = true;
            }

            if ($has_ended_col) {
                $stmt = $conn->prepare("SELECT id, filename, play_time, duration_seconds, live, ended_at, created_at FROM `videos` WHERE id = ?");
            } else {
                $stmt = $conn->prepare("SELECT id, filename, play_time, duration_seconds, live, created_at FROM `videos` WHERE id = ?");
            }

            if ($stmt) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $res = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($res) {
                    $seconds_since_end = 0;
                    if (!empty($res['ended_at'])) {
                        $seconds_since_end = time() - strtotime($res['ended_at']);
                    } elseif (!empty($res['play_time'])) {
                        $play_ts = strtotime(date('Y-m-d', strtotime($res['created_at'])) . ' ' . $res['play_time']);
                        $seconds_since_end = time() - ($play_ts + intval($res['duration_seconds']));
                    }

                    if ($seconds_since_end < 110) {
                        return [
                            'status' => false,
                            'msg' => 'Video deletion is pending. Two minutes have not yet elapsed since full play.',
                            'remaining_seconds' => max(0, 120 - $seconds_since_end)
                        ];
                    }

                    if (!empty($res['filename'])) {
                        delete_video_file($res['filename']);
                    }
                    $del = $conn->prepare("DELETE FROM `videos` WHERE id = ?");
                    if ($del) {
                        $del->bind_param("i", $id);
                        $del->execute();
                        $del->close();
                    }
                    return ['status' => true, 'msg' => 'Video file and record deleted successfully.'];
                }
            }

            return ['status' => true, 'msg' => 'Video already deleted.'];
        } else {
            // Source 2: bhutan_3d_result table
            if ($force) {
                $stmt = $conn->prepare("SELECT id, video FROM `bhutan_3d_result` WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $res = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if ($res) {
                        if (!empty($res['video'])) {
                            delete_video_file($res['video']);
                        }
                        $up = $conn->prepare("UPDATE `bhutan_3d_result` SET is_video_deleted = 1, video = '' WHERE id = ?");
                        if ($up) {
                            $up->bind_param("i", $id);
                            $up->execute();
                            $up->close();
                        }
                        return ['status' => true, 'msg' => 'Lucky draw video deleted successfully.'];
                    }
                }
                return ['status' => true, 'msg' => 'Video already deleted.'];
            }

            // Automatic 2-minute post-play deletion for bhutan_3d_result
            ensure_video_columns($conn);
            $has_lucky_ended_col = false;
            $chk2 = @$conn->query("SHOW COLUMNS FROM `bhutan_3d_result` LIKE 'ended_at'");
            if ($chk2 && $chk2->num_rows > 0) {
                $has_lucky_ended_col = true;
            }

            if ($has_lucky_ended_col) {
                $stmt = $conn->prepare("SELECT lr.id, lr.video, lr.video_duration, lr.live_staus, lr.ended_at, lr.result_date, lm.time_slot 
                                        FROM `bhutan_3d_result` lr
                                        LEFT JOIN `bhutan_3d_time_master` lm ON lm.id = lr.master_id 
                                        WHERE lr.id = ?");
            } else {
                $stmt = $conn->prepare("SELECT lr.id, lr.video, lr.video_duration, lr.live_staus, lr.result_date, lm.time_slot 
                                        FROM `bhutan_3d_result` lr
                                        LEFT JOIN `bhutan_3d_time_master` lm ON lm.id = lr.master_id 
                                        WHERE lr.id = ?");
            }

            if ($stmt) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $res = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($res) {
                    $seconds_since_end = 0;
                    if (!empty($res['ended_at'])) {
                        $seconds_since_end = time() - strtotime($res['ended_at']);
                    } elseif (!empty($res['time_slot'])) {
                        $play_ts = strtotime($res['result_date'] . ' ' . $res['time_slot']);
                        $seconds_since_end = time() - ($play_ts + intval($res['video_duration']));
                    }

                    if ($seconds_since_end < 110) {
                        return [
                            'status' => false,
                            'msg' => 'Video deletion is pending. Two minutes have not yet elapsed since full play.',
                            'remaining_seconds' => max(0, 120 - $seconds_since_end)
                        ];
                    }

                    if (!empty($res['video'])) {
                        delete_video_file($res['video']);
                    }
                    $up = $conn->prepare("UPDATE `bhutan_3d_result` SET is_video_deleted = 1, video = '' WHERE id = ?");
                    if ($up) {
                        $up->bind_param("i", $id);
                        $up->execute();
                        $up->close();
                    }
                    return ['status' => true, 'msg' => 'Lucky draw video deleted successfully.'];
                }
            }

            return ['status' => true, 'msg' => 'Video already deleted.'];
        }
    }
}
