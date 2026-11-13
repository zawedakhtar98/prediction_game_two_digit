<?php
// Database connection
ob_start();
require  '../connection.php';

// Check if video ID is passed
if (isset($_GET['id'])) {
    $video_id = intval($_GET['id']);

    // Fetch video details (to get file path)
    $sql = "SELECT video FROM bhutan_3d_result WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $video_id);
    $stmt->execute();
    $result = $stmt->get_result();

    // If video found
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $video_path = __DIR__ . '/uploads/videos/' . $row['video'];
        $up_stmt = $conn->prepare("UPDATE bhutan_3d_result SET is_video_deleted=1 WHERE id = ?");
        $up_stmt->bind_param("i", $video_id);

        if ($up_stmt->execute()) {
            // Delete file from server
            if (file_exists($video_path)) {
                unlink($video_path); // Delete the video file
                echo "✅ Video deleted successfully from database and server.";
                header("Location: {$base_url}/list.php");
            } else {
                header("Location: {$base_url}/list.php");
                echo "⚠️ Video record deleted, but file not found on server.";
            }
        } else {
            echo "❌ Error deleting video from database.";
        }
    } else {
        echo "⚠️ Video not found.";
    }
} else {
    echo "❌ No video ID provided.";
}

$conn->close();
