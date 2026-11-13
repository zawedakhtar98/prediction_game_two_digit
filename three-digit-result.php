<?php
require_once('connection.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <style>
    body {
      background: var(--bg-gradient) fixed;
      color: #f5fbf7;
      font-weight: 600;
      min-height: 100vh;
      font-family: 'Poppins', sans-serif;
    }

    .admin-title {
      color: var(--gold-light);
      font-weight: 900;
      text-align: center;
      margin-top: 10px;
      font-size: 2rem;
      text-shadow: 0 2px 6px rgba(0, 0, 0, 0.6);
    }

    .card {
      border: 1px solid rgba(212, 175, 55, 0.4);
      background: linear-gradient(145deg, #2b040e 0%, #160207 100%);
      margin-top: 10px;
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4);
    }

    .slot-label {
      background: linear-gradient(135deg, #420614 0%, #20030a 100%);
      color: var(--gold-light);
      font-weight: 700;
      border: 1px solid var(--gold-primary);
    }

    .box {
      background: #20030a;
      border: 2px solid var(--gold-primary);
      color: #ffffff;
    }

    .heading {
      background: #380512;
      border-bottom: 2px solid var(--gold-primary);
      color: var(--gold-light);
    }

    .pad {
      padding: 10px 12px;
    }

    .result-card {
      background: linear-gradient(145deg, #2b040e 0%, #160207 100%);
      border: 1px solid rgba(212, 175, 55, 0.35);
      border-radius: 12px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
      transition: transform 0.2s;
      margin-bottom: 1rem;
    }

    .result-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.45);
    }

    .lottery-matrix-table {
      border: 3px solid var(--gold-primary) !important;
      background: #03170e;
    }

    .lottery-matrix-table thead th {
      border: 2px solid var(--gold-primary) !important;
      background: linear-gradient(180deg, #0d4632 0%, #072a1d 100%) !important;
      color: var(--gold-light);
    }

    .lottery-matrix-table tbody td {
      border: 1px solid rgba(212, 175, 55, 0.35) !important;
      background: rgba(6, 36, 25, 0.85);
      color: #ffffff;
    }

    .lottery-matrix-table .number-cell:hover {
      background: var(--gold-metallic);
      color: #041c13;
      font-weight: 800;
    }

    .lottery-matrix-table th,
    .lottery-matrix-table td {
      padding: 8px 4px;
      min-width: 32px;
      height: 38px;
      vertical-align: middle;
      text-align: center;
    }

    .matrix-game-cell {
      background: linear-gradient(135deg, #0f4d38 0%, #072c1e 100%) !important;
      color: var(--gold-light) !important;
      font-weight: 700;
    }

    .monthly-filter-container {
      background: linear-gradient(145deg, #06281b 0%, #0b3d2b 100%);
      border: 2px solid var(--gold-primary);
      border-radius: 14px;
      padding: 22px 24px 14px 24px;
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.5), 0 0 15px rgba(212, 175, 55, 0.2);
    }

    .monthly-result-title {
      color: var(--gold-light);
      font-weight: 900;
      font-size: 2.3rem;
      letter-spacing: 2.5px;
      margin: 0;
      text-transform: uppercase;
      text-shadow: 0 2px 6px rgba(0, 0, 0, 0.6);
    }

    .filter-gold-label {
      color: var(--gold-light);
      font-weight: 700;
      font-size: 0.95rem;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .monthly-select {
      background-color: #083324;
      color: var(--gold-light);
      border: 2px solid var(--gold-primary);
      font-weight: 600;
    }

    .monthly-select:focus {
      background-color: #0c422f;
      color: #ffffff;
      border-color: var(--gold-light);
      box-shadow: 0 0 12px rgba(212, 175, 55, 0.5);
    }
  </style>
  <?php
  $today = date('Y-m-d');
  $now_time = date('H:i:s');
  $result_cutoff = date('Y-m-d H:i:s', time() - 45);
  $current_year = (int)date('Y');
  $current_month = (int)date('n');

  $selected_year = isset($_GET['year']) ? (int)$_GET['year'] : $current_year;
  $selected_month = isset($_GET['month']) ? (int)$_GET['month'] : $current_month;
  if ($selected_month < 1 || $selected_month > 12) {
    $selected_month = $current_month;
  }

  $selected_game_id = isset($_GET['game_id']) ? (int)$_GET['game_id'] : 0;
  $view_all = (isset($_GET['view']) && $_GET['view'] === 'all');

  // Fetch all active games ordered by draw time
  $games = $conn->query("SELECT * FROM `bhutan_3d_time_master` WHERE status = 1 ORDER BY time_slot ASC")->fetch_all(MYSQLI_ASSOC);

  if ($selected_game_id === 0 && count($games) > 0 && !$view_all) {
    $selected_game_id = (int)$games[0]['id'];
  }

  $month_names = [
    1 => 'JANUARY',
    2 => 'FEBRUARY',
    3 => 'MARCH',
    4 => 'APRIL',
    5 => 'MAY',
    6 => 'JUNE',
    7 => 'JULY',
    8 => 'AUGUST',
    9 => 'SEPTEMBER',
    10 => 'OCTOBER',
    11 => 'NOVEMBER',
    12 => 'DECEMBER'
  ];

  // -------------------------------------------------------------
  // MONTHLY CHART QUERY (Draws across all games for the month)
  // -------------------------------------------------------------
  $days_in_month = (int)date('t', strtotime("$selected_year-" . str_pad((string)$selected_month, 2, '0', STR_PAD_LEFT) . "-01"));

  $monthly_query = "
        SELECT 
           m.id as game_id,
            DAY(ldr.result_date) AS day,
            ldr.result_no as 3_digit,
           ldr.result_date as draw_date,
           m.time_slot,
           m.time_lable 
        FROM `bhutan_3d_time_master` m
        INNER JOIN `bhutan_3d_result` ldr ON ldr.master_id =m.id
        WHERE YEAR(ldr.result_date) = ?
          AND MONTH(ldr.result_date) = ?
          AND ldr.result_no IS NOT NULL AND ldr.result_no != ''
          AND TIMESTAMP(ldr.result_date, m.time_slot) <= ?
        ORDER BY m.id ASC
    ";

  $mstmt = $conn->prepare($monthly_query);
  $mstmt->bind_param("iis", $selected_year, $selected_month, $result_cutoff);
  $mstmt->execute();
  $mres = $mstmt->get_result();

  $monthly_matrix = [];
  while ($row = $mres->fetch_assoc()) {
    $gid = (int)$row['game_id'];
    $d = (int)$row['day'];
    $monthly_matrix[$gid][$d] = str_pad((string)$row['3_digit'], 3, '0', STR_PAD_LEFT);
  }
  $mstmt->close();

  require_once('header.php');
  ?>

  <!-- Main Content Container -->
  <div class="container-xxl py-4">

    <!-- =========================================================
           MONTHLY CHART VIEW (AS PER SCREENSHOT)
           ========================================================= -->

    <!-- Top Dark Blue Filter Card -->
    <div class="monthly-filter-container mb-4">
      <!-- Centered RESULT Heading -->
      <div class="text-center">
        <h1 class="monthly-result-title">Three Digit Result</h1>
      </div>
      <form method="GET" action="three-digit-result.php" class="row g-3 align-items-end mt-2 mb-5 justify-content-center">
        <div class="col-md-3 col-sm-6">
          <label class="filter-gold-label mb-1">📅 Select Year</label>
          <select name="year" class="form-select monthly-select" onchange="this.form.submit()">
            <?php for ($y = $current_year; $y >= 2023; $y--): ?>
              <option value="<?= $y ?>" <?= ($selected_year == $y) ? 'selected' : '' ?>>
                Year <?= $y ?>
              </option>
            <?php endfor; ?>
          </select>
        </div>

        <div class="col-md-4 col-sm-6">
          <label class="filter-gold-label mb-1">📅 Select Month</label>
          <select name="month" class="form-select monthly-select" onchange="this.form.submit()">
            <?php foreach ($month_names as $m_num => $m_name): ?>
              <option value="<?= $m_num ?>" <?= ($selected_month == $m_num) ? 'selected' : '' ?>>
                <?= $m_name ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
    </div>

    <!-- Monthly Results Matrix Table -->
    <div class="matrix-chart-wrapper mb-4">
      <div class="table-responsive">
        <table class="lottery-matrix-table align-middle table-bordered bg-primary text-white">
          <thead>
            <tr>
              <!-- Top-Left DRAW LIST / TIME Header Box -->
              <th class="matrix-header-box align-middle text-center" style="min-width: 170px; padding: 10px 8px;">
                <div class="draw-list-title">DRAW LIST</div>
                <div class="draw-list-line"></div>
                <div class="draw-list-time">TIME</div>
              </th>
              <!-- Day Columns 1 to 31 -->
              <?php for ($day = 1; $day <= 31; $day++): ?>
                <th class="day-header-cell text-center" style="color: #fbbf24; min-width: 36px;"><?= $day ?></th>
              <?php endfor; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($games as $g):
              $gid = (int)$g['id'];
              $gname = $g['time_lable_name'];
              $draw_time_str = date('g:i A', strtotime($g['time_slot']));
              $draw_time_formatted = str_replace(['AM', 'PM'], ['A.M.', 'P.M.'], $draw_time_str);
            ?>
              <tr>
                <!-- Game Name & Draw Time Column -->
                <td class="matrix-game-cell text-center align-middle">
                  <div class="game-cell-name"><?= htmlspecialchars($gname) ?></div>
                  <div class="game-cell-time"><?= htmlspecialchars($draw_time_formatted) ?></div>
                </td>

                <!-- Day Cells 1 to 31 -->
                <?php for ($d = 1; $d <= 31; $d++):
                  if ($d <= $days_in_month):
                    $val = $monthly_matrix[$gid][$d] ?? '';
                ?>
                    <td class="number-cell text-center">
                      <?= !empty($val) ? htmlspecialchars($val) : '' ?>
                    </td>
                  <?php else: ?>
                    <!-- Days beyond the month's maximum days (e.g. Feb 30/31) -->
                    <td class="empty-cell"></td>
                  <?php endif; ?>
                <?php endfor; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>



  </div>


  </div>
