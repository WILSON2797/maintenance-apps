<?php
session_start();
include 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

// HAPUS SERVICE
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare("DELETE FROM vehicle_service_history WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Service berhasil dihapus']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus']);
    }
    $stmt->close();
    exit();
}

// TAMBAH SERVICE
$unit_id      = (int)$_POST['unit_id'];
$service_date = $_POST['service_date'] ?? '';
$odometer     = (int)($_POST['odometer'] ?? 0);
$total_cost   = (int)($_POST['total_cost'] ?? 0);
$notes        = $_POST['notes'] ?? '';
$parts        = $_POST['parts'] ?? '';

// Validasi
if ($unit_id <= 0 || empty($service_date) || $odometer < 0) {
    echo json_encode(['status' => 'error', 'message' => 'Data tidak lengkap']);
    exit();
}

$conn->autocommit(false);

try {
    // Insert header
    $created_by = $_SESSION['username'];
    $stmt = $conn->prepare("INSERT INTO vehicle_service_history (unit_id, service_date, odometer, total_cost, notes, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isiiss", $unit_id, $service_date, $odometer, $total_cost, $notes, $created_by);
    $stmt->execute();
    $service_id = $conn->insert_id;

    // Insert parts jika ada
    if (!empty(trim($parts))) {
        $part_list = array_filter(array_map('trim', explode(',', $parts)));
        $stmt2 = $conn->prepare("INSERT INTO vehicle_service_parts (service_id, part_name) VALUES (?, ?)");
        foreach ($part_list as $part) {
            $stmt2->bind_param("is", $service_id, $part);
            $stmt2->execute();
        }
        $stmt2->close();
    }

    $conn->commit();
    echo json_encode(['status' => 'success', 'message' => 'Service berhasil disimpan!']);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => 'Gagal: ' . $e->getMessage()]);
}

$conn->autocommit(true);
$conn->close();
?>