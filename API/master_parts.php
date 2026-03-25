<?php
session_start();
include '../php/config.php';

// cek user apakah sudah login
if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'message' => 'User tidak terautentikasi']);
    exit();
}

// ambil parameter pencarian dari AJAX
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// query dasar
$sql = "SELECT part_name, uom FROM master_parts";

// jika ada keyword pencarian
if (!empty($search)) {
    $sql .= " WHERE part_name LIKE ?";
}

// urutkan & batasi data
$sql .= " ORDER BY part_name LIMIT 100";

// prepared statement
$stmt = $conn->prepare($sql);

// jika menggunakan pencarian → bind parameter
if (!empty($search)) {
    $keyword = "%" . $search . "%";
    $stmt->bind_param("s", $keyword);
}

// eksekusi
$stmt->execute();
$result = $stmt->get_result();

// hasil ke array
$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

// tampilkan sebagai JSON
echo json_encode($data);

// tutup koneksi
$stmt->close();
$conn->close();
?>
