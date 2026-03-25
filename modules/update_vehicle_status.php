<?php
// File: modules/update_vehicle_status.php

session_start();
require_once '../php/config.php';

// Set header untuk JSON response
header('Content-Type: application/json');

// Cek apakah user sudah login
if (!isset($_SESSION['username'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Unauthorized access'
    ]);
    exit;
}

try {
    // Validasi request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    // Ambil data dari POST
    $vehicleId = isset($_POST['id']) ? trim($_POST['id']) : '';
    $newStatus = isset($_POST['status']) ? strtolower(trim($_POST['status'])) : '';
    $remark = isset($_POST['remark']) ? trim($_POST['remark']) : '';

    // Validasi input
    if (empty($vehicleId)) {
        throw new Exception('Vehicle ID tidak boleh kosong');
    }

    if (empty($newStatus)) {
        throw new Exception('Status tidak boleh kosong');
    }

    // Validasi status value
    if (!in_array($newStatus, ['active', 'inactive'])) {
        throw new Exception('Status tidak valid. Harus active atau inactive');
    }

    // Jika status inactive, remark wajib diisi
    if ($newStatus === 'inactive' && empty($remark)) {
        throw new Exception('Remark wajib diisi untuk status inactive');
    }

    // Jika status active, kosongkan remark
    if ($newStatus === 'active') {
        $remark = null;
    }

    // Gunakan koneksi dari config.php
    // $conn sudah tersedia dari config.php

    // Cek apakah vehicle ada
    $checkSql = "SELECT id, nopol, status FROM register_unit WHERE id = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("i", $vehicleId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception('Vehicle tidak ditemukan');
    }

    $vehicleData = $result->fetch_assoc();
    $checkStmt->close();

    // Cek apakah status sudah sama
    if ($vehicleData['status'] === $newStatus) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Status vehicle sudah ' . $newStatus
        ]);
        exit;
    }

    // Update status dan remark
    $updateSql = "UPDATE register_unit 
                  SET status = ?, 
                      remark = ? 
                  WHERE id = ?";
    
    $updateStmt = $conn->prepare($updateSql);
    $updateStmt->bind_param("ssi", $newStatus, $remark, $vehicleId);
    
    if (!$updateStmt->execute()) {
        throw new Exception('Gagal mengupdate status vehicle');
    }

    $updateStmt->close();

    // Log aktivitas (opsional)
    // Cek apakah tabel activity_log ada
    $tableCheck = $conn->query("SHOW TABLES LIKE 'activity_log'");
    if ($tableCheck->num_rows > 0) {
        $logSql = "INSERT INTO activity_log 
                   (username, action, table_name, record_id, description, created_at) 
                   VALUES (?, 'UPDATE_STATUS', 'register_unit', ?, ?, NOW())";
        
        $logStmt = $conn->prepare($logSql);
        $logDescription = "Changed vehicle {$vehicleData['nopol']} status from {$vehicleData['status']} to {$newStatus}";
        if ($newStatus === 'inactive') {
            $logDescription .= " with remark: {$remark}";
        }
        
        $logStmt->bind_param("sis", $_SESSION['username'], $vehicleId, $logDescription);
        $logStmt->execute();
        $logStmt->close();
    }

    // Response success
    echo json_encode([
        'status' => 'success',
        'message' => 'Status vehicle berhasil diubah menjadi ' . $newStatus,
        'data' => [
            'id' => $vehicleId,
            'nopol' => $vehicleData['nopol'],
            'old_status' => $vehicleData['status'],
            'new_status' => $newStatus,
            'remark' => $remark
        ]
    ]);

} catch (Exception $e) {
    // Response error
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
} finally {
    // Close database connection
    if (isset($conn)) {
        $conn->close();
    }
}
?>