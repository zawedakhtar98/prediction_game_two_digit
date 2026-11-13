<?php
session_start();
error_reporting(1);
include '../connection.php'; // DB connection

// echo $base_url;die;
$username = $_POST['username'];
$password = $_POST['password'];

$sql = "SELECT * FROM admin WHERE username='$username' AND password='$password'";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 1) {
    $_SESSION['username'] = $username;
    header("Location: {$base_url}/game.php");
    exit;
} else {
    echo "<script>alert('Invalid Email or Password'); window.history.back();</script>";
}
