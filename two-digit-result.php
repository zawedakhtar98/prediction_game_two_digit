<?php
require_once('connection.php');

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

$games = [];
$monthly_matrix = [];
$days_in_month = (int)date('t', strtotime("$selected_year-" . str_pad((string)$selected_month, 2, '0', STR_PAD_LEFT) . "-01"));

if ($conn) {
  $games_res = $conn->query("SELECT * FROM `time_master` ORDER BY time_slot ASC");
  if ($games_res) {
    $games = $games_res->fetch_all(MYSQLI_ASSOC);
  }

  $monthly_query = "
      SELECT 
          m.id as game_id,
          DAY(d.slot_date) AS day,
          d.result_no as 2_digit,
          d.slot_date as draw_date,
          m.time_slot,
          m.label as game_time
      FROM `time_master` m
      INNER JOIN `two_digit_result` d ON d.time_id = m.id
      WHERE YEAR(d.slot_date) = ?
        AND MONTH(d.slot_date) = ?
        AND d.result_no IS NOT NULL AND d.result_no != ''
        AND TIMESTAMP(d.slot_date, m.time_slot) <= ?
      ORDER BY m.time_slot ASC
  ";

  if ($mstmt = $conn->prepare($monthly_query)) {
    $mstmt->bind_param("iis", $selected_year, $selected_month, $result_cutoff);
    $mstmt->execute();
    $mres = $mstmt->get_result();
    if ($mres) {
      while ($row = $mres->fetch_assoc()) {
        $gid = (int)$row['game_id'];
        $d = (int)$row['day'];
        $monthly_matrix[$gid][$d] = $row['2_digit'];
      }
    }
    $mstmt->close();
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>AB Monthly Result - PlayShree RashiBhavishya</title>
  <meta name="description" content="View AB Monthly Result matrix chart for PlayShree RashiBhavishya Official Lottery.">
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@700&family=Great+Vibes&family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  
  <link href="style.css" rel="stylesheet">
  <link href="royal-theme.css" rel="stylesheet">
</head>

<body class="royal-body">
  <div class="royal-app-container">

    <!-- Unified Royal Header & Navigation -->
    <?php require_once('header.php'); ?>

    <!-- Main Royal Frame -->
    <main class="royal-main-frame">

      <!-- Month & Year Filter Card -->
      <div class="royal-filter-card">
        <div class="text-center mb-3">
          <h1 class="royal-section-title">AB Monthly Result</h1>
          <div class="royal-section-sub">Two-Digit Matrix Chart &bull; <?= $month_names[$selected_month] ?> <?= $selected_year ?></div>
        </div>

        <form method="GET" action="two-digit-result.php" class="row g-3 align-items-end justify-content-center">
          <div class="col-md-4 col-sm-6">
            <label class="royal-form-label mb-1">
              <span>📅</span> Select Year
            </label>
            <select name="year" class="form-select royal-form-select" onchange="this.form.submit()">
              <?php for ($y = $current_year; $y >= 2023; $y--): ?>
                <option value="<?= $y ?>" <?= ($selected_year == $y) ? 'selected' : '' ?>>
                  Year <?= $y ?>
                </option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="col-md-4 col-sm-6">
            <label class="royal-form-label mb-1">
              <span>📅</span> Select Month
            </label>
            <select name="month" class="form-select royal-form-select" onchange="this.form.submit()">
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
      <div class="results-table-frame">
        <div class="table-responsive">
          <table class="royal-matrix-table">
            <thead>
              <tr>
                <th class="th-time-fixed">Result Time</th>
                <?php for ($day = 1; $day <= 31; $day++): ?>
                  <th><?= $day ?></th>
                <?php endfor; ?>
              </tr>
            </thead>
            <tbody>
              <?php if (count($games) > 0): ?>
                <?php foreach ($games as $g):
                  $gid = (int)$g['id'];
                  $gname = $g['label'];
                ?>
                  <tr>
                    <td class="td-time-fixed"><?= htmlspecialchars($gname) ?></td>
                    <?php for ($d = 1; $d <= 31; $d++):
                      if ($d <= $days_in_month):
                        $val = $monthly_matrix[$gid][$d] ?? '';
                    ?>
                        <td class="<?= !empty($val) ? 'td-matrix-num' : 'td-matrix-empty' ?>">
                          <?= !empty($val) ? htmlspecialchars($val) : '-' ?>
                        </td>
                      <?php else: ?>
                        <td class="td-matrix-empty">&nbsp;</td>
                      <?php endif; ?>
                    <?php endfor; ?>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="32" class="text-center py-5 text-warning fw-bold fs-5">
                    No draw schedules found for the selected period.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </main>

    <!-- Unified Royal Footer & Modals -->
    <?php require_once('footer.php'); ?>

  </div>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
