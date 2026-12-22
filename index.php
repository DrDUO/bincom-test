<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bincom PHP Test - Election Results</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Bincom PHP Test – 2011 Election Results (Delta State)</h1>

        <div class="nav">
            <a href="index.php" class="active">Home</a>
            <a href="question1.php">Question 1 – Polling Unit Results</a>
            <a href="question2.php">Question 2 – LGA Summed Results</a>
            <a href="comparison.php">LGA Comparison View</a>
            <a href="question3.php">Question 3 – Add New Results</a>
        </div>

        <div class="info-box">
            <strong>Background</strong><br>
            This application works with the <code>bincom_test.sql</code> database containing dummy results from the 2011 Nigerian elections for Delta State (state_id = 25).<br><br>
            <strong>Hierarchy:</strong> Polling Units → Wards → LGAs → State
        </div>

        <h2>Available Tasks</h2>
        <ol style="margin-left: 20px; line-height: 2;">
            <li>
                <strong>Question 1:</strong> Display the individual results for any polling unit.
                <br><small>Includes AJAX chained dropdowns: LGA → Ward → Polling Unit</small>
            </li>
            <li>
                <strong>Question 2:</strong> Display the <em>summed</em> total of all polling unit results under any Local Government Area (without using the <code>announced_lga_results</code> table).
            </li>
            <li>
                <strong>LGA Comparison View:</strong> Side-by-side comparison of the calculated PU sum versus the official values stored in <code>announced_lga_results</code>.
            </li>
            <li>
                <strong>Question 3:</strong> Store results for <strong>all parties</strong> for a new (or existing) polling unit.
            </li>
        </ol>

        <p style="margin-top: 30px; color: #666;">
            Built for the Bincom Basic Programming Test (Experienced Software Developer).
        </p>
    </div>
</body>
</html>
