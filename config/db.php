<?php
$host = "localhost";
$username = "root";
$password = "";
$dbname = "db_playpool"; // Pastikan nama databasenya benar

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // JANGAN MENULISKAN ECHO "SUKSES" DI SINI! Karena akan merusak JSON Flutter
} catch(PDOException $e) {
    // Jika gagal, keluarkan dalam format JSON agar tidak membuat Flutter crash
    header("Content-Type: application/json");
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
    exit();
}
?>