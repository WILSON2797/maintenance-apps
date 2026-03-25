<?php
// API/api_report_service.php
header('Content-Type: application/json; charset=utf-8');
require_once '../php/config.php';

$action = $_GET['action'] ?? '';

try {
    switch ($action) {

        // ==================================================================
        // LAST SERVICE BERKALA (TAMBAHKAN no_transaksi!)
        // ==================================================================
        case 'last_service_berkala':
            $sql = "
                SELECT 
                    ru.nopol,
                    ru.merk,
                    ru.type,
                    sb_last.service_date     AS last_service_date,
                    sb_last.odometer         AS last_odometer,
                    sb_last.next_service_km  AS next_service_km,
                    sb_last.no_transaksi     AS no_transaksi,        -- TAMBAHKAN INI!
                    sb_last.created_by       AS created_by
                FROM register_unit ru
                LEFT JOIN (
                    SELECT 
                        sb1.nopol,
                        sb1.service_date,
                        sb1.odometer,
                        sb1.next_service_km,
                        sb1.no_transaksi,                            -- TAMBAHKAN INI!
                        sb1.created_by
                    FROM service_berkala sb1
                    INNER JOIN (
                        SELECT nopol, MAX(service_date) AS max_date
                        FROM service_berkala
                        GROUP BY nopol
                    ) sb2 ON sb1.nopol = sb2.nopol AND sb1.service_date = sb2.max_date
                    GROUP BY sb1.nopol, sb1.service_date, sb1.odometer, sb1.next_service_km, sb1.no_transaksi, sb1.created_by
                ) sb_last ON ru.nopol COLLATE utf8mb4_general_ci = sb_last.nopol
                ORDER BY sb_last.service_date DESC, ru.nopol ASC
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        // ==================================================================
        // LAST PERGANTIAN PART (TAMBAHKAN no_transaksi!)
        // ==================================================================
        case 'last_pergantian_part':
            $sql = "
                SELECT 
                    ru.nopol,
                    ru.merk,
                    ru.type,
                    pp_last.service_date AS last_service_date,
                    pp_last.odometer     AS last_odometer,
                    pp_last.no_transaksi AS no_transaksi,        -- TAMBAHKAN INI!
                    pp_last.part_name    AS last_part_name,
                    pp_last.qty          AS last_qty,
                    pp_last.uom          AS last_uom,
                    pp_last.notes        AS last_notes,
                    pp_last.created_by   AS created_by
                FROM register_unit ru
                LEFT JOIN (
                    SELECT 
                        pp1.nopol,
                        pp1.service_date,
                        pp1.odometer,
                        pp1.no_transaksi,                        -- TAMBAHKAN INI!
                        pp1.part_name,
                        pp1.qty,
                        pp1.uom,
                        pp1.notes,
                        pp1.created_by
                    FROM pergantian_sparepart pp1
                    INNER JOIN (
                        SELECT nopol, MAX(service_date) AS max_date
                        FROM pergantian_sparepart
                        GROUP BY nopol
                    ) pp2 ON pp1.nopol = pp2.nopol AND pp1.service_date = pp2.max_date
                    INNER JOIN (
                        SELECT nopol, service_date, MAX(id) AS max_id
                        FROM pergantian_sparepart
                        GROUP BY nopol, service_date
                    ) pp3 ON pp1.nopol = pp3.nopol 
                         AND pp1.service_date = pp3.service_date 
                         AND pp1.id = pp3.max_id
                ) pp_last ON ru.nopol COLLATE utf8mb4_general_ci = pp_last.nopol
                ORDER BY pp_last.service_date DESC, ru.nopol ASC
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['status' => 'success', 'data' => $data]);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Action tidak dikenali']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Server error: ' . $e->getMessage()]);
}
?>