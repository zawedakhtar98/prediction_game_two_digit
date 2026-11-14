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
        <stop offset="0%" stop-color="#fbbf24" />
        <stop offset="100%" stop-color="#d97706" />
      </linearGradient>
      <linearGradient id="crownGrad" x1="0%" y1="0%" x2="0%" y2="100%">
        <stop offset="0%" stop-color="#fef3c7" />
        <stop offset="40%" stop-color="#fbbf24" />
        <stop offset="100%" stop-color="#b45309" />
      </linearGradient>
    </defs>
  </svg>

  <div class="login-card">
    <div class="login-header">
      <div class="login-crown">
        <svg viewBox="0 0 64 52" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M6 46H58V40H6V46Z" fill="url(#crownGrad)" stroke="#f59e0b" stroke-width="1.2"/>
          <path d="M4 36L10 14L22 28L32 6L42 28L54 14L60 36H4Z" fill="url(#crownGrad)" stroke="#f59e0b" stroke-width="1.2"/>
          <circle cx="10" cy="12" r="3" fill="#ffffff"/>
          <circle cx="32" cy="5" r="3.5" fill="#ffffff"/>
          <circle cx="54" cy="12" r="3.5" fill="#ffffff"/>
          <circle cx="20" cy="43" r="2" fill="#ef4444"/>
          <circle cx="32" cy="43" r="2" fill="#0ea5e9"/>
          <circle cx="44" cy="43" r="2" fill="#ef4444"/>
        </svg>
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
