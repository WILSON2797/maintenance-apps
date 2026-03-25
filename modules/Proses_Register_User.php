<?php
header('Content-Type: application/json');
session_start();

// Gunakan file koneksi yang sama
include '../php/config.php';

// Cek apakah user sudah login dan admin
if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'Anda harus login untuk mengakses halaman ini.']);
    exit();
}

// Cek role admin
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'superadmin')) {
    echo json_encode(['status' => 'error', 'message' => 'Forbidden: Admin access required']);
    exit();
}

// Cek method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit();
}

// Ambil dan validasi input
$nama = trim($_POST['nama'] ?? '');
$nopol = trim($_POST['nopol'] ?? '');
$region = trim($_POST['region'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$role = trim($_POST['role'] ?? 'user'); // Default role = user

// Validasi input tidak boleh kosong
if (empty($nama) || empty($username) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Nama, Username, dan Password wajib diisi!']);
    exit();
}

// Validasi panjang password minimal 6 karakter
if (strlen($password) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'Password minimal 6 karakter!']);
    exit();
}

// Validasi role hanya boleh admin atau user
if (!in_array($role, ['admin', 'user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Role tidak valid!']);
    exit();
}

try {
    // Cek apakah username sudah ada menggunakan prepared statement
    $checkQuery = "SELECT id FROM data_username WHERE username = ?";
    $stmt = $conn->prepare($checkQuery);
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Username sudah digunakan!']);
        $stmt->close();
        exit();
    }
    $stmt->close();
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert data user baru menggunakan prepared statement
    $insertQuery = "INSERT INTO data_username (nama, nopol, region, username, password, role, is_active) 
                    VALUES (?, ?, ?, ?, ?, ?, 1)";
    
    $stmt = $conn->prepare($insertQuery);
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("ssssss", $nama, $nopol, $region, $username, $hashedPassword, $role);
    
    if ($stmt->execute()) {
        echo json_encode([
            'status' => 'success', 
            'message' => "User {$nama} berhasil didaftarkan!"
        ]);
    } else {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Error in Proses_Register_User.php: " . $e->getMessage());
    echo json_encode([
        'status' => 'error', 
        'message' => 'Terjadi kesalahan saat mendaftar: ' . $e->getMessage()
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>