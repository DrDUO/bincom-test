<?php
require_once 'config.php';

$stmt = $pdo->query("
    SELECT lga_id, lga_name
    FROM lga
    WHERE state_id = 25
    ORDER BY lga_name
");
$lgas = $stmt->fetchAll();

$results = [];
$selected_lga = null;
$lga_name = '';
$pu_count = 0;

if (isset($_GET['lga_id']) && is_numeric($_GET['lga_id'])) {
    $lga_id = (int)$_GET['lga_id'];
    $selected_lga = $lga_id;

    $stmt = $pdo->prepare("SELECT lga_name FROM lga WHERE lga_id = ?");
    $stmt->execute([$lga_id]);
    $lga = $stmt->fetch();
    $lga_name = $lga['lga_name'] ?? 'Unknown LGA';

    $stmt = $pdo->prepare("
        SELECT 
            apr.party_abbreviation,
            SUM(apr.party_score) AS total_score
        FROM announced_pu_results apr
        INNER JOIN polling_unit pu ON apr.polling_unit_uniqueid = pu.uniqueid
        WHERE pu.lga_id = ?
        GROUP BY apr.party_abbreviation
        ORDER BY total_score DESC
    ");
    $stmt->execute([$lga_id]);
    $results = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT apr.polling_unit_uniqueid) AS pu_count
        FROM announced_pu_results apr
        INNER JOIN polling_unit pu ON apr.polling_unit_uniqueid = pu.uniqueid
        WHERE pu.lga_id = ?
    ");
    $stmt->execute([$lga_id]);
    $countRow = $stmt->fetch();
    $pu_count = $countRow['pu_count'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Question 2 – LGA Summed Results</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Question 2: Summed Total Results by Local Government</h1>

        <div class="nav">
            <a href="index.php">Home</a>
            <a href="question1.php">Question 1 – Polling Unit Results</a>
            <a href="question2.php" class="active">Question 2 – LGA Summed Results</a>
            <a href="comparison.php">LGA Comparison View</a>
            <a href="question3.php">Question 3 – Add New Results</a>
        </div>

        <div class="info-box">
            <strong>Note:</strong> This page calculates the total by <em>summing individual polling unit results</em>
            under the selected LGA. It does <strong>not</strong> use the <code>announced_lga_results</code> table
            (that table is intended only for comparison – see the Comparison View).
        </div>

        <form method="GET" action="">
            <label for="lga_id">Select Local Government Area:</label>
            <select name="lga_id" id="lga_id" required onchange="this.form.submit()">
                <option value="">-- Choose an LGA --</option>
                <?php foreach ($lgas as $lga): ?>
                    <option value="<?= htmlspecialchars($lga['lga_id']) ?>"
                        <?= ($selected_lga == $lga['lga_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($lga['lga_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <noscript>
                <button type="submit">Show Summed Results</button>
            </noscript>
        </form>

        <?php if ($selected_lga): ?>
            <h2>Summed Results for: <?= htmlspecialchars($lga_name) ?></h2>
            <p>
                Calculated from <strong><?= $pu_count ?></strong> polling unit(s) that have results recorded.
                <a href="comparison.php?lga_id=<?= $selected_lga ?>" style="margin-left:10px;">→ Compare with announced LGA results</a>
            </p>

            <?php if (count($results) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Party</th>
                            <th>Total Score (Sum of all PUs)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $grand_total = 0;
                        foreach ($results as $row):
                            $grand_total += $row['total_score'];
                        ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['party_abbreviation']) ?></strong></td>
                                <td><?= number_format($row['total_score']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td>GRAND TOTAL</td>
                            <td><?= number_format($grand_total) ?></td>
                        </tr>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-error">
                    No polling unit results found for this Local Government Area.
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
