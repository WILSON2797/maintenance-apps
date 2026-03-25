<?php
session_start();
if (!isset($_SESSION['username'])) {
    die("Error: Anda harus login untuk mengakses halaman ini.");
}

// Sertakan file conn
include '../php/config.php';

// Ambil user_id dari session
$username = $_SESSION['username'];
$role = $_SESSION['role'];

// Gunakan PhpSpreadsheet untuk membuat file XLSX
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Shared\Date;

// Buat objek spreadsheet baru
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Vehicle Inspection Report');

// Query untuk mengambil data
if ($role == 'admin') {
    $query = "SELECT * FROM data_inspection WHERE deleted_at IS NULL ORDER BY date_time ASC, id ASC";
} else {
    $query = "SELECT * FROM data_inspection WHERE username = '$username' AND deleted_at IS NULL ORDER BY date_time ASC, id ASC";
}
$result = $conn->query($query);

// Definisikan header kolom
$headers = [
    'No', 'Date Inspection', 'Time', 'Nama Driver', 'Region', 'No Polisi', 
    'Merk', 'Type', 'Model', 'Tahun', 'Tekanan Ban', 
    'Ban Depan Kiri', 'Ban Depan Kanan', 'Ban Belakang Kiri', 'Ban Belakang Kanan',
    'Gantungan & Rantai Ban Stip', 'Ban Stip', 'Service Berkala', 'Oli Power Steering',
    'Oli Gardan', 'Minyak Rem', 'Kondisi Battery & Air Accu', 'Tempratur & Air Radiator',
    'Kanvas Kopling', 'Kanvas Rem', 'Dinamo Start', 'Body Samping Kanan (Hidrolik)',
    'Body Samping Kiri (Hidrolik)', 'Body Depan & Atas (Cabin, Kebocoran)', 
    'Body Belakang (Engsel, Gembok)', 'Kebersihan', 'Lampu Utama', 
    'Motor Wiper, Karet Wiper & Air Wiper', 'Dongkrak', 'Kunci Roda', 'Aspak',
    'Safety Belt', 'Apar', 'P3K', 'Helm', 'Rompi', 'Sepatu Safety',
    'Segitiga Pengaman', 'Sim', 'Stnk', 'Kir', 'Ibm', 'Rekomendasi Isian'
];

// Tulis header ke spreadsheet
$column = 'A';
foreach ($headers as $header) {
    $sheet->setCellValue($column . '1', $header);
    $column++;
}

// Format header
$headerStyle = [
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF'],
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '000080'], // navy blue
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER,
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000'],
        ],
    ],
];

$lastColumn = 'AV'; // Kolom terakhir
$sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray($headerStyle);

// Aktifkan filter otomatis untuk header (A1:AV1)
$sheet->setAutoFilter('A1:' . $lastColumn . '1');

// Tulis data ke spreadsheet
if ($result->num_rows > 0) {
    $row = 2;
    $no = 1;
    while ($data = $result->fetch_assoc()) {
        // Memisahkan date_time menjadi tanggal dan jam
        $dateTime = new DateTime($data['date_time']);
        $excelDate = Date::PHPToExcel($dateTime); // Konversi ke format tanggal Excel
        $time = $dateTime->format('H:i:s');

        $sheet->setCellValue('A' . $row, $no++);
        $sheet->setCellValue('B' . $row, $excelDate); // Simpan sebagai tanggal Excel
        $sheet->getStyle('B' . $row)->getNumberFormat()->setFormatCode('dd-mmm-yy'); // Format tampilan: 24-Mar-25
        $sheet->setCellValue('C' . $row, $time); // Hanya jam
        $sheet->setCellValue('D' . $row, $data['nama']);
        $sheet->setCellValue('E' . $row, $data['region']);
        $sheet->setCellValue('F' . $row, $data['nopol']);
        $sheet->setCellValue('G' . $row, $data['merk']);
        $sheet->setCellValue('H' . $row, $data['type']);
        $sheet->setCellValue('I' . $row, $data['model']);
        $sheet->setCellValue('J' . $row, $data['tahun_pembuatan']);
        $sheet->setCellValue('K' . $row, $data['tekanan_ban']);
        $sheet->setCellValue('L' . $row, $data['ban_depan_kiri']);
        $sheet->setCellValue('M' . $row, $data['ban_depan_kanan']);
        $sheet->setCellValue('N' . $row, $data['ban_belakang_kiri']);
        $sheet->setCellValue('O' . $row, $data['ban_belakang_kanan']);
        $sheet->setCellValue('P' . $row, $data['gantungan_rantai_ban_stip']);
        $sheet->setCellValue('Q' . $row, $data['ban_stip']);
        $sheet->setCellValue('R' . $row, $data['service_berkala']);
        $sheet->setCellValue('S' . $row, $data['oli_power_steering']);
        $sheet->setCellValue('T' . $row, $data['oli_gardan']);
        $sheet->setCellValue('U' . $row, $data['minyak_rem']);
        $sheet->setCellValue('V' . $row, $data['kondisi_battery_air_accu']);
        $sheet->setCellValue('W' . $row, $data['tempratur_air_radiator']);
        $sheet->setCellValue('X' . $row, $data['kanvas_kopling']);
        $sheet->setCellValue('Y' . $row, $data['kanvas_rem']);
        $sheet->setCellValue('Z' . $row, $data['dinamo_start']);
        $sheet->setCellValue('AA' . $row, $data['body_samping_kanan']);
        $sheet->setCellValue('AB' . $row, $data['body_samping_kiri']);
        $sheet->setCellValue('AC' . $row, $data['body_depan']);
        $sheet->setCellValue('AD' . $row, $data['body_belakang']);
        $sheet->setCellValue('AE' . $row, $data['kebersihan']);
        $sheet->setCellValue('AF' . $row, $data['lampu']);
        $sheet->setCellValue('AG' . $row, $data['wiper']);
        $sheet->setCellValue('AH' . $row, $data['dongkrak']);
        $sheet->setCellValue('AI' . $row, $data['kunci_roda']);
        $sheet->setCellValue('AJ' . $row, $data['aspak']);
        $sheet->setCellValue('AK' . $row, $data['safety_belt']);
        $sheet->setCellValue('AL' . $row, $data['apar']);
        $sheet->setCellValue('AM' . $row, $data['p3k']);
        $sheet->setCellValue('AN' . $row, $data['helm']);
        $sheet->setCellValue('AO' . $row, $data['rompi']);
        $sheet->setCellValue('AP' . $row, $data['sepatu']);
        $sheet->setCellValue('AQ' . $row, $data['segitiga']);
        $sheet->setCellValue('AR' . $row, $data['sim']);
        $sheet->setCellValue('AS' . $row, $data['stnk']);
        $sheet->setCellValue('AT' . $row, $data['kir']);
        $sheet->setCellValue('AU' . $row, $data['ibm']);
        $sheet->setCellValue('AV' . $row, $data['rekomendasi']);
        
        $row++;
    }
    
    // Styling untuk data (border)
    $dataStyle = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['rgb' => '000000'],
            ],
        ],
    ];
    
    $sheet->getStyle('A2:' . $lastColumn . ($row - 1))->applyFromArray($dataStyle);

    // Styling untuk rata tengah pada kolom J sampai AU
    $centerStyle = [
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
        ],
    ];
    
    // Terapkan rata tengah untuk kolom J sampai AU, mulai dari baris 2 hingga baris terakhir
    $sheet->getStyle('J2:AU' . ($row - 1))->applyFromArray($centerStyle);
    $sheet->getStyle('A2:C' . ($row - 1))->applyFromArray($centerStyle);
}

// Mengatur lebar kolom secara manual berdasarkan header
$columnWidths = [
    'A' => 6,     // No
    'B' => 19,    // Date Time Inspection (hanya tanggal)
    'C' => 10,    // Time (hanya jam)
    'D' => 30,    // Nama Driver
    'E' => 12,    // Region
    'F' => 12,    // No Polisi
    'G' => 15,    // Merk
    'H' => 15,    // Type
    'I' => 15,    // Model
    'J' => 8,     // Tahun
    'K' => 12,    // Tekanan Ban
    'L' => 28,    // Ban Depan Kiri
    'M' => 28,    // Ban Depan Kanan
    'N' => 28,    // Ban Belakang Kiri
    'O' => 28,    // Ban Belakang Kanan
    'P' => 27,    // Gantungan & Rantai Ban Stip
    'Q' => 11,    // Ban Stip
    'R' => 30,    // Service Berkala
    'S' => 18,    // Oli Power Steering
    'T' => 23,    // Oli Gardan
    'U' => 12,    // Minyak Rem
    'V' => 24,    // Kondisi Battery & Air Accu
    'W' => 23,    // Tempratur & Air Radiator
    'X' => 15,    // Kanvas Kopling
    'Y' => 23,    // Kanvas Rem
    'Z' => 23,    // Dinamo Start
    'AA' => 30,   // Body Samping Kanan
    'AB' => 30,   // Body Samping Kiri
    'AC' => 30,   // Body Depan
    'AD' => 30,   // Body Belakang
    'AE' => 12,   // Kebersihan
    'AF' => 23,   // Lampu
    'AG' => 36,   // Wiper
    'AH' => 25,   // Dongkrak
    'AI' => 23,   // Kunci Roda
    'AJ' => 10,   // Aspak
    'AK' => 23,   // Safety Belt
    'AL' => 25,   // Apar
    'AM' => 25,   // P3K
    'AN' => 25,   // Helm
    'AO' => 25,   // Rompi
    'AP' => 25,   // Sepatu Safety
    'AQ' => 25,   // Segitiga Pengaman
    'AR' => 20,   // Sim
    'AS' => 20,   // Stnk
    'AT' => 20,   // Kir
    'AU' => 10,   // Ibm
    'AV' => 60,   // Rekomendasi Isian
];

// Terapkan lebar kolom yang telah didefinisikan
foreach ($columnWidths as $column => $width) {
    $sheet->getColumnDimension($column)->setAutoSize(false);
    $sheet->getColumnDimension($column)->setWidth($width);
}

// Freeze Column D (kolom A, B, C akan tetap terlihat saat scroll)
$sheet->freezePane('E2');

// Set header untuk download
ob_clean(); // Bersihkan buffer output untuk mencegah korupsi file
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="Report_Vehicle_Inspection_' . date('Y-m-d') . '.xlsx"');
header('Cache-Control: max-age=0');

// Output file
try {
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
} catch (Exception $e) {
    die("Error saat menyimpan file: " . $e->getMessage());
}

// Tutup conn
$conn->close();
exit;
?>

