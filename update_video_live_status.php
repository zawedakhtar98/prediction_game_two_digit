<?php
require_once('connection.php');

// Check if request is POST and required data exists
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['source_type'])) {

    $live_status = (int)$_POST['live_status'];
    $id = (int)$_POST['source_id'];
    $source_type = (int)$_POST['source_type'];
    $message = "Failed to update record."; // Default message

    if ($source_type === 1) {
        // Update videos table
        $stmt = $conn->prepare("UPDATE videos SET live = ? WHERE id = ?");
        $stmt->bind_param("ii", $live_status, $id);
    } else {
        $stmt = $conn->prepare("UPDATE bhutan_3d_result SET live_staus = ? WHERE id = ?");
        $stmt->bind_param("ii", $live_status, $id);
    }

    if ($stmt->execute()) {
        $message = "Record updated successfully.";
        echo json_encode(['status' => true, 'msg' => $message]);
    } else {
        echo json_encode(['status' => false, 'msg' => $stmt->error]);
    }

    $stmt->close();
} else {
    echo json_encode(['status' => false, 'msg' => 'Invalid Request']);
}
