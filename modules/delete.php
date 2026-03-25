<?php
session_start();
include '../php/config.php';

// Set header Content-Type sebagai JSON
header('Content-Type: application/json');

// Inisialisasi respons default
$response = [
    'status' => 'error',
    'message' => 'Unknown operation'
];

// Pastikan user sudah login
if (!isset($_SESSION['username']) || !isset($_SESSION['role'])) {
    $response['message'] = 'User tidak terautentikasi';
    echo json_encode($response);
    exit();
}

$username = mysqli_real_escape_string($conn, $_SESSION['username']); // Ambil dan sanitasi username dari sesi
$role = $_SESSION['role']; // Ambil role dari sesi

// Pastikan request method adalah POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Periksa apakah action dikirimkan
    if (!isset($_POST['action'])) {
        $response['message'] = 'Action not set';
        echo json_encode($response);
        exit();
    }

    $action = $_POST['action'];

    // Operasi DELETE (soft delete)
    if ($action === 'delete') {
        // Pastikan ID ada dan valid
        if (!isset($_POST['id']) || empty($_POST['id'])) {
            $response['message'] = 'ID tidak valid';
            echo json_encode($response);
            exit();
        }

        $id = $_POST['id'];

        // Pastikan ID hanya berisi angka
        if (!ctype_digit($id)) {
            $response['message'] = 'ID harus berupa angka';
            echo json_encode($response);
            exit();
        }

        // Cek apakah user memiliki hak akses (misalnya hanya admin)
        if ($role !== 'admin') {
            $response['message'] = 'Anda tidak memiliki izin untuk menghapus data';
            echo json_encode($response);
            exit();
        }

        // Escape ID untuk mencegah SQL Injection
        $id = mysqli_real_escape_string($conn, $id);

        // Soft delete: Update deleted_at dan deleted_by
        $sql = "UPDATE data_inspection SET deleted_at = NOW(), deleted_by = '$username' WHERE id = '$id' AND deleted_at IS NULL";

        if ($conn->query($sql) === TRUE) {
            if ($conn->affected_rows > 0) {
                $response['status'] = 'success';
                $response['message'] = 'Data berhasil dihapus';
            } else {
                $response['message'] = 'Data tidak ditemukan atau sudah dihapus';
            }
        } else {
            $response['message'] = 'Error updating record: ' . $conn->error;
        }
    } else {
        $response['message'] = 'Invalid action';
    }
} else {
    $response['message'] = 'Invalid request method';
}

// Kembalikan respons dalam format JSON
echo json_encode($response);

// Tutup conn database
$conn->close();
?>

