<?php
session_start();
include 'config.php'; // pastikan path benar

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$action = $_GET['action'] ?? '';

if ($action === 'history') {
    // Riwayat service untuk DataTable
    $query = "SELECT 
                vsh.id,
                vsh.service_date,
                vsh.odometer,
                vsh.total_cost,
                vsh.notes,
                ru.nopol,
                ru.merk,
                ru.type,
                GROUP_CONCAT(vsp.part_name SEPARATOR ', ') AS parts_list
              FROM vehicle_service_history vsh
              JOIN register_unit ru ON vsh.unit_id = ru.id
              LEFT JOIN vehicle_service_parts vsp ON vsp.service_id = vsh.id
              GROUP BY vsh.id
              ORDER BY vsh.service_date DESC";

    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $row['total_cost'] = (int)$row['total_cost'];
        $row['parts_list'] = $row['parts_list'] ?? '-';
        $data[] = $row;
    }
    echo json_encode(['status' => 'success', 'data' => $data], JSON_UNESCAPED_UNICODE);

} elseif ($action === 'due') {
    // Dashboard jatuh tempo
    $query = "SELECT * FROM vw_service_due ORDER BY hari_tersisa ASC";
    $result = $conn->query($query);
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    echo json_encode(['status' => 'success', 'data' => $data], JSON_UNESCAPED_UNICODE);
}

$conn->close();
?>