<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Server Maintenance - PlayShree RashiBhavishya</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #0e1220;
      --card-bg: rgba(18, 24, 51, 0.92);
      --accent: #ffb703;
      --danger-color: #ff3366;
    }

    body {
      font-family: 'Poppins', sans-serif;
      background: var(--bg) url('sky2.png') center/cover fixed no-repeat;
      color: #e9ecff;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0;
      padding: 20px;
    }

    .downtime-card {
      background: var(--card-bg);
      border: 2px solid rgba(255, 183, 3, 0.35);
      border-radius: 20px;
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.6), 0 0 25px rgba(255, 183, 3, 0.2);
      max-width: 680px;
      width: 100%;
      padding: 40px 30px;
      text-align: center;
      backdrop-filter: blur(10px);
      animation: fadeIn 0.6s ease-out;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(-20px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .brand-title {
      font-size: 2.5rem;
      font-weight: 800;
      background: linear-gradient(135deg, #ffd700, #ff8c00);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      margin-bottom: 5px;
      letter-spacing: 1px;
    }

    .brand-sub {
      font-size: 0.95rem;
      color: #94a3b8;
      text-transform: uppercase;
      letter-spacing: 2px;
      margin-bottom: 25px;
    }

    .pulse-icon-wrap {
      width: 90px;
      height: 90px;
      margin: 0 auto 20px;
      background: rgba(255, 183, 3, 0.12);
      border: 2px solid var(--accent);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
      animation: pulseGlow 2s infinite;
    }

    @keyframes pulseGlow {

      0%,
      100% {
        box-shadow: 0 0 0 0 rgba(255, 183, 3, 0.4);
      }

      50% {
        box-shadow: 0 0 0 16px rgba(255, 183, 3, 0);
      }
    }

    .pulse-icon {
      font-size: 2.8rem;
    }

    .status-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: rgba(255, 51, 102, 0.15);
      border: 1px solid rgba(255, 51, 102, 0.5);
      color: #ff6b8b;
      padding: 6px 16px;
      border-radius: 50px;
      font-weight: 600;
      font-size: 0.85rem;
      margin-bottom: 20px;
    }

    .dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #ff3366;
      display: inline-block;
      animation: blink 1.2s infinite;
    }

    @keyframes blink {

      0%,
      100% {
        opacity: 1;
      }

      50% {
        opacity: 0.3;
      }
    }

    .heading {
      font-size: 1.7rem;
      font-weight: 700;
      color: #ffffff;
      margin-bottom: 12px;
    }

    .description {
      color: #cbd5e1;
      font-size: 1rem;
      line-height: 1.6;
      margin-bottom: 25px;
    }

    .countdown-box {
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 12px;
      padding: 12px 20px;
      margin-bottom: 25px;
      font-size: 0.95rem;
      color: #f1f5f9;
    }

    .countdown-seconds {
      font-weight: 700;
      color: var(--accent);
    }

    .btn-retry {
      background: linear-gradient(135deg, #f59e0b, #d97706);
      color: #0f172a;
      font-weight: 700;
      border: none;
      padding: 12px 30px;
      border-radius: 50px;
      font-size: 1rem;
      transition: all 0.25s ease;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
    }

    .btn-retry:hover {
      background: linear-gradient(135deg, #fbbf24, #f59e0b);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(245, 158, 11, 0.4);
      color: #0f172a;
    }

    .footer-note {
      font-size: 0.8rem;
      color: #64748b;
      margin-top: 25px;
      margin-bottom: 0;
    }
  </style>
</head>

<body>
  <div class="downtime-card">
    <div class="brand-title">PlayShree RashiBhavishya</div>
    <div class="brand-sub">Official Lottery &bull; Live Prediction &amp; Draw Portal</div>

    <div class="pulse-icon-wrap">
      <span class="pulse-icon">⚠️</span>
    </div>

    <div class="status-badge">
      <span class="dot"></span>
      SERVER TEMPORARILY OFFLINE
    </div>

    <h1 class="heading">System Under Maintenance</h1>
    <p class="description">
      Our database servers are currently undergoing emergency maintenance or experiencing temporary technical difficulties.<br>
      Live streams and draw results will be restored automatically once the server is back online.
    </p>

    <div class="countdown-box">
      Auto-reconnecting in <span class="countdown-seconds" id="countdown">15</span> seconds...
    </div>

    <div>
      <a href="javascript:void(0)" onclick="location.reload()" class="btn btn-retry shadow-sm">
        🔄 Check & Reconnect Now
      </a>
    </div>

    <p class="footer-note">
      Server Time: <?= date('d M Y, h:i A') ?> &bull; Thank you for your patience
    </p>
  </div>

  <script>
    let secondsLeft = 15;
    const countdownEl = document.getElementById('countdown');
    setInterval(function() {
      secondsLeft--;
      if (secondsLeft <= 0) {
        countdownEl.textContent = '0';
        location.reload();
      } else {
        countdownEl.textContent = secondsLeft;
      }
    }, 1000);
  </script>
</body>

</html>