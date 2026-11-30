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
        // Update videos table: when live_status = 1 (ended), set ended_at = NOW()
        if ($live_status === 1) {
            $stmt = $conn->prepare("UPDATE videos SET live = 1, ended_at = IFNULL(ended_at, NOW()) WHERE id = ?");
            $stmt->bind_param("i", $id);
        } else {
            $stmt = $conn->prepare("UPDATE videos SET live = ? WHERE id = ?");
            $stmt->bind_param("ii", $live_status, $id);
        }
    } else {
        // Update bhutan_3d_result table: when live_status = 1 (ended), set ended_at = NOW()
        if ($live_status === 1) {
            $stmt = $conn->prepare("UPDATE bhutan_3d_result SET live_staus = 1, ended_at = IFNULL(ended_at, NOW()) WHERE id = ?");
            $stmt->bind_param("i", $id);
        } else {
            $stmt = $conn->prepare("UPDATE bhutan_3d_result SET live_staus = ? WHERE id = ?");
            $stmt->bind_param("ii", $live_status, $id);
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
