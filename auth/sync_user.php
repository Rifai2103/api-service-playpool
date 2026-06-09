<?php
header("Content-Type: application/json; charset=UTF-8");

/**
 * PERBAIKAN JALUR INCLUDE:
 * Karena sync_user.php berada di 'api_service/auth/', kita harus naik folder dulu.
 * Coba gunakan salah satu baris di bawah ini yang sesuai dengan struktur folder Laragonmu.
 */
if (file_exists('../config/db.php')) {
    include '../config/db.php';
} else if (file_exists('../../config/db.php')) {
    include '../../config/db.php';
} else if (file_exists('../db.php')) {
    include '../db.php';
} else {
    // Jika semua jalur gagal, kirim error JSON yang jelas ke Postman/Flutter, jangan biarkan PHP crash HTML
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Gagal memuat koneksi database. File db.php tidak ditemukan."]);
    exit;
}

// Pastikan variabel $conn tersedia dari file db.php yang di-include
if (!isset($conn)) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Variabel koneksi database (\$conn) tidak ditemukan."]);
    exit;
}

$firebase_uid = $_POST['firebase_uid'] ?? '';
$name = $_POST['name'] ?? '';
$email = $_POST['email'] ?? '';
$phone_number = $_POST['phone_number'] ?? '';

// =========================================================================
// CONFIGURATION: Daftarkan email Google yang berhak menjadi ADMIN di sini
// =========================================================================
$list_admin_email = [
    'rifaifatulloh742@gmail.com', // <-- Ganti dengan email Google riil kamu
    'admin_playpool@gmail.com'
];

if (in_array($email, $list_admin_email)) {
    $role = 'admin';
} else {
    $role = 'user';
}
// =========================================================================

if (!empty($firebase_uid) && !empty($email)) {
    try {
        // 1. Cek terlebih dahulu apakah user dengan email/UID ini sudah terdaftar di MySQL
        $stmt_check = $conn->prepare("SELECT role, phone_number FROM users WHERE firebase_uid = ? OR email = ?");
        $stmt_check->execute([$firebase_uid, $email]);
        $existing_user = $stmt_check->fetch(PDO::FETCH_ASSOC);

        if ($existing_user) {
            // JIKA USER SUDAH ADA: Update nama dan waktu login saja.
            $query_update = "UPDATE users SET name = ?, last_login = NOW() WHERE firebase_uid = ? OR email = ?";
            $stmt_update = $conn->prepare($query_update);
            $stmt_update->execute([$name, $firebase_uid, $email]);

            // Amankan role asli di DB agar tidak tertimpa jika sebelumnya diubah manual lewat phpMyAdmin
            $final_role = $existing_user['role'];
            $final_phone = $existing_user['phone_number'];
        } else {
            // JIKA USER BARU: Masukkan data baru sesuai verifikasi list_admin_email
            $query_insert = "INSERT INTO users (firebase_uid, name, email, phone_number, role, last_login) 
                             VALUES (?, ?, ?, ?, ?, NOW())";
            $stmt_insert = $conn->prepare($query_insert);
            $stmt_insert->execute([$firebase_uid, $name, $email, $phone_number, $role]);

            $final_role = $role;
            $final_phone = $phone_number;
        }

        // 2. Kirim kembali output data JSON bersih ke Postman / Flutter
        http_response_code(200);
        echo json_encode([
            "status" => "success",
            "message" => "Sinkronisasi data berhasil",
            "role" => $final_role,
            "phone_number" => (!empty($final_phone)) ? $final_phone : '-'
        ]);
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Parameter UID atau Email kosong."]);
}
?>