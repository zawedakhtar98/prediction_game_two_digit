<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login | PlayShree RashiBhavishya</title>

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Google Fonts: Poppins -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

  <!-- Admin Royal Theme CSS -->
  <link rel="stylesheet" href="admin.css">
</head>

<body class="admin-login-body">
  <!-- Reusable SVG Definitions for Gradients -->
  <svg width="0" height="0" class="d-none">
    <defs>
      <linearGradient id="goldGrad" x1="0%" y1="0%" x2="100%" y2="100%">
        <stop offset="0%" stop-color="#fff5b8" />
        <stop offset="50%" stop-color="#ffd700" />
        <stop offset="100%" stop-color="#c68a00" />
      </linearGradient>
      <linearGradient id="crownGrad" x1="0%" y1="0%" x2="0%" y2="100%">
        <stop offset="0%" stop-color="#ffffff" />
        <stop offset="40%" stop-color="#ffd700" />
        <stop offset="100%" stop-color="#b8860b" />
      </linearGradient>
    </defs>
  </svg>

  <div class="login-card">
    <div class="login-header">
      <div class="login-crown">
        <img src="../images/crown.png" alt="login header" class="img-fluid" srcset="">
      </div>
      <h3>Play<span style="color: var(--admin-accent);">Shree</span></h3>
      <div style="font-size: 12px; color: var(--admin-text-muted); font-weight: 600; letter-spacing: 0.5px;">RashiBhavishya</div>
      <div class="brand-sub">Admin Portal Login</div>
    </div>

    <form action="login_action.php" method="POST">
      <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <input type="text" class="form-control" id="username" name="username" placeholder="Enter username" autocomplete="username" required>
      </div>

      <div class="mb-4">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" id="password" name="password" placeholder="Enter password" autocomplete="current-password" required>
      </div>

      <button type="submit" class="btn btn-login w-100">
        Sign In to Dashboard
      </button>
    </form>

    <div class="text-center mt-4 pt-3 border-top" style="border-color: var(--admin-border) !important;">
      <a href="../index.php" class="small text-decoration-none text-secondary">
        ← Return to Live Website
      </a>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
