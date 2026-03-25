<?php
include '../php/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nopol = $_POST['nopol'];
    $merk = $_POST['merk'];
    $type = $_POST['type'];
    $model = $_POST['model'];
    $tahun_pembuatan = $_POST['tahun_pembuatan'];
    $date_kir = $_POST['date_kir'];
    $date_stnk = $_POST['date_stnk'];
    $date_tax = $_POST['date_tax'];
    $service_interval_km = $_POST['service_interval_km'];

    try {
    
        $check_stmt = $conn->prepare("SELECT COUNT(*) FROM register_unit WHERE nopol = ?");
        $check_stmt->bind_param("s", $nopol);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $count = $check_result->fetch_row()[0];
        $check_stmt->close();

        if ($count > 0) {
            throw new Exception("Nopol $nopol sudah terdaftar!");
        }

        // Insert ke master_sku
        $sql = "INSERT INTO register_unit (nopol, merk, type, model, tahun_pembuatan , date_kir , date_stnk, date_tax, service_interval_km) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssisssi", $nopol, $merk, $type, $model, $tahun_pembuatan, $date_kir, $date_stnk, $date_tax, $service_interval_km);
        $stmt->execute();

        echo json_encode([
            'status' => 'success',
            'message' => 'Unit berhasil ditambahkan!'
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