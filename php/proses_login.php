<?php
session_start();
include 'config.php';

header('Content-Type: application/json');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $stmt = $conn->prepare("
            SELECT nama, region, nopol, username, password, role, is_active, profile_picture
            FROM data_username 
            WHERE username = ?
        ");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();

            // CEK STATUS AKUN
            if ($row['is_active'] != 1) {
                echo json_encode(['status' => 'error', 'message' => 'Akun tidak aktif!']);
                exit;
            }

            // CEK PASSWORD
            if (password_verify($password, $row['password'])) {

                $_SESSION['nama'] = $row['nama'];
                $_SESSION['region'] = $row['region'];
                $_SESSION['nopol'] = $row['nopol'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['is_active'] = $row['is_active'];
                $_SESSION['profile_picture'] = $row['profile_picture'] ?? '';
                $_SESSION['last_activity'] = time();

                error_log("Login berhasil: {$row['username']} ({$row['role']})");

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Login berhasil!',
                    'role' => $row['role'],
                    'nama' => $row['nama'],
                    'region' => $row['region'],
                    'user_status' => $row['is_active'],
                    'profile_picture' => $row['profile_picture']
                ]);

            } else {
                error_log("Password salah untuk user: $username");
                echo json_encode(['status' => 'error', 'message' => 'Password salah!']);
            }
        } else {
            error_log("Username tidak ditemukan: $username");
            echo json_encode(['status' => 'error', 'message' => 'Username tidak ditemukan!']);
        }

    } catch (Exception $e) {
        error_log($e->getMessage());
        echo json_encode([
            'status' => 'error',
            'message' => 'Server error: ' . $e->getMessage()
        ]);
    }

    $conn->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'Metode tidak diizinkan']);
}
