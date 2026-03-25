<?php
// API/proses_service_berkala.php
header('Content-Type: application/json; charset=utf-8');
require_once '../php/config.php';

session_start();
if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

try {
    $pdo->beginTransaction();

    $nopol = trim($_POST['nopol'] ?? '');
    $service_date = $_POST['service_date'] ?? '';
    $odometer = (int)($_POST['odometer'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    $created_by = $_SESSION['username'];

    if (empty($nopol) || empty($service_date) || $odometer <= 0) {
        throw new Exception('Data tidak lengkap (Nopol, Tanggal, atau Odometer)');
    }

    // Ambil interval service dari register_unit
    $stmt = $pdo->prepare("SELECT service_interval_km FROM register_unit WHERE nopol = ?");
    $stmt->execute([$nopol]);
    $interval = $stmt->fetchColumn();

    if (!$interval || $interval <= 0) {
        $interval = 10000; // default kalau tidak ada
    }

    // HITUNG OTOMATIS next_service_km
    $next_service_km = $odometer + $interval;

    // Generate No Transaksi
    $yearMonth = date('Ym', strtotime($service_date));
    $prefix = "SRV-{$yearMonth}-";
    $stmt = $pdo->query("SELECT no_transaksi FROM service_berkala WHERE no_transaksi LIKE '$prefix%' ORDER BY no_transaksi DESC LIMIT 1");
    $last = $stmt->fetchColumn();

    $newNum = $last ? str_pad((int)substr($last, -3) + 1, 3, '0', STR_PAD_LEFT) : '001';
    $no_transaksi = $prefix . $newNum;

    // Simpan semua item
    $items = $_POST['items'] ?? [];
    if (empty($items)) {
        throw new Exception('Minimal 1 part harus diganti');
    }

    $stmt = $pdo->prepare("INSERT INTO service_berkala 
        (no_transaksi, nopol, service_date, odometer, next_service_km, part_name, qty, uom, notes, created_by) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    foreach ($items as $item) {
        $part_name = trim($item['part_name'] ?? '');
        $qty = (float)($item['qty'] ?? 0);
        $uom = trim($item['uom'] ?? 'PCS');

        if (empty($part_name) || $qty <= 0) continue;

        $stmt->execute([
            $no_transaksi,
            $nopol,
            $service_date,
            $odometer,
            $next_service_km,  // SUDAH OTOMATIS!
            $part_name,
            $qty,
            $uom,
            $notes,
            $created_by
        ]);
    }

    // UPDATE last_service_km & last_service_date di register_unit
    $stmt = $pdo->prepare("UPDATE register_unit 
        SET last_service_km = ?, 
            last_service_date = ? 
        WHERE nopol = ?");
    $stmt->execute([$odometer, $service_date, $nopol]);

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => "Service berkala berhasil disimpan!",
        'no_transaksi' => $no_transaksi,
        'next_service_km' => number_format($next_service_km, 0, ',', '.') . ' KM'
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>