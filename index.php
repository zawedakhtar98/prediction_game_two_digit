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
  cleanup_played_videos($conn);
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
                        (
                            tm.time_slot <= CURTIME()
                            AND NOT EXISTS (
                                SELECT 1 FROM videos v 
                                WHERE v.play_time = tm.time_slot 
                                  AND DATE(v.created_at) = twr.slot_date 
                                  AND v.filename IS NOT NULL AND v.filename != "" 
                                  AND v.live = 0
                            )                            
                        )
                OR CURTIME() >= ADDTIME(tm.time_slot, "00:00:45")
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
  <meta name="viewport" content="width=1200, user-scalable=yes" />
  <title>Jaishambhu.com - Official Lottery | Play • Predict • Win</title>
  <meta name="description" content="Jaishambhu.com Official Lottery Game. Play, Predict & Win big prizes daily.">
  <meta name="keywords" content="Jaishambhu.com, Jaishambhu, lottery, lottery game, shubhank, jodi, lucky draw, win prizes">

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Google Fonts: Poppins, Great Vibes, Dancing Script, Orbitron -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&family=Great+Vibes&family=Orbitron:wght@600;700;800;900&family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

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
  <div class="container">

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
        <aside class="col-3 royal-sidebar-col">

          <!-- 1. Zodiac ॐ Seal Card -->
          <div class="sidebar-seal-card">
            <div class="seal-img-wrap">
              <img src="images/zodiac_om.jpg?v=2" alt="JaiShambhu Zodiac Om" class="seal-img">
            </div>
            <div class="seal-brand-title">JaiShambhu</div>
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

          <!-- 4. Free Gift Promo Block -->
          <div class="free-gift-promo-block mt-5">
            <div class="coins-promo-img-wrap">
              <img src="images/silver-kra.png" alt="Silver Coins" class="coins-promo-img">
            </div>
            <div class="gift-gold-text1 mt-3">FREE GIFT... FREE GIFT</div>
            <div class="gift-white-text">For First 60 Lucky Voucher Winner</div>
          </div>

          <!-- 5. Free Gift Promo Block -->
          <!-- <div class="free-gift-promo-block">
            <div class="coins-promo-img-wrap">
              <img src="images/silver-kra2.png" alt="Silver Coins" class="coins-promo-img">
            </div>
            <div class="gift-gold-text1 mt-3">FREE GIFT... FREE GIFT</div>
            <div class="gift-white-text">For First 70 Lucky Voucher Winner</div>
          </div> -->

          <!--6. Free Gift Promo Block -->
          <div class="free-gift-promo-block">
            <div class="coins-promo-img-wrap">
              <img src="images/gold-chain.png" alt="Silver Coins" class="coins-promo-img">
            </div>
            <div class="gift-gold-text1 mt-3">FREE GIFT... FREE GIFT</div>
            <div class="gift-white-text">For First 10 Lucky Voucher Winner</div>
          </div>

          <!-- 5. Free Gift Promo Block -->
          <div class="free-gift-promo-block">
            <div class="coins-promo-img-wrap">
              <img src="images/gold_coins.png" alt="Free Gift Coins" class="coins-promo-img">
            </div>
            <div class="gift-gold-text1 mt-3">FREE GIFT... FREE GIFT</div>
            <div class="gift-white-text">For First 10 Lucky Voucher Winner</div>
          </div>

          <!-- 5. 3D Gift Box & Claim Now Button -->
          <div class="gift-box-claim-section mt-4">
            <div class="gift-box-img-wrap">
              <img src="images/gift_box.png" alt="Gift Box" class="gift-box-img">
            </div>
            <button type="button" class="mt-5 btn-royal-claim" data-bs-toggle="modal" data-bs-target="#claimModal">
              CLAIM NOW
            </button>
          </div>

          <!-- 6. About Us Button -->
          <div class="about-us-section mt-3">
            <button type="button" class="btn-royal-about">
              <span>👤</span> About Us
            </button>
          </div>

        </aside>

        <!-- ================================================================
             RIGHT MAIN CONTENT COLUMN (~75% width)
             ================================================================ -->
        <section class="col-9 royal-content-col mt-4">

          <!-- 1. Top Announcement Card / Lucky Number Prediction Banner -->
          <div class="prediction-banner-card">
            <div class="banner-headline">
              <!-- <span class="banner-target-icon">🎯</span> -->
              <span class="banner-headline-text">CHECK TODAY'S LUCKY NUMBER PREDICTION</span>
            </div>
            <div class="banner-subtitle" id="bannerSubtitle">
              <span class="banner-hand-icon" id="bannerHandIcon">👇</span>
              <span class="banner-subtitle-text">Your Lucky Number Prediction Slip Will Be Eligible For Lucky Draw</span>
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
                          $is_latest_col = ($idx === 0) ? 'is-latest is-latest-col' : '';
                        ?>
                          <th class="<?= $col_class ?> th-col-head <?= $is_latest_col ?>">
                            <?php if ($idx === 0): ?>
                              <div class="live-col-beacon-pill"><span class="beacon-dot"></span> LIVE</div>
                            <?php endif; ?>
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
                          $is_latest_col = ($idx === 0) ? 'is-latest is-latest-col' : '';
                        ?>
                          <td class="<?= $col_class ?> td-col-cell <?= $is_latest_col ?>"><span class="td-digit-num"><?= $c['A'] ?></span></td>
                        <?php endforeach; ?>
                      </tr>
                      <tr class="row-b">
                        <th class="cell-label-row">B</th>
                        <?php foreach ($cols as $idx => $c):
                          $col_class = $color_classes[$idx % 4];
                          $is_latest_col = ($idx === 0) ? 'is-latest is-latest-col' : '';
                        ?>
                          <td class="<?= $col_class ?> td-col-cell <?= $is_latest_col ?>"><span class="td-digit-num"><?= $c['B'] ?></span></td>
                        <?php endforeach; ?>
                      </tr>
                      <tr class="row-jodi">
                        <th class="cell-label-jodi">JODI</th>
                        <?php foreach ($cols as $idx => $c):
                          $col_class = $color_classes[$idx % 4];
                          $is_latest = ($idx === 0) ? 'is-latest is-latest-col' : '';
                        ?>
                          <td class="<?= $col_class ?> td-col-cell jodi-col-cell <?= $is_latest ?>">
                            <div class="jodi-cell-badge">
                              <span class="td-jodi-num"><?= htmlspecialchars($c['JORI']) ?></span>
                            </div>
                          </td>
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
                        <th colspan="7" class="text-center py-4 text-warning fw-bold fs-2">No result available!</th>
                      </tr>
                      <tr>
                        <th class="cell-label-row">A</th>
                      </tr>
                      <tr>
                        <th class="cell-label-jodi">JODI</th>
                      </tr>
                    </thead>
                  </table>
                </div>
              </div>
            <?php endif; ?>
          </div>

          <!-- 3. Golden Action Buttons: SHUBHANK & DISCLAIMER -->
          <div class="action-buttons-row">
            <a href="shubhank.php" target="__blank" class="btn-royal-gold-action">
              <span class="action-icon">👛</span> SHUBHANK
            </a>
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

              <!-- HUD overlay -->
              <div class="hud" id="hud" style="<?= $has_video ? 'display:block;' : 'display:none;' ?>">
                <div class="hud-inner">
                  <div class="top-bar">
                    <div class="lp-live-badge">
                      <span class="lp-live-dot"></span>
                      <span>LIVE</span>
                    </div>

                    <!-- Ajanta Digital LED Wall Clock (Visible during Play Time) -->
                    <div class="ajanta-led-clock" id="liveAjantaClock">
                      <div class="led-clock-glass"></div>
                      <div class="led-upper-row">
                        <div class="led-ampm-col">
                          <span class="led-ampm" id="ledClockAmpm">AM</span>
                        </div>
                        <div class="led-time-display">
                          <span class="led-digit-huge" id="ledHours">12</span>
                          <div class="led-colon-wrap">
                            <span class="led-colon">:</span>
                          </div>
                          <span class="led-digit-huge" id="ledMinutes">08</span>
                        </div>
                      </div>
                      <div class="led-divider-bar">
                        <div class="led-divider-line"></div>
                        <div class="led-brand-wrap">
                          <span class="led-brand-name">Ajanta<sup>&reg;</sup></span>
                          <span class="led-brand-quartz">QUARTZ</span>
                        </div>
                      </div>
                      <div class="led-lower-row">
                        <div class="led-date-group">
                          <span class="led-digit-sm" id="ledDay">14</span>
                          <span class="led-date-dot">.</span>
                          <span class="led-digit-sm" id="ledMonth">11</span>
                          <span class="led-date-dot">.</span>
                          <span class="led-digit-sm" id="ledYear">26</span>
                        </div>
                        <span class="led-sec-dash">--</span>
                        <div class="led-sec-group">
                          <span class="led-digit-sm led-sec-val" id="ledSec">30</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Default Wheel Backdrop Placeholder (Animated Live Video Placeholder) -->
              <div id="no-video-placeholder" class="live-placeholder broadcast-placeholder-wrap" style="<?= $has_video ? 'display:none !important;' : '' ?>">
                <!-- Base Layer: Golden Studio Background Scene -->
                <!-- <img src="images/playshreerashibhavishya_wheel.jpg" alt="JaiShambhu.com Live Lottery Wheels" class="lp-bg-layer broadcast-wheel-image"> -->

                <!-- 1. Gold Frame Border & Marching Lights Effect -->
                <div class="lp-frame-border"></div>
                <svg class="lp-marching-lights-svg" viewBox="0 0 100 100" preserveAspectRatio="none">
                  <rect class="lp-marching-rect" x="0.6" y="0.6" width="98.8" height="98.8" rx="2" ry="2" />
                </svg>

                <!-- 4. Spotlight Beam (Swaying Cone from Emitter) -->
                <div class="lp-spotlight-anchor">
                  <div class="lp-spotlight-beam"></div>
                </div>

                <!-- 7. Status Text Pill (Bottom Center) -->
                <!--<div class="lp-status-pill">-->
                <!--  <span class="lp-status-text">VIDEO IS COMING SOON</span>-->
                <!--</div>-->

                <!-- 8. Sparkle (Bottom-Right 4-Point Star) -->
                <div class="lp-sparkle-star">
                  <svg viewBox="0 0 24 24">
                    <path d="M12 0 Q12 12 24 12 Q12 12 12 24 Q12 12 0 12 Q12 12 12 0 Z" />
                  </svg>
                </div>
              </div>
            </div>
          </div>

          <!-- 6. Lucky Number For Prediction Card (Bottom Right) -->
          <div class="prediction-box-card">
            <div class="prediction-card-header mt-3">
              <span class="swastik-red">卐</span>
              <span class="pred-dash-line"></span>
              <span class="lotus-flower-icon">🪷</span>
              <span class="prediction-card-title">Lucky Number For Prediction</span>
              <span class="pred-dash-line"></span>
              <span class="swastik-red">卐</span>
            </div>

            <div class="prediction-main-content  pt-4 pb-4">
              <!-- Left: Inputs Table -->
              <div class="prediction-table-side">
                <!-- Header row with red boxes -->
                <div class="pred-grid-row pred-grid-header">
                  <div class="pred-col-badge-spacer"></div>
                  <div class="pred-col-header red-header-box">
                    <span class="hdr-line1">Choice</span>
                    <span class="hdr-line2">Number</span>
                  </div>
                  <div class="pred-col-header red-header-box">
                    <span class="hdr-line1">Ticket</span>
                    <span class="hdr-line2">Qty.</span>
                  </div>
                </div>

                <!-- Row A -->
                <div class="pred-grid-row">
                  <div class="pred-col-badge">
                    <div class="circle-badge-letter circle-badge-a"><span class="badge-char">A</span></div>
                  </div>
                  <div class="pred-col-input">
                    <input type="text" maxlength="2" class="pred-num-box pred-choice-box" id="pred_a_num" autocomplete="off" inputmode="numeric">
                  </div>
                  <div class="pred-col-input">
                    <input type="text" maxlength="4" class="pred-num-box pred-qty-box" id="pred_a_qty" autocomplete="off" inputmode="numeric">
                  </div>
                </div>

                <!-- Row B -->
                <div class="pred-grid-row">
                  <div class="pred-col-badge">
                    <div class="circle-badge-letter circle-badge-b"><span class="badge-char">B</span></div>
                  </div>
                  <div class="pred-col-input">
                    <input type="text" maxlength="2" class="pred-num-box pred-choice-box" id="pred_b_num" autocomplete="off" inputmode="numeric">
                  </div>
                  <div class="pred-col-input">
                    <input type="text" maxlength="4" class="pred-num-box pred-qty-box" id="pred_b_qty" autocomplete="off" inputmode="numeric">
                  </div>
                </div>

                <!-- Row JODI -->
                <div class="pred-grid-row">
                  <div class="pred-col-badge">
                    <div class="circle-badge-letter circle-badge-jodi"><span class="badge-char">JODI</span></div>
                  </div>
                  <div class="pred-col-input">
                    <input type="text" maxlength="2" class="pred-num-box pred-choice-box" id="pred_jodi_num" autocomplete="off" inputmode="numeric">
                  </div>
                  <div class="pred-col-input">
                    <input type="text" maxlength="4" class="pred-num-box pred-qty-box" id="pred_jodi_qty" autocomplete="off" inputmode="numeric">
                  </div>
                </div>
                <div class="pred-grid-row ms-5 ps-3">
                  <button class="btn btn-royal-about w-100 ms-4 me-4 mt-2" style="font-size: 1.87rem; font-weight: 700;">Save</button>
                </div>
              </div>

              <!-- Right: Plaque and Goddess Lakshmi Picture -->
              <div class="prediction-right-side">
                <div class="golden-om-plaque">
                  <div class="plaque-om-symbol-wrap">
                    <span class="om-symbol-char">ॐ</span>
                  </div>
                  <div class="plaque-details-wrap">
                    <div class="plaque-title">JaiShambhu</div>
                    <div class="plaque-subtitle">.com</div>
                    <div class="plaque-lottery-tag">&mdash; OFFICIAL LOTTERY &mdash;</div>
                  </div>
                </div>

                <div class="lakshmi-img-card">
                  <img src="images/GoddessLakshmi.png" alt="Maa Lakshmi" class="lakshmi-img">
                </div>
                <div class="otp-entry-row">
                  <button type="button" class="btn btn-royal-about otp-request-button" style="font-size: 1.87rem; font-weight: 700;">Get OTP</button>
                  <input type="text" id="otp_code" name="otp_code" class="form-control" style="font-size: 1.87rem; font-weight: 500;" placeholder="Enter OTP" maxlength="6" inputmode="numeric" autocomplete="one-time-code" aria-label="Enter OTP">
                </div>
              </div>
            </div>

            <!-- Bottom Row: Name, Mobile No., Email, Submit -->
            <div class="prediction-footer-bar">
              <div class="pred-footer-col">
                <input type="text" name="pred_name" placeholder="Name" class="form-control" autocomplete="name">
              </div>
              <div class="pred-footer-col">
                <input type="tel" name="pred_mobile" placeholder="Mobile No." class="form-control" autocomplete="tel">
              </div>
              <div class="pred-footer-col">
                <input type="email" name="pred_email" placeholder="Email" class="form-control" autocomplete="email">
              </div>
              <div class="pred-footer-col">
                <button type="button" class="btn btn-primary w-100">Submit</button>
              </div>
            </div>
          </div>

        </section>

      </div>

      <?php
      $promo_video_file = '';
      $promo_video_mime = 'video/mp4';
      $promo_dir = __DIR__ . '/video';
      if (is_dir($promo_dir)) {
        if (is_file($promo_dir . '/video.mp4')) {
          $promo_video_file = 'video.mp4';
        } else {
          $mime_map = ['mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime'];
          foreach ((@scandir($promo_dir) ?: []) as $df) {
            if ($df === '.' || $df === '..') continue;
            $ext = strtolower(pathinfo($df, PATHINFO_EXTENSION));
            if (isset($mime_map[$ext]) && is_file($promo_dir . '/' . $df)) {
              $promo_video_file = $df;
              $promo_video_mime = $mime_map[$ext];
              break;
            }
          }
        }
      }
      if ($promo_video_file !== ''):
      ?>
        <!-- Single Auto-Play Video Panel (from video/ folder) -->
        <div class="royal-promo-video-panel" id="promoVideoPanel">
          <div class="royal-promo-video-frame">
            <div class="royal-promo-video-screen">
              <video id="promoVideo" class="royal-promo-video-player" autoplay loop playsinline controls preload="auto" controlslist="nodownload">
                <source src="video/<?= rawurlencode($promo_video_file) ?>" type="<?= $promo_video_mime ?>">
                Your browser does not support the video tag.
              </video>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </main>

    <!-- Unified Royal Footer & Modals -->
    <?php require_once('footer.php'); ?>

  </div>


  <!-- Core JavaScript Libraries -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <!-- Live Clock, Schedule Controller, Video Streaming & AJAX Result Polling -->
  <script>
    // Live Digital Clock (Asia/Kolkata timezone) & Ajanta LED Watch Controller
    function tick() {
      const now = new Date();

      // Sidebar clock
      const timeStr = now.toLocaleTimeString('en-US', {
        timeZone: 'Asia/Kolkata',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true
      });

      const parts = timeStr.split(' ');
      if (parts.length === 2) {
        const timeNowEl = document.getElementById('timeNow');
        const timeAmpmEl = document.getElementById('timeAmpm');
        if (timeNowEl) timeNowEl.textContent = parts[0];
        if (timeAmpmEl) timeAmpmEl.textContent = parts[1].replace('AM', 'A.M.').replace('PM', 'P.M.');
      } else {
        const timeNowEl = document.getElementById('timeNow');
        if (timeNowEl) timeNowEl.textContent = timeStr;
      }

      // Ajanta LED Wall Watch Controller (IST Accurate)
      const istDate = new Date(now.toLocaleString('en-US', {
        timeZone: 'Asia/Kolkata'
      }));
      let hours = istDate.getHours();
      const minutes = istDate.getMinutes();
      const seconds = istDate.getSeconds();
      const dayOfWeek = istDate.getDay(); // 0 = Sun, 1 = Mon ...
      const dateNum = istDate.getDate();
      const monthNum = istDate.getMonth() + 1;
      const yearNum = istDate.getFullYear() % 100;

      const ampm = hours >= 12 ? 'PM' : 'AM';
      hours = hours % 12;
      hours = hours ? hours : 12;

      const pad = (n) => String(n).padStart(2, '0');

      const ledHoursEl = document.getElementById('ledHours');
      const ledMinutesEl = document.getElementById('ledMinutes');
      const ledSecEl = document.getElementById('ledSec');
      const ledAmpmEl = document.getElementById('ledClockAmpm');
      const ledDayEl = document.getElementById('ledDay');
      const ledMonthEl = document.getElementById('ledMonth');
      const ledYearEl = document.getElementById('ledYear');

      if (ledHoursEl) ledHoursEl.textContent = pad(hours);
      if (ledMinutesEl) ledMinutesEl.textContent = pad(minutes);
      if (ledSecEl) ledSecEl.textContent = pad(seconds);
      if (ledAmpmEl) ledAmpmEl.textContent = ampm;
      if (ledDayEl) ledDayEl.textContent = pad(dateNum);
      if (ledMonthEl) ledMonthEl.textContent = pad(monthNum);
      if (ledYearEl) ledYearEl.textContent = pad(yearNum);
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
              alignPredictionHand();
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

      // At 45 seconds mark, refresh results so draw result shows automatically whether video played or not
      if (now.getSeconds() === 45) {
        refreshResults(false);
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

        // Capture source IDs before state reset
        const finishedSourceId = parseInt($('#video_duration').data('id'), 10);
        const finishedSourceType = parseInt($('#video_duration').data('source'), 10);

        // 1. Immediately update status (live = 1) and refresh results so winners display instantly
        updateVideoStatus(finishedSourceId, finishedSourceType);

        // 2. Schedule video deletion 2 minutes (120,000 ms) after full playback
        if (!isNaN(finishedSourceId) && finishedSourceId > 0) {
          scheduleVideoDeletion(finishedSourceId, finishedSourceType, 120000);
        }
      });
    }

    function scheduleVideoDeletion(sourceId, sourceType, delayMs) {
      const waitTime = (typeof delayMs === 'number' && delayMs > 0) ? delayMs : 120000;
      setTimeout(function() {
        $.ajax({
          url: 'update_video_live_status.php',
          type: 'post',
          data: {
            action: 'delete_video',
            source_id: sourceId,
            source_type: sourceType
          },
          dataType: 'json',
          success: function(res) {
            console.log('Video deletion 2 min post-play response:', res);
          },
          error: function(err) {
            console.warn('Failed to delete video after 2 minutes:', err);
          }
        });
      }, waitTime);
    }

    function updateVideoStatus(srcId, srcType) {
      let source_id = (srcId !== undefined && !isNaN(srcId) && srcId > 0) ?
        srcId :
        parseInt($('#video_duration').data('id'), 10);
      let source_type = (srcType !== undefined && !isNaN(srcType) && srcType > 0) ?
        srcType :
        parseInt($('#video_duration').data('source'), 10);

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

    // Auto-align pointing hand with latest live result column
    function alignPredictionHand() {
      const firstCol = document.querySelector('.royal-results-table th.th-col-head');
      const handIcon = document.getElementById('bannerHandIcon');
      const subtitle = document.getElementById('bannerSubtitle');
      if (firstCol && handIcon && subtitle) {
        const colRect = firstCol.getBoundingClientRect();
        const subRect = subtitle.getBoundingClientRect();
        if (colRect.width > 0 && subRect.width > 0) {
          const colCenter = (colRect.left + (colRect.width / 2)) - subRect.left;
          const handWidth = handIcon.offsetWidth || 18;
          const targetMargin = Math.max(0, Math.round(colCenter - (handWidth / 2)) - 60);
          handIcon.style.marginLeft = targetMargin + 'px';
          subtitle.style.justifyContent = 'flex-start';
          return;
        }
      }
      if (subtitle && handIcon) {
        subtitle.style.justifyContent = 'center';
        handIcon.style.marginLeft = '0px';
      }
    }

    $(document).ready(function() {
      alignPredictionHand();
      $(window).on('resize', alignPredictionHand);

      // Standby Golden Play Button click to check live video immediately
      $('#standbyPlayBtn').on('click', function() {
        fetchVideo();
        refreshResults(true);
      });

      // Click on results table frame to trigger the left-to-right scroll demo immediately
      $(document).on('click', '.results-table-frame', function(e) {
        if ($(e.target).closest('a, button, input, select').length) return;

      });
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
      checkSchedule();

      // Poll for new live video every 12 seconds
      setInterval(fetchVideo, 12000);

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

      // Auto-play promo video panel in full width with sound
      const promoVideo = document.getElementById('promoVideo');
      if (promoVideo) {
        let fallbackAttached = false;

        const attachAudioUnlock = function() {
          if (fallbackAttached) return;
          fallbackAttached = true;

          const unlockAudio = function(ev) {
            // Avoid double-toggling if the user clicked directly on the video's native controls
            if (ev && ev.target === promoVideo && ev.type !== 'keydown') {
              return;
            }
            promoVideo.muted = false;
            promoVideo.defaultMuted = false;
            promoVideo.volume = 1.0;
            if (promoVideo.paused) {
              promoVideo.play().catch(function() {});
            }
            document.removeEventListener('pointerdown', unlockAudio, true);
            document.removeEventListener('click', unlockAudio, true);
            document.removeEventListener('touchstart', unlockAudio, true);
            document.removeEventListener('keydown', unlockAudio, true);
          };
          document.addEventListener('pointerdown', unlockAudio, true);
          document.addEventListener('click', unlockAudio, true);
          document.addEventListener('touchstart', unlockAudio, true);
          document.addEventListener('keydown', unlockAudio, true);
        };

        const tryPlayWithSound = async function() {
          try {
            promoVideo.muted = false;
            promoVideo.defaultMuted = false;
            promoVideo.volume = 1.0;
            await promoVideo.play();
          } catch (e) {
            if (e && e.name === 'NotAllowedError') {
              // Browser autoplay policy blocked unmuted audio on refresh until gesture or Site Settings > Sound: Allow
              promoVideo.muted = true;
              promoVideo.play().catch(function() {});
              attachAudioUnlock();
            } else {
              // Transient load interruption: retry unmuted once media is ready
              promoVideo.addEventListener('canplay', function onCanPlayRetry() {
                promoVideo.muted = false;
                promoVideo.volume = 1.0;
                promoVideo.play().catch(function() {
                  promoVideo.muted = true;
                  promoVideo.play().catch(function() {});
                  attachAudioUnlock();
                });
              }, {
                once: true
              });
            }
          }
        };

        tryPlayWithSound();
      }
    });
  </script>
</body>

</html>