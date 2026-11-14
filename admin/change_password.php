<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once('../connection.php');

if (isset($_SESSION['username'])) {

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
      $message = '<div class="alert alert-danger">New passwords do not match. Please verify and retry.</div>';
    } else {
      $hashed_password = $new_password;
      $update = "UPDATE admin SET password = ? WHERE id = ?";
      $stmt = $conn->prepare($update);
      $stmt->bind_param("si", $hashed_password, $user_id);
      if ($stmt->execute()) {
        $message = '<div class="alert alert-success">✓ Password changed successfully!</div>';
      } else {
        $message = '<div class="alert alert-danger">Error updating password in database.</div>';
      }
      $stmt->close();
    }
  }
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Change Password | Admin Security</title>

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Google Fonts: Poppins -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

  <!-- Admin Royal Theme CSS -->
  <link rel="stylesheet" href="admin.css">
</head>

<body>
  <!-- Left Navigation and Header Container -->
  <?php require('nav.php'); ?>

  <div class="row justify-content-center">
    <div class="col-xl-5 col-lg-7 col-md-9">
      <div class="box p-4">
        <div class="text-center mb-4">
          <div class="sidebar-user-avatar mx-auto mb-3" style="width: 44px; height: 44px; font-size: 18px;">
            🔒
          </div>
          <h2 class="h5 fw-bold m-0 text-white">Change Password</h2>
          <p class="small text-secondary mb-0">Update your administrator account credentials</p>
        </div>

        <?= $message; ?>

        <form method="POST" action="">
          <div class="mb-3">
            <label for="current_password" class="form-label">Current Password</label>
            <input type="password" class="form-control" id="current_password" name="current_password" placeholder="Enter current password" required>
          </div>

          <div class="mb-3">
            <label for="new_password" class="form-label">New Password</label>
            <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Enter new strong password" required>
          </div>

          <div class="mb-4">
            <label for="confirm_password" class="form-label">Confirm New Password</label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm your new password" required>
          </div>

          <div class="d-grid mt-4">
            <button type="submit" class="btn btn-save py-2">Update Password</button>
          </div>
        </form>

        <div class="text-center mt-4 pt-2 border-top" style="border-color: var(--admin-border) !important;">
          <a href="game.php" class="text-decoration-none small text-secondary">← Back to Game Panel</a>
        </div>
      </div>
    </div>
  </div>

  <!-- Layout Footer and Scripts -->
  <?php require('footer.php'); ?>
</body>

</html>
<?php
} else {
  header("Location: {$base_url}/index.php");
  exit;
}
?>
