<?php
// API/api_last_service.php
session_start();
require_once '../php/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';

// Hanya 2 action yang kita butuhin
if ($action === 'last_service_berkala') {
    $table = 'service_berkala';
    $extra_field = 'next_service_km';
} elseif ($action === 'last_pergantian_part') {
    $table = 'pergantian_sparepart';
    $extra_field = 'NULL as next_service_km';
} else {
    echo json_encode(['error' => 'Action tidak valid']);
    exit;
}

// Query: Ambil hanya record terakhir per nopol (berdasarkan service_date + created_at)
$sql = "SELECT 
            t.*,
            ru.merk,
            ru.type,
            $extra_field
        FROM (
            SELECT sb.*,
                   ROW_NUMBER() OVER (PARTITION BY sb.nopol ORDER BY sb.service_date DESC, sb.created_at DESC) as rn
            FROM $table sb
        ) t
        LEFT JOIN register_unit ru 
            ON t.nopol COLLATE utf8mb4_0900_ai_ci = ru.nopol COLLATE utf8mb4_0900_ai_ci
        WHERE t.rn = 1
        ORDER BY t.service_date DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo json_encode(['error' => 'Query gagal', 'message' => mysqli_error($conn)]);
    exit;
}

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $row['service_date'] = date('Y-m-d', strtotime($row['service_date']));
    $row['qty'] = number_format((float)$row['qty'], 2, '.', '');
    $row['notes'] = $row['notes'] ?: '-';
    $row['merk'] = $row['merk'] ?? '-';
    $row['type'] = $row['type'] ?? '-';
    $data[] = $row;
}

echo json_encode(['data' => $data]);
mysqli_close($conn);
exit;
?>