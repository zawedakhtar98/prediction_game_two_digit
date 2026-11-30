<?php
require_once('connection.php');

header('Content-Type: application/json; charset=utf-8');

// Check if request is POST and required data exists
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['source_id']) && isset($_POST['source_type'])) {

    $id = (int)$_POST['source_id'];
    $source_type = (int)$_POST['source_type'];
    $action = isset($_POST['action']) ? trim($_POST['action']) : '';

    // Handle delete video action (e.g., 2 minutes after full playback)
    if ($action === 'delete_video' || isset($_POST['delete'])) {
        $force = isset($_POST['force']) && (int)$_POST['force'] === 1;
        $result = delete_single_video($conn, $id, $source_type, $force);
        // Also run general sweep for any other expired videos
        cleanup_played_videos($conn);
        echo json_encode($result);
        exit;
    }

    $live_status = isset($_POST['live_status']) ? (int)$_POST['live_status'] : 1;
    $message = "Failed to update record.";

    if ($source_type === 1) {
        $has_col = false;
        $chk = @$conn->query("SHOW COLUMNS FROM `videos` LIKE 'ended_at'");
        if ($chk && $chk->num_rows > 0) {
            $has_col = true;
        }

        if ($live_status === 1 && $has_col) {
            $stmt = $conn->prepare("UPDATE videos SET live = 1, ended_at = IFNULL(ended_at, NOW()) WHERE id = ?");
            if ($stmt) $stmt->bind_param("i", $id);
        } else {
            $stmt = $conn->prepare("UPDATE videos SET live = ? WHERE id = ?");
            if ($stmt) $stmt->bind_param("ii", $live_status, $id);
        }
    } else {
        $has_lucky_col = false;
        $chk2 = @$conn->query("SHOW COLUMNS FROM `bhutan_3d_result` LIKE 'ended_at'");
        if ($chk2 && $chk2->num_rows > 0) {
            $has_lucky_col = true;
        }

        if ($live_status === 1 && $has_lucky_col) {
            $stmt = $conn->prepare("UPDATE bhutan_3d_result SET live_staus = 1, ended_at = IFNULL(ended_at, NOW()) WHERE id = ?");
            if ($stmt) $stmt->bind_param("i", $id);
        } else {
            $stmt = $conn->prepare("UPDATE bhutan_3d_result SET live_staus = ? WHERE id = ?");
            if ($stmt) $stmt->bind_param("ii", $live_status, $id);
        }
    }

    if ($stmt && $stmt->execute()) {
        $message = "Record updated successfully.";
        // Run sweep for any videos whose 2-minute post-playback window has passed
        cleanup_played_videos($conn);
        echo json_encode(['status' => true, 'msg' => $message]);
    } else {
        echo json_encode(['status' => false, 'msg' => $stmt ? $stmt->error : 'Failed to prepare statement']);
    }

    if ($stmt) {
        $stmt->close();
    }
} else {
    // If pinged or loaded, run expired video sweep
    $cleanup_stats = cleanup_played_videos($conn);
    echo json_encode([
        'status' => false, 
        'msg' => 'Invalid Request',
        'cleanup' => $cleanup_stats
    ]);
}
