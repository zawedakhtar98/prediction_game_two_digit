<?php
ob_start();
session_start();
// error_reporting(1);
require_once('../connection.php');
error_reporting(1);
if (isset($_SESSION['username'])) {
?>
  <!DOCTYPE html>
  <html lang="en">

  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
  </head>

  <body>

    <?php


    function normalizeDate(string $raw): string
    {
      $raw = trim($raw);
      if (preg_match('~^(\d{2})-(\d{2})-(\d{4})$~', $raw, $m)) return "{$m[3]}-{$m[2]}-{$m[1]}";
      if (preg_match('~^\d{4}-\d{2}-\d{2}$~', $raw)) return $raw;
      return date('Y-m-d');
    }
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
            INSERT INTO two_digit_result (slot_date, time_id, input_no,result_no)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE input_no = VALUES(input_no), result_no = VALUES(result_no)
        ");
      foreach ($_POST['input_no'] as $timeId => $val) {
        $val = sanitize2($val);
        // if ($val !== null) {
        $ins->bind_param('siss', $date, $timeId, $val, $val);
        $ins->execute();
        // }
      }
      $ins->close();
      header("Location: {$base_url}/game.php?date=" . $date);
      exit;
    }
    //old logic
    //   elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lucky_draw'], $_POST['lucky_no']) && is_array($_POST['lucky_no'])) {
    elseif ($_SERVER['REQUEST_METHOD'] === 'POST' &&  isset($_POST['lucky_draw'])) {

      // error_reporting(1);
      $ins = $conn->prepare("
        INSERT INTO bhutan_3d_result (result_date, master_id, result_no, video, video_duration)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            result_no = VALUES(result_no),
            video = IF(VALUES(video) != '', VALUES(video), video),
            video_duration = IF(VALUES(video) != '', VALUES(video_duration), video_duration)
    ");

      foreach ($_POST['lucky_no'] as $timeId => $val) {
        // Skip if input is empty
        if ($val === '' || $val === null) {
          $val = null;
        }

        $videoFileName = ""; // Default empty
        $duration = 0;

        // 2. Handle File Upload
        if (isset($_FILES['video']['name'][$timeId]) && $_FILES['video']['error'][$timeId] == 0) {
          $targetDir = __DIR__ . '/uploads/videos/';

          // Generate a unique name to prevent overwriting files
          $fileName = time() . '_' . basename($_FILES['video']['name'][$timeId]);
          $targetFile = $targetDir . $fileName;

          if (move_uploaded_file($_FILES['video']['tmp_name'][$timeId], $targetFile)) {
            $videoFileName = $fileName;
            $duration = isset($_POST['video_duration'][$timeId]) ? (int)$_POST['video_duration'][$timeId] : 0;
          }
        }

        // 3. Bind and Execute
        // 'sissi' -> string, int, string, string, int
        $ins->bind_param('sissi', $date, $timeId, $val, $videoFileName, $duration);
        $ins->execute();
      }

      $ins->close();
      header("Location: {$base_url}/game.php?date=" . $date);
      exit;
    }
    ?>
    <?php require('nav.php') ?>

    <div class="container text-center mt-3">
      <form method="get" class="justify-content-center align-items-center">
        <div class="row justify-content-center align-items-center">
          <div class="col-md-3">
            <input type="date" name="date" value="<?php echo date('Y-m-d', strtotime($date)); ?>" class="form-control text-center fw-bold">
          </div>
          <div class="col-md-3">
            <button class="btn btn-primary">Display Result</button>
          </div>
        </div>
      </form>

      <div class="row g-4 mt-4">
        <!-- Inputs -->
        <div class="col-md-6">
          <div class="box rounded-3">
            <div class="heading pad d-flex fw-bold">
              <div class="col-12 text-center">JODI Panel</div>
            </div>
            <form method="post" class="pad">
              <input type="hidden" name="date" value="<?= h($date) ?>">
              <?php foreach ($slots as $r): ?>
                <div class="row align-items-center mb-2">
                  <div class="col-6">
                    <div class="slot-label rounded-2 text-center py-2"><?= h($r['label']) ?></div>
                  </div>
                  <div class="col-6">
                    <input class="form-control text-center" maxlength="2"
                      name="input_no[<?= (int)$r['time_id'] ?>]"
                      value="<?= h($r['input_no']) ?? '' ?>">
                  </div>
                </div>
              <?php endforeach; ?>
              <button class="btn btn-success mt-2 text-center w-100" name="save_inputs">Save Inputs</button>
            </form>
          </div>
        </div>

        <!-- lucky draw -->
        <div class="col-md-6">
          <div class="container box py-3" style="max-width: 700px;">
            <?php
            $sql = 'SELECT m.id as master_id,m.time_lable,m.time_lable_name,r.result_no,r.result_date,r.video FROM `bhutan_3d_time_master` m left JOIN bhutan_3d_result r on r.master_id = m.id and r.result_date = ? where m.status=1';
            $lucky_dsmt = $conn->prepare($sql);
            $lucky_dsmt->bind_param('s', $date);
            $lucky_dsmt->execute();
            $lucky_dresult = $lucky_dsmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $lucky_dsmt->close();
            ?>
            <h5 class="text-center mb-2 fw-bold">Three Digit Panel</h5>
            <form method="post" enctype="multipart/form-data">
              <input type="hidden" name="date" value="<?= h($date) ?>">
              <?php
              foreach ($lucky_dresult as $result) {
              ?>
                <div class="result-card p-3 d-flex align-items-center justify-content-between">
                  <div class="w-50">
                    <span class="time-badge"><?= $result['time_lable'] ?></span>
                    <!-- <span class="mx-2 text-muted">•</span> -->
                    <br>
                    <span class="location-text"><?= $result['time_lable_name'] ?></span>
                  </div>
                  <input type="text" maxlength="3" class="form-control form-control-sm w-25" name="lucky_no[<?= (int)$result['master_id'] ?>]" value="<?= $result['result_no'] ?>">
                  <div>
                    <input type="hidden" id="video_duration_id_<?= (int)$result['master_id'] ?>" name="video_duration[<?= (int)$result['master_id'] ?>]" value="<?= ($result['video_duration'] && $result['video_duration'] > 0) ? $result['video_duration'] : 0  ?>">

                    <input type="file" name="video[<?= (int)$result['master_id'] ?>]" accept=".mp4,.webm,.mov,.m4v,video/*" data-id="<?= (int)$result['master_id'] ?>" class="btn video btn-outline-secondary mt-2 ms-3 form-control-sm w-75 btn-sm rounded-pill">

                    <?php if ($result['video']) { ?>
                      <span class="upload-video-pre"><br><a href="list.php#lucky-draw-video">Preview uploaded video</a></span>
                    <?php } else {
                    } ?>
                  </div>

                </div>
              <?php } ?>

              <div class="text-center mt-3">
                <button type="submit" name="lucky_draw" class="btn w-100 btn-primary btn-save shadow-sm">SAVE RESULT</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

  </body>
  <script>
    // Use querySelectorAll to get every element with the class "video"
    document.querySelectorAll('.video').forEach(input => {
      input.addEventListener('change', e => {
        const f = e.target.files[0];
        let id = e.target.dataset.id;
        if (!f) return;
        // Create the virtual video element to read metadata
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

  </html>
<?php
} else {
  header("Location: {$base_url}/index.php");
  exit;
}
?>