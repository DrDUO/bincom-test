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
$selected_pu = null;
$pu_info = null;

if (isset($_GET['pu_id']) && is_numeric($_GET['pu_id'])) {
    $pu_id = (int)$_GET['pu_id'];

    $stmt = $pdo->prepare("
        SELECT pu.*, l.lga_name, w.ward_name
        FROM polling_unit pu
        LEFT JOIN lga l ON pu.lga_id = l.lga_id
        LEFT JOIN ward w ON pu.uniquewardid = w.uniqueid
        WHERE pu.uniqueid = ?
    ");
    $stmt->execute([$pu_id]);
    $pu_info = $stmt->fetch();

    $stmt = $pdo->prepare("
        SELECT party_abbreviation, party_score, entered_by_user, date_entered
        FROM announced_pu_results
        WHERE polling_unit_uniqueid = ?
        ORDER BY party_abbreviation
    ");
    $stmt->execute([$pu_id]);
    $results = $stmt->fetchAll();
    $selected_pu = $pu_id;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Question 1 – Polling Unit Results</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Question 1: Individual Polling Unit Results</h1>

        <div class="nav">
            <a href="index.php">Home</a>
            <a href="question1.php" class="active">Question 1 – Polling Unit Results</a>
            <a href="question2.php">Question 2 – LGA Summed Results</a>
            <a href="comparison.php">LGA Comparison View</a>
            <a href="question3.php">Question 3 – Add New Results</a>
        </div>

        <div class="info-box">
            Use the chained dropdowns below: <strong>LGA → Ward → Polling Unit</strong>.
            Select a polling unit to view its announced results.
        </div>

        <form method="GET" action="" id="puForm">
            <div class="form-row">
                <div class="form-group">
                    <label for="lga_id">1. Select Local Government Area:</label>
                    <select id="lga_id" name="lga_id">
                        <option value="">-- Choose LGA --</option>
                        <?php foreach ($lgas as $lga): ?>
                            <option value="<?= htmlspecialchars($lga['lga_id']) ?>">
                                <?= htmlspecialchars($lga['lga_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="ward_id">2. Select Ward:</label>
                    <select id="ward_id" name="ward_id" disabled>
                        <option value="">-- Select LGA first --</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="pu_id">3. Select Polling Unit:</label>
                    <select id="pu_id" name="pu_id" disabled required>
                        <option value="">-- Select Ward first --</option>
                    </select>
                </div>
            </div>

            <button type="submit" id="showBtn" disabled>Show Results</button>
        </form>

        <?php if ($pu_info): ?>
            <h2>
                Results for:
                <?= htmlspecialchars($pu_info['polling_unit_name'] ?: $pu_info['polling_unit_number'] ?: 'Polling Unit #' . $pu_info['uniqueid']) ?>
            </h2>
            <p>
                <strong>LGA:</strong> <?= htmlspecialchars($pu_info['lga_name'] ?? 'N/A') ?> |
                <strong>Ward:</strong> <?= htmlspecialchars($pu_info['ward_name'] ?? 'N/A') ?> |
                <strong>PU Number:</strong> <?= htmlspecialchars($pu_info['polling_unit_number'] ?? 'N/A') ?> |
                <strong>Unique ID:</strong> <?= $pu_info['uniqueid'] ?>
            </p>

            <?php if (count($results) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Party</th>
                            <th>Score</th>
                            <th>Entered By</th>
                            <th>Date Entered</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $total = 0;
                        foreach ($results as $row):
                            $total += $row['party_score'];
                        ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['party_abbreviation']) ?></strong></td>
                                <td><?= number_format($row['party_score']) ?></td>
                                <td><?= htmlspecialchars($row['entered_by_user'] ?: '—') ?></td>
                                <td><?= htmlspecialchars($row['date_entered']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td>TOTAL</td>
                            <td><?= number_format($total) ?></td>
                            <td colspan="2"></td>
                        </tr>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-error">No results found for this polling unit in the database.</div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script>
        const lgaSelect  = document.getElementById('lga_id');
        const wardSelect = document.getElementById('ward_id');
        const puSelect   = document.getElementById('pu_id');
        const showBtn    = document.getElementById('showBtn');

        lgaSelect.addEventListener('change', async function () {
            const lgaId = this.value;
            wardSelect.innerHTML = '<option value="">Loading...</option>';
            wardSelect.disabled = true;
            puSelect.innerHTML = '<option value="">-- Select Ward first --</option>';
            puSelect.disabled = true;
            showBtn.disabled = true;

            if (!lgaId) {
                wardSelect.innerHTML = '<option value="">-- Select LGA first --</option>';
                return;
            }

            try {
                const res = await fetch(`ajax.php?action=get_wards&lga_id=${lgaId}`);
                const wards = await res.json();

                wardSelect.innerHTML = '<option value="">-- Choose Ward --</option>';
                if (wards.length === 0) {
                    wardSelect.innerHTML = '<option value="">No wards found</option>';
                } else {
                    wards.forEach(w => {
                        const opt = document.createElement('option');
                        opt.value = w.uniqueid;
                        opt.textContent = w.ward_name + (w.ward_id ? ` (Ward ID: ${w.ward_id})` : '');
                        wardSelect.appendChild(opt);
                    });
                    const allOpt = document.createElement('option');
                    allOpt.value = 'all';
                    allOpt.textContent = '— All Polling Units in this LGA —';
                    wardSelect.appendChild(allOpt);
                }
                wardSelect.disabled = false;
            } catch (e) {
                wardSelect.innerHTML = '<option value="">Error loading wards</option>';
            }
        });

        wardSelect.addEventListener('change', async function () {
            const lgaId  = lgaSelect.value;
            const wardId = this.value;
            puSelect.innerHTML = '<option value="">Loading...</option>';
            puSelect.disabled = true;
            showBtn.disabled = true;

            if (!lgaId || !wardId) {
                puSelect.innerHTML = '<option value="">-- Select Ward first --</option>';
                return;
            }

            try {
                let url = `ajax.php?action=get_polling_units&lga_id=${lgaId}`;
                if (wardId !== 'all') {
                    url += `&ward_id=${wardId}`;
                }
                const res = await fetch(url);
                const units = await res.json();

                puSelect.innerHTML = '<option value="">-- Choose Polling Unit --</option>';
                if (units.length === 0) {
                    puSelect.innerHTML = '<option value="">No polling units found</option>';
                } else {
                    units.forEach(u => {
                        const opt = document.createElement('option');
                        opt.value = u.uniqueid;
                        const name = u.polling_unit_name || u.polling_unit_number || ('PU #' + u.uniqueid);
                        opt.textContent = `${name} (ID: ${u.uniqueid})`;
                        puSelect.appendChild(opt);
                    });
                }
                puSelect.disabled = false;
            } catch (e) {
                puSelect.innerHTML = '<option value="">Error loading polling units</option>';
            }
        });

        puSelect.addEventListener('change', function () {
            showBtn.disabled = !this.value;
        });
    </script>
</body>
</html>
