<?php
include 'config/db.php';

// Debug: Lihat apa yang dikirim dari Flutter
file_put_contents('debug.log', print_r($_POST, true)); 

if(!empty($_POST['user_email'])) {
    // Proses normal...
} else {
    // Tampilkan apa yang sebenarnya diterima
    echo json_encode([
        "status" => "error", 
        "message" => "Data tidak lengkap",
        "received_data" => $_POST // Ini akan memberitahu kita apa yang kosong
    ]);
}
?>