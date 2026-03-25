<?php
session_start();
header('Content-Type: application/json');

require_once '../php/config.php';

try {
    $query = "SELECT field_name, option_value, option_label, sort_order 
              FROM inspection_options 
              WHERE is_active = 1 
              ORDER BY field_name, sort_order ASC";
    
    $result = $conn->query($query);
    $data = $result->fetch_all(MYSQLI_ASSOC);
    
    echo json_encode([
        'status' => 'success',
        'data' => $data
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>