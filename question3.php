<?php
require_once 'config.php';

$parties = ['PDP', 'DPP', 'ACN', 'PPA', 'CDC', 'JP', 'ANPP', 'LABO', 'CPP'];

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $polling_unit_id   = trim($_POST['polling_unit_id'] ?? '');
    $entered_by_user   = trim($_POST['entered_by_user'] ?? 'Admin');
    $user_ip_address   = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    $create_new_pu     = isset($_POST['create_new_pu']);
    $new_pu_name       = trim($_POST['new_pu_name'] ?? '');
    $new_pu_number     = trim($_POST['new_pu_number'] ?? '');
    $lga_id            = (int)($_POST['lga_id'] ?? 0);
    $ward_id           = (int)($_POST['ward_id'] ?? 0);

    try {
        $pdo->beginTransaction();

        if ($create_new_pu && $new_pu_name !== '') {
            $stmt = $pdo->prepare("
                INSERT INTO polling_unit 
                (polling_unit_id, ward_id, lga_id, polling_unit_number, polling_unit_name, 
                 entered_by_user, date_entered, user_ip_address)
                VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)
            ");
            $stmt->execute([
                0,
                $ward_id,
                $lga_id,
                $new_pu_number,
                $new_pu_name,
                $entered_by_user,
                $user_ip_address
            ]);
            $polling_unit_id = $pdo->lastInsertId();
        }

        if (empty($polling_unit_id) || !is_numeric($polling_unit_id)) {
            throw new Exception("Please select an existing polling unit or create a new one.");
        }

        $insertStmt = $pdo->prepare("
            INSERT INTO announced_pu_results 
            (polling_unit_uniqueid, party_abbreviation, party_score, entered_by_user, date_entered, user_ip_address)
            VALUES (?, ?, ?, ?, NOW(), ?)
        ");

        $inserted = 0;
        foreach ($parties as $party) {
            $score = isset($_POST['score_' . $party]) ? (int)$_POST['score_' . $party] : 0;
            if ($score < 0) $score = 0;

            $insertStmt->execute([
                $polling_unit_id,
                $party,
                $score,
                $entered_by_user,
                $user_ip_address
            ]);
            $inserted++;
        }

        $pdo->commit();
        $message = "Successfully stored results for <strong>{$inserted} parties</strong> under Polling Unit ID <strong>{$polling_unit_id}</strong>.";
        $messageType = 'success';

    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

$stmt = $pdo->query("
    SELECT uniqueid, polling_unit_name, polling_unit_number, lga_id
    FROM polling_unit
    ORDER BY uniqueid
    LIMIT 300
");
$existing_pus = $stmt->fetchAll();

$stmt = $pdo->query("SELECT lga_id, lga_name FROM lga WHERE state_id = 25 ORDER BY lga_name");
$lgas = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Question 3 – Store New Polling Unit Results</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Question 3: Store Results for a New Polling Unit</h1>

        <div class="nav">
            <a href="index.php">Home</a>
            <a href="question1.php">Question 1 – Polling Unit Results</a>
            <a href="question2.php">Question 2 – LGA Summed Results</a>
            <a href="comparison.php">LGA Comparison View</a>
            <a href="question3.php" class="active">Question 3 – Add New Results</a>
        </div>

        <div class="info-box">
            Enter scores for <strong>all parties</strong> for a polling unit.
            You can either select an existing polling unit or create a completely new one.
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'error' ?>">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <h2>1. Polling Unit</h2>

            <label>
                <input type="checkbox" name="create_new_pu" id="create_new_pu" onchange="toggleNewPU()">
                Create a brand new Polling Unit
            </label>

            <div id="existing_pu_section">
                <label for="polling_unit_id">Select Existing Polling Unit:</label>
                <select name="polling_unit_id" id="polling_unit_id">
                    <option value="">-- Choose existing PU --</option>
                    <?php foreach ($existing_pus as $pu): ?>
                        <option value="<?= $pu['uniqueid'] ?>">
                            ID <?= $pu['uniqueid'] ?> —
                            <?= htmlspecialchars($pu['polling_unit_name'] ?: $pu['polling_unit_number'] ?: 'Unnamed') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="new_pu_section" style="display:none; margin-top:15px; padding:15px; background:#f8f9fa; border-radius:5px;">
                <label for="new_pu_name">New Polling Unit Name:</label>
                <input type="text" name="new_pu_name" id="new_pu_name" placeholder="e.g. Community Hall PU">

                <label for="new_pu_number">Polling Unit Number (optional):</label>
                <input type="text" name="new_pu_number" id="new_pu_number" placeholder="e.g. DT1708010">

                <label for="lga_id">Local Government Area:</label>
                <select name="lga_id" id="lga_id">
                    <option value="">-- Select LGA --</option>
                    <?php foreach ($lgas as $lga): ?>
                        <option value="<?= $lga['lga_id'] ?>"><?= htmlspecialchars($lga['lga_name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="ward_id">Ward ID (optional – enter numeric ID if known):</label>
                <input type="number" name="ward_id" id="ward_id" min="0" value="0">
            </div>

            <h2 style="margin-top:30px;">2. Party Scores</h2>
            <div class="party-grid">
                <?php foreach ($parties as $party): ?>
                    <div class="party-item">
                        <label for="score_<?= $party ?>"><?= $party ?></label>
                        <input type="number" name="score_<?= $party ?>" id="score_<?= $party ?>"
                               min="0" value="0" required>
                    </div>
                <?php endforeach; ?>
            </div>

            <h2>3. Metadata</h2>
            <label for="entered_by_user">Entered By:</label>
            <input type="text" name="entered_by_user" id="entered_by_user" value="Admin" required>

            <button type="submit" style="margin-top:20px;">Save All Party Results</button>
        </form>
    </div>

    <script>
        function toggleNewPU() {
            const checked = document.getElementById('create_new_pu').checked;
            document.getElementById('new_pu_section').style.display = checked ? 'block' : 'none';
            document.getElementById('existing_pu_section').style.display = checked ? 'none' : 'block';
        }
    </script>
</body>
</html>
