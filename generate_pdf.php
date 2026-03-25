<?php
session_start();
require_once 'php/config.php';
require_once 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Cek login
if (!isset($_SESSION['username'])) {
    die("Akses ditolak");
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID tidak valid");
}

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT * FROM data_inspection WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
if (!$data) {
    die("Data tidak ditemukan");
}

$tanggal = date('d F Y - H:i', strtotime($data['date_time']));

// All items in one array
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

ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Inspeksi <?= htmlspecialchars($data['nopol']) ?></title>
    <style>
        @page {
            margin: 8mm;
            size: A4 portrait;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8pt;
            line-height: 1.3;
            color: #2c3e50;
        }
        
        .container {
            width: 100%;
            max-width: 195mm;
            margin: 0 auto;
        }
        
        /* Header */
        .header {
            /* background: #f8f9fa; */
            color: #2c3e50;
            padding: 12px 15px;
            border-radius: 6px 6px 0 0;
            margin-bottom: 8px;
        }
        
        .header-title {
            font-size: 14pt;
            font-weight: bold;
            text-align: center;
            margin-bottom: 4px;
            letter-spacing: 0.5px;
        }
        
        .header-subtitle {
            font-size: 11pt;
            text-align: center;
            font-weight: bold;
            margin-bottom: 3px;
        }
        
        .header-info {
            font-size: 8pt;
            text-align: center;
            opacity: 0.95;
        }
        
        /* Info Cards - Side by Side */
        .info-wrapper {
            display: table;
            width: 100%;
            margin-bottom: 8px;
        }
        
        .info-card {
            display: table-cell;
            width: 50%;
            /* background: #f8f9fa; */
            padding: 8px 10px;
            vertical-align: top;
        }
        
        .info-card:first-child {
            border-right: 2px solid white;
            border-radius: 6px 0 0 6px;
            border-left: 1px solid #667eea;
        }
        
        .info-card:last-child {
            border-radius: 0 6px 6px 0;
            border-left: 1px solid #28a745;
        }
        
        .card-title {
            font-size: 9pt;
            font-weight: bold;
            margin-bottom: 5px;
            color: #667eea;
        }
        
        .info-card:last-child .card-title {
            color: #28a745;
        }
        
        .info-row {
            font-size: 8pt;
            margin: 3px 0;
        }
        
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 65px;
        }
        
        .badge {
            background: #667eea;
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 7.5pt;
            display: inline-block;
        }
        
        .nopol {
            color: #dc3545;
            font-weight: bold;
            font-size: 9pt;
        }
        
        /* Section Title */
        .section-title {
            background: #667eea;
            color: white;
            font-size: 10pt;
            font-weight: bold;
            padding: 6px 12px;
            margin: 8px 0 6px 0;
            border-radius: 4px;
        }
        
        /* Items Grid - 3 Columns */
        .items-grid {
            display: table;
            width: 100%;
            border-spacing: 4px;
        }
        
        .items-row {
            display: table-row;
        }
        
        .item-cell {
            display: table-cell;
            width: 33.33%;
            vertical-align: top;
        }
        
        .item-box {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 4px;
            padding: 6px 8px;
            margin-bottom: 4px;
            border-left: 1px solid #28a745;
            min-height: 42px;
            display: flex;
            align-items: center;
        }
        
        .item-box.status-good {
            border-left-color: #28a745;
            background: rgba(40, 167, 69, 0.03);
        }
        
        .item-box.status-warning {
            border-left-color: #ffc107;
            background: rgba(255, 193, 7, 0.03);
        }
        
        .item-box.status-danger {
            border-left-color: #dc3545;
            background: rgba(220, 53, 69, 0.03);
        }
        
        .item-icon {
            font-size: 11pt;
            font-weight: bold;
            margin-right: 6px;
            min-width: 16px;
            text-align: left;
        }
        
        .icon-good { color: #28a745; }
        .icon-warning { color: #ffc107; }
        .icon-danger { color: #dc3545; }
        
        .item-content {
            flex: 1;
        }
        
        .item-label {
            font-size: 7.5pt;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 2px;
            line-height: 1.2;
        }
        
        .item-value {
            font-size: 7pt;
            color: #5a6c7d;
            line-height: 1.2;
        }
        
        .text-muted {
            color: #95a5a6;
            font-style: italic;
        }
        
        /* Recommendation */
        .recommendation {
            background: #fff;
            border: 1px solid #dc3545;
            border-radius: 5px;
            padding: 8px 10px;
            margin-top: 8px;
        }
        
        .rec-title {
            color: #dc3545;
            font-size: 9pt;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .rec-content {
            background: white;
            padding: 6px 8px;
            border-radius: 3px;
            font-size: 7.5pt;
            line-height: 1.4;
            color: #2c3e50;
        }
        
        /* Footer */
        .footer {
            text-align: center;
            font-size: 6.5pt;
            color: #95a5a6;
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1px solid #e0e0e0;
        }

        @font-face {
            font-family: 'DejaVu Sans';
            src: url('/vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');
        }

        .item-icon {
            font-family: 'DejaVu Sans', Arial, sans-serif;
        }

    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-title">LAPORAN INSPEKSI KENDARAAN</div>
            <div class="header-subtitle"><?= strtoupper(htmlspecialchars($data['nopol'])) ?></div>
            <div class="header-info">
                <?= htmlspecialchars($data['merk']) ?> <?= htmlspecialchars($data['type']) ?> &bull; <?= htmlspecialchars($data['model']) ?> | 
                <?= $tanggal ?> WIB
            </div>
        </div>
        
        <!-- Info Cards -->
        <div class="info-wrapper">
            <div class="info-card">
                <div class="card-title">DRIVER</div>
                <div class="info-row">
                    <span class="info-label">Nama:</span>
                    <?= htmlspecialchars($data['nama']) ?>
                </div>
                <div class="info-row">
                    <span class="info-label">Region:</span>
                    <span class="white"><?= htmlspecialchars($data['region']) ?></span>
                </div>
            </div>
            
            <div class="info-card">
                <div class="card-title">KENDARAAN</div>
                <div class="info-row">
                    <span class="info-label">No. Polisi:</span>
                    <span class="nopol"><?= htmlspecialchars($data['nopol']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Merk / Type:</span>
                    <?= htmlspecialchars($data['merk']) ?> / <?= htmlspecialchars($data['type']) ?>
                </div>
                <div class="info-row">
                    <span class="info-label">Tahun:</span>
                    <?= $data['tahun_pembuatan'] ?: '-' ?>
                </div>
            </div>
        </div>
        
        <!-- Section Title -->
        <div class="section-title">HASIL PEMERIKSAAN LENGKAP</div>
        
        <!-- Items Grid -->
        <div class="items-grid">
            <?php
            $itemsArray = array_values($items);
            $labelsArray = array_keys($items);
            $totalItems = count($items);
            $rows = ceil($totalItems / 3);
            
            for ($row = 0; $row < $rows; $row++):
            ?>
            <div class="items-row">
                <?php for ($col = 0; $col < 3; $col++):
                    $index = $row * 3 + $col;
                    if ($index < $totalItems):
                        $label = $labelsArray[$index];
                        $value = $itemsArray[$index];
                        
                        // Determine status
                        $statusClass = 'status-good';
                        $icon = '&#10004;'; // ✔ checkmark
                        $iconClass = 'icon-good';
                        
                        if (strpos($value, 'Tidak') !== false || strpos($value, 'Belum') !== false) {
                            $statusClass = 'status-danger';
                            $icon = '&#10008;'; // ✘ cross
                            $iconClass = 'icon-danger';
                        } elseif (strpos($value, 'Kurang') !== false || strpos($value, 'Kadaluarsa') !== false) {
                            $statusClass = 'status-warning';
                            $icon = '&#9888;'; // ⚠ warning
                            $iconClass = 'icon-warning';
                        }
                        
                        $displayValue = $value ?: '<span class="text-muted">Tidak diisi</span>';
                ?>
                <div class="item-cell">
                    <div class="item-box <?= $statusClass ?>">
                        <div class="item-icon <?= $iconClass ?>"><?= $icon ?></div>
                        <div class="item-content">
                            <div class="item-label"><?= $label ?></div>
                            <div class="item-value"><?= $displayValue ?></div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="item-cell"></div>
                <?php endif; ?>
                <?php endfor; ?>
            </div>
            <?php endfor; ?>
        </div>
        
        <!-- Recommendation -->
        <?php if (!empty($data['rekomendasi'])): ?>
        <div class="recommendation">
            <div class="rec-title">REKOMENDASI</div>
            <div class="rec-content">
                <?= nl2br(htmlspecialchars($data['rekomendasi'])) ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Footer -->
        <div class="footer">
            Dokumen ini digenerate secara otomatis pada <?= date('d F Y H:i:s') ?> WIB
        </div>
    </div>
</body>
</html>
<?php
$html = ob_get_clean();

$options = new Options();
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'Arial');
$options->set('isHtml5ParserEnabled', true);
$options->set('isFontSubsettingEnabled', true);
$options->set('defaultPaperSize', 'A4');
$options->set('defaultPaperOrientation', 'portrait');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = "Laporan_Inspeksi_" . str_replace(' ', '_', $data['nopol']) . "_" . date('Ymd') . ".pdf";
$dompdf->stream($filename, ['Attachment' => true]);
?>