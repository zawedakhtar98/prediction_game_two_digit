<?php
$current_page = basename($_SERVER['PHP_SELF'] ?? '');
if (empty($current_page)) {
  $current_page = 'index.php';
}
?>
<!-- Reusable SVG Definitions for Gold Gradients & Icons -->
<svg width="0" height="0" class="d-none">
  <defs>
    <linearGradient id="goldGrad" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#fff5b8" />
      <stop offset="50%" stop-color="#ffd700" />
      <stop offset="100%" stop-color="#c68a00" />
    </linearGradient>
    <linearGradient id="crownGrad" x1="0%" y1="0%" x2="0%" y2="100%">
      <stop offset="0%" stop-color="#fff9cc" />
      <stop offset="40%" stop-color="#ffd700" />
      <stop offset="85%" stop-color="#cc8800" />
      <stop offset="100%" stop-color="#805500" />
    </linearGradient>
  </defs>
</svg>

<!-- Top Royal Header -->
<header class="royal-header">
  <!-- Decorative Ornate Gold Flourishes on Top Corners -->
  <div class="header-corner-flourish flourish-top-left">
    <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M0,0 Q50,5 75,35 Q95,65 100,100 Q80,60 55,40 Q25,20 0,0 Z" fill="url(#goldGrad)" opacity="0.85"/>
      <path d="M0,15 Q35,22 55,48 Q70,75 75,100 Q58,68 40,48 Q18,28 0,15 Z" fill="url(#goldGrad)" opacity="0.5"/>
      <circle cx="15" cy="15" r="4" fill="#ffd700"/>
      <circle cx="35" cy="30" r="3.5" fill="#fff3a8"/>
      <circle cx="60" cy="55" r="3" fill="#ffd700"/>
    </svg>
  </div>
  <div class="header-corner-flourish flourish-top-right">
    <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M0,0 Q50,5 75,35 Q95,65 100,100 Q80,60 55,40 Q25,20 0,0 Z" fill="url(#goldGrad)" opacity="0.85"/>
      <path d="M0,15 Q35,22 55,48 Q70,75 75,100 Q58,68 40,48 Q18,28 0,15 Z" fill="url(#goldGrad)" opacity="0.5"/>
      <circle cx="15" cy="15" r="4" fill="#ffd700"/>
      <circle cx="35" cy="30" r="3.5" fill="#fff3a8"/>
      <circle cx="60" cy="55" r="3" fill="#ffd700"/>
    </svg>
  </div>

  <div class="royal-header-content d-flex justify-content-between align-items-center">
    <!-- Brand Title with 3D Crown -->
    <a href="index.php" class="text-decoration-none">
      <div class="royal-brand-wrap">
        <div class="brand-crown-icon">
          <svg viewBox="0 0 64 52" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M6 46H58V40H6V46Z" fill="url(#crownGrad)" stroke="#ffd700" stroke-width="1.5"/>
            <path d="M4 36L10 14L22 28L32 6L42 28L54 14L60 36H4Z" fill="url(#crownGrad)" stroke="#ffd700" stroke-width="1.5"/>
            <circle cx="10" cy="12" r="3.5" fill="#ffffff" stroke="#ffd700" stroke-width="1"/>
            <circle cx="32" cy="5" r="4.5" fill="#ffffff" stroke="#ffd700" stroke-width="1"/>
            <circle cx="54" cy="12" r="3.5" fill="#ffffff" stroke="#ffd700" stroke-width="1"/>
            <circle cx="20" cy="43" r="2.5" fill="#ff1744"/>
            <circle cx="32" cy="43" r="2.5" fill="#00e5ff"/>
            <circle cx="44" cy="43" r="2.5" fill="#ff1744"/>
          </svg>
        </div>
        <div>
          <div class="brand-title">
            <span class="brand-play">Play</span><span class="brand-rashi">ShreeRashiBhavishya</span><span class="brand-com">.com</span>
          </div>
          <div class="brand-subtitle">
            PLAY &nbsp;&bull;&nbsp; PREDICT &nbsp;&bull;&nbsp; WIN
          </div>
        </div>
      </div>
    </a>

    <!-- Script Slogan (Right Side) -->
    <div class="header-slogan-wrap">
      <div>Your Lucky</div>
      <div style="font-size: 26px; padding-right: 8px;">Number</div>
      <div>
        Your Future
        <span class="slogan-stars">✨</span>
      </div>
    </div>
  </div>
</header>

<!-- Royal Navigation / Toolbar -->
<div class="royal-nav-bar">
  <div class="nav-links-group">
    <a href="index.php" class="royal-nav-link <?= ($current_page === 'index.php') ? 'active' : '' ?>">Home</a>
    <a href="daily-result.php" class="royal-nav-link <?= ($current_page === 'daily-result.php') ? 'active' : '' ?>">Daily Result</a>
    <a href="two-digit-result.php" class="royal-nav-link <?= ($current_page === 'two-digit-result.php') ? 'active' : '' ?>">AB Monthly</a>
  </div>
  <div class="nav-tools-group">
    <?php if ($current_page === 'index.php'): ?>
      <form id="search_result" class="d-flex align-items-center gap-2">
        <input type="date" name="date" id="date" value="<?= htmlspecialchars($date ?? date('Y-m-d')) ?>" class="royal-date-input">
        <button type="submit" class="royal-search-btn">Search</button>
      </form>
    <?php else: ?>
      <form action="daily-result.php" method="GET" class="d-flex align-items-center gap-2">
        <input type="date" name="date" value="<?= htmlspecialchars($selected_date ?? date('Y-m-d')) ?>" class="royal-date-input">
        <button type="submit" class="royal-search-btn">Search Date</button>
      </form>
    <?php endif; ?>
  </div>
</div>
