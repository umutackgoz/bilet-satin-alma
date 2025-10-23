<?php
session_start();

require_once 'includes/config.php';
require_once 'includes/functions.php';

// kullanici bilgisini çektim
$user = null;
if (isset($_SESSION['user_id'])) {
    $user = getUserById($_SESSION['user_id']);
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ana Sayfa - şubilet</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="hero-section">
            <h1>Hoş Geldiniz!</h1>
            <p class="hero-subtitle">En uygun fiyatlarla seyahat edin, güvenli ve konforlu yolculukların keyfini çıkarın</p>
        </div>
        
        <div class="search-section">
            <h2>Sefer Ara ve Bul</h2>
            <form method="GET" action="search_trips.php" class="search-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="departure_city">Nereden (Kalkış):</label>
                        <input type="text" id="departure_city" name="departure_city"  required>
                    </div>
                    
                    <div class="form-group">
                        <label for="arrival_city">Nereye (Varış):</label>
                        <input type="text" id="arrival_city" name="arrival_city"  required>
                    </div>
                    
                    <div class="form-group">
                        <label for="departure_date">Hangi Tarihte:</label>
                        <input type="date" id="departure_date" name="departure_date" required>
                    </div>
                    
                    <div class="form-group search-button-group">
                        <button type="submit" class="btn btn-primary btn-large">
                            Sefer Ara
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <?php
        if (isset($_GET['departure_city']) && isset($_GET['arrival_city']) && isset($_GET['departure_date'])) {
            
            
        } else {
            echo '<div class="popular-routes">';
            echo '<h3>Popüler Rotalarımızı Keşfedin</h3>';
            echo '<p>En çok tercih edilen güzergahlarımızı inceleyin ve hemen biletinizi alın!</p>';
            echo '<div class="route-buttons">';
            echo '<a href="search_trips.php?departure_city=İstanbul&arrival_city=Ankara&departure_date=' . date('Y-m-d', strtotime('+1 day')) . '" class="btn btn-secondary">İstanbul → Ankara</a>';
            echo '<a href="search_trips.php?departure_city=İzmir&arrival_city=İstanbul&departure_date=' . date('Y-m-d', strtotime('+1 day')) . '" class="btn btn-secondary">İzmir → İstanbul</a>';
            echo '<a href="search_trips.php?departure_city=Ankara&arrival_city=Antalya&departure_date=' . date('Y-m-d', strtotime('+1 day')) . '" class="btn btn-secondary">Ankara → Antalya</a>';
            echo '</div>';
            echo '</div>';
        }
        ?>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>