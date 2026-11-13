<?php
require_once('connection.php');

$today = date('Y-m-d');
$now = new DateTimeImmutable('now');
$selected_date = $today;
if (isset($_GET['date']) && is_string($_GET['date'])) {
  $date_parts = explode('-', $_GET['date']);
  if (count($date_parts) === 3 && checkdate((int)$date_parts[1], (int)$date_parts[2], (int)$date_parts[0])) {
    $requested_date = sprintf('%04d-%02d-%02d', (int)$date_parts[0], (int)$date_parts[1], (int)$date_parts[2]);
    if ($requested_date <= $today) {
      $selected_date = $requested_date;
    }
  }
}

$two_digit_results = [];
$three_digit_results = [];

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

  $three_digit_sql = "SELECT tm.time_slot, tm.time_lable_name AS draw_name, r.result_no
                        FROM bhutan_3d_time_master tm
                        INNER JOIN bhutan_3d_result r ON r.master_id = tm.id
                        WHERE r.result_date = ?
                          AND r.result_no IS NOT NULL AND r.result_no != ''
                        ORDER BY tm.time_slot DESC";
  if ($stmt = $conn->prepare($three_digit_sql)) {
    $stmt->bind_param('s', $selected_date);
    if ($stmt->execute() && ($result = $stmt->get_result())) {
      $three_digit_results = $result->fetch_all(MYSQLI_ASSOC);
    }
    $stmt->close();
  }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daily Result</title>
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

    .daily-filter,
    .daily-result-card {
      background: linear-gradient(145deg, #06281b 0%, #0b3d2b 100%);
      border: 2px solid var(--gold-primary);
      border-radius: 14px;
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.35);
    }

    .daily-filter {
      padding: 22px 24px;
    }

    .daily-result-card {
      padding: 18px;
    }

    .daily-title {
      color: #facc15;
      font-weight: 900;
      letter-spacing: 2px;
      text-transform: uppercase;
      text-shadow: 0 2px 6px rgba(0, 0, 0, 0.6);
    }

    .filter-gold-label {
      color: var(--gold-light);
      font-weight: 700;
    }

    .monthly-select {
      background-color: #083324;
      color: var(--gold-light);
      border: 2px solid var(--gold-primary);
      font-weight: 600;
    }

    .monthly-select:focus {
      background-color: #0c422f;
      color: #fff;
      border-color: var(--gold-light);
      box-shadow: 0 0 12px rgba(212, 175, 55, 0.5);
    }

    .daily-table {
      border: 2px solid var(--gold-primary) !important;
      color: #fff;
      margin: 0;
    }

    .daily-table thead th {
      background: linear-gradient(180deg, #0d4632 0%, #072a1d 100%);
      color: var(--gold-light);
      border-color: var(--gold-primary);
      text-align: center;
    }

    .daily-table tbody td {
      background: rgba(6, 36, 25, 0.85);
      color: #fff;
      border-color: rgba(212, 175, 55, 0.35);
      text-align: center;
    }

    .daily-table .result-number {
      color: var(--gold-light);
      font-size: 1.15rem;
      font-weight: 800;
    }

    .daily-table .draw-time {
      background: linear-gradient(180deg, #0d4632 0%, #072a1d 100%);
      color: var(--gold-light);
      font-weight: 800;
      white-space: nowrap;
    }

    .daily-table .digit-number {
      font-size: 1.15rem;
      font-weight: 800;
    }
  </style>
</head>

<body>
  <?php require_once('header.php'); ?>
  <div class="container-xxl py-4">
    <div class="daily-filter mb-4">
      <h1 class="daily-title text-center mb-3">Daily Result</h1>
      <form method="GET" action="daily-result.php" class="row g-3 align-items-end justify-content-center mb-3">
        <div class="col-md-4 col-sm-8">
          <label for="result-date" class="filter-gold-label mb-1">📅 Select Date</label>
          <input id="result-date" type="date" name="date" class="form-control monthly-select"
            value="<?= htmlspecialchars($selected_date, ENT_QUOTES, 'UTF-8') ?>"
            max="<?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-md-2 col-sm-4">
          <button type="submit" class="btn btn-primary w-100">Show Results</button>
        </div>
      </form>
    </div>

    <div class="row g-4">
      <?php
      $result_sections = [
        ['title' => 'Two Digit Result', 'rows' => $two_digit_results, 'time_key' => 'time_slot', 'pad' => 2, 'kind' => 'two'],
        ['title' => 'Three Digit Result', 'rows' => $three_digit_results, 'time_key' => 'time_slot', 'pad' => 3, 'kind' => 'three'],
      ];
      foreach ($result_sections as $section):
        $visible_rows = array_values(array_filter($section['rows'], static function ($row) use ($selected_date, $today, $now) {
          $time_value = $row['time_slot'] ?? '';
          if ($selected_date !== $today || $time_value === '') {
            return true;
          }

          $visible_at = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $selected_date . ' ' . $time_value);
          return !$visible_at || $now >= $visible_at->modify('+45 seconds');
        }));
      ?>
        <section class="col-12" aria-label="<?= htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8') ?>">
          <div class="daily-result-card">
            <h2 class="daily-title h4 mb-3"><?= htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8') ?></h2>
            <div class="table-responsive">
              <table class="table table-bordered align-middle daily-table">
                <thead>
                  <tr>
                    <?php if ($section['kind'] === 'two'): ?>
                      <th>TIME</th>
                      <th>A</th>
                      <th>B</th>
                      <th>JODI</th>
                    <?php else: ?>
                      <th>Draw</th>
                      <th>Time</th>
                      <th>Result</th>
                    <?php endif; ?>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($visible_rows) > 0): ?>
                    <?php foreach ($visible_rows as $row):
                      $result_no = str_pad((string)$row['result_no'], $section['pad'], '0', STR_PAD_LEFT);
                      $time_value = $row[$section['time_key']] ?? '';
                      $formatted_time = $time_value !== '' ? date('g:i A', strtotime($time_value)) : '';
                    ?>
                      <?php if ($section['kind'] === 'two'): ?>
                        <tr>
                          <td class="draw-time"><?= htmlspecialchars($formatted_time, ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="digit-number"><?= htmlspecialchars($result_no[0], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="digit-number"><?= htmlspecialchars($result_no[1], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="result-number"><?= htmlspecialchars($result_no, ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                      <?php else: ?>
                        <tr>
                          <td><?= htmlspecialchars((string)($row['draw_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($formatted_time, ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="result-number"><?= htmlspecialchars($result_no, ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <tr>
                      <td colspan="<?= $section['kind'] === 'two' ? '4' : '3' ?>" class="text-center">No result available for this date.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </section>
      <?php endforeach; ?>
    </div>
  </div>
</body>

</html>
