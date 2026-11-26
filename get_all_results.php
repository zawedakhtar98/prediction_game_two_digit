<?php
require_once('connection.php');

header('Content-Type: application/json; charset=utf-8');

if (!$conn || mysqli_connect_errno()) {
    echo json_encode([
        'status' => false,
        'message' => 'Database connection unavailable',
        'result_html' => '',
        'lucky_html' => ''
    ]);
    exit;
}

$date = isset($_POST['date']) && !empty($_POST['date']) ? $_POST['date'] : date('Y-m-d');

$result_html = '';
$lucky_html = '';

try {
    // 1. Fetch Jodi / Two-digit results (from result.php logic)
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
                      OR CURTIME() >= ADDTIME(tm.time_slot, "00:00:45")
                  )
                  AND tm.time_slot BETWEEN "09:00:00" AND "21:00:00"
                  AND twr.result_no IS NOT NULL AND twr.result_no != ""
                ORDER BY tm.time_slot DESC';

    $stmt_jodi = $conn->prepare($sql_jodi);
    $cols = [];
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

    ob_start();
    $color_classes = ['theme-col-pink', 'theme-col-green', 'theme-col-blue', 'theme-col-purple'];
    if (count($cols) > 0) {
?>
        <div class="results-table-frame">
            <div class="table-responsive">
                <table class="royal-results-table">
                    <thead>
                        <tr>
                            <th class="cell-head-time">TIME</th>
                            <?php foreach ($cols as $idx => $c):
                                $col_class = $color_classes[$idx % 4];
                                $is_latest = ($idx === 0) ? 'is-latest' : '';
                            ?>
                                <th class="<?= $col_class ?> th-col-head <?= $is_latest ?>">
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
                                $is_latest = ($idx === 0) ? 'is-latest' : '';
                            ?>
                                <td class="<?= $col_class ?> td-col-cell <?= $is_latest ?>"><span class="td-digit-num"><?= $c['A'] ?></span></td>
                            <?php endforeach; ?>
                        </tr>
                        <tr class="row-b">
                            <th class="cell-label-row">B</th>
                            <?php foreach ($cols as $idx => $c):
                                $col_class = $color_classes[$idx % 4];
                                $is_latest = ($idx === 0) ? 'is-latest' : '';
                            ?>
                                <td class="<?= $col_class ?> td-col-cell <?= $is_latest ?>"><span class="td-digit-num"><?= $c['B'] ?></span></td>
                            <?php endforeach; ?>
                        </tr>
                        <tr class="row-jodi">
                            <th class="cell-label-jodi">JODI</th>
                            <?php foreach ($cols as $idx => $c):
                                $col_class = $color_classes[$idx % 4];
                                $is_latest = ($idx === 0) ? 'is-latest' : '';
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
    <?php
    } else {
    ?>
        <div class="results-table-frame">
            <div class="table-responsive">
                <table class="royal-results-table py-5">
                    <thead>
                        <tr>
                            <th class="cell-head-time">TIME</th>
                            <th colspan="7" rowspan="3" class="text-center py-4 text-warning fw-bold fs-5" style="height: 410px;">No result available!</th>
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
    <?php
    }
    $result_html = ob_get_clean();

    // 2. Fetch Lucky Draw results (from lucky-draw.php logic)
    $sql_lucky = "SELECT lr.id, lr.master_id, lr.result_no, lr.result_date, lm.time_lable, lm.time_lable_name, lr.created_at 
                   FROM `bhutan_3d_result` lr 
                   INNER JOIN bhutan_3d_time_master lm ON lm.id = lr.master_id 
                   WHERE lr.result_date = ?
                     AND lr.result_date <= CURDATE()
                     AND (
                         lr.result_date < CURDATE() 
                         OR (
                             lm.time_slot <= CURTIME() 
                             AND ((lr.video IS NULL OR lr.video = '' ) OR ( lr.live_staus = 1 OR lr.live_staus = 0))
                         )
                     ) 
                     AND lm.time_lable IS NOT NULL 
                     AND lm.status = 1 
                     AND lr.result_no IS NOT NULL AND lr.result_no != '' 
                   ORDER BY lm.time_slot DESC;";

    $stmt_lucky = $conn->prepare($sql_lucky);
    $lucky_data = [];
    if ($stmt_lucky) {
        $stmt_lucky->bind_param('s', $date);
        $stmt_lucky->execute();
        $res_lucky = $stmt_lucky->get_result();
        if ($res_lucky) {
            $rows_lucky = $res_lucky->fetch_all(MYSQLI_ASSOC);
            foreach ($rows_lucky as $row) {
                $lucky_data[] = [
                    'time_label' => $row['time_lable'],
                    'time_lable_name' => $row['time_lable_name'],
                    'result_no' => $row['result_no']
                ];
            }
        }
        $stmt_lucky->close();
    }

    ob_start();
    ?>
    <div class="table-responsive">
        <table class="draw-table">
            <?php if (count($lucky_data) > 0): ?>
                <thead>
                    <tr>
                        <?php foreach ($lucky_data as $val): ?>
                            <td><span class="line-time"><?= htmlspecialchars($val['time_label']) ?></span><span class="line-name"><?= htmlspecialchars($val['time_lable_name']) ?></span></td>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <?php foreach ($lucky_data as $val): ?>
                            <td><span class="line-digit"><?= htmlspecialchars($val['result_no']) ?></span></td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            <?php else: ?>
                <tr>
                    <td class="text-center" colspan="12">No result found!</td>
                </tr>
            <?php endif; ?>
        </table>
    </div>
<?php
    $lucky_html = ob_get_clean();

    $conn->close();

    echo json_encode([
        'status' => true,
        'message' => 'Success',
        'result_html' => $result_html,
        'lucky_html' => $lucky_html
    ]);
} catch (Throwable $e) {
    if (isset($conn) && $conn) {
        $conn->close();
    }
    echo json_encode([
        'status' => false,
        'message' => 'Error fetching results: ' . $e->getMessage(),
        'result_html' => $result_html,
        'lucky_html' => $lucky_html
    ]);
}
