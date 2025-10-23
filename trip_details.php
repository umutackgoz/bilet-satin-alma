<?php
session_start();

require_once 'includes/config.php';
require_once 'includes/functions.php';

$trip_id = $_GET['id'] ?? '';
$trip = null;

// kullanici bilgisini çektim  
$user = isset($_SESSION['user_id']) ? getUserById($_SESSION['user_id']) : null;

if ($trip_id) {
    // sefer bilgisini çektim
    $trip = getTripById($trip_id);
}

if (!$trip) {
    // anasayfaya yonlendirdim
    header('Location: index.php');
    exit();
}

// koltukl bilgisini çektim
$booked_seats = getBookedSeats($trip_id);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sefer Detayları - şubilet</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="trip-card">
            <h2><?php echo htmlspecialchars($trip['company_name']); ?> Firması Sefer Detayları</h2>
            
            <div class="profile-info">
                <div class="form-group">
                    <label>Kalkış Noktası:</label>
                    <p><strong><?php echo htmlspecialchars($trip['departure_city']); ?></strong></p>
                </div>
                
                <div class="form-group">
                    <label>Varış Noktası:</label>
                    <p><strong><?php echo htmlspecialchars($trip['destination_city']); ?></strong></p>
                </div>
                
                <div class="form-group">
                    <label>Kalkış Zamanı ve Tarihi:</label>
                    <p style="color: yellow;"><strong><?php echo date('d.m.Y H:i', strtotime($trip['departure_time'])); ?></strong></p>
                </div>
                
                <div class="form-group">
                    <label>Varış Zamanı ve Tarihi:</label>
                    <p><strong><?php echo date('d.m.Y H:i', strtotime($trip['arrival_time'])); ?></strong></p>
                </div>
                
                <div class="form-group">
                    <label>Bilet Fiyatı:</label>
                    <p><strong><?php echo $trip['price']; ?> TL</strong></p>
                </div>
                
                <div class="form-group">
                    <label>Otobüs Kapasitesi:</label>
                    <p><strong><?php echo $trip['capacity']; ?> adet koltuk</strong></p>
                </div>
            </div>
            
            <div style="margin-top: 30px;">
                <h3>Koltuk Durumu</h3>
                <p><strong><?php echo count($booked_seats); ?></strong> koltuk dolu, <strong><?php echo ($trip['capacity'] - count($booked_seats)); ?></strong> koltuk boş durumda.</p>
                
                <?php if (!empty($booked_seats)): ?>
                    <p style="color: #e74c3c;">Dolu koltuk numaraları: <?php echo implode(', ', $booked_seats); ?></p>
                <?php endif; ?>
            </div>
            
            <div style="margin-top: 30px; text-align: center;">
                <a href="index.php" class="btn btn-secondary">Ana Sayfaya Git</a>
                
                <?php
                $departure_time = strtotime($trip['departure_time']);
                $current_time = time();
                ?>
                
                <?php if ($user && $user['role'] === 'user'): ?>
                    <?php if (count($booked_seats) < $trip['capacity']): ?>
                        <a href="buy_ticket.php?id=<?php echo $trip['id']; ?>" class="btn btn-success">Hemen Bilet Satın Al</a>
                    <?php else: ?>
                        <span class="btn btn-danger" style="opacity: 0.8;">Üzgünüz, tüm koltuklar DOLU!</span>
                    <?php endif; ?>
                <?php elseif (!$user): ?>
                    <a href="login.php" class="btn btn-primary">Bilet Almak İçin Lütfen Giriş Yapın</a>
                <?php else: ?>
                    <span class="btn btn-secondary" style="opacity: 0.6;">Sadece Kullanıcı Rolündeki hesaplar bilet alabilir</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>