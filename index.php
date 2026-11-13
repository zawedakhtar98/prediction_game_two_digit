<?php
require_once('connection.php');
if ((!$conn || mysqli_connect_errno()) && defined('ENV') && ENV === 'prod') {
  require_once('downtime.php');
  exit;
}
$video_path = $base_url . '/admin/uploads/videos/';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>PlayShree RashiBhavishya - Official Lottery | Play • Predict • Win</title>
  <meta name="description" content="PlayShree RashiBhavishya Official Lottery Game. Play, Predict & Win big prizes daily.">
  <meta name="keywords" content="PlayShree RashiBhavishya, lottery, lottery game, shubhank, jodi, lucky draw, win prizes">
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <!-- Google Fonts: Poppins, Great Vibes, Dancing Script -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&family=Great+Vibes&family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  
  <link href="style.css" rel="stylesheet">
  <link href="royal-theme.css" rel="stylesheet">
  
  <style>
    /* Inline overrides for pixel perfection */
    #video {
      pointer-events: none;
      -webkit-user-select: none;
      user-select: none;
    }
  </style>
</head>

<body class="royal-body">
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

  <div class="royal-app-container">
    
    <!-- ====================================================================
         TOP HEADER
         ==================================================================== -->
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

    <!-- ====================================================================
         NAVIGATION / TOOLBAR
         ==================================================================== -->
    <div class="royal-nav-bar">
      <div class="nav-links-group">
        <a href="index.php" class="royal-nav-link active">Home</a>
        <a href="daily-result.php" class="royal-nav-link">Daily Result</a>
        <a href="two-digit-result.php" class="royal-nav-link">AB Monthly</a>
        <a href="three-digit-result.php" class="royal-nav-link">3 Digit Monthly</a>
      </div>
      <div class="nav-tools-group">
        <form id="search_result" class="d-flex align-items-center gap-2">
          <?php
          $date = isset($_REQUEST['date']) ? normalizeDate($_REQUEST['date']) : date('Y-m-d');
          ?>
          <input type="date" name="date" id="date" value="<?= htmlspecialchars($date) ?>" class="royal-date-input">
          <button type="submit" class="royal-search-btn">Search</button>
        </form>
        <button id="soundToggleBtn" class="sound-btn" type="button" title="Click to unmute sound">
          <span id="soundIcon">🔇</span> <span id="soundText">Unmute</span>
        </button>
      </div>
    </div>

    <!-- ====================================================================
         MAIN DUAL-COLUMN FRAME
         ==================================================================== -->
    <main class="royal-main-frame">
      <div class="row g-3">
        
        <!-- ================================================================
             LEFT SIDEBAR COLUMN (~25% width)
             ================================================================ -->
        <aside class="col-lg-3 col-md-4 col-12 royal-sidebar-col">
          
          <!-- 1. Zodiac ॐ Seal Card -->
          <div class="sidebar-seal-card">
            <div class="seal-img-wrap">
              <img src="images/zodiac_om.jpg" alt="PlayShree Zodiac Om" class="seal-img">
            </div>
            <div class="seal-brand-title">PlayShree</div>
            <div class="seal-brand-sub">RashiBhavishya</div>
            <div class="seal-brand-domain">.com</div>
            <div class="seal-official-text">&mdash; OFFICIAL LOTTERY &mdash;</div>
          </div>

          <!-- 2. Three Rounded Black Pills (Time, Date, Next Result) -->
          <div class="sidebar-pills-wrap">
            <!-- Current Time Pill -->
            <div class="royal-pill-widget">
              <div class="pill-icon-circle">🕒</div>
              <div class="pill-info-block">
                <div class="pill-time-main" id="timeNow">05:15:16</div>
                <div class="pill-ampm-sub" id="timeAmpm">P.M.</div>
              </div>
            </div>

            <!-- Date Pill -->
            <div class="royal-pill-widget">
              <div class="pill-icon-circle">📅</div>
              <div class="pill-info-block">
                <div class="pill-date-text" id="dateNow"><?= date('d/m/Y') ?></div>
              </div>
            </div>

            <!-- Next Result Time Pill -->
            <div class="royal-pill-widget">
              <div class="pill-icon-circle">🕒</div>
              <div class="pill-info-block">
                <div class="pill-time-main" id="nextResultTime">05:30:00</div>
                <div class="pill-ampm-sub" id="nextResultAmpm">P.M.</div>
              </div>
            </div>
          </div>

          <!-- 3. Glowing Red Live Shubhank Broadcast Badge -->
          <div>
            <div class="live-broadcast-pill-badge">
              <div class="shubhank-live-tag">
                <span class="live-radio-dot"></span> ((&bull;)) LIVE
              </div>
              <div class="shubhank-badge-title">SHUBHANK</div>
              <div class="shubhank-badge-sub">BROADCAST</div>
            </div>
            <div class="indicative-text-notice">
              This Image Is Just Indicative Image
            </div>
          </div>

          <!-- 4. Free Gift Promo Block -->
          <div class="free-gift-promo-block">
            <div class="coins-promo-img-wrap">
              <img src="images/gold_coins.jpg" alt="Free Gift Coins" class="coins-promo-img">
            </div>
            <div class="gift-gold-text1">FREE GIFT...</div>
            <div class="gift-gold-text2">FREE GIFT</div>
            <div class="gift-white-text">For First 10 Lucky Voucher Winner</div>
          </div>

          <!-- 5. 3D Gift Box & Claim Now Button -->
          <div class="gift-box-claim-section">
            <div class="gift-box-img-wrap">
              <img src="images/gift_box.jpg" alt="Gift Box" class="gift-box-img">
            </div>
            <button type="button" class="btn-royal-claim" data-bs-toggle="modal" data-bs-target="#claimModal">
              CLAIM NOW
            </button>
          </div>

          <!-- 6. About Us Button -->
          <div class="about-us-section">
            <button type="button" class="btn-royal-about" data-bs-toggle="modal" data-bs-target="#aboutModal">
              <span>👤</span> About Us
            </button>
          </div>

        </aside>

        <!-- ================================================================
             RIGHT MAIN CONTENT COLUMN (~75% width)
             ================================================================ -->
        <section class="col-lg-9 col-md-8 col-12 royal-content-col">
          
          <!-- 1. Top Announcement Card / Lucky Number Prediction Banner -->
          <div class="prediction-banner-card">
            <div class="banner-headline">
              <span class="banner-horn-icon">📣</span>
              <span>🎯 CHECK TODAY'S LUCKY NUMBER PREDICTION</span>
            </div>
            <div class="banner-divider-line">
              <span class="banner-line"></span>
              <span class="banner-gem">◆</span>
              <span class="banner-line"></span>
            </div>
            <div class="banner-subtitle">
              Your Lucky Number Prediction Slip Will Be Eligible For Lucky Draw
            </div>
          </div>

          <!-- 2. Results / Time Table Grid -->
          <div id="result">
            <div class="results-table-frame">
              <div class="table-responsive">
                <table class="royal-results-table">
                  <thead>
                    <tr>
                      <th class="cell-head-time">TIME</th>
                      <th class="theme-col-pink th-col-head">
                        <div class="th-time-val">05:00</div>
                        <div class="th-time-ampm">PM</div>
                      </th>
                      <th class="theme-col-green th-col-head">
                        <div class="th-time-val">04:45</div>
                        <div class="th-time-ampm">PM</div>
                      </th>
                      <th class="theme-col-blue th-col-head">
                        <div class="th-time-val">04:30</div>
                        <div class="th-time-ampm">PM</div>
                      </th>
                      <th class="theme-col-purple th-col-head">
                        <div class="th-time-val">04:15</div>
                        <div class="th-time-ampm">PM</div>
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr class="row-a">
                      <th class="cell-label-row">A</th>
                      <td class="theme-col-pink td-col-cell"><span class="td-digit-num">5</span></td>
                      <td class="theme-col-green td-col-cell"><span class="td-digit-num">5</span></td>
                      <td class="theme-col-blue td-col-cell"><span class="td-digit-num">6</span></td>
                      <td class="theme-col-purple td-col-cell"><span class="td-digit-num">8</span></td>
                    </tr>
                    <tr class="row-b">
                      <th class="cell-label-row">B</th>
                      <td class="theme-col-pink td-col-cell"><span class="td-digit-num">9</span></td>
                      <td class="theme-col-green td-col-cell"><span class="td-digit-num">8</span></td>
                      <td class="theme-col-blue td-col-cell"><span class="td-digit-num">0</span></td>
                      <td class="theme-col-purple td-col-cell"><span class="td-digit-num">3</span></td>
                    </tr>
                    <tr class="row-jodi">
                      <th class="cell-label-jodi">JODI</th>
                      <td class="theme-col-pink td-col-cell"><span class="td-jodi-num">59</span></td>
                      <td class="theme-col-green td-col-cell"><span class="td-jodi-num">58</span></td>
                      <td class="theme-col-blue td-col-cell"><span class="td-jodi-num">60</span></td>
                      <td class="theme-col-purple td-col-cell"><span class="td-jodi-num">83</span></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- 3. Golden Action Buttons: SHUBHANK & DISCLAIMER -->
          <div class="action-buttons-row">
            <button type="button" class="btn-royal-gold-action" data-bs-toggle="modal" data-bs-target="#shubhankModal">
              <span class="action-icon">👛</span> SHUBHANK
            </button>
            <button type="button" class="btn-royal-gold-action" data-bs-toggle="modal" data-bs-target="#disclaimerModal">
              <span class="action-icon">ℹ️</span> DISCLAIMER
            </button>
          </div>

          <!-- 4. Broadcast Schedule Notice -->
          <div class="broadcast-schedule-notice">
            <span class="notice-star-gold">★</span> Live Shubhank Broadcast Will Start 2 Minutes before and will end 3 minutes after the Shubhank Time.
          </div>

          <!-- 5. Live Broadcast Video Area -->
          <?php
          if ($conn) {
            $stmt = $conn->prepare("
                      SELECT * FROM (
                        SELECT 
                            1 AS source_priority, 
                            id, 
                            play_time, 
                            filename, 
                            duration_seconds, 
                            live AS live_status 
                        FROM `videos` 
                        WHERE live = 0 
                        AND play_time <= CURTIME() 
                        AND DATE(created_at) = CURRENT_DATE()
                        AND filename IS NOT NULL AND filename != ''

                        UNION ALL
                        SELECT 
                            2 AS source_priority, 
                            lr.id, 
                            lm.time_slot AS play_time, 
                            lr.video AS filename, 
                            lr.video_duration AS duration_seconds, 
                            lr.live_staus AS live_status 
                        FROM `bhutan_3d_result` lr  
                        INNER JOIN bhutan_3d_time_master lm ON lm.id = lr.master_id 
                        WHERE lm.time_slot <= CURTIME() 
                        AND lr.live_staus = 0 
                        AND lr.result_date = CURRENT_DATE()
                        AND lr.video IS NOT NULL AND lr.video != ''
                    ) AS combined_results WHERE play_time <= CURTIME() and live_status = 0
                    ORDER BY play_time DESC LIMIT 1
            ");
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
          }
          $current_time = date('H:i:s');
          $start_offset = 0;
          if (!empty($rows)) {
            $play_time_unix = strtotime(date('Y-m-d') . ' ' . $rows[0]['play_time']);
            $current_time_unix = time();
            $start_offset = $current_time_unix - $play_time_unix;
            if ($start_offset < 0) {
              $start_offset = 0;
            }

            $duration = !empty($rows[0]['duration_seconds']) ? intval($rows[0]['duration_seconds']) : 0;
            $max_duration = ($duration > 0) ? $duration : 300;
            if ($start_offset >= $max_duration) {
              $rows = [];
            }
          }

          $has_video = (!empty($rows) && !empty($rows[0]['filename']));
          $curr_file = $has_video ? $rows[0]['filename'] : '';
          $curr_duration = ($has_video && !empty($rows[0]['duration_seconds'])) ? $rows[0]['duration_seconds'] : 0;
          $curr_id = $has_video ? $rows[0]['id'] : '';
          $curr_source = isset($rows[0]['source_priority']) ? $rows[0]['source_priority'] : '';
          ?>

          <div class="live-broadcast-frame">
            <!-- Screen Container -->
            <div class="stream-screen-container" id="video-wrap">
              <span class="badge-live-screen">
                <span class="live-dot-glow"></span> LIVE
              </span>

              <!-- Live Video Stream -->
              <video id="video" autoplay="autoplay" muted="muted" playsinline="playsinline" preload="metadata" tabindex="-1" disablePictureInPicture
                controlslist="nodownload noplaybackrate nofullscreen noremoteplayback" oncontextmenu="return false;" style="<?= $has_video ? '' : 'display:none;' ?>; pointer-events: none;">
                <source id="video_source2" src="<?= $has_video ? ($video_path . $curr_file . '#t=' . $start_offset) : '' ?>" type="video/mp4">
                Your browser does not support the video tag.
              </video>
              <input type="hidden" id="video_duration" value="<?= $curr_duration ?>" data-id="<?= $curr_id ?>" data-source="<?= $curr_source ?>">
              <input type="hidden" id="video_start_offset" value="<?= $start_offset ?>">

              <!-- Pre-play overlay (to allow sound) -->
              <div class="play-overlay" style="<?= $has_video ? '' : 'display:none;' ?>">
                <h3 class="text-white mb-2">Live Stream Preview</h3>
                <p class="text-secondary mb-3">Click Play to enable audio</p>
                <button id="playBtn" class="btn btn-royal-claim shadow-smooth">▶ Play Sound</button>
              </div>

              <!-- HUD overlay -->
              <div class="hud" id="hud" style="<?= $has_video ? 'display:block;' : 'display:none;' ?>">
                <div class="hud-inner">
                  <div class="top-bar">
                    <div class="badge-live">
                      <span class="dot" style="background: #10eb10;"></span>
                      LIVE
                    </div>
                  </div>
                </div>
              </div>

              <!-- Default Wheel Backdrop Placeholder (Matches uploaded image exactly) -->
              <div id="no-video-placeholder" class="broadcast-placeholder-wrap" style="<?= $has_video ? 'display:none !important;' : '' ?>">
                <img src="images/broadcast_wheel.jpg" alt="Live Lottery Broadcast Wheels" class="broadcast-wheel-image">
              </div>
            </div>

            <!-- Bottom bar of Live Broadcast Area -->
            <div class="broadcast-bottom-bar">
              <div class="broadcast-area-label">
                <span class="live-indicator-dot"></span> LIVE BROADCAST AREA
              </div>
              <div class="visitor-pill-box">
                <span class="visitor-eye-icon">👁</span> Visitor: <span id="visitorCount" class="visitor-count-num">78643210</span>
              </div>
            </div>
          </div>

          <!-- 6. Lucky Number For Prediction Card (Bottom Right) -->
          <div class="prediction-box-card">
            <div class="prediction-card-header">
              <span class="swastik-red">卐</span>
              <span class="pred-dash-line"></span>
              <span class="lotus-flower-icon">🪷</span>
              <span class="prediction-card-title">Lucky Number For Prediction</span>
              <span class="pred-dash-line"></span>
              <span class="swastik-red">卐</span>
            </div>

            <div class="prediction-inner-row">
              <!-- Left: Inputs for A and B -->
              <div class="prediction-inputs-side">
                <!-- Row A -->
                <div class="pred-row-item">
                  <div class="circle-badge-letter circle-badge-a">A</div>
                  <div class="pred-boxes-pair">
                    <input type="text" maxlength="1" class="pred-num-box" id="pred_a1" autocomplete="off" inputmode="numeric">
                    <input type="text" maxlength="1" class="pred-num-box" id="pred_a2" autocomplete="off" inputmode="numeric">
                  </div>
                </div>

                <!-- Row B -->
                <div class="pred-row-item">
                  <div class="circle-badge-letter circle-badge-b">B</div>
                  <div class="pred-boxes-pair">
                    <input type="text" maxlength="1" class="pred-num-box" id="pred_b1" autocomplete="off" inputmode="numeric">
                    <input type="text" maxlength="1" class="pred-num-box" id="pred_b2" autocomplete="off" inputmode="numeric">
                  </div>
                </div>
              </div>

              <!-- Right: Golden Om Seal Plaque -->
              <div class="prediction-plaque-side">
                <div class="golden-om-plaque">
                  <div class="plaque-om-symbol-wrap">
                    <span class="om-symbol-char">ॐ</span>
                  </div>
                  <div class="plaque-details-wrap">
                    <div class="plaque-crown-icon">👑</div>
                    <div class="plaque-title">PlayShree</div>
                    <div class="plaque-subtitle">RashiBhavishya</div>
                    <div class="plaque-lottery-tag">&mdash; OFFICIAL LOTTERY &mdash;</div>
                  </div>
                </div>
              </div>
            </div>
          </div>

        </section>

      </div>
    </main>

    <!-- ====================================================================
         BOTTOM FOOTER BAR
         ==================================================================== -->
    <footer class="royal-bottom-footer">
      <div class="footer-pill-bar">
        <div class="footer-item">
          <span class="footer-icon-star">★</span> FAST &amp; SECURE
        </div>
        <div class="footer-item">
          <span class="footer-icon-shield">🛡️</span> 100% TRUSTED
        </div>
        <div class="footer-item">
          <span class="footer-icon-bolt">⚡</span> BIG WINNERS
        </div>
        <div class="footer-item">
          <a href="#" class="footer-play-now-btn" data-bs-toggle="modal" data-bs-target="#playNowModal">
            <span>🎁</span> PLAY NOW &gt;&gt;
          </a>
        </div>
      </div>
    </footer>

  </div>

  <!-- ====================================================================
       MODALS: DISCLAIMER, SHUBHANK, CLAIM NOW, ABOUT US, PLAY NOW
       ==================================================================== -->
  
  <!-- Disclaimer Modal -->
  <div class="modal fade" id="disclaimerModal" tabindex="-1" aria-labelledby="disclaimerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content modal-royal-content">
        <div class="modal-header modal-royal-header">
          <h5 class="modal-title modal-royal-title" id="disclaimerModalLabel">Official Disclaimer</h5>
          <button type="button" class="btn-close modal-royal-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body modal-royal-body">
          <div class="p-3 rounded-3" style="background: rgba(0,0,0,0.5); border: 1px solid rgba(255,215,0,0.3);">
            <p class="mb-2 text-warning fw-bold fs-6">Important Notice:</p>
            <p class="mb-2">
              Purchase of lottery using this website is strictly prohibited in the states where lottery is banned.
            </p>
            <p class="mb-2">
              You must be above <strong>18 years of age</strong> to play online Lottery. Play responsibly.
            </p>
            <p class="mb-0 text-white-50 small">
              PlayShree RashiBhavishya is strictly for amusement and entertainment purposes. Check your local regulations prior to participation.
            </p>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn-royal-claim" data-bs-dismiss="modal">I Understand</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Shubhank Modal (Rules & Prize List) -->
  <div class="modal fade" id="shubhankModal" tabindex="-1" aria-labelledby="shubhankModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content modal-royal-content">
        <div class="modal-header modal-royal-header">
          <h5 class="modal-title modal-royal-title" id="shubhankModalLabel">Shubhank Schedule &amp; Prize Rates</h5>
          <button type="button" class="btn-close modal-royal-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body modal-royal-body">
          <div class="mb-3 p-3 rounded-3" style="background: rgba(0,0,0,0.4); border: 1px solid rgba(255,215,0,0.3);">
            <h6 class="text-gold fw-bold">Broadcast Timing:</h6>
            <p class="small mb-0">
              Live Shubhank Broadcast will start 2 minutes before the draw time and end 3 minutes after the Shubhank Time.
            </p>
          </div>

          <h6 class="text-gold fw-bold mb-2">Game Rates (Two Digit):</h6>
          <div class="table-responsive mb-4">
            <table class="prize-rate-table">
              <thead>
                <tr>
                  <th>Game</th>
                  <th>Ticket Rs.</th>
                  <th>Prize Money</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>A</td>
                  <td>100/-</td>
                  <td class="text-warning">900/-</td>
                </tr>
                <tr>
                  <td>B</td>
                  <td>100/-</td>
                  <td class="text-warning">900/-</td>
                </tr>
                <tr>
                  <td>JODI</td>
                  <td>100/-</td>
                  <td class="text-warning">9000/-</td>
                </tr>
              </tbody>
            </table>
          </div>

          <h6 class="text-gold fw-bold mb-2">Three Digit Prize List:</h6>
          <div class="table-responsive">
            <table class="prize-rate-table">
              <thead>
                <tr>
                  <th>Ticket Rs.</th>
                  <th>Prize Money</th>
                  <th>Ticket Rs.</th>
                  <th>Prize Money</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>100/-</td>
                  <td class="text-warning">30,000/-</td>
                  <td>2,000/-</td>
                  <td class="text-warning">6,00,000/-</td>
                </tr>
                <tr>
                  <td>200/-</td>
                  <td class="text-warning">60,000/-</td>
                  <td>5,000/-</td>
                  <td class="text-warning">15,00,000/-</td>
                </tr>
                <tr>
                  <td>500/-</td>
                  <td class="text-warning">1,50,000/-</td>
                  <td>10,000/-</td>
                  <td class="text-warning">30,00,000/-</td>
                </tr>
                <tr>
                  <td>1,000/-</td>
                  <td class="text-warning">3,00,000/-</td>
                  <td>20,00,000/-</td>
                  <td class="text-warning">60,00,000/-</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Claim Free Gift Modal -->
  <div class="modal fade" id="claimModal" tabindex="-1" aria-labelledby="claimModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content modal-royal-content">
        <div class="modal-header modal-royal-header">
          <h5 class="modal-title modal-royal-title" id="claimModalLabel">Claim Free Gift Voucher</h5>
          <button type="button" class="btn-close modal-royal-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body modal-royal-body text-center">
          <div class="gift-box-img-wrap mb-3" style="width: 80px; margin: 0 auto;">
            <img src="images/gift_box.jpg" alt="Gift Box" style="width: 100%;">
          </div>
          <h5 class="text-gold fw-bold mb-2">First 10 Lucky Voucher Winners!</h5>
          <p class="small text-white-50 mb-3">
            Enter your 10-digit Lucky Prediction Slip Number to claim your exclusive lucky draw gift:
          </p>
          <div class="mb-3">
            <input type="text" class="form-control text-center fw-bold fs-5" id="voucherCode" placeholder="Enter Slip / Voucher Code" style="background: #020614; color: #ffd700; border: 2px solid #ffd700; border-radius: 25px;">
          </div>
          <button type="button" class="btn-royal-claim w-100" onclick="alert('Voucher submitted successfully! Checking lucky draw eligibility...');">
            Verify &amp; Claim Now
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- About Us Modal -->
  <div class="modal fade" id="aboutModal" tabindex="-1" aria-labelledby="aboutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content modal-royal-content">
        <div class="modal-header modal-royal-header">
          <h5 class="modal-title modal-royal-title" id="aboutModalLabel">About PlayShree RashiBhavishya</h5>
          <button type="button" class="btn-close modal-royal-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body modal-royal-body">
          <p>
            <strong>PlayShree RashiBhavishya</strong> is a leading online lottery portal providing real-time live draws, fast results, and fair transparent predictions.
          </p>
          <ul class="text-warning">
            <li>100% Trusted and Verified Draw Results</li>
            <li>Live Stream Wheel Broadcast Every Draw</li>
            <li>Instant Prediction Checks &amp; Free Gift Vouchers</li>
          </ul>
          <div class="mt-4 p-3 rounded-3 text-center" style="background: rgba(0,0,0,0.5); border: 1.5px solid #25D366;">
            <p class="text-white mb-2">Need Help or Support?</p>
            <a href="https://wa.me/9779716360357" target="_blank" class="btn btn-success fw-bold px-4 py-2" style="border-radius: 25px;">
              💬 Join Us On WhatsApp
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Play Now Modal -->
  <div class="modal fade" id="playNowModal" tabindex="-1" aria-labelledby="playNowModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content modal-royal-content">
        <div class="modal-header modal-royal-header">
          <h5 class="modal-title modal-royal-title" id="playNowModalLabel">Play &amp; Predict Now</h5>
          <button type="button" class="btn-close modal-royal-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body modal-royal-body text-center">
          <h5 class="text-gold fw-bold mb-3">Choose Your Game:</h5>
          <div class="d-grid gap-2 mb-4">
            <a href="daily-result.php" class="btn-royal-claim text-decoration-none">View Daily Results</a>
            <a href="two-digit-result.php" class="btn-royal-claim text-decoration-none">AB Monthly Result Chart</a>
            <a href="three-digit-result.php" class="btn-royal-claim text-decoration-none">3 Digit Monthly Chart</a>
          </div>
          <div class="p-3 rounded-3" style="background: rgba(0,0,0,0.4); border: 1px solid rgba(255,215,0,0.3);">
            <p class="mb-1 text-white">For Direct Registration &amp; Enquiries:</p>
            <a href="https://wa.me/9779716360357" target="_blank" class="text-warning fw-bold fs-5 text-decoration-none">
              📱 WhatsApp: +977 9716360357
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Hidden schedule slots from PHP -->
  <?php
  $schedule_time = [];
  if ($conn) {
    $time_slot = $conn->prepare("SELECT time_slot FROM `bhutan_3d_time_master` UNION SELECT time_slot FROM `time_master`");
    if ($time_slot) {
      $time_slot->execute();
      $time_res = $time_slot->get_result()->fetch_all(MYSQLI_ASSOC);
      foreach ($time_res as $val) {
        $schedule_time[] = $val['time_slot'];
      }
      $time_slot->close();
    }
  }
  ?>

  <!-- Core JavaScript Libraries -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <!-- Live Clock & Video Streaming Controller -->
  <script>
    // Live Digital Clock
    function tick() {
      const now = new Date();
      const timeStr = now.toLocaleTimeString('en-US', {
        timeZone: 'Asia/Kathmandu',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true
      });
      
      // Split time and AM/PM
      const parts = timeStr.split(' ');
      if (parts.length === 2) {
        document.getElementById('timeNow').textContent = parts[0];
        document.getElementById('timeAmpm').textContent = parts[1].replace('AM', 'A.M.').replace('PM', 'P.M.');
      } else {
        document.getElementById('timeNow').textContent = timeStr;
      }
    }
    setInterval(tick, 1000);
    tick();

    // Visitor counter natural increment
    let visitorCount = 78643210;
    setInterval(function() {
      if (Math.random() > 0.6) {
        visitorCount += Math.floor(Math.random() * 3) + 1;
        $('#visitorCount').text(visitorCount);
      }
    }, 4000);

    // Prediction Input Boxes Auto-advance
    $('.pred-num-box').on('input', function() {
      const val = $(this).val();
      if (val.length === 1) {
        const next = $(this).closest('.pred-boxes-pair').find('.pred-num-box').not(this);
        if (next.length && next.val() === '') {
          next.focus();
        }
      }
    });

    // Video Player & Stream Controller
    const video = document.getElementById('video');
    const playBtn = document.getElementById('playBtn');
    const playOverlay = document.querySelector('.play-overlay');
    const hud = document.getElementById('hud');
    const noVideoPlaceholder = document.getElementById('no-video-placeholder');
    const soundToggleBtn = document.getElementById('soundToggleBtn');

    if (video) {
      video.muted = true;
      video.defaultMuted = true;
      video.controls = false;
    }

    let maxPlayedTime = 0;

    if (video) {
      video.addEventListener('timeupdate', function() {
        if (video.currentTime > maxPlayedTime) {
          maxPlayedTime = video.currentTime;
        }
      });

      video.addEventListener('seeking', function() {
        if (video.currentTime < maxPlayedTime) {
          video.currentTime = maxPlayedTime;
        }
      });

      video.addEventListener('pause', function() {
        if (activeVideoKey && !video.ended && video.style.display !== 'none') {
          video.play().catch(function() {});
        }
      });

      video.addEventListener('contextmenu', function(e) {
        e.preventDefault();
        return false;
      });
    }

    function updateSoundButton() {
      if (!soundToggleBtn || !video) return;
      if (video.muted) {
        $('#soundIcon').text('🔇');
        $('#soundText').text('Unmute');
        $(soundToggleBtn).attr('title', 'Click to unmute sound');
      } else {
        $('#soundIcon').text('🔊');
        $('#soundText').text('Mute');
        $(soundToggleBtn).attr('title', 'Click to mute sound');
      }
    }

    if (soundToggleBtn) {
      soundToggleBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        if (!video) return;
        video.muted = !video.muted;
        updateSoundButton();
      });
    }

    if (video) {
      video.addEventListener('volumechange', updateSoundButton);
    }

    let currentSlot = null;
    let activeVideoKey = null;
    let videoRequestInProgress = false;

    const initialVideoId = $('#video_duration').data('id');
    const initialVideoSource = $('#video_duration').data('source');
    if (initialVideoId !== undefined && initialVideoId !== '') {
      activeVideoKey = `${initialVideoSource}:${initialVideoId}`;
    }

    async function playActiveVideo() {
      if (!video) return;
      try {
        await video.play();
        $('.play-overlay').hide();
        $('#hud').show();
        updateSoundButton();
      } catch (e) {
        console.warn('Autoplay error, fallback to muted:', e);
        try {
          video.muted = true;
          await video.play();
          $('.play-overlay').hide();
          $('#hud').show();
          updateSoundButton();
        } catch (err) {
          console.error('Autoplay blocked completely:', err);
          $('.play-overlay').show();
        }
      }
    }

    const todayDate = '<?= date('Y-m-d') ?>';
    let resultsRequestInProgress = false;

    function refreshResults(force = false) {
      if (!force && document.hidden) return;
      if (video && video.style.display !== 'none' && !video.paused && !video.ended) {
        return;
      }

      let selectedDate = $('#date').val() || todayDate;
      if (!force && selectedDate !== todayDate) {
        return;
      }

      if (resultsRequestInProgress) return;
      resultsRequestInProgress = true;

      return $.ajax({
        url: 'get_all_results.php',
        type: 'post',
        dataType: 'json',
        data: {
          date: selectedDate
        },
        success: function(res) {
          if (res && res.status) {
            if (res.result_html && res.result_html.trim() !== '') {
              $('#result').html(res.result_html);
            }
          }
        },
        error: function(err) {
          console.warn('Results fetch error:', err);
        },
        complete: function() {
          resultsRequestInProgress = false;
        }
      });
    }

    $(document).ready(function() {
      if (activeVideoKey && video) {
        let offset = parseInt($('#video_start_offset').val(), 10) || 0;
        if (offset > 0) {
          maxPlayedTime = offset;
          if (video.readyState >= 1) {
            video.currentTime = offset;
          } else {
            video.addEventListener('loadedmetadata', function onInitialMeta() {
              video.currentTime = offset;
            }, { once: true });
          }
        }
        playActiveVideo();
      }

      refreshResults(true);
    });

    $('#search_result').on('submit', function(e) {
      e.preventDefault();
      refreshResults(true);
    });

    $('#date').on('change', function() {
      refreshResults(true);
    });

    function checkSchedule() {
      const now = new Date();
      const currentTime = now.getHours().toString().padStart(2, '0') + ":" +
        now.getMinutes().toString().padStart(2, '0') + ":00";

      const slots = <?php echo json_encode($schedule_time) ?>;

      if (currentTime !== currentSlot) {
        currentSlot = currentTime;
        if (slots.includes(currentTime)) {
          refreshResults(true);
          fetchVideo();
        }
      }
    }

    function fetchVideo() {
      if (document.hidden) return;
      if (activeVideoKey || (video && video.style.display !== 'none' && !video.paused && !video.ended)) {
        return;
      }

      if (videoRequestInProgress) return;
      videoRequestInProgress = true;

      $.ajax({
        url: 'get_video.php',
        type: 'get',
        dataType: 'JSON',
        success: function(res) {
          if (res.next_label) {
            const cleanLabel = res.next_label.replace(/(AM|PM)/i, '').trim();
            const ampmPart = res.next_label.match(/(AM|PM)/i) ? res.next_label.match(/(AM|PM)/i)[0] : 'PM';
            $('#nextResultTime').text(cleanLabel);
            $('#nextResultAmpm').text(ampmPart.toUpperCase() === 'PM' ? 'P.M.' : 'A.M.');
          }

          if (res.status && res.data && res.data.length > 0) {
            let videoData = res.data[0];
            if (!videoData.filename) return;

            const videoKey = `${videoData.source_priority}:${videoData.id}`;
            if (videoKey === activeVideoKey) return;

            activeVideoKey = videoKey;
            $('#video_duration').val(videoData.duration_seconds || 0);
            $('#video_duration').data('id', videoData.id);
            $('#video_duration').data('source', videoData.source_priority);
            $('#video_start_offset').val(videoData.start_offset);

            $('#no-video-placeholder').attr('style', 'display: none !important');
            if (video) {
              video.style.display = 'block';
              const offset = Math.max(0, parseInt(videoData.start_offset, 10) || 0);
              maxPlayedTime = offset;
              video.addEventListener('loadedmetadata', function onLoaded() {
                if (offset > 0) {
                  video.currentTime = offset;
                }
                playActiveVideo();
              }, { once: true });

              video.src = '<?= $video_path ?>' + videoData.filename;
              video.load();
            }
          } else {
            activeVideoKey = null;
            if (video && video.style.display !== 'none' && video.paused) {
              video.style.display = 'none';
              if (hud) hud.style.display = 'none';
              if (playOverlay) playOverlay.style.display = 'none';
              if (noVideoPlaceholder) noVideoPlaceholder.style.removeProperty('display');
            }
          }
        },
        complete: function() {
          videoRequestInProgress = false;
        }
      });
    }

    if (playBtn) {
      playBtn.addEventListener('click', async () => {
        if (video) {
          try {
            await video.play();
            $('.play-overlay').hide();
            $('#hud').show();
            updateSoundButton();
          } catch (e) {
            console.error('Playback failed:', e);
          }
        }
      });
    }

    if (video) {
      video.addEventListener('ended', () => {
        $('#hud').hide();
        $('.play-overlay').hide();
        video.style.display = 'none';
        $('#no-video-placeholder').removeAttr('style');
        updateVideoStatus();
      });
    }

    function updateVideoStatus() {
      let source_id = parseInt($('#video_duration').data('id'), 10);
      let source_type = parseInt($('#video_duration').data('source'), 10);

      activeVideoKey = null;
      maxPlayedTime = 0;
      $('#video_duration').val(0);
      $('#video_duration').data('id', '');
      $('#video_duration').data('source', '');
      $('#video_start_offset').val(0);
      if (video) {
        video.removeAttribute('src');
        video.load();
      }

      if (!isNaN(source_id) && source_id > 0) {
        $.ajax({
          url: 'update_video_live_status.php',
          type: 'post',
          data: {
            live_status: 1,
            source_id: source_id,
            source_type: source_type
          },
          dataType: 'JSON',
          success: function(res) {
            refreshResults(true);
            fetchVideo();
          },
          error: function(err) {
            console.error('Failed to update live status:', err);
          }
        });
      }
    }

    $(document).ready(function() {
      setInterval(checkSchedule, 1000);
      setInterval(fetchVideo, 10000);
      setInterval(function() {
        refreshResults(false);
      }, 30000);

      document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
          fetchVideo();
          refreshResults(false);
        }
      });
    });
  </script>
</body>

</html>
