<?php
session_start();

require_once 'includes/config.php';
require_once 'includes/functions.php';

// kullanıcı login olmuşmu kontrol ettim
$user = isset($_SESSION['user_id']) ? getUserById($_SESSION['user_id']) : null;

$pdo = getDB();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sefer Ara - şubilet</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="search-header">
            <h2>Sefer Arama Sonuçları</h2>
            <p class="search-subtitle">Aradığınız kriterlere uygun seferleri görüntüleyin</p>
        </div>
        
        <form method="GET" action="search_trips.php" class="search-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="departure_city">Nereden:</label>
                    <input type="text" id="departure_city" name="departure_city" required value="<?php echo htmlspecialchars($_GET['departure_city'] ?? ''); ?>" placeholder="Kalkış şehri">
                </div>
                
                <div class="form-group">
                    <label for="arrival_city">Nereye:</label>
                    <input type="text" id="arrival_city" name="arrival_city" required value="<?php echo htmlspecialchars($_GET['arrival_city'] ?? ''); ?>" placeholder="Varış şehri">
                </div>
                
                <div class="form-group">
                    <label for="departure_date">Tarih:</label>
                    <input type="date" id="departure_date" name="departure_date" required value="<?php echo htmlspecialchars($_GET['departure_date'] ?? ''); ?>">
                </div>
                
                <div class="form-group search-button-group">
                    <button type="submit" class="btn btn-primary btn-large">Aramayı Düzenle</button>
                </div>
            </div>
        </form>
        
        <?php
        if (isset($_GET['departure_city']) && isset($_GET['arrival_city']) && isset($_GET['departure_date'])) {
            
            $trips = searchTrips($_GET['departure_city'], $_GET['arrival_city'], $_GET['departure_date']);
            
            if (empty($trips)) {
                echo '<div class="message error">';
                echo '<h4>Sefer Bulunamadı</h4>';
                echo '<p>Aradığınız kriterlere uygun aktif sefer bulunamadı. Lütfen başka bir tarih veya güzergah deneyin.</p>';
                echo '</div>';
            } else {
                echo '<div class="results-header">';
                echo '<h3>Bulunan Seferler (' . count($trips) . ' Adet)</h3>';
                echo '<p class="results-subtitle">Aşağıdaki seferlerden birini seçerek bilet satın alabilirsiniz</p>';
                echo '</div>';
                
                echo '<div class="trips-list">';
                
                foreach ($trips as $trip) {
                    $departure_time = date('d.m.Y H:i', strtotime($trip['departure_time']));
                    $arrival_time = date('d.m.Y H:i', strtotime($trip['arrival_time']));
                    $duration = calculateDuration($trip['departure_time'], $trip['arrival_time']);
                    
                    echo '<div class="trip-card">';
                    echo '<div class="trip-header">';
                    echo '<h4>' . htmlspecialchars($trip['company_name']) . '</h4>';
                    echo '<span class="trip-status">Aktif</span>';
                    echo '</div>';
                    
                    echo '<div class="trip-route">';
                    echo '<div class="route-info">';
                    echo '<span class="departure-city">' . htmlspecialchars($trip['departure_city']) . '</span>';
                    echo '<span class="route-arrow">→</span>';
                    echo '<span class="arrival-city">' . htmlspecialchars($trip['destination_city']) . '</span>';
                    echo '</div>';
                    echo '</div>';
                    
                    echo '<div class="trip-details">';
                    echo '<div class="detail-item">';
                    echo '<span class="detail-label">Kalkış:</span>';
                    echo '<span class="detail-value">' . $departure_time . '</span>';
                    echo '</div>';
                    echo '<div class="detail-item">';
                    echo '<span class="detail-label">Varış:</span>';
                    echo '<span class="detail-value">' . $arrival_time . '</span>';
                    echo '</div>';
                    echo '<div class="detail-item">';
                    echo '<span class="detail-label">Süre:</span>';
                    echo '<span class="detail-value">' . $duration . '</span>';
                    echo '</div>';
                    echo '<div class="detail-item">';
                    echo '<span class="detail-label">Kapasite:</span>';
                    echo '<span class="detail-value">' . $trip['capacity'] . ' koltuk</span>';
                    echo '</div>';
                    echo '</div>';
                    
                    echo '<div class="trip-price">';
                    echo '<span class="price-amount">' . number_format($trip['price'], 0, ',', '.') . ' TL</span>';
                    echo '<a href="trip_details.php?id=' . $trip['id'] . '" class="btn btn-primary">Sefer Detayları</a>';
                    echo '</div>';
                    
                    echo '</div>';
                }
                
                echo '</div>';
            }
        } else {
            echo '<div class="message info">';
            echo '<h4>Arama Yapın</h4>';
            echo '<p>Sefer aramak için yukarıdaki formu kullanabilirsiniz. Kalkış ve varış şehirlerini yazın.</p>';
            echo '</div>';
        }
        
        // Yolculuk suresini hesapladım
        function calculateDuration($departure, $arrival) {
            $departure_time = new DateTime($departure);
            $arrival_time = new DateTime($arrival);
            $interval = $departure_time->diff($arrival_time);
            
            if ($interval->h > 0 && $interval->i > 0) {
                return $interval->h . ' saat ' . $interval->i . ' dakika';
            } elseif ($interval->h > 0) {
                return $interval->h . ' saat';
            } else {
                return $interval->i . ' dakika';
            }
        }
        ?>
    </div>

    <?php include 'includes/footer.php'; ?>
    
    <script>
        function centerDateInputs() {
            const dateInputs = document.querySelectorAll('input[type="date"]');
            dateInputs.forEach(input => {
                input.style.textAlign = 'center';
                input.style.padding = '0';
                input.style.lineHeight = '1';
                input.style.verticalAlign = 'middle';
            });
        }
        
        document.addEventListener('DOMContentLoaded', centerDateInputs);
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(centerDateInputs, 100);
            setTimeout(centerDateInputs, 500);
            setTimeout(centerDateInputs, 1000);
            setTimeout(centerDateInputs, 2000);
        });
        
        window.addEventListener('load', function() {
            setTimeout(centerDateInputs, 100);
            setTimeout(centerDateInputs, 500);
        });
        
        document.addEventListener('change', function(e) {
            if (e.target.type === 'date') {
                setTimeout(() => centerDateInputs(), 100);
            }
        });
    </script>
</body>
</html>