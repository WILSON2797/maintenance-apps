<?php
header('Content-Type: application/json');
session_start();

// Include koneksi database
include '../php/config.php';

// Cek apakah user sudah login dan admin
if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

// Cek role admin
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'superadmin')) {
    echo json_encode(['status' => 'error', 'message' => 'Forbidden: Admin access required']);
    exit();
}

// Cek method GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit();
}

// Ambil user_id dari parameter
$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($user_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid user ID']);
    exit();
}

try {
    // Query untuk mengambil data user berdasarkan ID
    $query = "SELECT id, nama, username, nopol, region, role, is_active 
              FROM data_username 
              WHERE id = ?";
    
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'User tidak ditemukan']);
        $stmt->close();
        exit();
    }
    
    $user = $result->fetch_assoc();
    $stmt->close();
    
    // Sanitasi data
    $sanitized_user = [
        'id' => $user['id'],
        'nama' => htmlspecialchars($user['nama'], ENT_QUOTES, 'UTF-8'),
        'username' => htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'),
        'nopol' => htmlspecialchars($user['nopol'], ENT_QUOTES, 'UTF-8'),
        'region' => htmlspecialchars($user['region'], ENT_QUOTES, 'UTF-8'),
        'role' => htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8'),
        'is_active' => (int)$user['is_active']
    ];
    
    echo json_encode([
        'status' => 'success',
        'data' => $sanitized_user
    ]);
    
} catch (Exception $e) {
    error_log("Error in get_user.php: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'Terjadi kesalahan saat mengambil data user'
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>