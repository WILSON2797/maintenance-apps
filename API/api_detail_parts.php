<?php
// API/api_detail_parts.php
header('Content-Type: application/json; charset=utf-8');
require_once '../php/config.php'; // koneksi DB kamu

$no_transaksi = $_GET['no_transaksi'] ?? '';
$jenis = $_GET['jenis'] ?? ''; // service_berkala atau pergantian_part

if (empty($no_transaksi) || empty($jenis)) {
    echo json_encode(['status' => 'error', 'message' => 'Parameter tidak lengkap']);
    exit;
}

try {
    if ($jenis === 'service_berkala') {
        $sql = "SELECT part_name, qty, uom, notes FROM service_berkala WHERE no_transaksi = ? ORDER BY id ASC";
    } elseif ($jenis === 'pergantian_part') {
        $sql = "SELECT part_name, qty, uom, notes FROM pergantian_sparepart WHERE no_transaksi = ? ORDER BY id ASC";
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Jenis tidak valid']);
        exit;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$no_transaksi]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format qty biar rapi
    foreach ($data as &$row) {
        $row['qty'] = number_format((float)$row['qty'], 2, ',', '.');
        $row['notes'] = $row['notes'] ?: '-';
        $row['uom'] = $row['uom'] ?: 'PCS';
    }

    echo json_encode([
        'status' => 'success',
        'no_transaksi' => $no_transaksi,
        'jenis' => $jenis === 'service_berkala' ? 'Service Berkala' : 'Pergantian Part',
        'data' => $data
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
}
?>