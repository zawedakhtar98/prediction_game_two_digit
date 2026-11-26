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
          <img src="images/crown.png" class="img-fluid" alt="crown" srcset="">
        </div>
        <div>
          <div class="brand-title">
            <span class="brand-play">Jai</span><span class="brand-rashi">Shambhu</span><span class="brand-com">.com</span>
          </div>
          <div class="brand-title">
            <span class="brand-play">Shree</span><span class="brand-rashi">Jaishambhu</span><span class="brand-com">.com</span>
          </div>
          <div class="brand-subtitle">
            PLAY &nbsp;&bull;&nbsp; PREDICT &nbsp;&bull;&nbsp; WIN
          </div>
        </div>
        
      </div>
    </a>

    <!-- WhatsApp Contact Icon (Before header-slogan-wrap) -->
    <a href="https://wa.me/" target="_blank" rel="noopener noreferrer" class="header-whatsapp-btn" title="Contact on WhatsApp" aria-label="WhatsApp">
      <div class="whatsapp-icon-circle">
        <svg viewBox="0 0 448 512" class="whatsapp-svg" fill="currentColor">
          <path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/>
        </svg>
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
    <a href="shubhank.php" class="royal-nav-link <?= ($current_page === 'shubhank.php') ? 'active' : '' ?>">Shubhank</a>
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
