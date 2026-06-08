<?php
// 1. HEADER CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// 2. KONEKSI DATABASE
$host = "localhost";
$username = "root";
$password = "";
$dbname = "db_playpool"; 

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Koneksi database gagal: " . $e->getMessage()]);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$raw_data = json_decode(file_get_contents("php://input"), true);
$data = !empty($raw_data) ? $raw_data : $_POST;

switch($method) {
    case 'GET': 
        // MEMBEDAKAN ANTARA AMBIL DATA MEJA ATAU AMBIL RIWAYAT BOOKING
        $action = isset($_GET['action']) ? $_GET['action'] : 'get_tables';
        
        if ($action == 'fetch_history') {
            // Skenario mengambil data riwayat
            $role = isset($_GET['role']) ? $_GET['role'] : 'user';
            $email = isset($_GET['email']) ? $_GET['email'] : '';

            try {
                if ($role == 'admin') {
                    $query = "SELECT * FROM bookings ORDER BY booking_date DESC";
                    $stmt = $conn->prepare($query);
                    $stmt->execute();
                } else {
                    $query = "SELECT * FROM bookings WHERE user_email = ? ORDER BY booking_date DESC";
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$email]);
                }
                $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
                http_response_code(200);
                echo json_encode($bookings);
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(["status" => "error", "message" => "Gagal ambil history: " . $e->getMessage()]);
            }
        } else {
            // Skenario default: mengambil data grid meja billiard
            try {
                $query = "SELECT id, table_number AS name, price_per_hour AS price, status FROM billiard_tables ORDER BY id DESC";
                $stmt = $conn->prepare($query);
                $stmt->execute();
                $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($tables as &$table) {
                    $table['id'] = (int)$table['id'];
                    $table['price'] = (double)$table['price'];
                    $table['status'] = isset($table['status']) ? strtolower($table['status']) : 'available'; 
                }

                http_response_code(200);
                echo json_encode($tables);
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(["status" => "error", "message" => "Gagal mengambil data meja: " . $e->getMessage()]);
            }
        }
        break;

    case 'POST': 
        $action = isset($data['action']) ? $data['action'] : '';

        if ($action == 'create_table') {
            $name = isset($data['name']) ? $data['name'] : '';
            $price = isset($data['price']) ? $data['price'] : '';

            if(!empty($name) && !empty($price)) {
                $query = "INSERT INTO billiard_tables (table_number, price_per_hour, status) VALUES (?, ?, 'available')";
                $stmt = $conn->prepare($query);
                if($stmt->execute([$name, $price])) {
                    http_response_code(201);
                    echo json_encode(["status" => "success", "message" => "Meja berhasil ditambahkan."]);
                }
            }
        } 
        elseif ($action == 'update_table') {
            if(!empty($data['id']) && !empty($data['name']) && !empty($data['price'])) {
                $query = "UPDATE billiard_tables SET table_number = ?, price_per_hour = ? WHERE id = ?";
                $stmt = $conn->prepare($query);
                if($stmt->execute([$data['name'], $data['price'], $data['id']])) {
                    http_response_code(200);
                    echo json_encode(["status" => "success", "message" => "Data meja berhasil diperbarui."]);
                }
            }
        } 
        elseif ($action == 'book_table') {
            if(!empty($data['id'])) {
                $query = "UPDATE billiard_tables SET status = 'booked' WHERE id = ?";
                $stmt = $conn->prepare($query);
                if($stmt->execute([$data['id']])) {
                    // CATAT JUGA KE TABEL BOOKINGS AGAR RIWAYATNYA TERCIPTA
                    // (Pastikan kolom database Anda sesuai: user_email, table_id, booking_date)
                    $user_email = isset($data['user_email']) ? $data['user_email'] : 'guest@playpool.com';
                    $table_name = isset($data['table_name']) ? $data['table_name'] : 'Meja';
                    
                    $log_query = "INSERT INTO bookings (user_email, table_name, booking_date) VALUES (?, ?, NOW())";
                    $log_stmt = $conn->prepare($log_query);
                    $log_stmt->execute([$user_email, $table_name]);

                    http_response_code(200);
                    echo json_encode(["status" => "success", "message" => "Meja berhasil dibooking!"]);
                }
            }
        }
        elseif ($action == 'toggle_status') {
            if(!empty($data['id']) && !empty($data['status'])) {
                $query = "UPDATE billiard_tables SET status = ? WHERE id = ?";
                $stmt = $conn->prepare($query);
                if($stmt->execute([$data['status'], $data['id']])) {
                    http_response_code(200);
                    echo json_encode(["status" => "success", "message" => "Status disesuaikan manual."]);
                }
            }
        }
        elseif ($action == 'delete_table') {
            if(!empty($data['id'])) {
                $query = "DELETE FROM billiard_tables WHERE id = ?";
                $stmt = $conn->prepare($query);
                if($stmt->execute([$data['id']])) {
                    http_response_code(200);
                    echo json_encode(["status" => "success", "message" => "Meja berhasil dihapus."]);
                }
            }
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(["message" => "Metode tidak diizinkan."]);
        break;
}
?>