<?php
// update_phone.php
$conn = new mysqli("localhost", "root", "", "db_playpool");

$email = $_POST['email'];
$phone = $_POST['phone_number'];

$sql = "UPDATE users SET phone_number = ? WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $phone, $email);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "message" => "Nomor berhasil diupdate"]);
} else {
    echo json_encode(["status" => "error", "message" => "Gagal update"]);
}
?>