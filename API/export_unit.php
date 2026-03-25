<?php
// Bersihkan semua output buffer sebelum memulai
while (ob_get_level()) {
    ob_end_clean();
}
// Mulai output buffering baru
ob_start();
require '../vendor/autoload.php';
require_once '../php/config.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

try {
    // Fungsi untuk menghitung status berdasarkan tanggal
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
    
    // Fungsi untuk format tanggal
    function formatDate($date) {
        if (empty($date) || $date == '-' || $date == '0000-00-00') {
            return '-';
        }
        $dateObj = new DateTime($date);
        return $dateObj->format('d/m/Y');
    }
    
    // Ambil data dari database
    $data = [];
    $query = "SELECT * FROM register_unit ORDER BY nopol ASC";
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception("Error executing query: " . $conn->error);
    }
    
    while ($row = $result->fetch_assoc()) {
        $data[] = [
            'nopol' => $row['nopol'] ?? '-',
            'merk' => $row['merk'] ?? '-',
            'type' => $row['type'] ?? '-',
            'model' => $row['model'] ?? '-',
            'tahun_pembuatan' => $row['tahun_pembuatan'] ?? '-',
            'service_interval_km' => isset($row['service_interval_km']) && $row['service_interval_km'] !== null ? $row['service_interval_km'] : '-',
            'region' => $row['region'] ?? '-',
            'date_kir' => $row['date_kir'] ?? '-',
            'status_kir' => getStatus($row['date_kir'] ?? '-'),
            'date_stnk' => $row['date_stnk'] ?? '-',
            'status_stnk' => getStatus($row['date_stnk'] ?? '-'),
            'date_tax' => $row['date_tax'] ?? '-',
            'status_tax' => getStatus($row['date_tax'] ?? '-'),
            'create_at' => $row['create_at'] ?? '-',
        ];
    }
    
    // Buat spreadsheet baru
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Styling untuk header
    $headerStyle = [
        'font' => [
            'name' => 'Arial',
            'bold' => true,
            'color' => ['argb' => 'FFFFFFFF'],
            'size' => 10
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['argb' => 'FF000000'],
            ],
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => [
                'argb' => 'FF0066CC',
            ],
        ],
    ];
    
    // Set header
    $headers = [
        'A1' => 'No',
        'B1' => 'Nopol',
        'C1' => 'Merk',
        'D1' => 'Type',
        'E1' => 'Model',
        'F1' => 'Tahun Pembuatan',
        'G1' => 'Service Interval KM',
        'H1' => 'Region Unit',
        'I1' => 'Date KIR',
        'J1' => 'Status KIR',
        'K1' => 'Date STNK',
        'L1' => 'Status STNK',
        'M1' => 'Date Tax',
        'N1' => 'Status Tax',
        'O1' => 'Create Date'
    ];
    
    foreach ($headers as $cell => $value) {
        $sheet->setCellValue($cell, $value);
    }
    
    // Terapkan style untuk header
    $sheet->getStyle('A1:O1')->applyFromArray($headerStyle);
    
    // Isi data
    $rowNumber = 2;
    $no = 1;
    
    foreach ($data as $item) {
        $sheet->setCellValue('A' . $rowNumber, $no);
        $sheet->setCellValue('B' . $rowNumber, $item['nopol']);
        $sheet->setCellValue('C' . $rowNumber, $item['merk']);
        $sheet->setCellValue('D' . $rowNumber, $item['type']);
        $sheet->setCellValue('E' . $rowNumber, $item['model']);
        $sheet->setCellValue('F' . $rowNumber, $item['tahun_pembuatan']);
        
        // Format service interval dengan pemisah titik
        $serviceKm = $item['service_interval_km'];
        if ($serviceKm !== '-' && $serviceKm !== null && $serviceKm !== '') {
            // Pastikan nilai adalah numeric
            if (is_numeric($serviceKm)) {
                $serviceKm = number_format((int)$serviceKm, 0, ',', '.');
            }
        } else {
            $serviceKm = '-';
        }
        $sheet->setCellValue('G' . $rowNumber, $serviceKm);
        
        $sheet->setCellValue('H' . $rowNumber, $item['region']);
        $sheet->setCellValue('I' . $rowNumber, formatDate($item['date_kir']));
        $sheet->setCellValue('J' . $rowNumber, $item['status_kir']);
        $sheet->setCellValue('K' . $rowNumber, formatDate($item['date_stnk']));
        $sheet->setCellValue('L' . $rowNumber, $item['status_stnk']);
        $sheet->setCellValue('M' . $rowNumber, formatDate($item['date_tax']));
        $sheet->setCellValue('N' . $rowNumber, $item['status_tax']);
        $sheet->setCellValue('O' . $rowNumber, $item['create_at']);
        
        // Styling untuk status cells
        $statusColumns = ['J', 'L', 'N'];
        foreach ($statusColumns as $col) {
            $cellRef = $col . $rowNumber;
            $status = $sheet->getCell($cellRef)->getValue();
            
            $statusStyle = [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ];
            
            if ($status == 'Active') {
                $statusStyle['fill'] = [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF28A745'],
                ];
            } elseif ($status == 'Warning') {
                $statusStyle['fill'] = [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FFFFC107'],
                ];
                $statusStyle['font']['color'] = ['argb' => 'FF000000'];
            } elseif ($status == 'Expired') {
                $statusStyle['fill'] = [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FFDC3545'],
                ];
            } else {
                $statusStyle['fill'] = [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF6C757D'],
                ];
            }
            
            $sheet->getStyle($cellRef)->applyFromArray($statusStyle);
        }
        
        $rowNumber++;
        $no++;
    }
    
    // Styling untuk data rows
    $lastRow = $rowNumber - 1;
    if ($lastRow > 1) {
        $dataStyle = [
            'font' => [
                'name' => 'Arial',
                'size' => 9,
                'color' => ['argb' => 'FF000000'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFCCCCCC'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];
        $sheet->getStyle('A2:O' . $lastRow)->applyFromArray($dataStyle);
        
        // Alignment khusus untuk kolom tertentu
        $sheet->getStyle('A2:A' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('B2:B' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C2:E' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('F2:H' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('I2:I' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('K2:K' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('M2:M' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('O2:O' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }
    
    // Auto-size columns
    foreach (range('A', 'O') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    
    // Set tinggi baris header
    $sheet->getRowDimension('1')->setRowHeight(25);
    
    // Bersihkan output buffer sebelum mengirim file
    ob_end_clean();
    
    // Set header untuk download
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="Data_Unit_' . date('Ymd_His') . '.xlsx"');
    header('Cache-Control: max-age=0');
    header('Expires: 0');
    header('Pragma: public');
    
    if (headers_sent()) {
        throw new Exception("Headers already sent. Cannot export Excel file.");
    }
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    
} catch (Exception $e) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    error_log("Export Unit Error: " . $e->getMessage());
    
    header('Content-Type: text/html; charset=utf-8');
    echo "Error: " . htmlspecialchars($e->getMessage());
}
exit();
?>