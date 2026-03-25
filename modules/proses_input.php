<?php
session_start();
// Gunakan file conn yang sama
include '../php/config.php';

if (!isset($_SESSION['username'])) {
    die("Error: Anda harus login untuk mengakses halaman ini.");
}

// Validasi waktu input (08:00 - 17:00 WIB)
date_default_timezone_set('Asia/Jakarta'); // Set timezone ke WIB
$current_time = date('H:i'); // Format 24 jam (HH:MM)
$current_hour = (int)date('H'); // Ambil jam saja dalam integer

// Cek apakah sebelum jam 08:00
if ($current_hour < 8) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Anda Tidak Dapat Melakukan Submit Sebelum Pukul 08:00']);
    exit;
}

if ($current_hour >= 17) {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Batas penginputan Hanya Pukul 08:00 Sampai 17:00 WIB']);
    exit;
}

// Respons default
$response = [
    'status' => 'error',
    'message' => 'Terjadi kesalahan saat memproses data'
];

// Ambil data dari sesi
$nama = $_SESSION['nama'];
$username = $_SESSION['username'];
$nopol = $_SESSION['nopol'];
$region = $_SESSION['region'];


// Cek duplikat
$today = date('Y-m-d');
$sqlCheck = "SELECT COUNT(*) as count FROM data_inspection 
             WHERE username = ? AND DATE(create_at) = ?
             AND deleted_at IS NULL";
             
$stmtCheck = $conn->prepare($sqlCheck);
$stmtCheck->bind_param("ss", $username, $today);
$stmtCheck->execute();
$resultCheck = $stmtCheck->get_result();
$rowCheck = $resultCheck->fetch_assoc();
$stmtCheck->close();

if ($rowCheck['count'] > 0) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error', 
        'message' => 'Anda sudah melakukan input hari ini. Tidak bisa input duplikat.'
    ]);
    $conn->close();
    exit;
}
// ==================== END VALIDASI DUPLIKASI ====================

// Query untuk mengambil data dari register_unit
$sqlUnit = "SELECT merk, type, model, tahun_pembuatan FROM register_unit WHERE nopol = ?";
$stmt = $conn->prepare($sqlUnit);
$stmt->bind_param("s", $nopol);
$stmt->execute();
$result = $stmt->get_result();
$unitData = $result->fetch_assoc();
$stmt->close();

// ✅ PERBAIKAN: Handle string dan integer fields dengan benar
$merk = isset($unitData['merk']) ? $unitData['merk'] : '';
$type = isset($unitData['type']) ? $unitData['type'] : '';
$model = isset($unitData['model']) ? $unitData['model'] : '';

// Untuk integer field, jika kosong atau tidak valid, set ke 0
$tahun_pembuatan = (!empty($unitData['tahun_pembuatan']) && is_numeric($unitData['tahun_pembuatan'])) 
    ? (int)$unitData['tahun_pembuatan']
    : 0;

// Ambil data lain dari form
$tekanan_ban = $_POST['tekanan_ban'] ?? '';
$ban_depan_kiri = $_POST['ban_depan_kiri'] ?? '';
$ban_depan_kanan = $_POST['ban_depan_kanan'] ?? '';
$ban_belakang_kiri = $_POST['ban_belakang_kiri'] ?? '';
$ban_belakang_kanan = $_POST['ban_belakang_kanan'] ?? '';
$gantungan_rantai_ban_stip = $_POST['gantungan_rantai_ban_stip'] ?? '';
$ban_stip = $_POST['ban_stip'] ?? '';
$service_berkala = $_POST['service_berkala'] ?? '';
$oli_power_steering = $_POST['oli_power_steering'] ?? '';
$oli_gardan = $_POST['oli_gardan'] ?? '';
$minyak_rem = $_POST['minyak_rem'] ?? '';
$kondisi_battery_air_accu = $_POST['kondisi_battery_air_accu'] ?? '';
$tempratur_air_radiator = $_POST['tempratur_air_radiator'] ?? '';
$kanvas_kopling = $_POST['kanvas_kopling'] ?? '';
$kanvas_rem = $_POST['kanvas_rem'] ?? '';
$dinamo_start = $_POST['dinamo_start'] ?? '';
$body_samping_kanan = $_POST['body_samping_kanan'] ?? '';
$body_samping_kiri = $_POST['body_samping_kiri'] ?? '';
$body_depan = $_POST['body_depan'] ?? '';
$body_belakang = $_POST['body_belakang'] ?? '';
$kebersihan = $_POST['kebersihan'] ?? '';
$lampu = $_POST['lampu'] ?? '';
$wiper = $_POST['wiper'] ?? '';
$dongkrak = $_POST['dongkrak'] ?? '';
$kunci_roda = $_POST['kunci_roda'] ?? '';
$aspak = $_POST['aspak'] ?? '';
$safety_belt = $_POST['safety_belt'] ?? '';
$apar = $_POST['apar'] ?? '';
$p3k = $_POST['p3k'] ?? '';
$helm = $_POST['helm'] ?? '';
$rompi = $_POST['rompi'] ?? '';
$sepatu = $_POST['sepatu'] ?? '';
$segitiga = $_POST['segitiga'] ?? '';
$sim = $_POST['sim'] ?? '';
$stnk = $_POST['stnk'] ?? '';
$kir = $_POST['kir'] ?? '';
$ibm = $_POST['ibm'] ?? '';
$rekomendasi = $_POST['rekomendasi'] ?? '';

// Query untuk menyimpan data ke database menggunakan prepared statement
$sql = "INSERT INTO data_inspection (
    nama, region, nopol, merk, type, model, tahun_pembuatan, 
    tekanan_ban, ban_depan_kiri, ban_depan_kanan, ban_belakang_kiri, ban_belakang_kanan, 
    gantungan_rantai_ban_stip, ban_stip, service_berkala, oli_power_steering, oli_gardan, 
    minyak_rem, kondisi_battery_air_accu, tempratur_air_radiator, kanvas_kopling, kanvas_rem, 
    dinamo_start, body_samping_kanan, body_samping_kiri, body_depan, body_belakang, 
    kebersihan, lampu, wiper, dongkrak, kunci_roda, aspak, safety_belt, apar, p3k, helm, 
    rompi, sepatu, segitiga, sim, stnk, kir, ibm, rekomendasi, username
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmtInsert = $conn->prepare($sql);

if ($stmtInsert === false) {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error',
        'message' => 'Error preparing statement: ' . $conn->error
    ]);
    $conn->close();
    exit;
}

// ✅ PERBAIKAN: Ubah type hint untuk tahun_pembuatan dari 's' ke 'i' (integer)
$stmtInsert->bind_param("ssssssisssssssssssssssssssssssssssssssssssssss",
    $nama, $region, $nopol, $merk, $type, $model, $tahun_pembuatan,
    $tekanan_ban, $ban_depan_kiri, $ban_depan_kanan, $ban_belakang_kiri, $ban_belakang_kanan,
    $gantungan_rantai_ban_stip, $ban_stip, $service_berkala, $oli_power_steering, $oli_gardan,
    $minyak_rem, $kondisi_battery_air_accu, $tempratur_air_radiator, $kanvas_kopling, $kanvas_rem,
    $dinamo_start, $body_samping_kanan, $body_samping_kiri, $body_depan, $body_belakang,
    $kebersihan, $lampu, $wiper, $dongkrak, $kunci_roda, $aspak, $safety_belt, $apar,
    $p3k, $helm, $rompi, $sepatu, $segitiga, $sim, $stnk, $kir, $ibm, $rekomendasi, $username
);

if ($stmtInsert->execute()) {
    $response['status'] = 'success';
    $response['message'] = 'Data berhasil disimpan';
} else {
    $response['message'] = "Error: " . $stmtInsert->error;
}

$stmtInsert->close();

// Tutup conn
$conn->close();

// Kirim response dalam format JSON
header('Content-Type: application/json');
echo json_encode($response);
?>