<?php
require_once('connection.php');
if ((!$conn || mysqli_connect_errno()) && defined('ENV') && ENV === 'prod') {
  require_once('downtime.php');
  exit;
}
$video_path = $base_url . '/admin/uploads/videos/';
$date = isset($_REQUEST['date']) ? normalizeDate($_REQUEST['date']) : date('Y-m-d');
$current_time = date('H:i:s');

// 1. Initial Live Video Query (P1: videos, P2: bhutan_3d_result)
$rows = [];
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
  if ($stmt) {
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
  }
}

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

// 2. Query Next Available Result Slot
$next_label = 'Loading...';
if ($conn) {
  $next_sql = "SELECT label FROM (
            SELECT label, time_slot FROM time_master WHERE time_slot > ? AND is_active = 1
            UNION ALL
            SELECT time_lable as label, time_slot FROM bhutan_3d_time_master WHERE time_slot > ? AND status = 1
          ) AS combined_times ORDER BY time_slot ASC LIMIT 1";
  $stmt_next = $conn->prepare($next_sql);
  if ($stmt_next) {
    $stmt_next->bind_param("ss", $current_time, $current_time);
    $stmt_next->execute();
    $res_next = $stmt_next->get_result();
    if ($row_next = $res_next->fetch_assoc()) {
      $next_label = $row_next['label'];
    }
    $stmt_next->close();
  }
}

$has_video = (!empty($rows) && !empty($rows[0]['filename']));
$curr_file = $has_video ? $rows[0]['filename'] : '';
$curr_duration = ($has_video && !empty($rows[0]['duration_seconds'])) ? $rows[0]['duration_seconds'] : 0;
$curr_id = $has_video ? $rows[0]['id'] : '';
$curr_source = isset($rows[0]['source_priority']) ? $rows[0]['source_priority'] : '';

// 3. Query All Schedule Time Slots (for local clock checking)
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

// 4. Initial Server-Side Query for Date Results
$color_classes = ['theme-col-pink', 'theme-col-green', 'theme-col-blue', 'theme-col-purple'];
$cols = [];
if ($conn) {
  $sql_jodi = 'SELECT tm.id AS time_id, tm.time_slot, tm.label as times, twr.input_no, twr.result_no as jori,
                     SUBSTRING(twr.result_no, 1, 1) AS a_no,
                     SUBSTRING(twr.result_no, 2, 1) AS b_no
              FROM time_master tm
              LEFT JOIN two_digit_result twr
                ON twr.time_id = tm.id AND twr.slot_date = ?          
              WHERE tm.is_active = 1 
                AND twr.slot_date <= CURDATE()
                AND (
                    twr.slot_date < CURDATE() 
                    OR (
                        tm.time_slot <= CURTIME()
                        AND NOT EXISTS (
                            SELECT 1 FROM videos v 
                            WHERE v.play_time = tm.time_slot 
                              AND DATE(v.created_at) = twr.slot_date 
                              AND v.filename IS NOT NULL AND v.filename != "" 
                              AND v.live = 0
                        )
                    )
                )
                AND tm.time_slot BETWEEN "09:00:00" AND "21:00:00"
                AND twr.result_no IS NOT NULL AND twr.result_no != ""
              ORDER BY tm.time_slot DESC';
  $stmt_jodi = $conn->prepare($sql_jodi);
  if ($stmt_jodi) {
    $stmt_jodi->bind_param('s', $date);
    $stmt_jodi->execute();
    $res_jodi = $stmt_jodi->get_result();
    if ($res_jodi) {
      while ($row = $res_jodi->fetch_assoc()) {
        $label = date('h:i A', strtotime($row['times']));
        [$hmm, $ampm] = explode(' ', $label);
        $cols[] = [
          'raw_time' => $row['times'],
          'line1'    => $hmm,
          'line2'    => strtoupper(substr($ampm, 0, 1)) . ".M.",
          'A'        => (int)$row['a_no'],
          'B'        => (int)$row['b_no'],
          'JORI'     => $row['jori']
        ];
      }
    }
    $stmt_jodi->close();
  }
}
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
    #video {
      pointer-events: none;
      -webkit-user-select: none;
      user-select: none;
    }
  </style>
</head>

<body class="royal-body">
  <div class="royal-app-container">

    <!-- Unified Royal Header & Navigation -->
    <?php require_once('header.php'); ?>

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

            <!-- Next Result Time Pill (Updated dynamically via get_video.php) -->
            <div class="royal-pill-widget">
              <div class="pill-icon-circle">🕒</div>
              <div class="pill-info-block">
                <div class="pill-time-main" id="nextResultTime"><?= htmlspecialchars($next_label) ?></div>
              </div>
            </div>
          </div>

          <!-- 3. Glowing Red Live Shubhank Broadcast Badge -->
          <!-- <div>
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
          </div> -->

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

          <!-- 2. Results / Time Table Grid (Populated dynamically by get_all_results.php) -->
          <div id="result">
            <?php if (count($cols) > 0): ?>
              <div class="results-table-frame">
                <div class="table-responsive">
                  <table class="royal-results-table">
                    <thead>
                      <tr>
                        <th class="cell-head-time">TIME</th>
                        <?php foreach ($cols as $idx => $c):
                          $col_class = $color_classes[$idx % 4];
                        ?>
                          <th class="<?= $col_class ?> th-col-head">
                            <div class="th-time-val"><?= htmlspecialchars($c['line1']) ?></div>
                            <div class="th-time-ampm"><?= htmlspecialchars(str_replace('.', '', $c['line2'])) ?></div>
                          </th>
                        <?php endforeach; ?>
                      </tr>
                    </thead>
                    <tbody>
                      <tr class="row-a">
                        <th class="cell-label-row">A</th>
                        <?php foreach ($cols as $idx => $c):
                          $col_class = $color_classes[$idx % 4];
                        ?>
                          <td class="<?= $col_class ?> td-col-cell"><span class="td-digit-num"><?= $c['A'] ?></span></td>
                        <?php endforeach; ?>
                      </tr>
                      <tr class="row-b">
                        <th class="cell-label-row">B</th>
                        <?php foreach ($cols as $idx => $c):
                          $col_class = $color_classes[$idx % 4];
                        ?>
                          <td class="<?= $col_class ?> td-col-cell"><span class="td-digit-num"><?= $c['B'] ?></span></td>
                        <?php endforeach; ?>
                      </tr>
                      <tr class="row-jodi">
                        <th class="cell-label-jodi">JODI</th>
                        <?php foreach ($cols as $idx => $c):
                          $col_class = $color_classes[$idx % 4];
                        ?>
                          <td class="<?= $col_class ?> td-col-cell"><span class="td-jodi-num"><?= htmlspecialchars($c['JORI']) ?></span></td>
                        <?php endforeach; ?>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            <?php else: ?>
              <div class="results-table-frame">
                <div class="table-responsive">
                  <table class="royal-results-table">
                    <thead>
                      <tr>
                        <th class="cell-head-time">TIME</th>
                        <th colspan="7" class="text-center py-4 text-warning fw-bold fs-5">No result available!</th>
                      </tr>
                    </thead>
                  </table>
                </div>
              </div>
            <?php endif; ?>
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
          <!-- <div class="broadcast-schedule-notice">
            <span class="notice-star-gold">★</span> Live Shubhank Broadcast Will Start 2 Minutes before and will end 3 minutes after the Shubhank Time.
          </div> -->

          <!-- 5. Live Broadcast Video Area -->
          <div class="live-broadcast-frame">
            <!-- Screen Container -->
            <div class="stream-screen-container" id="video-wrap">
              <!-- <span class="badge-live-screen">
                <span class="live-dot-glow"></span> LIVE
              </span> -->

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

              <!-- Default Wheel Backdrop Placeholder -->
              <div id="no-video-placeholder" class="broadcast-placeholder-wrap" style="<?= $has_video ? 'display:none !important;' : '' ?>">
                <img src="images/playshreerashibhavishya_wheel.jpg" alt="PlayShreeRashiBhavishya Live Lottery Wheels" class="broadcast-wheel-image">
              </div>
            </div>

            <!-- Bottom bar of Live Broadcast Area -->
            <!-- <div class="broadcast-bottom-bar">
              <div class="broadcast-area-label">
                <span class="live-indicator-dot"></span> LIVE BROADCAST AREA
              </div>
              <div class="visitor-pill-box">
                <span class="visitor-eye-icon">👁</span> Visitor: <span id="visitorCount" class="visitor-count-num">78643210</span>
              </div>
            </div> -->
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

    <!-- Unified Royal Footer & Modals -->
    <?php require_once('footer.php'); ?>

  </div>

  <!-- ====================================================================
       PAGE SPECIFIC MODALS: SHUBHANK & CLAIM NOW
       ==================================================================== -->

  <!-- Shubhank Modal (Rules & Rates) -->
  <div class="modal fade" id="shubhankModal" tabindex="-1" aria-labelledby="shubhankModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content modal-royal-content">
        <div class="modal-header modal-royal-header">
          <h5 class="modal-title modal-royal-title" id="shubhankModalLabel">Shubhank Schedule &amp; Rates</h5>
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
          <div class="table-responsive mb-2">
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

  <!-- Core JavaScript Libraries -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <!-- Live Clock, Schedule Controller, Video Streaming & AJAX Result Polling -->
  <script>
    // Live Digital Clock (Asia/Kathmandu timezone)
    function tick() {
      const now = new Date();
      const timeStr = now.toLocaleTimeString('en-US', {
        timeZone: 'Asia/Kolkata',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true
      });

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

    // Visitor Counter
    let visitorCount = 78643210;
    setInterval(function() {
      if (Math.random() > 0.6) {
        visitorCount += Math.floor(Math.random() * 3) + 1;
        $('#visitorCount').text(visitorCount);
      }
    }, 4000);

    // Prediction input boxes auto-advance
    $('.pred-num-box').on('input', function() {
      const val = $(this).val();
      if (val.length === 1) {
        const next = $(this).closest('.pred-boxes-pair').find('.pred-num-box').not(this);
        if (next.length && next.val() === '') {
          next.focus();
        }
      }
    });

    // =======================================================================
    // VIDEO PLAYER CONTROLLER & PLAYBACK SAFEGUARDS (Original Logic)
    // =======================================================================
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

    window.addEventListener('keydown', function(e) {
      const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
      if (['input', 'textarea', 'select'].includes(tag) || (e.target && e.target.isContentEditable)) {
        return;
      }
      if ([' ', 'k', 'K', 'ArrowLeft', 'j', 'J', 'Home', 'MediaPlayPause', 'MediaTrackPrevious'].includes(e.key)) {
        if (video && video.style.display !== 'none' && !video.paused) {
          e.preventDefault();
        }
      }
    });

   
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
      } catch (e) {
        console.warn('Playback error, enforcing muted autoplay:', e);
        try {
          video.muted = true;
          await video.play();
          $('.play-overlay').hide();
          $('#hud').show();
        } catch (err) {
          console.error('Playback completely blocked:', err);
          $('.play-overlay').show();
        }
      }
    }

    // =======================================================================
    // RESULT UPDATES & SCHEDULE LOGIC (Based on get_video & get_all_results)
    // =======================================================================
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

    // Check slot schedule every second locally
    function checkSchedule() {
      const now = new Date();
      const currentTime = now.getHours().toString().padStart(2, '0') + ":" +
        now.getMinutes().toString().padStart(2, '0') + ":00";

      const slots = <?php echo json_encode($schedule_time) ?>;

      if (currentTime !== currentSlot) {
        currentSlot = currentTime;

        if (slots.includes(currentTime)) {
          // Immediately fetch results and video when scheduled slot arrives
          refreshResults(true);
          fetchVideo();
        }
      }
    }

    // Fetch video and next slot label from get_video.php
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
            $('#nextResultTime').text(res.next_label);
          } else {
            $('#nextResultTime').text("Tomorrow");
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
              }, {
                once: true
              });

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
      if (activeVideoKey && video) {
        let offset = parseInt($('#video_start_offset').val(), 10) || 0;
        if (offset > 0) {
          maxPlayedTime = offset;
          if (video.readyState >= 1) {
            video.currentTime = offset;
          } else {
            video.addEventListener('loadedmetadata', function onInitialMeta() {
              video.currentTime = offset;
            }, {
              once: true
            });
          }
        }
        playActiveVideo();
      }

      // Initial results and video check on page load
      refreshResults(true);
      fetchVideo();

      // Search form and date selector triggers
      $('#search_result').on('submit', function(e) {
        e.preventDefault();
        refreshResults(true);
      });

      $('#date').on('change', function() {
        refreshResults(true);
      });

      // Pure local clock schedule checker
      setInterval(checkSchedule, 1000);

      // Poll for new live video every 10 seconds
      setInterval(fetchVideo, 10000);

      // Poll results every 30 seconds
      setInterval(function() {
        refreshResults(false);
      }, 30000);

      // Pause requests when tab is inactive; immediately refresh on tab return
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