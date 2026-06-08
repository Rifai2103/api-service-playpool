<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

// Tangkap data POST dari Flutter
$id_token = isset($_POST['id_token']) ? $_POST['id_token'] : null;
$name = isset($_POST['name']) ? $_POST['name'] : 'Pemain PlayPool';

if ($id_token) {
    // Di sini kamu bisa menambahkan query SQL INSERT/UPDATE ke database MySQL jika diperlukan
    // Contoh: Mencatat user baru ke tabel users atau memvalidasi session.
    
    // Kirim respons balik dalam format JSON (Wajib agar Flutter tidak crash)
    echo json_encode([
        "status" => "success",
        "message" => "Otentikasi Google berhasil disinkronkan ke database PHP!",
        "user" => [
            "name" => $name,
            "role" => "user"
        ]
    ]);
} else {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "ID Token tidak dikirim oleh aplikasi."
    ]);
}
?>