<?php
include '../php/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    $nopol = $_POST['nopol'];
    $merk = $_POST['merk'];
    $type = $_POST['type'];
    $model = $_POST['model'];
    $tahun_pembuatan = $_POST['tahun_pembuatan'];
    $region = $_POST['region'];
    $date_kir = $_POST['date_kir'];
    $date_stnk = $_POST['date_stnk'];
    $date_tax = $_POST['date_tax'];
    $service_interval_km = $_POST['service_interval_km'];

    try {
        // Cek apakah nopol sudah digunakan oleh unit lain
        $check_stmt = $conn->prepare("SELECT COUNT(*) FROM register_unit WHERE nopol = ? AND id != ?");
        $check_stmt->bind_param("si", $nopol, $id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $count = $check_result->fetch_row()[0];
        $check_stmt->close();

        if ($count > 0) {
            throw new Exception("Nopol $nopol sudah digunakan oleh unit lain!");
        }

        // Update data unit
        $sql = "UPDATE register_unit SET 
                nopol = ?, 
                merk = ?, 
                type = ?, 
                model = ?, 
                tahun_pembuatan = ?, 
                region = ?,
                date_kir = ?, 
                date_stnk = ?, 
                date_tax = ?,
                service_interval_km = ? 
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssissssii", $nopol, $merk, $type, $model, $tahun_pembuatan, $region, $date_kir, $date_stnk, $date_tax, $service_interval_km, $id);
        
        if (!$stmt->execute()) {
            throw new Exception("Gagal mengupdate data: " . $stmt->error);
        }

        if ($stmt->affected_rows === 0) {
            throw new Exception("Data tidak ditemukan atau tidak ada perubahan!");
        }
        
        $stmt->close();

        echo json_encode([
            'status' => 'success',
            'message' => 'Unit berhasil diupdate!'
        ]);
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Method Not Allowed'
    ]);
}

$conn->close();
?>