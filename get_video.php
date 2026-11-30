<?php
require('connection.php');
if (!$conn || mysqli_connect_errno()) {
    echo json_encode(['data' => [], 'next_label' => '', 'status' => false, 'message' => 'Database connection unavailable']);
    exit;
}
try {
    // Automatically sweep and delete videos that played full 2+ minutes ago
    cleanup_played_videos($conn);

    $smt = $conn->prepare("
        SELECT * FROM (
            SELECT 
                1 AS source_priority, 
                id, 
                play_time, 
                filename, 
                duration_seconds, 
                live AS live_status 
            FROM `videos` 
            WHERE live = 0 
            AND play_time <= CURTIME() 
            AND DATE(created_at) = CURRENT_DATE()
            AND filename IS NOT NULL AND filename != ''

            UNION ALL
            SELECT 
                2 AS source_priority, 
                lr.id, 
                lm.time_slot AS play_time, 
                lr.video AS filename, 
                lr.video_duration AS duration_seconds, 
                lr.live_staus AS live_status 
            FROM `bhutan_3d_result` lr  
            INNER JOIN bhutan_3d_time_master lm ON lm.id = lr.master_id 
            WHERE lm.time_slot <= CURTIME() 
            AND lr.live_staus = 0 
            AND lr.result_date = CURRENT_DATE()
            AND lr.video IS NOT NULL AND lr.video != ''
        ) AS combined_results WHERE play_time <= CURTIME() and live_status = 0
        ORDER BY play_time DESC LIMIT 1
    ");

    $smt->execute();
    $data = $smt->get_result()->fetch_all(MYSQLI_ASSOC);
    $smt->close();

    if (!empty($data)) {
        $play_time_unix = strtotime(date('Y-m-d') . ' ' . $data[0]['play_time']);
        $current_time_unix = time();
        $start_offset = $current_time_unix - $play_time_unix;
        if ($start_offset < 0) {
            $start_offset = 0;
        }
        $data[0]['start_offset'] = $start_offset;

        $duration = !empty($data[0]['duration_seconds']) ? intval($data[0]['duration_seconds']) : 0;
        $max_duration = ($duration > 0) ? $duration : 300;
        if ($start_offset >= $max_duration) {
            $data = [];
        }
    }

    $next_smt = $conn->prepare("SELECT label FROM (
    SELECT label, time_slot 
    FROM time_master 
    WHERE time_slot > CURTIME() AND is_active = 1
    
    UNION ALL
    
    SELECT time_lable as label, time_slot 
    FROM `bhutan_3d_time_master` 
    WHERE time_slot > CURTIME() AND status = 1
) AS combined_times
ORDER BY time_slot ASC 
LIMIT 1");
    $next_smt->execute();
    $next_res = $next_smt->get_result()->fetch_assoc();
    $next_label = $next_res ? $next_res['label'] : '';
    $next_smt->close();
    $conn->close();

    echo json_encode(['data' => $data, 'next_label' => $next_label, 'status' => true, 'message' => 'Success']);
} catch (Throwable $e) {
    if (isset($conn) && $conn) {
        $conn->close();
    }
    echo json_encode(['data' => [], 'next_label' => '', 'status' => false, 'message' => 'Something went wrong ']);
}
