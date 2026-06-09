<?php
header('Content-Type: application/json');
// Sesuaikan dengan file koneksi database db_playpool kamu
include '../../config/koneksi.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firebase_uid = $_POST['firebase_uid'] ?? '';
    $email = $_POST['email'] ?? '';
    $name = $_POST['name'] ?? '';

    if (empty($firebase_uid)) {
        echo json_encode(['status' => 'error', 'message' => 'UID tidak boleh kosong']);
        exit;
    }

    // 1. Cek apakah user sudah terdaftar di tabel users
    $stmt = $conn->prepare("SELECT role, name FROM users WHERE firebase_uid = ?");
    $stmt->bind_param("s", $firebase_uid);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // User ditemukan, ambil datanya
        $user = $result->fetch_assoc();
        echo json_encode([
            'status' => 'success',
            'exists' => true,
            'role' => $user['role'],
            'name' => $user['name']
        ]);
    } else {
        // User baru pertama kali login, otomatis daftarkan sebagai 'user' biasa
        $default_role = 'user';
        $insert_stmt = $conn->prepare("INSERT INTO users (firebase_uid, name, email, role, last_login) VALUES (?, ?, ?, ?, NOW())");
        $insert_stmt->bind_param("ssss", $firebase_uid, $name, $email, $default_role);
        
        if ($insert_stmt->execute()) {
            echo json_encode([
                'status' => 'success',
                'exists' => false,
                'role' => $default_role,
                'name' => $name
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal mendaftarkan user baru']);
        }
    }
}
?>