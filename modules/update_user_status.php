<?php
header('Content-Type: application/json');
session_start();
include '../php/config.php'; // Sesuaikan path

// Cek apakah user sudah login
if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$userId = $_POST['id'] ?? '';
$isActive = $_POST['is_active'] ?? '';

// Validasi input
if (empty($userId) || $isActive === '') {
    echo json_encode(['status' => 'error', 'message' => 'Parameter tidak lengkap']);
    exit;
}

// Validasi nilai is_active (hanya 0 atau 1)
if (!in_array($isActive, ['0', '1', 0, 1], true)) {
    echo json_encode(['status' => 'error', 'message' => 'Status tidak valid']);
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
    
    $userData = $result->fetch_assoc();
    $checkStmt->close();

    // Update status user
    $stmt = $conn->prepare("UPDATE data_username SET is_active = ? WHERE id = ?");
    $stmt->bind_param("ii", $isActive, $userId);
    
    if ($stmt->execute()) {
        $statusText = $isActive == 1 ? 'diaktifkan' : 'dinonaktifkan';
        
        // Optional: Log activity
        // logActivity($conn, $_SESSION['user_id'], "Update status user: {$userData['nama']} $statusText");
        
        echo json_encode([
            'status' => 'success',
            'message' => "User {$userData['nama']} berhasil $statusText"
        ]);
    } else {
        throw new Exception("Gagal memperbarui status: " . $stmt->error);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Error in update_user_status.php: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

if (isset($conn)) {
    $conn->close();
}
?>