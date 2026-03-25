<?php
header('Content-Type: application/json');
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

include '../php/config.php';

// Ambil parameter region dari request
$region = isset($_GET['region']) ? $_GET['region'] : '';

// Query untuk menghitung statistik
$today = date('Y-m-d');

// Base query
$sql = "SELECT 
    COUNT(*) as total_unit,
    SUM(CASE WHEN date_kir >= ? THEN 1 ELSE 0 END) as kir_active,
    SUM(CASE WHEN date_stnk >= ? THEN 1 ELSE 0 END) as stnk_active,
    SUM(CASE WHEN date_tax >= ? THEN 1 ELSE 0 END) as tax_active,
    SUM(CASE WHEN date_kir < ? OR date_kir IS NULL THEN 1 ELSE 0 END) as kir_inactive,
    SUM(CASE WHEN date_stnk < ? OR date_stnk IS NULL THEN 1 ELSE 0 END) as stnk_inactive,
    SUM(CASE WHEN date_tax < ? OR date_tax IS NULL THEN 1 ELSE 0 END) as tax_inactive
FROM register_unit WHERE 1=1";

$params = [$today, $today, $today, $today, $today, $today];
$types = "ssssss";

// Jika ada filter region
if (!empty($region)) {
    $sql .= " AND region = ?";
    $params[] = $region;
    $types .= "s";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

// Query untuk data chart berdasarkan region
$chartSql = "SELECT 
    region,
    COUNT(*) as total,
    SUM(CASE WHEN date_kir < ? OR date_kir IS NULL THEN 1 ELSE 0 END) as kir_inactive,
    SUM(CASE WHEN date_stnk < ? OR date_stnk IS NULL THEN 1 ELSE 0 END) as stnk_inactive,
    SUM(CASE WHEN date_tax < ? OR date_tax IS NULL THEN 1 ELSE 0 END) as tax_inactive
FROM register_unit 
WHERE region IS NOT NULL";

$chartParams = [$today, $today, $today];
$chartTypes = "sss";

if (!empty($region)) {
    $chartSql .= " AND region = ?";
    $chartParams[] = $region;
    $chartTypes .= "s";
}

$chartSql .= " GROUP BY region ORDER BY region ASC";

$chartStmt = $conn->prepare($chartSql);
$chartStmt->bind_param($chartTypes, ...$chartParams);
$chartStmt->execute();
$chartResult = $chartStmt->get_result();

$chartData = [];
while ($row = $chartResult->fetch_assoc()) {
    $chartData[] = $row;
}

// Response
echo json_encode([
    'status' => 'success',
    'data' => $data,
    'chartData' => $chartData
]);

$stmt->close();
$chartStmt->close();
$conn->close();
?>