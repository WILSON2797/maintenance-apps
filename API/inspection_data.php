<?php
session_start();
include '../php/config.php';

// Set header keamanan
header('Content-Type: application/json');

// Cek apakah user sudah login
if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'User tidak terautentikasi']);
    exit();
}

// Ambil data dari session
$nama = $_SESSION['nama'];
$username = $_SESSION['username'];
$role = $_SESSION['role'];

// Siapkan query berdasarkan role
if ($role == 'admin') {
    $query = "SELECT * FROM data_inspection WHERE deleted_at IS NULL ORDER BY date_time ASC";
    $stmt = $conn->prepare($query);
} else {
    // PERBAIKAN: Gunakan placeholder ? untuk prepared statement
    $query = "SELECT * FROM data_inspection WHERE username = ? AND deleted_at IS NULL ORDER BY date_time ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username); 
}

// Eksekusi query
$stmt->execute();
$result = $stmt->get_result();

// Siapkan array untuk menyimpan data
$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

// Tutup statement dan koneksi database
$stmt->close();
$conn->close();

// Kirim data sebagai JSON
echo json_encode(['status' => 'success', 'data' => $data],
JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>