<?php
header("Content-Type: application/json; charset=UTF-8");
include 'config/db.php'; // 1. WAJIB INCLUDE INI DI ATAS

$firebase_uid = $_POST['firebase_uid'] ?? '';
$name = $_POST['name'] ?? '';
$email = $_POST['email'] ?? '';
$phone_number = $_POST['phone_number'] ?? '';
$role = $_POST['role'] ?? 'user';

if (!empty($firebase_uid) && !empty($email)) {
    try {
        // 1. Jalankan query INSERT / UPDATE data user saat login
        $query = "INSERT INTO users (firebase_uid, name, email, phone_number, role, last_login) 
                  VALUES (?, ?, ?, ?, ?, NOW()) 
                  ON DUPLICATE KEY UPDATE name = ?, last_login = NOW()";
        
        $stmt = $conn->prepare($query);
        $stmt->execute([$firebase_uid, $name, $email, $phone_number, $role, $name]);

        // 2. QUERY ULANG DATA USER UNTUK MENGAMBIL NOMOR TELEPON YANG SUDAH ADA
        $stmt_get = $conn->prepare("SELECT phone_number, role FROM users WHERE email = ?");
        $stmt_get->execute([$email]);
        $user_db = $stmt_get->fetch(PDO::FETCH_ASSOC);

        // 3. PRINT OUTPUT JSON UNTUK DIBACA FLUTTER
        http_response_code(200);
        echo json_encode([
            "status" => "success",
            "message" => "Sinkronisasi data berhasil",
            "role" => $user_db['role'] ?? $role,
            "phone_number" => $user_db['phone_number'] ?? '-' // <-- Nilai ini yang wajib dibaca Flutter!
        ]);
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}
?>