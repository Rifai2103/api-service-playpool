<?php
include 'config/db.php';

$role = $_GET['role']; 
$email = $_GET['email'];

if ($role == 'admin') {
    // Admin melihat semua history
    $query = "SELECT * FROM bookings ORDER BY booking_date DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
} else {
    // User hanya melihat history miliknya
    $query = "SELECT * FROM bookings WHERE user_email = ? ORDER BY booking_date DESC";
    $stmt = $conn->prepare($query);
    $stmt->execute([$email]);
}

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>