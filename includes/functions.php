<?php
require_once __DIR__ . '/config.php';

// kullanici fonksiyonlari
function getUserById($id) {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT * FROM User WHERE id = '$id'");
    return $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
}

function getUserByEmail($email) {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT * FROM User WHERE email = '$email'");
    return $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
}

function createUser($full_name, $email, $password, $role = 'user', $company_id = null) {
    $pdo = getDB();
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $sql = "INSERT INTO User (full_name, email, password, role, company_id) VALUES ('$full_name', '$email', '$hashedPassword', '$role', '$company_id')";
    $pdo->exec($sql);
    return $pdo->lastInsertId(); // return degeri aldım
}

function authenticateUser($email, $password) {
    $user = getUserByEmail($email);
    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    return false;
}

// sefer fonksiyonlari
function searchTrips($departure_city, $arrival_city, $departure_date) {
    $pdo = getDB();
    // gecmis seferleri filtreledim
    // kucuk buyuk harf duyarsiz arama ekledım
    $sql = "SELECT t.*, bc.name as company_name 
            FROM Trips t 
            JOIN Bus_Company bc ON t.company_id = bc.id 
            WHERE LOWER(t.departure_city) LIKE LOWER('%$departure_city%') 
            AND LOWER(t.destination_city) LIKE LOWER('%$arrival_city%') 
            AND DATE(t.departure_time) = '$departure_date'
            AND t.departure_time > datetime('now')
            ORDER BY t.departure_time ASC";
    
    $stmt = $pdo->query($sql);
    return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
}

function getTripById($id) {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT t.*, bc.name as company_name FROM Trips t JOIN Bus_Company bc ON t.company_id = bc.id WHERE t.id = '$id'");
    return $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
}

function getBookedSeats($trip_id) {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT bs.seat_number FROM Booked_Seats bs 
                          JOIN Tickets t ON bs.ticket_id = t.id 
                          WHERE t.trip_id = '$trip_id' AND t.status = 'active'");
    $all_seats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $seats_array = array_column($all_seats, 'seat_number');
    return $seats_array;
}

function createTrip($company_id, $departure_city, $destination_city, $departure_time, $arrival_time, $price, $capacity) {
    $pdo = getDB();
    $sql = "INSERT INTO Trips (company_id, departure_city, destination_city, departure_time, arrival_time, price, capacity) VALUES ('$company_id', '$departure_city', '$destination_city', '$departure_time', '$arrival_time', '$price', '$capacity')";
    $pdo->exec($sql);
    return $pdo->lastInsertId();
}

function getUserTrips($user_id) {
    $pdo = getDB();
    // sorguyu birlestirdim
    $sql = "SELECT t.id, t.trip_id, t.user_id, t.total_price, t.status, t.created_at,
            trip.departure_city, trip.destination_city, trip.departure_time, trip.arrival_time, trip.price, bc.name as company_name 
            FROM Tickets t 
            JOIN Trips trip ON t.trip_id = trip.id 
            JOIN Bus_Company bc ON trip.company_id = bc.id 
            WHERE t.user_id = '$user_id' 
            ORDER BY t.created_at DESC";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// bilet fonksiyonlari
function purchaseTicket($user_id, $trip_id, $seat_numbers, $total_price, $coupon_id = null) {
    $pdo = getDB();
        
    $ticket_id = 'bilet_' . uniqid(); 
    
    $sql_ticket = "INSERT INTO Tickets (id, trip_id, user_id, total_price) VALUES ('$ticket_id', '$trip_id', '$user_id', '$total_price')";
    $pdo->exec($sql_ticket);
    
    // koltuklari kaydettim
    foreach ($seat_numbers as $seat_number) {
        $sql_seat = "INSERT INTO Booked_Seats (ticket_id, seat_number) VALUES ('$ticket_id', '$seat_number')";
        $pdo->exec($sql_seat); 
    }
    
    // bakiyeyi guncelledim
    $pdo->exec("UPDATE User SET balance = balance - '$total_price' WHERE id = '$user_id'");
    
    // kupon islemi yaptim
    if ($coupon_id) {
         $pdo->exec("INSERT INTO User_Coupons (coupon_id, user_id) VALUES ('$coupon_id', '$user_id')");
         $pdo->exec("UPDATE Coupons SET usage_limit = usage_limit - 1 WHERE id = '$coupon_id'");
    }
    
    return $ticket_id;
}

function cancelTicket($ticket_id) {
    $pdo = getDB();
        
    
    // bilet detaylarini aldım
    $stmt = $pdo->query("SELECT t.total_price, t.user_id, trip.departure_time FROM Tickets t JOIN Trips trip ON t.trip_id = trip.id WHERE t.id = '$ticket_id'");
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$ticket) {
        throw new Exception("Bilet bulunamadı."); 
    }
    
    // bilet durumunu guncelledim
    $pdo->exec("UPDATE Tickets SET status = 'canceled' WHERE id = '$ticket_id'");
    
    // hesaba iade ettim
    $pdo->exec("UPDATE User SET balance = balance + {$ticket['total_price']} WHERE id = '{$ticket['user_id']}'");
        
    return true;
}

// firma fonksiyonlari
function getCompanies() {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT * FROM Bus_Company ORDER BY name");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCompanyById($id) {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT * FROM Bus_Company WHERE id = '$id'");
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function createCompany($name, $logo_path = '') {
    $pdo = getDB();
    $pdo->exec("INSERT INTO Bus_Company (name, logo_path) VALUES ('$name', '$logo_path')");
    return $pdo->lastInsertId();
}

// kupon fonksiyonlari
function getCouponByCode($code) {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT * FROM Coupons WHERE code = '$code'");
    return $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
}

function createCoupon($code, $discount, $usage_limit, $expire_date) {
    $pdo = getDB();
    $pdo->exec("INSERT INTO Coupons (code, discount, usage_limit, expire_date) VALUES ('$code', '$discount', '$usage_limit', '$expire_date')");
    return $pdo->lastInsertId();
}

function deleteCoupon($coupon_id) {
    $pdo = getDB();
    $pdo->exec("DELETE FROM Coupons WHERE id = '$coupon_id'");
    return true;
}

// diğer fonksiyonlar
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isCompanyAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'company';
}

function isUser() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'user';
}

function requireRole($allowedRoles) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
    
    $userRole = $_SESSION['user_role'];
    if (!in_array($userRole, $allowedRoles)) {
        header('Location: index.php');
        exit();
    }
}

function redirectIfNotLoggedIn() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
}
?>