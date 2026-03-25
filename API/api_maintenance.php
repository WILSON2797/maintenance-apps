<?php
// API/api_maintenance.php
// Error handling untuk production
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Tangkap semua error
try {
    session_start();
    
    // Cek config file ada atau tidak
    if (!file_exists('../php/config.php')) {
        throw new Exception('Config file not found');
    }
    
    require_once '../php/config.php';
    
    // Cek koneksi database
    if (!isset($conn)) {
        throw new Exception('Database connection not initialized');
    }
    
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }
    
    // Cek session
    if (!isset($_SESSION['username'])) {
        http_response_code(401);
        throw new Exception('Unauthorized - Please login first');
    }
    
    header('Content-Type: application/json');
    
    $action = $_GET['action'] ?? '';
    
    if ($action === 'riwayat') {
        $sql = "(
            SELECT 
                id, no_transaksi, service_date, nopol, 'Service Berkala' AS jenis,
                odometer, next_service_km, part_name, qty, uom, notes, created_at
            FROM service_berkala
        ) UNION ALL (
            SELECT 
                id, no_transaksi, service_date, nopol, 'Pergantian Sparepart' AS jenis,
                odometer, NULL AS next_service_km, part_name, qty, uom, notes, created_at
            FROM pergantian_sparepart
        ) ORDER BY service_date DESC, created_at DESC";
        
    } elseif ($action === 'berkala') {
        $sql = "SELECT *, 'Service Berkala' AS jenis FROM service_berkala ORDER BY service_date DESC";
        
    } elseif ($action === 'pergantian') {
        $sql = "SELECT *, 'Pergantian Sparepart' AS jenis FROM pergantian_sparepart ORDER BY service_date DESC";
        
    } else {
        throw new Exception('Action tidak valid');
    }
    
    $result = mysqli_query($conn, $sql);
    
    if (!$result) {
        throw new Exception('Query error: ' . mysqli_error($conn));
    }
    
    $data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['service_date'] = date('d-m-Y', strtotime($row['service_date']));
        $row['qty'] = number_format((float)$row['qty'], 2, '.', '');
        $row['notes'] = $row['notes'] ?: '-';
        $data[] = $row;
    }
    
    echo json_encode(['data' => $data]);
    
} catch (Exception $e) {
    // Log error ke file
    error_log("API Error: " . $e->getMessage());
    
    // Return JSON error
    http_response_code(500);
    echo json_encode([
        'status' => 'error', 
        'message' => $e->getMessage()
    ]);
}

exit;
?>