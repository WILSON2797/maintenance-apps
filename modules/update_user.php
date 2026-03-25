<?php
header('Content-Type: application/json');
session_start();
include '../php/config.php'; // Sesuaikan path

// Cek apakah user sudah login dan admin
if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'superadmin')) {
    echo json_encode(['status' => 'error', 'message' => 'Forbidden: Admin access required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$userId = $_POST['user_id'] ?? '';
$nama = trim($_POST['nama'] ?? '');
$region = trim($_POST['region'] ?? '');
$nopol = trim($_POST['nopol'] ?? '');

// Validasi input
if (empty($userId) || empty($nama) || empty($region) || empty($nopol)) {
    echo json_encode(['status' => 'error', 'message' => 'Semua field harus diisi!']);
    exit;
}

try {
    if (!isset($conn) || $conn->connect_error) {
        throw new Exception("Koneksi database gagal");
    }

    // Cek apakah user exists
    $checkStmt = $conn->prepare("SELECT id, nama FROM data_username WHERE id = ?");
    $checkStmt->bind_param("i", $userId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'User tidak ditemukan']);
        exit;
    }
    
    $checkStmt->close();

    // Update data user
    $stmt = $conn->prepare("UPDATE data_username SET nama = ?, region = ?, nopol = ? WHERE id = ?");
    $stmt->bind_param("sssi", $nama, $region, $nopol, $userId);
    
    if ($stmt->execute()) {
        // Optional: Log activity
        // logActivity($conn, $_SESSION['user_id'], "Update user: {$nama}");
        
        echo json_encode([
            'status' => 'success',
            'message' => "Data user {$nama} berhasil diperbarui"
        ]);
    } else {
        throw new Exception("Gagal memperbarui data: " . $stmt->error);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Error in update_user.php: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

if (isset($conn)) {
    $conn->close();
}
?>