<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '');
$admin_user = $_SESSION['username'] ?? 'Administrator';
?>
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

<!-- Mobile Overlay Backdrop -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<div class="admin-layout">
  <!-- ====================================================================
       LEFT NAVIGATION SIDEBAR
       ==================================================================== -->
  <aside class="admin-sidebar" id="adminSidebar">
    <!-- Brand / Logo Area -->
    <div class="sidebar-brand">
      <div class="d-flex justify-content-between align-items-center d-lg-none mb-2">
        <span class="small fw-bold text-muted">NAVIGATION</span>
        <button type="button" class="btn btn-sm p-0 border-0 text-white" id="sidebarCloseBtn" aria-label="Close sidebar" style="font-size: 20px; line-height: 1;">
          &times;
        </button>
      </div>

      <a href="game.php" class="text-decoration-none">
        <div class="sidebar-crown-icon">
          <svg viewBox="0 0 64 52" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M6 46H58V40H6V46Z" fill="url(#crownGrad)" stroke="#f59e0b" stroke-width="1.2"/>
            <path d="M4 36L10 14L22 28L32 6L42 28L54 14L60 36H4Z" fill="url(#crownGrad)" stroke="#f59e0b" stroke-width="1.2"/>
            <circle cx="10" cy="12" r="3" fill="#ffffff"/>
            <circle cx="32" cy="5" r="3.5" fill="#ffffff"/>
            <circle cx="54" cy="12" r="3" fill="#ffffff"/>
            <circle cx="20" cy="43" r="2" fill="#ef4444"/>
            <circle cx="32" cy="43" r="2" fill="#0ea5e9"/>
            <circle cx="44" cy="43" r="2" fill="#ef4444"/>
          </svg>
        </div>
        <div class="sidebar-brand-name">
          <span class="sidebar-brand-play">Play</span><span class="sidebar-brand-rashi">Shree</span>
        </div>
        <div style="font-size: 11px; color: var(--admin-text-muted); font-weight: 600; letter-spacing: 0.5px;">RashiBhavishya</div>
      </a>
      <div class="sidebar-brand-badge">ADMIN PORTAL</div>
    </div>

    <!-- Admin User Badge -->
    <div class="sidebar-user">
      <div class="sidebar-user-avatar">
        👑
      </div>
      <div class="sidebar-user-info">
        <div class="sidebar-user-name" title="<?= htmlspecialchars($admin_user) ?>"><?= htmlspecialchars($admin_user) ?></div>
        <div class="sidebar-user-status">
          <span class="sidebar-status-dot"></span>
          <span>Active Session</span>
        </div>
      </div>
    </div>

    <!-- Navigation Menu -->
    <div class="sidebar-nav-section">
      <div class="sidebar-section-title">CONTROL ROOM</div>
      <ul class="sidebar-nav">
        <li class="sidebar-nav-item">
          <a href="game.php" class="sidebar-nav-link <?= ($current_page === 'game.php') ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 14c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
            <span>JODI &amp; Results</span>
          </a>
        </li>
        <li class="sidebar-nav-item">
          <a href="upload.php" class="sidebar-nav-link <?= ($current_page === 'upload.php') ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24"><path d="M19.35 10.04C18.67 6.59 15.64 4 12 4 9.11 4 6.6 5.64 5.35 8.04 2.34 8.36 0 10.91 0 14c0 3.31 2.69 6 6 6h13c2.76 0 5-2.24 5-5 0-2.64-2.05-4.78-4.65-4.96zM14 13v4h-4v-4H7l5-5 5 5h-3z"/></svg>
            <span>Upload Video</span>
          </a>
        </li>
        <li class="sidebar-nav-item">
          <a href="list.php" class="sidebar-nav-link <?= ($current_page === 'list.php') ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24"><path d="M4 6H2v14c0 1.1.9 2 2 2h14v-2H4V6zm16-4H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-8 12.5v-9l6 4.5-6 4.5z"/></svg>
            <span>Video Library</span>
          </a>
        </li>
        <li class="sidebar-nav-item">
          <a href="change_password.php" class="sidebar-nav-link <?= ($current_page === 'change_password.php') ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>
            <span>Change Password</span>
          </a>
        </li>
      </ul>

      <div class="sidebar-section-title">QUICK LINKS</div>
      <ul class="sidebar-nav">
        <li class="sidebar-nav-item">
          <a href="../index.php" target="_blank" class="sidebar-nav-link">
            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/></svg>
            <span>View Live Site ↗</span>
          </a>
        </li>
        <li class="sidebar-nav-item">
          <a href="logout.php" class="sidebar-nav-link text-danger-hover">
            <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
            <span>Logout</span>
          </a>
        </li>
      </ul>
    </div>

    <!-- Sidebar Footer Clock -->
    <div class="sidebar-footer">
      <div class="sidebar-clock-card">
        <div style="font-size: 10px; color: var(--admin-text-muted); font-weight: 600; letter-spacing: 0.8px; margin-bottom: 2px;">
          INDIAN TIME (IST)
        </div>
        <div class="sidebar-clock-time" id="sidebarLiveClock">--:--:-- --</div>
        <div class="sidebar-clock-date" id="sidebarLiveDate">--/--/----</div>
      </div>
    </div>
  </aside>

  <!-- ====================================================================
       MAIN PAGE CONTAINER
       ==================================================================== -->
  <main class="admin-main">
    <!-- Topbar (sticky header) -->
    <header class="admin-topbar">
      <div class="d-flex align-items-center gap-3">
        <!-- Mobile Toggle Button -->
        <button class="btn btn-sm d-lg-none border-0 p-1" id="sidebarToggleBtn" aria-label="Toggle menu" style="color: var(--admin-text-main); background: rgba(255,255,255,0.08); border-radius: 6px;">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>
        </button>

        <h1 class="admin-topbar-title">
          <?php
          if ($current_page === 'game.php') {
              echo '<span>JODI &amp; Results Management</span> <span class="badge-gold">Live Panel</span>';
          } elseif ($current_page === 'upload.php') {
              echo '<span>Upload Broadcast Video</span> <span class="badge-gold">Media Control</span>';
          } elseif ($current_page === 'list.php') {
              echo '<span>Uploaded Videos Library</span> <span class="badge-gold">Archive</span>';
          } elseif ($current_page === 'change_password.php') {
              echo '<span>Admin Security</span> <span class="badge-gold">Password</span>';
          } else {
              echo '<span>Admin Dashboard</span>';
          }
          ?>
        </h1>
      </div>

      <div class="admin-topbar-actions">
        <span class="d-none d-md-inline-block small font-monospace text-muted" id="topbarLiveClock"></span>
        <a href="../index.php" target="_blank" class="btn btn-royal-outline d-none d-sm-inline-flex align-items-center gap-1">
          <span>Live Site</span> ↗
        </a>
        <a href="logout.php" class="btn btn-royal-logout d-flex align-items-center gap-1">
          <span>Logout</span>
        </a>
      </div>
    </header>

    <div class="admin-content">
