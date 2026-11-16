<?php
require_once('connection.php');

$today = date('Y-m-d');
$now = new DateTimeImmutable('now');
$selected_date = $today;

if (isset($_GET['date']) && is_string($_GET['date']) && !empty($_GET['date'])) {
  $date_parts = explode('-', $_GET['date']);
  if (count($date_parts) === 3 && checkdate((int)$date_parts[1], (int)$date_parts[2], (int)$date_parts[0])) {
    $requested_date = sprintf('%04d-%02d-%02d', (int)$date_parts[0], (int)$date_parts[1], (int)$date_parts[2]);
    if ($requested_date <= $today) {
      $selected_date = $requested_date;
    }
  }
}

$two_digit_results = [];

if ($conn) {
  $two_digit_sql = "SELECT tm.time_slot, tm.label AS draw_name, d.result_no
                    FROM time_master tm
                    INNER JOIN two_digit_result d ON d.time_id = tm.id
                    WHERE d.slot_date = ?
                      AND d.result_no IS NOT NULL AND d.result_no != ''
                    ORDER BY tm.time_slot DESC";
  if ($stmt = $conn->prepare($two_digit_sql)) {
    $stmt->bind_param('s', $selected_date);
    if ($stmt->execute() && ($result = $stmt->get_result())) {
      $two_digit_results = $result->fetch_all(MYSQLI_ASSOC);
    }
    $stmt->close();
  }
}

// Filter visible rows (cutoff 45 seconds for current time on today)
$visible_rows = array_values(array_filter($two_digit_results, static function ($row) use ($selected_date, $today, $now) {
  $time_value = $row['time_slot'] ?? '';
  if ($selected_date !== $today || $time_value === '') {
    return true;
  }
  $visible_at = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $selected_date . ' ' . $time_value);
  return !$visible_at || $now >= $visible_at->modify('+45 seconds');
}));
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daily Result - PlayShree RashiBhavishya</title>
  <meta name="description" content="View daily lottery draw results for PlayShree RashiBhavishya Official Lottery.">
  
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
      
      <!-- Date Filter Card -->
      <div class="royal-filter-card">
        <div class="text-center mb-3">
          <h1 class="royal-section-title">Daily Result</h1>
          <div class="royal-section-sub">Official Two-Digit (A, B &amp; Jodi) Draw Results</div>
        </div>

        <form method="GET" action="daily-result.php" class="row g-3 align-items-end justify-content-center">
          <div class="col-md-5 col-sm-8">
            <label for="result-date" class="royal-form-label mb-1">
              <span>📅</span> Select Draw Date
            </label>
            <input id="result-date" type="date" name="date" class="form-control royal-form-date w-100"
              value="<?= htmlspecialchars($selected_date, ENT_QUOTES, 'UTF-8') ?>"
              max="<?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div class="col-md-3 col-sm-4">
            <button type="submit" class="btn-royal-submit w-100">Show Results</button>
          </div>
        </form>
      </div>

      <!-- Results Table Section -->
      <div class="results-table-frame">
        <div class="table-responsive">
          <table class="royal-daily-table">
            <thead>
              <tr>
                <th class="th-daily-time" style="width: 25%;">DRAW TIME</th>
                <th class="th-daily-a" style="width: 25%;">A</th>
                <th class="th-daily-b" style="width: 25%;">B</th>
                <th class="th-daily-jodi" style="width: 25%;">JODI</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($visible_rows) > 0): ?>
                <?php foreach ($visible_rows as $row):
                  $result_no = str_pad((string)$row['result_no'], 2, '0', STR_PAD_LEFT);
                  $time_value = $row['time_slot'] ?? '';
                  $formatted_time = $time_value !== '' ? date('h:i A', strtotime($time_value)) : '';
                ?>
                  <tr>
                    <td class="td-daily-time">
                      <span class="daily-time-pill">🕒 <?= htmlspecialchars($formatted_time, ENT_QUOTES, 'UTF-8') ?></span>
                    </td>
                    <td class="td-daily-digit td-digit-a">
                      <span class="daily-badge-a"><?= htmlspecialchars($result_no[0], ENT_QUOTES, 'UTF-8') ?></span>
                    </td>
                    <td class="td-daily-digit td-digit-b">
                      <span class="daily-badge-b"><?= htmlspecialchars($result_no[1], ENT_QUOTES, 'UTF-8') ?></span>
                    </td>
                    <td class="td-daily-jodi">
                      <span class="daily-badge-jodi"><?= htmlspecialchars($result_no, ENT_QUOTES, 'UTF-8') ?></span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="4" class="text-center py-5 text-warning fw-bold fs-5">
                    No results available for <?= date('d M Y', strtotime($selected_date)) ?>.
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
