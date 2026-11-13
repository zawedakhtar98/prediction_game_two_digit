<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login | Admin Panel</title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="admin.css">

  <style>
    body {
      background: linear-gradient(180deg, #fbf7ee 0%, #f3ece0 100%) !important;
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .login-card {
      width: 100%;
      max-width: 420px;
      background: #ffffff;
      border: 2px solid var(--admin-gold-primary, #FFD700);
      border-radius: 18px;
      box-shadow: 0 10px 30px rgba(183, 28, 28, 0.15), 0 2px 6px rgba(0, 0, 0, 0.05);
      padding: 2.2rem;
    }

    .login-card h3 {
      text-align: center;
      margin-bottom: 1.5rem;
      color: var(--admin-red-primary, #B71C1C);
      font-weight: 900;
      letter-spacing: 1px;
      text-transform: uppercase;
    }

    .form-control {
      border: 1.5px solid #dcd3c1;
      border-radius: 8px;
      padding: 10px 14px;
      font-weight: 600;
    }

    .form-control:focus {
      border-color: #B71C1C;
      box-shadow: 0 0 0 0.2rem rgba(183, 28, 28, 0.2);
    }

    .btn-login {
      background: linear-gradient(135deg, #D32F2F 0%, #B71C1C 50%, #7F0000 100%);
      color: #ffffff;
      border: 2px solid #FFD700;
      font-weight: 800;
      letter-spacing: 1px;
      padding: 11px;
      border-radius: 25px;
      box-shadow: 0 4px 15px rgba(183, 28, 28, 0.35);
      transition: all 0.25s ease;
      text-transform: uppercase;
    }

    .btn-login:hover {
      background: linear-gradient(135deg, #E53935 0%, #C62828 50%, #8B0000 100%);
      color: #ffffff;
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(183, 28, 28, 0.5), 0 0 10px rgba(255, 215, 0, 0.5);
    }
  </style>
</head>

<body>
  <div class="login-card">
    <h3>Login</h3>
    <form action="login_action.php" method="POST">
      <div class="mb-3">
        <label for="email" class="form-label">User Name</label>
        <input type="text" class="form-control" name="username" placeholder="Enter your email" required>
      </div>

      <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password"
          required>
      </div>

      <button type="submit" class="btn btn-login w-100">Login</button>
    </form>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>