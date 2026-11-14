
<?php 
    require_once('../connection.php');
    $date = isset($_POST['date']) ? normalizeDate($_POST['date']) : date('Y-m-d');
    $sql = 'SELECT * FROM evaluate_result where date(created_at)=? ORDER BY created_at DESC, times DESC;';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s',$date);
    $stmt->execute();
    $res = $stmt->get_result();

    $cols = [];
    while ($row = $res->fetch_assoc()) {
        $label = date('h:i A', strtotime($row['times'])); // e.g. 11:30 AM
        // Split AM/PM into two lines like the screenshot
        [$hmm, $ampm] = explode(' ', $label);
        $cols[] = [
            'raw_time' => $row['times'],
            'line1'    => $hmm,
            'line2'    => strtoupper(substr($ampm,0,1)) . ".M.",
            'A'        => (int)$row['a_no'],
            'B'        => (int)$row['b_no'],
            'JORI'     => $row['jori'] !== null ? $row['jori'] : ((int)$row['a_no']) . ((int)$row['b_no'])
        ];
    }
    $stmt->close();
    $conn->close();

    if(count($cols)>0){

?>
<table class="table table-bordered align-middle board">
    <thead>
        <tr>
            <th class="first-col">TIME</th>
             <?php foreach($cols as $c): ?>
            <th><?= htmlspecialchars($c['line1']) ?><br><?= htmlspecialchars($c['line2']) ?></th>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
        <tr>
            <th class="first-col">A</th>
            <?php foreach($cols as $c): ?>
                <td><span class="pill"><?= $c['A'] ?></span></td>
            <?php endforeach; ?>
        </tr>
        <tr>
            <th class="first-col">B</th>
             <?php foreach($cols as $c): ?>
                <td><span class="pill"><?= $c['B'] ?></span></td>
            <?php endforeach; ?>
        </tr>
        <tr>
            <th class="first-col">JODI</th>
            <?php foreach($cols as $c): ?>
                <td><span class="pill"><?= htmlspecialchars($c['JORI']) ?></span></td>
            <?php endforeach; ?>
        </tr>
    </tbody>
</table>
<?php 
    }
    else{
?>
    <table class="table table-bordered align-middle board">
        <thead>
            <tr>
                <th colspan="8" class="text-center">No result available!</th>
            </tr>
        </thead>
    </table>
<?php        
    }
?>