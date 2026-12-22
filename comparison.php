<?php
require_once 'config.php';

$stmt = $pdo->query("
    SELECT lga_id, lga_name
    FROM lga
    WHERE state_id = 25
    ORDER BY lga_name
");
$lgas = $stmt->fetchAll();

$selected_lga = null;
$lga_name = '';
$calculated = [];
$announced = [];
$pu_count = 0;
$comparison = [];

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
        ORDER BY party_abbreviation
    ");
    $stmt->execute([$lga_id]);
    $calcRows = $stmt->fetchAll();
    foreach ($calcRows as $row) {
        $calculated[$row['party_abbreviation']] = (int)$row['total_score'];
    }
	
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT apr.polling_unit_uniqueid) AS pu_count
        FROM announced_pu_results apr
        INNER JOIN polling_unit pu ON apr.polling_unit_uniqueid = pu.uniqueid
        WHERE pu.lga_id = ?
    ");
    $stmt->execute([$lga_id]);
    $pu_count = $stmt->fetch()['pu_count'] ?? 0;

    $stmt = $pdo->prepare("
        SELECT party_abbreviation, party_score
        FROM announced_lga_results
        WHERE lga_name = ?
        ORDER BY party_abbreviation
    ");
    $stmt->execute([(string)$lga_id]);
    $annRows = $stmt->fetchAll();
    foreach ($annRows as $row) {
        $announced[$row['party_abbreviation']] = (int)$row['party_score'];
    }

    $allParties = array_unique(array_merge(array_keys($calculated), array_keys($announced)));
    sort($allParties);

    foreach ($allParties as $party) {
        $calc = $calculated[$party] ?? 0;
        $ann  = $announced[$party] ?? 0;
        $diff = $calc - $ann;
        $comparison[] = [
            'party'       => $party,
            'calculated'  => $calc,
            'announced'   => $ann,
            'difference'  => $diff
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LGA Comparison View</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>LGA Comparison View</h1>

        <div class="nav">
            <a href="index.php">Home</a>
            <a href="question1.php">Question 1 – Polling Unit Results</a>
            <a href="question2.php">Question 2 – LGA Summed Results</a>
            <a href="comparison.php" class="active">LGA Comparison View</a>
            <a href="question3.php">Question 3 – Add New Results</a>
        </div>

        <div class="info-box">
            <strong>Purpose:</strong> Compare the <em>summed total of all polling unit results</em>
            under an LGA against the values stored in the <code>announced_lga_results</code> table
            (the official LGA-level announcement).<br>
            This helps verify whether the individual PU results add up to the announced LGA figures.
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
                <button type="submit">Compare</button>
            </noscript>
        </form>

        <?php if ($selected_lga): ?>
            <h2>Comparison for: <?= htmlspecialchars($lga_name) ?> (LGA ID: <?= $selected_lga ?>)</h2>
            <p>
                Calculated from <strong><?= $pu_count ?></strong> polling unit(s) that have results.
            </p>

            <?php if (count($comparison) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Party</th>
                            <th>Calculated (Sum of PUs)</th>
                            <th>Announced (LGA Table)</th>
                            <th>Difference</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sumCalc = 0;
                        $sumAnn  = 0;
                        foreach ($comparison as $row):
                            $sumCalc += $row['calculated'];
                            $sumAnn  += $row['announced'];
                            $diffClass = $row['difference'] == 0 ? 'match' : ($row['difference'] > 0 ? 'higher' : 'lower');
                        ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['party']) ?></strong></td>
                                <td><?= number_format($row['calculated']) ?></td>
                                <td><?= number_format($row['announced']) ?></td>
                                <td class="<?= $diffClass ?>">
                                    <?= $row['difference'] > 0 ? '+' : '' ?><?= number_format($row['difference']) ?>
                                </td>
                                <td>
                                    <?php if ($row['difference'] == 0): ?>
                                        <span class="badge badge-match">Match</span>
                                    <?php elseif ($row['difference'] > 0): ?>
                                        <span class="badge badge-higher">PU Sum Higher</span>
                                    <?php else: ?>
                                        <span class="badge badge-lower">Announced Higher</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td>GRAND TOTAL</td>
                            <td><?= number_format($sumCalc) ?></td>
                            <td><?= number_format($sumAnn) ?></td>
                            <td><?= ($sumCalc - $sumAnn) > 0 ? '+' : '' ?><?= number_format($sumCalc - $sumAnn) ?></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>

                <div class="info-box" style="margin-top:25px;">
                    <strong>Legend</strong><br>
                    <span class="badge badge-match">Match</span> = Calculated PU sum equals announced LGA value<br>
                    <span class="badge badge-higher">PU Sum Higher</span> = Individual polling units add up to more than the announced figure<br>
                    <span class="badge badge-lower">Announced Higher</span> = Official LGA announcement is higher than the sum of available PU results
                    <br><br>
                    <em>Note: Differences are expected because the provided dataset is dummy/incomplete data
                    and not every polling unit under an LGA has results recorded.</em>
                </div>
            <?php else: ?>
                <div class="alert alert-error">
                    No data available for comparison for this LGA.
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
