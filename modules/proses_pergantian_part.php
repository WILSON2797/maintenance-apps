<?php
// API/proses_pergantian_part.php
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
        throw new Exception('Data tidak lengkap');
    }

    // Generate No Transaksi Pergantian Part
    $yearMonth = date('Ym', strtotime($service_date));
    $prefix = "PRT-{$yearMonth}-";
    $stmt = $pdo->query("SELECT no_transaksi FROM pergantian_sparepart WHERE no_transaksi LIKE '$prefix%' ORDER BY no_transaksi DESC LIMIT 1");
    $last = $stmt->fetchColumn();

    if ($last) {
        $lastNum = (int)substr($last, -3);
        $newNum = str_pad($lastNum + 1, 3, '0', STR_PAD_LEFT);
    } else {
        $newNum = '001';
    }
    $no_transaksi = $prefix . $newNum;

    // Simpan semua item
    $items = $_POST['items'] ?? [];
    if (empty($items)) {
        throw new Exception('Minimal 1 part harus diganti');
    }

    $stmt = $pdo->prepare("INSERT INTO pergantian_sparepart 
        (no_transaksi, nopol, service_date, odometer, part_name, qty, uom, notes, created_by) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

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
            $part_name,
            $qty,
            $uom,
            $notes,
            $created_by
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Pergantian part berhasil disimpan',
        'no_transaksi' => $no_transaksi
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>