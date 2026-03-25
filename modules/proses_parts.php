<?php
session_start();
require_once '../php/config.php';

// Set header JSON
header('Content-Type: application/json');

// Cek apakah pengguna sudah login
if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Akses tidak diizinkan']);
    exit;
}

// Tangani request POST untuk menambah part baru
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data dari POST
    $part_name = trim($_POST['part_name'] ?? '');
    $uom = trim($_POST['uom'] ?? '');
    
    // Validasi input
    if (empty($part_name) || empty($uom)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Semua kolom wajib diisi']);
        exit;
    }
    
    try {
        // Cek apakah part sudah ada
        $check_query = "SELECT COUNT(*) FROM master_parts WHERE part_name = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("s", $part_name);
        $check_stmt->execute();
        $check_stmt->bind_result($count);
        $check_stmt->fetch();
        $check_stmt->close();
        
        if ($count > 0) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Part sudah ada']);
            exit;
        }
        
        // Simpan data part baru
        $insert_query = "INSERT INTO master_parts (part_name, uom) VALUES (?, ?)";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param("ss", $part_name, $uom);
        
        if ($insert_stmt->execute()) {
            http_response_code(200);
            echo json_encode(['status' => 'success', 'message' => 'Part berhasil ditambahkan']);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan data']);
        }
        
        $insert_stmt->close();
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Kesalahan server: ' . $e->getMessage()]);
    }
    
    $conn->close();
    exit;
}

// Tangani request GET untuk mengambil data parts
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        // PERBAIKAN: Tambahkan kolom id untuk keperluan edit/delete
        $query = "SELECT id, part_name, uom FROM master_parts ORDER BY part_name ASC";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $parts = [];
        while ($row = $result->fetch_assoc()) {
            $parts[] = $row;
        }
        
        http_response_code(200);
        echo json_encode(['status' => 'success', 'data' => $parts]);
        $stmt->close();
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Kesalahan server: ' . $e->getMessage()]);
    }
    
    $conn->close();
    exit;
}

// Method tidak diizinkan
http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Method tidak diizinkan']);
$conn->close();
?>