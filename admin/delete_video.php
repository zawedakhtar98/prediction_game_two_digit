<?php
// admin/delete_video.php - Delete video handler
ob_start();
require '../connection.php';

$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
    || (isset($_REQUEST['format']) && $_REQUEST['format'] === 'json');

if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
}

if (isset($_REQUEST['id'])) {
    $video_id = intval($_REQUEST['id']);
    
    // Use the central deletion helper with force=true for admin manual deletion
    $result = delete_single_video($conn, $video_id, 1, true);

    if ($is_ajax) {
        echo json_encode($result);
        exit;
    }

    if ($result['status']) {
        header("Location: list.php?deleted=1");
    } else {
        header("Location: list.php?error=" . urlencode($result['msg']));
    }
    exit;
} else {
    if ($is_ajax) {
        echo json_encode(['status' => false, 'msg' => 'No video ID provided.']);
        exit;
    }
    header("Location: list.php");
    exit;
}

if ($conn) {
    $conn->close();
}
