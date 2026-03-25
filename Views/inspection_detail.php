<?php
session_start();
require_once dirname(__DIR__) . '/php/config.php';

if (!isset($_SESSION['username'])) {
    echo '<div class="alert alert-danger text-center">Sesi habis. Silakan login ulang.</div>';
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo '<div class="alert alert-danger text-center">ID tidak valid.</div>';
    exit();
}

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT * FROM data_inspection WHERE id = ? AND deleted_at IS NULL");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$data = $result->fetch_assoc()) {
    echo '<div class="alert alert-danger text-center">Data tidak ditemukan!</div>';
    exit();
}

$tanggal = date('d F Y - H:i', strtotime($data['date_time']));
?>

<div class="container-fluid py-4">

    <!-- Header + Tombol PDF & Print -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="text-primary mb-1">
                <i class="fas fa-clipboard-check me-2"></i>
                Detail Inspeksi Kendaraan
            </h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="#" class="spa-link" data-page="inspection">Inspection</a></li>
                    <li class="breadcrumb-item active">Detail #<?= $id ?></li>
                </ol>
            </nav>
        </div>
        <div>
            <!-- <button onclick="generatePDF(<?= $id ?>)" class="btn btn-danger btn-lg shadow me-2">
                <i class="fas fa-file-pdf me-2"></i> Download PDF
            </button> -->
            <button onclick="window.open('generate_pdf.php?id=<?= $id ?>', '_blank')" 
                    class="btn btn-danger btn-lg shadow me-2">
                <i class="fas fa-file-pdf me-2"></i> Download PDF
            </button>
        </div>
    </div>

    <!-- Card Utama -->
    <div class="card shadow-lg border-0 mb-4">
        <div class="card-header bg-primary text-white py-4">
            <div class="row align-items-center">
                <div class="col">
                    <h3 class="mb-0 text-white"><?= strtoupper($data['nopol']) ?></h3>
                    <p class="mb-0 opacity-90"><?= htmlspecialchars($data['merk']) ?> <?= htmlspecialchars($data['type']) ?> • <?= htmlspecialchars($data['model']) ?></p>
                </div>
                <div class="col-auto text-end">
                    <h5 class="mb-0">Tanggal: <?= $tanggal ?> WIB</h5>
                    <small>Oleh: <?= htmlspecialchars($data['nama']) ?></small>
                </div>
            </div>
        </div>

        <div class="card-body p-5">

            <!-- Info Driver & Kendaraan -->
            <div class="row g-4 mb-5">
                <div class="col-lg-6">
                    <div class="card border-start border-primary border-5 shadow-sm">
                        <div class="card-body">
                            <h5 class="text-primary"><i class="fas fa-user-tie me-2"></i> Driver</h5>
                            <hr>
                            <p><strong>Nama:</strong> <?= htmlspecialchars($data['nama']) ?></p>
                            <p><strong>Region:</strong> <?= htmlspecialchars($data['region']) ?></span></p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card border-start border-success border-5 shadow-sm">
                        <div class="card-body">
                            <h5 class="text-success"><i class="fas fa-truck me-2"></i> Kendaraan</h5>
                            <hr>
                            <p><strong>No. Polisi:</strong> <span class="text-danger fs-5"><?= htmlspecialchars($data['nopol']) ?></span></p>
                            <p><strong>Merk / Type:</strong> <?= htmlspecialchars($data['merk']) ?> / <?= htmlspecialchars($data['type']) ?></p>
                            <p><strong>Tahun:</strong> <?= $data['tahun_pembuatan'] ?: '-' ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hasil Inspeksi -->
            <h4 class="text-primary mb-4"><i class="fas fa-list-check me-2"></i> Hasil Pemeriksaan Lengkap</h4>
            <div class="row g-4">
                <?php
                $items = [
                    "Tekanan Ban" => $data['tekanan_ban'],
                    "Ban Depan Kiri" => $data['ban_depan_kiri'],
                    "Ban Depan Kanan" => $data['ban_depan_kanan'],
                    "Ban Belakang Kiri" => $data['ban_belakang_kiri'],
                    "Ban Belakang Kanan" => $data['ban_belakang_kanan'],
                    "Ban Stip" => $data['ban_stip'],
                    "Service Berkala" => $data['service_berkala'],
                    "Oli Power Steering" => $data['oli_power_steering'],
                    "Oli Gardan" => $data['oli_gardan'],
                    "Minyak Rem" => $data['minyak_rem'],
                    "Battery & Air Accu" => $data['kondisi_battery_air_accu'],
                    "Air Radiator" => $data['tempratur_air_radiator'],
                    "Kanvas Kopling" => $data['kanvas_kopling'],
                    "Kanvas Rem" => $data['kanvas_rem'],
                    "Lampu-Lampu" => $data['lampu'],
                    "Wiper" => $data['wiper'],
                    "Kebersihan" => $data['kebersihan'],
                    "Dongkrak" => $data['dongkrak'],
                    "Kunci Roda" => $data['kunci_roda'],
                    "APAR" => $data['apar'],
                    "P3K" => $data['p3k'],
                    "Helm" => $data['helm'],
                    "Rompi" => $data['rompi'],
                    "Sepatu Safety" => $data['sepatu'],
                    "Segitiga Pengaman" => $data['segitiga'],
                    "SIM" => $data['sim'],
                    "STNK" => $data['stnk'],
                ];

                foreach ($items as $label => $value):
                    if (strpos($value, 'Baik') !== false || strpos($value, 'Ada') !== false || $value === 'Sudah Service') {
                        // $class = 'bg-success bg-opacity-10 border-success';
                        $icon = '<i class="fas fa-check-circle text-success"></i>';
                    } elseif (strpos($value, 'Kurang') !== false || strpos($value, 'Belum') !== false || strpos($value, 'Kadaluarsa') !== false) {
                        // $class = 'bg-warning bg-opacity-10 border-warning';
                        $icon = '<i class="fas fa-check-circle text-success"></i></i>';
                    } else {
                        // $class = 'bg-danger bg-opacity-10 border-danger';
                        $icon = '<i class="fas fa-check-circle text-success"></i></i>';
                    }
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card <?= $class ?> border-start border-4 shadow-sm h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="me-3 fs-2"><?= $icon ?></div>
                                <div>
                                    <h6 class="mb-1"><?= $label ?></h6>
                                    <p class="mb-0 fw-bold"><?= htmlspecialchars($value) ?: '<em class="text-muted">Tidak diisi</em>' ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Rekomendasi -->
            <?php if (!empty($data['rekomendasi'])): ?>
            <div class="mt-5 p-4 bg-light bg-opacity-10 border border-danger rounded">
                <h4 class="text-danger"><i class="fas fa-exclamation-triangle me-2"></i> Rekomendasi</h4>
                <div class="bg-white p-4 rounded">
                    <p class="fs-5 mb-0"><?= nl2br(htmlspecialchars($data['rekomendasi'])) ?></p>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- HANYA STYLE PRINT — TIDAK ADA JS SAMA SEKALI -->
<style>
    @media print {
    .sidenav, .topnav, .mobile-footer-nav, #sidebarToggle, button { 
        display: none !important; 
    }
    body { 
        background: white !important; 
        padding: 0 !important; 
    }
    .container-fluid { 
        max-width: none !important; 
        padding: 10mm !important; 
    }
}
</style>