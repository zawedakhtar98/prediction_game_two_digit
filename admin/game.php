<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
require_once('../connection.php');
error_reporting(1);

if (isset($_SESSION['username'])) {

  function h($s)
  {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
  }

  $date = isset($_REQUEST['date']) ? normalizeDate($_REQUEST['date']) : date('Y-m-d');
  $currentDt = date('Y-m-d H:i:s', time());

  /* Fetch fixed slots + any values for this date */
  $sql = "SELECT tm.id AS time_id, tm.time_slot, tm.label, dv.input_no, dv.result_no
        FROM time_master tm
        LEFT JOIN two_digit_result dv
          ON dv.time_id = tm.id AND dv.slot_date = ?
        WHERE tm.is_active = 1
        ORDER BY tm.time_slot ASC";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('s', $date);
  $stmt->execute();
  $slots = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  /* Save handlers */
  function sanitize2($v)
  {
    $v = preg_replace('/\D+/', '', (string)$v);
    if ($v === '') return NULL;
    $v = (string)min(99, max(0, (int)$v));
    return str_pad($v, 2, '0', STR_PAD_LEFT);
  }

  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_inputs'], $_POST['input_no']) && is_array($_POST['input_no'])) {
    $ins = $conn->prepare("
            INSERT INTO two_digit_result (slot_date, time_id, input_no, result_no)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE input_no = VALUES(input_no), result_no = VALUES(result_no)
        ");
    foreach ($_POST['input_no'] as $timeId => $val) {
      $val = sanitize2($val);
      $ins->bind_param('siss', $date, $timeId, $val, $val);
      $ins->execute();
    }
    $ins->close();
    header("Location: {$base_url}/game.php?date=" . $date);
    exit;
  } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lucky_draw'])) {
    $ins = $conn->prepare("
        INSERT INTO bhutan_3d_result (result_date, master_id, result_no, video, video_duration)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            result_no = VALUES(result_no),
            video = IF(VALUES(video) != '', VALUES(video), video),
            video_duration = IF(VALUES(video) != '', VALUES(video_duration), video_duration)
      ");

    foreach ($_POST['lucky_no'] as $timeId => $val) {
      if ($val === '' || $val === null) {
        $val = null;
      }

      $videoFileName = "";
      $duration = 0;

      // Handle File Upload
      if (isset($_FILES['video']['name'][$timeId]) && $_FILES['video']['error'][$timeId] == 0) {
        $targetDir = __DIR__ . '/uploads/videos/';
        if (!is_dir($targetDir)) {
          @mkdir($targetDir, 0775, true);
        }

        $fileName = time() . '_' . basename($_FILES['video']['name'][$timeId]);
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($_FILES['video']['tmp_name'][$timeId], $targetFile)) {
          $videoFileName = $fileName;
          $duration = isset($_POST['video_duration'][$timeId]) ? (int)$_POST['video_duration'][$timeId] : 0;
        }
      }

      $ins->bind_param('sissi', $date, $timeId, $val, $videoFileName, $duration);
      $ins->execute();
    }

    $ins->close();
    header("Location: {$base_url}/game.php?date=" . $date);
    exit;
  }
?>
  <!DOCTYPE html>
  <html lang="en">

  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JODI &amp; Results Management | Admin Panel</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Admin Royal Theme CSS -->
    <link rel="stylesheet" href="admin.css">
  </head>

  <body>

    <!-- Left Navigation and Header Container -->
    <?php require('nav.php'); ?>

    <!-- Date Selection Banner -->
    <div class="row g-4 justify-content-center align-content-center">
      <div class="col-md-7">
        <div class="card mb-4 p-3">
          <form method="get" class="row g-3 align-items-center justify-content-center">
            <div class="col-auto">
              <label class="form-label mb-0 fw-semibold">Select Game Date:</label>
            </div>
            <div class="col-sm-5 col-md-3">
              <input type="date" name="date" value="<?php echo date('Y-m-d', strtotime($date)); ?>" class="form-control text-center fw-semibold">
            </div>
            <div class="col-auto">
              <button type="submit" class="btn btn-save px-4">Display Result</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="row g-4 justify-content-center align-content-center">
      <!-- JODI Panel (Left Column) -->
      <div class="col-xl-7 col-lg-7 col-md-7">
        <div class="box">
          <div class="heading d-flex justify-content-between align-items-center">
            <div>JODI Result Management (2-Digit)</div>
            <span class="badge badge-gold">Active Slots</span>
          </div>

          <form method="post" class="pad">
            <input type="hidden" name="date" value="<?= h($date) ?>">
            <div class="row mb-3 pb-2 border-bottom" style="border-color: var(--admin-border) !important;">
              <div class="col-6 text-center fw-semibold text-secondary">Slot Time</div>
              <div class="col-6 text-center fw-semibold text-secondary">JODI Result (2-Digit)</div>
            </div>

            <?php foreach ($slots as $r): ?>
              <div class="row align-items-center mb-2 g-2">
                <div class="col-6">
                  <div class="slot-label text-center"><?= h($r['label']) ?></div>
                </div>
                <div class="col-6">
                  <input class="form-control text-center" maxlength="2"
                    placeholder="--"
                    inputmode="numeric"
                    name="input_no[<?= (int)$r['time_id'] ?>]"
                    value="<?= h($r['input_no']) ?? '' ?>">
                </div>
              </div>
            <?php endforeach; ?>

            <div class="mt-4 pt-2">
              <button class="btn btn-save text-center w-100" name="save_inputs">
                Save JODI Results
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Layout Footer and Scripts -->
    <?php require('footer.php'); ?>

    <script>
      // Video metadata duration reader
      document.querySelectorAll('.video').forEach(input => {
        input.addEventListener('change', e => {
          const f = e.target.files[0];
          let id = e.target.dataset.id;
          if (!f) return;

          const v = document.createElement('video');
          v.preload = 'metadata';

          v.onloadedmetadata = () => {
            URL.revokeObjectURL(v.src);
            const durationField = document.getElementById('video_duration_id_' + id);
            if (durationField) {
              durationField.value = Math.round(v.duration || 0);
            }
          };
          v.src = URL.createObjectURL(f);
        });
      });
    </script>
  </body>

  </html>
<?php
} else {
  header("Location: {$base_url}/index.php");
  exit;
}
?>