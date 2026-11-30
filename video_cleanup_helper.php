<?php
/**
 * Video Cleanup & Lifecycle Helper
 * Automatically handles deletion of played videos 2 minutes after full playback.
 */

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

        $uploadDir = __DIR__ . '/admin/uploads/videos/';
        $deleted_videos = 0;
        $deleted_lucky = 0;

        // 1. Clean up from `videos` table:
        // Delete when video played full AND 2 minutes (120 seconds) have elapsed:
        // - ended_at recorded >= 120 seconds ago
        // - OR scheduled play_time + duration + 120s has passed
        // - OR old records from previous dates
        $sql1 = "SELECT id, filename, play_time, duration_seconds, live, ended_at, created_at 
                 FROM `videos` 
                 WHERE filename IS NOT NULL AND filename != '' 
                   AND (
                     (ended_at IS NOT NULL AND TIMESTAMPDIFF(SECOND, ended_at, NOW()) >= 120)
                     OR (play_time IS NOT NULL AND TIMESTAMPDIFF(SECOND, TIMESTAMP(DATE(created_at), play_time), NOW()) >= (duration_seconds + 120))
                     OR (DATE(created_at) < CURRENT_DATE())
                   )";

        $res1 = $conn->query($sql1);
        if ($res1 && $res1->num_rows > 0) {
            while ($row = $res1->fetch_assoc()) {
                if (!empty($row['filename'])) {
                    $filePath = $uploadDir . $row['filename'];
                    if (file_exists($filePath)) {
                        @unlink($filePath);
                    }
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

        // 2. Clean up from `bhutan_3d_result` table:
        // When video played full AND 2 minutes have elapsed
        $sql2 = "SELECT lr.id, lr.video, lr.video_duration, lr.live_staus, lr.ended_at, lr.result_date, lm.time_slot 
                 FROM `bhutan_3d_result` lr
                 LEFT JOIN `bhutan_3d_time_master` lm ON lm.id = lr.master_id 
                 WHERE lr.video IS NOT NULL AND lr.video != '' 
                   AND (lr.is_video_deleted = 0 OR lr.is_video_deleted IS NULL)
                   AND (
                     (lr.ended_at IS NOT NULL AND TIMESTAMPDIFF(SECOND, lr.ended_at, NOW()) >= 120)
                     OR (lm.time_slot IS NOT NULL AND TIMESTAMPDIFF(SECOND, TIMESTAMP(lr.result_date, lm.time_slot), NOW()) >= (lr.video_duration + 120))
                     OR (lr.result_date < CURRENT_DATE())
                   )";

        $res2 = $conn->query($sql2);
        if ($res2 && $res2->num_rows > 0) {
            while ($row = $res2->fetch_assoc()) {
                if (!empty($row['video'])) {
                    $filePath = $uploadDir . $row['video'];
                    if (file_exists($filePath)) {
                        @unlink($filePath);
                    }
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
     * Enforces the 2-minute delay after full play unless force=true.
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

        $uploadDir = __DIR__ . '/admin/uploads/videos/';
        $id = (int)$source_id;
        $type = (int)$source_type;

        if ($id <= 0) {
            return ['status' => false, 'msg' => 'Invalid source ID'];
        }

        if ($type === 1) {
            // Source 1: videos table
            $stmt = $conn->prepare("SELECT id, filename, play_time, duration_seconds, live, ended_at, created_at FROM `videos` WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $res = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($res) {
                    // Check if 2 minutes (120s with 110s tolerance for network jitter) have elapsed since full playback
                    if (!$force) {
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
                    }

                    if (!empty($res['filename'])) {
                        $filePath = $uploadDir . $res['filename'];
                        if (file_exists($filePath)) {
                            @unlink($filePath);
                        }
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
            return ['status' => false, 'msg' => 'Video not found or already deleted.'];
        } else {
            // Source 2: bhutan_3d_result table
            $stmt = $conn->prepare("SELECT lr.id, lr.video, lr.video_duration, lr.live_staus, lr.ended_at, lr.result_date, lm.time_slot 
                                    FROM `bhutan_3d_result` lr
                                    LEFT JOIN `bhutan_3d_time_master` lm ON lm.id = lr.master_id 
                                    WHERE lr.id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $res = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($res) {
                    if (!$force) {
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
                    }

                    if (!empty($res['video'])) {
                        $filePath = $uploadDir . $res['video'];
                        if (file_exists($filePath)) {
                            @unlink($filePath);
                        }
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
            return ['status' => false, 'msg' => 'Video not found or already deleted.'];
        }
    }
}
