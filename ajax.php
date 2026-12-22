<?php
require_once 'config.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    if ($action === 'get_wards') {
        $lga_id = (int)($_GET['lga_id'] ?? 0);
        $stmt = $pdo->prepare("
            SELECT uniqueid, ward_id, ward_name
            FROM ward
            WHERE lga_id = ?
            ORDER BY ward_name
        ");
        $stmt->execute([$lga_id]);
        echo json_encode($stmt->fetchAll());
        exit;
    }

    if ($action === 'get_polling_units') {
        $lga_id  = (int)($_GET['lga_id'] ?? 0);
        $ward_id = isset($_GET['ward_id']) ? (int)$_GET['ward_id'] : null;

        if ($ward_id) {
          
            $stmt = $pdo->prepare("
                SELECT uniqueid, polling_unit_name, polling_unit_number, ward_id
                FROM polling_unit
                WHERE lga_id = ? AND (uniquewardid = ? OR ward_id = ?)
                ORDER BY polling_unit_name, uniqueid
            ");
            $stmt->execute([$lga_id, $ward_id, $ward_id]);
        } else {
            $stmt = $pdo->prepare("
                SELECT uniqueid, polling_unit_name, polling_unit_number, ward_id
                FROM polling_unit
                WHERE lga_id = ?
                ORDER BY polling_unit_name, uniqueid
            ");
            $stmt->execute([$lga_id]);
        }
        echo json_encode($stmt->fetchAll());
        exit;
    }

    echo json_encode(['error' => 'Invalid action']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
