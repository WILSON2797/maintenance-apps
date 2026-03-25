<?php
session_start();
include '../php/config.php';

// Cek autentikasi
if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'User tidak terautentikasi']);
    exit();
}

// Ambil parameter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$part_name = isset($_GET['part_name']) ? trim($_GET['part_name']) : '';

// Jika request untuk mendapatkan UoM dari part tertentu
if (!empty($part_name)) {
    $sql = "SELECT uom FROM master_parts WHERE part_name = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $part_name);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode([
            'status' => 'success',
            'uom' => $row['uom']
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Part tidak ditemukan'
        ]);
    }
    
    $stmt->close();
    $conn->close();
    exit();
}

// Query dasar untuk dropdown
$sql = "SELECT part_name as id, part_name as text, uom FROM master_parts";

// Jika ada pencarian
if (!empty($search)) {
    $sql .= " WHERE part_name LIKE ?";
}

// Urutkan dan batasi
$sql .= " ORDER BY part_name LIMIT 100";

// Prepared statement
$stmt = $conn->prepare($sql);

// Bind parameter jika ada pencarian
if (!empty($search)) {
    $keyword = "%" . $search . "%";
    $stmt->bind_param("s", $keyword);
}

// Eksekusi
$stmt->execute();
$result = $stmt->get_result();

// Format data untuk Select2
$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = [
        'id' => $row['id'],
        'text' => $row['text'],
        'uom' => $row['uom']
    ];
}

// Return JSON
echo json_encode([
    'status' => 'success',
    'data' => $data
]);

// Tutup koneksi
$stmt->close();
$conn->close();
?>