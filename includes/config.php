<?php
// veritabani ayarlari yaptim
$db_file =  __DIR__ . '/../database/bus_tickets.db';

function getDB() {
    global $db_file;
    
    try {
        
        $pdo = new PDO('sqlite:' . $db_file);
        // hata kontrolu yaptim
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
        return $pdo;
    } catch (PDOException $e) {
        die('Veritabanı bağlantı hatası: ' . $e->getMessage());
    }
}

// veritabanini baslatma
function initDatabase() {
    $pdo = getDB();
    
    // tablolari olusturdum
    $pdo->exec("CREATE TABLE IF NOT EXISTS Bus_Company (
        id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4)))),
        name TEXT NOT NULL UNIQUE,
        logo_path TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS User (
        id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4)))),
        full_name TEXT,
        email TEXT NOT NULL UNIQUE,
        role TEXT NOT NULL DEFAULT 'user',
        password TEXT NOT NULL,
        company_id TEXT,
        balance INTEGER DEFAULT 800,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES Bus_Company(id)
    )");
    
    // diger tablolar 
    $pdo->exec("CREATE TABLE IF NOT EXISTS Coupons (
        id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4)))),
        code TEXT NOT NULL UNIQUE,
        discount REAL NOT NULL,
        usage_limit INTEGER NOT NULL,
        expire_date DATETIME NOT NULL,
        is_active INTEGER DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS Trips (
        id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4)))),
        company_id TEXT NOT NULL,
        destination_city TEXT NOT NULL,
        arrival_time DATETIME NOT NULL,
        departure_time DATETIME NOT NULL,
        departure_city TEXT NOT NULL,
        price INTEGER NOT NULL,
        capacity INTEGER NOT NULL,
        created_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (company_id) REFERENCES Bus_Company(id)
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS Tickets (
        id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4)))),
        trip_id TEXT NOT NULL,
        user_id TEXT NOT NULL,
        status TEXT DEFAULT 'active' NOT NULL,
        total_price INTEGER NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (trip_id) REFERENCES Trips(id),
        FOREIGN KEY (user_id) REFERENCES User(id)
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS User_Coupons (
        id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4)))),
        coupon_id TEXT NOT NULL,
        user_id TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (coupon_id) REFERENCES Coupons(id),
        FOREIGN KEY (user_id) REFERENCES User(id)
    )");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS Booked_Seats (
        id TEXT PRIMARY KEY DEFAULT (lower(hex(randomblob(4)))),
        ticket_id TEXT NOT NULL,
        seat_number INTEGER NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (ticket_id) REFERENCES Tickets(id)
    )");
    
    // admin kullanici ekledim
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM User WHERE role = 'admin'");
    $stmt->execute();
    $adminCount = $stmt->fetchColumn();
    
    if ($adminCount == 0) {
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO User (full_name, email, role, password) VALUES ('Admin User', 'admin@proton.me', 'admin', '$adminPassword')");
    }
    
    // kupon tablosuna sutunları ekledim
    try {
        $pdo->exec("ALTER TABLE Coupons ADD COLUMN is_active INTEGER DEFAULT 1");
    } catch (Exception $e) {
    }
    
    // kuponlari aktif ettım
    try {
        $pdo->exec("UPDATE Coupons SET is_active = 1 WHERE is_active IS NULL OR is_active = 0");
    } catch (Exception $e) {
    }
    
    // firmalar ekledim
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Bus_Company");
    $stmt->execute();
    $companyCount = $stmt->fetchColumn();
    
    if ($companyCount == 0) {
        $companies = [
            'Metro Turizm',
            'Kamil Koç',
            'Ulusoy',
            'Pamukkale',
        ];
        
        foreach ($companies as $company) {
             // exec ile calıstırdım
            $pdo->exec("INSERT INTO Bus_Company (name) VALUES ('$company')");
        }
    }
}

// veritabanini baslat
// initDatabase(); 
?>