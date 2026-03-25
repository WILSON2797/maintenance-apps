<?php
// vehicle_reminder_notification.php - Cronjob untuk notifikasi kendaraan Warning & Expired

echo "Script reminder notification dimulai: " . date('Y-m-d H:i:s') . "\n";

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/reminder_error.log');

// Cek dan buat folder logs/temp
$log_dir = __DIR__ . '/logs';
$temp_dir = __DIR__ . '/temp';
if (!is_dir($log_dir)) mkdir($log_dir, 0755, true);
if (!is_dir($temp_dir)) mkdir($temp_dir, 0755, true);

ob_start();

// Load dependencies
require __DIR__ . '/../vendor/autoload.php';
include __DIR__ . '/../php/config.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Load config email
$email_config = include __DIR__ . '/email_config.php';
if (!$email_config || !is_array($email_config)) {
    echo "Config email tidak valid!\n";
    exit(1);
}

date_default_timezone_set($email_config['content']['timezone'] ?? 'Asia/Jakarta');

// Log function
function writeLog($message) {
    $log_file = __DIR__ . '/logs/vehicle_reminder.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] $message\n";
    file_put_contents($log_file, $log_message, FILE_APPEND | LOCK_EX);
    echo $log_message;
}

// Fungsi untuk menghitung status - HANYA WARNING (<=14 hari) dan EXPIRED
function getStatus($date) {
    if (empty($date) || $date == '-' || $date == '0000-00-00') {
        return 'No Data';
    }
    
    $today = new DateTime();
    $today->setTime(0, 0, 0);
    $expDate = new DateTime($date);
    $expDate->setTime(0, 0, 0);
    
    $diff = $today->diff($expDate);
    $diffDays = (int)$diff->format('%r%a');
    
    if ($diffDays < 0) {
        return 'Expired';
    } else if ($diffDays <= 14) {
        return 'Warning';
    } else {
        return 'Active';
    }
}

// Fungsi untuk menghitung sisa hari
function getDaysRemaining($date) {
    if (empty($date) || $date == '-' || $date == '0000-00-00') {
        return 'N/A';
    }
    
    $today = new DateTime();
    $today->setTime(0, 0, 0);
    $expDate = new DateTime($date);
    $expDate->setTime(0, 0, 0);
    
    $diff = $today->diff($expDate);
    $diffDays = (int)$diff->format('%r%a');
    
    if ($diffDays < 0) {
        return 'Expired ' . abs($diffDays) . ' hari';
    } else if ($diffDays == 0) {
        return 'Hari ini';
    } else {
        return $diffDays . ' hari lagi';
    }
}

// Fungsi format tanggal
function formatDate($date) {
    if (empty($date) || $date == '-' || $date == '0000-00-00') {
        return '-';
    }
    $dateObj = new DateTime($date);
    return $dateObj->format('d/m/Y');
}

try {
    writeLog("=== Mulai proses Vehicle Reminder Notification ===");

    // Query untuk ambil data unit
    $query = "SELECT * FROM register_unit ORDER BY nopol ASC";
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception("Query gagal: " . $conn->error);
    }

    // Filter data berdasarkan jenis dokumen yang bermasalah
    $kirIssues = [];
    $stnkIssues = [];
    $taxIssues = [];
    
    while ($row = $result->fetch_assoc()) {
        
        //  fungsi filter data inactive supaya di skip di body Email
        if ($row['status'] === 'inactive') {
        continue; 
    }
    
        $statusKir = getStatus($row['date_kir'] ?? '-');
        $statusStnk = getStatus($row['date_stnk'] ?? '-');
        $statusTax = getStatus($row['date_tax'] ?? '-');
        
        $baseItem = [
            'nopol' => $row['nopol'] ?? '-',
            'merk' => $row['merk'] ?? '-',
            'type' => $row['type'] ?? '-',
            'region' => $row['region'] ?? '-',
        ];
        
        // KIR Warning/Expired
        if ($statusKir == 'Warning' || $statusKir == 'Expired') {
            $kirIssues[] = array_merge($baseItem, [
                'date_kir' => formatDate($row['date_kir'] ?? '-'),
                'status_kir' => $statusKir,
                'days_kir' => getDaysRemaining($row['date_kir'] ?? '-'),
            ]);
        }
        
        // STNK Warning/Expired
        if ($statusStnk == 'Warning' || $statusStnk == 'Expired') {
            $stnkIssues[] = array_merge($baseItem, [
                'date_stnk' => formatDate($row['date_stnk'] ?? '-'),
                'status_stnk' => $statusStnk,
                'days_stnk' => getDaysRemaining($row['date_stnk'] ?? '-'),
            ]);
        }
        
        // TAX Warning/Expired
        if ($statusTax == 'Warning' || $statusTax == 'Expired') {
            $taxIssues[] = array_merge($baseItem, [
                'date_tax' => formatDate($row['date_tax'] ?? '-'),
                'status_tax' => $statusTax,
                'days_tax' => getDaysRemaining($row['date_tax'] ?? '-'),
            ]);
        }
    }

    $totalKirIssues = count($kirIssues);
    $totalStnkIssues = count($stnkIssues);
    $totalTaxIssues = count($taxIssues);
    $totalAllIssues = $totalKirIssues + $totalStnkIssues + $totalTaxIssues;

    writeLog("KIR Issues: $totalKirIssues");
    writeLog("STNK Issues: $totalStnkIssues");
    writeLog("TAX Issues: $totalTaxIssues");
    writeLog("Total Issues: $totalAllIssues");

    // PENTING: Jika tidak ada data yang perlu reminder, STOP dan TIDAK kirim email
    if ($totalAllIssues == 0) {
        writeLog("Tidak ada unit yang perlu reminder.");
        writeLog("Email TIDAK dikirim.");
        ob_end_clean();
        $conn->close();
        exit(0);
    }

    // Buat Excel Report
    writeLog("Membuat Excel report...");
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet()->setTitle('Vehicle Reminder');

    // Header style
    $headerStyle = [
        'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 10],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF0066CC']],
    ];

    $dataStyle = [
        'font' => ['name' => 'Arial', 'size' => 9],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFCCCCCC']]],
    ];

    // Set headers
    $headers = [
        'A1' => 'No', 'B1' => 'Nopol', 'C1' => 'Merk', 'D1' => 'Type', 'E1' => 'Region',
        'F1' => 'KIR Date', 'G1' => 'KIR Status', 'H1' => 'KIR Remaining',
        'I1' => 'STNK Date', 'J1' => 'STNK Status', 'K1' => 'STNK Remaining',
        'L1' => 'TAX Date', 'M1' => 'TAX Status', 'N1' => 'TAX Remaining'
    ];
    
    foreach ($headers as $cell => $value) {
        $sheet->setCellValue($cell, $value);
    }
    $sheet->getStyle('A1:N1')->applyFromArray($headerStyle);

    // Isi data - gabungkan semua issues untuk Excel
    $rowNumber = 2;
    $no = 1;
    
    // Gabung semua data berdasarkan nopol untuk Excel
    $allData = [];
    $result->data_seek(0);
    while ($row = $result->fetch_assoc()) {
        
        //  fungsi filter data inactive supaya di skip di file excel
        if ($row['status'] === 'inactive') {
        continue;
    }
    
        $statusKir = getStatus($row['date_kir'] ?? '-');
        $statusStnk = getStatus($row['date_stnk'] ?? '-');
        $statusTax = getStatus($row['date_tax'] ?? '-');
        
        if ($statusKir == 'Warning' || $statusKir == 'Expired' ||
            $statusStnk == 'Warning' || $statusStnk == 'Expired' ||
            $statusTax == 'Warning' || $statusTax == 'Expired') {
            
            $allData[] = [
                'nopol' => $row['nopol'] ?? '-',
                'merk' => $row['merk'] ?? '-',
                'type' => $row['type'] ?? '-',
                'region' => $row['region'] ?? '-',
                'date_kir' => formatDate($row['date_kir'] ?? '-'),
                'status_kir' => $statusKir,
                'days_kir' => getDaysRemaining($row['date_kir'] ?? '-'),
                'date_stnk' => formatDate($row['date_stnk'] ?? '-'),
                'status_stnk' => $statusStnk,
                'days_stnk' => getDaysRemaining($row['date_stnk'] ?? '-'),
                'date_tax' => formatDate($row['date_tax'] ?? '-'),
                'status_tax' => $statusTax,
                'days_tax' => getDaysRemaining($row['date_tax'] ?? '-'),
            ];
        }
    }
    
    foreach ($allData as $item) {
        $sheet->setCellValue('A' . $rowNumber, $no);
        $sheet->setCellValue('B' . $rowNumber, $item['nopol']);
        $sheet->setCellValue('C' . $rowNumber, $item['merk']);
        $sheet->setCellValue('D' . $rowNumber, $item['type']);
        $sheet->setCellValue('E' . $rowNumber, $item['region']);
        $sheet->setCellValue('F' . $rowNumber, $item['date_kir']);
        $sheet->setCellValue('G' . $rowNumber, $item['status_kir']);
        $sheet->setCellValue('H' . $rowNumber, $item['days_kir']);
        $sheet->setCellValue('I' . $rowNumber, $item['date_stnk']);
        $sheet->setCellValue('J' . $rowNumber, $item['status_stnk']);
        $sheet->setCellValue('K' . $rowNumber, $item['days_stnk']);
        $sheet->setCellValue('L' . $rowNumber, $item['date_tax']);
        $sheet->setCellValue('M' . $rowNumber, $item['status_tax']);
        $sheet->setCellValue('N' . $rowNumber, $item['days_tax']);
        
        // Apply color untuk status
        applyStatusColor($sheet, $rowNumber, 'G', $item['status_kir']);
        applyStatusColor($sheet, $rowNumber, 'J', $item['status_stnk']);
        applyStatusColor($sheet, $rowNumber, 'M', $item['status_tax']);
        
        $rowNumber++;
        $no++;
    }

    // Apply data style
    $lastRow = $rowNumber - 1;
    if ($lastRow > 1) {
        $sheet->getStyle('A2:N' . $lastRow)->applyFromArray($dataStyle);
    }

    // Auto-size columns
    foreach (range('A', 'N') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }

    // Save Excel
    $filename = 'Vehicle_Reminder_' . date('Ymd_His') . '.xlsx';
    $temp_file = $temp_dir . '/' . $filename;
    $writer = new Xlsx($spreadsheet);
    $writer->save($temp_file);

    $file_size_mb = filesize($temp_file) / (1024 * 1024);
    writeLog("Excel dibuat: $filename ($file_size_mb MB)");

    // Kirim Email
    writeLog("Mengirim email notification...");
    $mail = new PHPMailer(true);
    
    // Set charset UTF-8 untuk fix emoji
    $mail->CharSet = 'UTF-8';
    
    if ($email_config['advanced']['debug_mode']) {
        $mail->SMTPDebug = SMTP::DEBUG_SERVER;
    }
    
    $mail->isSMTP();
    $mail->Host = $email_config['smtp']['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $email_config['smtp']['username'];
    $mail->Password = $email_config['smtp']['password'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = $email_config['smtp']['port'];
    $mail->Timeout = $email_config['smtp']['timeout'] ?? 60;

    $mail->setFrom($email_config['sender']['email'], $email_config['sender']['name']);

    // Ambil email penerima dari database
    try {
        $email_query = "SELECT nama, email FROM notification_mail WHERE status = 'active' ORDER BY nama";
        $email_result = $conn->query($email_query);

        if (!$email_result) {
            throw new Exception("Query email recipients gagal: " . $conn->error);
        }

        $recipient_count = 0;
        while ($recipient_row = $email_result->fetch_assoc()) {
            $recipient_email = trim($recipient_row['email']);
            $recipient_name = trim($recipient_row['nama']);

            if (!filter_var($recipient_email, FILTER_VALIDATE_EMAIL)) {
                writeLog("Email tidak valid: $recipient_email");
                continue;
            }

            $mail->addBCC($recipient_email, $recipient_name);
            $recipient_count++;
        }

        if ($recipient_count == 0) {
            throw new Exception("Tidak ada email penerima valid");
        }

        writeLog("Total $recipient_count penerima email");

    } catch (Exception $e) {
        writeLog("Error database email: " . $e->getMessage());
        // Fallback ke config
        foreach ($email_config['recipients']['bcc'] as $email => $name) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $mail->addBCC($email, $name);
            }
        }
    }

    $mail->addAttachment($temp_file, $filename);
    
    // Logo
    $logo_path = __DIR__ . '/../assets/img/LogoFIS.png';
    if (file_exists($logo_path)) {
        $mail->addEmbeddedImage($logo_path, 'logo_fis', 'LogoFIS.png');
    }

    $mail->isHTML(true);
    $mail->Subject = 'Vehicle Reminder - KIR/STNK/TAX Warning & Expired - ' . date('d F Y');

    // Buat HTML email body - DENGAN TABEL TERPISAH
    $emailBody = generateEmailBody($kirIssues, $stnkIssues, $taxIssues);
    $mail->Body = $emailBody;
    $mail->AltBody = "Vehicle Reminder Notification\n\nKIR Issues: $totalKirIssues\nSTNK Issues: $totalStnkIssues\nTAX Issues: $totalTaxIssues\n\nSilakan cek attachment untuk detail lengkap.";

    // Kirim email dengan retry
    $attempts = $email_config['advanced']['retry_attempts'] ?? 3;
    $success = false;
    for ($i = 0; $i < $attempts; $i++) {
        try {
            $mail->send();
            $success = true;
            writeLog("Email berhasil dikirim (attempt " . ($i + 1) . ")");
            break;
        } catch (Exception $e) {
            writeLog("Gagal kirim email (attempt " . ($i + 1) . "): " . $e->getMessage());
            if ($i < $attempts - 1) sleep(5);
        }
    }

    if (!$success) {
        throw new Exception("Gagal kirim email setelah $attempts percobaan");
    }

    // Cleanup
    if (file_exists($temp_file)) {
        unlink($temp_file);
        writeLog("File temp dihapus");
    }

    writeLog("=== Proses selesai sukses ===");
    echo "Reminder notification berhasil dikirim!\n";

} catch (Exception $e) {
    $error = "ERROR: " . $e->getMessage();
    writeLog($error);
    echo $error . "\n";
} finally {
    ob_end_clean();
    $conn->close();
}

// Fungsi untuk apply warna status
function applyStatusColor($sheet, $row, $col, $status) {
    $cellRef = $col . $row;
    $statusStyle = [
        'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ];
    
    if ($status == 'Expired') {
        $statusStyle['fill'] = [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['argb' => 'FFDC3545'], // Merah
        ];
    } elseif ($status == 'Warning') {
        $statusStyle['fill'] = [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['argb' => 'FFFFC107'], // Kuning
        ];
        $statusStyle['font']['color'] = ['argb' => 'FF000000'];
    } elseif ($status == 'Active') {
        $statusStyle['fill'] = [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['argb' => 'FF28A745'], // Hijau
        ];
    } else {
        $statusStyle['fill'] = [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['argb' => 'FF6C757D'], // Abu-abu
        ];
    }
    
    $sheet->getStyle($cellRef)->applyFromArray($statusStyle);
}

function generateEmailBody($kirIssues, $stnkIssues, $taxIssues) {

    $totalKir  = count($kirIssues);
    $totalStnk = count($stnkIssues);
    $totalTax  = count($taxIssues);

    $html = "
    <style>
        table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 12px; }

        th {
            background: #4472C4;
            color: white;
            padding: 6px 8px;
            text-align: left;
            font-weight: normal;
            border: 1px solid #4472C4;
            white-space: nowrap;
        }

        td {
            padding: 5px 8px;
            border: 1px solid #ddd;
            vertical-align: middle;
        }

        .col-no { width: 50px; text-align: center; }
        .col-nopol { width: 120px; }
        .col-merk { width: 180px; }
        .col-region { width: 120px; }
        .col-status { width: 200px; text-align: center; }

        .status-expired {
            background: #DC3545;
            color: white;
            padding: 3px 8px;
            font-weight: bold;
            display: inline-block;
            border-radius: 2px;
        }

        .status-warning {
            background: #FFC107;
            color: black;
            padding: 3px 8px;
            font-weight: bold;
            display: inline-block;
            border-radius: 2px;
        }

        .section-title {
            font-size: 14px;
            font-weight: bold;
            margin: 15px 0 5px;
            color: #4472C4;
        }
    </style>

    <p style='font-size: 13px; margin: 5px 0'><strong>Perhatian!</strong></p>
    <p style='font-size: 13px; margin: 5px 0'>Berikut daftar kendaraan yang perlu diperhatikan:</p>
    ";

    // ========= KIR =========
    if ($totalKir > 0) {
        $html .= "<div class='section-title'>KIR WARNING & EXPIRED ({$totalKir} unit)</div>";
        $html .= "
        <table>
            <tr>
                <th class='col-no'>No</th>
                <th class='col-nopol'>Nopol</th>
                <th class='col-merk'>Merk / Type</th>
                <th class='col-region'>Region</th>
                <th class='col-status'>KIR</th>
            </tr>";

        $no = 1;
        foreach ($kirIssues as $item) {
            $class = ($item['status_kir'] == 'Expired') ? 'status-expired' : 'status-warning';
            $html .= "
            <tr>
                <td class='col-no'>{$no}</td>
                <td class='col-nopol'><strong>{$item['nopol']}</strong></td>
                <td class='col-merk'>{$item['merk']} {$item['type']}</td>
                <td class='col-region'>{$item['region']}</td>
                <td class='col-status'><span class='{$class}'>{$item['days_kir']}</span></td>
            </tr>";
            $no++;
        }

        $html .= "</table>";
    }

    // ========= STNK =========
    if ($totalStnk > 0) {
        $html .= "<div class='section-title'>STNK WARNING & EXPIRED ({$totalStnk} unit)</div>";
        $html .= "
        <table>
            <tr>
                <th class='col-no'>No</th>
                <th class='col-nopol'>Nopol</th>
                <th class='col-merk'>Merk / Type</th>
                <th class='col-region'>Region</th>
                <th class='col-status'>STNK</th>
            </tr>";

        $no = 1;
        foreach ($stnkIssues as $item) {
            $class = ($item['status_stnk'] == 'Expired') ? 'status-expired' : 'status-warning';
            $html .= "
            <tr>
                <td class='col-no'>{$no}</td>
                <td class='col-nopol'><strong>{$item['nopol']}</strong></td>
                <td class='col-merk'>{$item['merk']} {$item['type']}</td>
                <td class='col-region'>{$item['region']}</td>
                <td class='col-status'><span class='{$class}'>{$item['days_stnk']}</span></td>
            </tr>";
            $no++;
        }

        $html .= "</table>";
    }

    // ========= TAX =========
    if ($totalTax > 0) {
        $html .= "<div class='section-title'>TAX WARNING & EXPIRED ({$totalTax} unit)</div>";
        $html .= "
        <table>
            <tr>
                <th class='col-no'>No</th>
                <th class='col-nopol'>Nopol</th>
                <th class='col-merk'>Merk / Type</th>
                <th class='col-region'>Region</th>
                <th class='col-status'>TAX</th>
            </tr>";

        $no = 1;
        foreach ($taxIssues as $item) {
            $class = ($item['status_tax'] == 'Expired') ? 'status-expired' : 'status-warning';
            $html .= "
            <tr>
                <td class='col-no'>{$no}</td>
                <td class='col-nopol'><strong>{$item['nopol']}</strong></td>
                <td class='col-merk'>{$item['merk']} {$item['type']}</td>
                <td class='col-region'>{$item['region']}</td>
                <td class='col-status'><span class='{$class}'>{$item['days_tax']}</span></td>
            </tr>";
            $no++;
        }

        $html .= "</table>";
    }

    $html .= "
    <p style='font-size:12px;margin-top:15px'><strong>Catatan:</strong></p>
    <ul style='font-size:12px'>
        <li><strong>EXPIRED</strong>: melewati jatuh tempo</li>
        <li><strong>WARNING</strong>: 14 hari atau kurang</li>
    </ul>

    <p style='font-size:12px'>Mohon dilakukan perpanjangan.</p>
    <p style='font-size:12px;color:red;font-style:italic'>
        Please do not reply to this email as it was generated automatically.
    </p>
    <img src='cid:logo_fis' alt='FIS Logo'
            width='60'
            style='width:60px;height:auto;display:block;margin-top:5px;'
            class='logo'>
    ";

    return $html;
}
?>