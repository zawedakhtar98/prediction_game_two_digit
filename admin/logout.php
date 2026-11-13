<?php
    require_once('../connection.php');
    session_start();

    // Unset all session variables
    $_SESSION = [];

    // Destroy the session completely
    session_destroy();
    header("Location: {$base_url}/index.php");
    exit;
?>