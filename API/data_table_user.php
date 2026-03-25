<?php
session_start();

// Periksa apakah pengguna adalah admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Akses ditolak']);
    exit;
}

// Include file konfigurasi database
require_once '../php/config.php';

try {
    // Query untuk mengambil semua data user termasuk is_active
    $query = "SELECT id, nama, username, nopol, region, role, is_active FROM data_username";
    
    // Siapkan dan jalankan query menggunakan PDO
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Sanitasi data untuk mencegah XSS
    $sanitized_users = [];
    foreach ($users as $user) {
        $sanitized_users[] = [
            'id' => $user['id'],
            'nama' => htmlspecialchars($user['nama'], ENT_QUOTES, 'UTF-8'),
            'username' => htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'),
            'nopol' => htmlspecialchars($user['nopol'], ENT_QUOTES, 'UTF-8'),
            'region' => htmlspecialchars($user['region'], ENT_QUOTES, 'UTF-8'),
            'role' => htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8'),
            'is_active' => (int)$user['is_active'] // Convert to integer
        ];
    }

    // Kembalikan data dalam format yang diharapkan DataTables
    header('Content-Type: application/json');
    echo json_encode([
        'data' => $sanitized_users
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal mengambil data: ' . $e->getMessage()]);
    exit;
}
?>