<?php
ob_start();
session_start();
require_once('../connection.php');
if (isset($_SESSION['username'])) {

  // Assuming user ID is stored in session after login
  $user_id = $_SESSION['user_id'] ?? 1;

  if (!$user_id) {
    header("Location: index.php");
    exit;
  }

  $message = "";

  if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Fetch user from database
    $sql = "SELECT password FROM admin WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($db_password);
    $stmt->fetch();
    $stmt->close();

    if ($new_password !== $confirm_password) {
      $message = '<div class="alert alert-warning">New passwords do not match.</div>';
    } else {
      $hashed_password = $new_password;
      $update = "UPDATE admin SET password = ? WHERE id = ?";
      $stmt = $conn->prepare($update);
      $stmt->bind_param("si", $hashed_password, $user_id);
      if ($stmt->execute()) {
        $message = '<div class="alert alert-success">Password changed successfully!</div>';
      } else {
        $message = '<div class="alert alert-danger">Error updating password.</div>';
      }
      $stmt->close();
    }
  }
?>
  <!doctype html>
  <html lang="en">

  <head>
    <meta charset="utf-8">
    <title>Change Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
  </head>

  <body>
    <?php require('nav.php') ?>

    <div class="container mt-4">
      <div class="row justify-content-center">
        <div class="col-md-5">
          <div class="card shadow-lg">
            <div class="card-body p-4">
              <h4 class="text-center mb-4" style="color: var(--admin-red-primary, #B71C1C); font-weight: 800;">Change Password</h4>

              <?= $message; ?>

              <form method="POST" action="">
                <div class="mb-3">
                  <label for="current_password" class="form-label fw-bold">Current Password</label>
                  <input type="password" class="form-control" id="current_password" name="current_password" required>
                </div>

                <div class="mb-3">
                  <label for="new_password" class="form-label fw-bold">New Password</label>
                  <input type="password" class="form-control" id="new_password" name="new_password" required>
                </div>

                <div class="mb-3">
                  <label for="confirm_password" class="form-label fw-bold">Confirm New Password</label>
                  <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                </div>

                <div class="d-grid">
                  <button type="submit" class="btn btn-save w-100">Update Password</button>
                </div>
              </form>

              <div class="text-center mt-3">
                <a href="game.php" class="text-decoration-none fw-bold" style="color: var(--admin-red-primary, #B71C1C);">← Back to Home</a>
              </div>

            </div>
          </div>
        </div>
      </div>
    </div>

  </body>

  </html>
<?php
} else {
  header("Location: {$base_url}/index.php");
  exit;
}
?>