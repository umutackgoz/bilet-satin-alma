<?php
session_start();

require_once 'includes/config.php';
require_once 'includes/functions.php';

// admin rolü kontrolu yaptim
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$company_id = $_GET['id'] ?? null;
$pdo = getDB();

if (!$company_id) {
    header('Location: admin_panel.php');
    exit();
}

// firma bilgilerini çektim
$stmt = $pdo->prepare("SELECT * FROM Bus_Company WHERE id = ?");
$stmt->execute([$company_id]);
$company = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$company) {
    header('Location: admin_panel.php');
    exit();
}

// firma seferlerini çektim
$stmt = $pdo->prepare("
    SELECT t.*, 
    COUNT(bs.id) as booked_seats,
    (t.capacity - COUNT(bs.id)) as available_seats
    FROM Trips t 
    LEFT JOIN Tickets tk ON t.id = tk.trip_id AND tk.status = 'active'
    LEFT JOIN Booked_Seats bs ON tk.id = bs.ticket_id
    WHERE t.company_id = ?
    GROUP BY t.id
    ORDER BY t.departure_time DESC
");
$stmt->execute([$company_id]);
$trips = $stmt->fetchAll(PDO::FETCH_ASSOC);

// istatistikleri çektim
$total_trips = count($trips);
$total_capacity = array_sum(array_column($trips, 'capacity'));
$total_booked = array_sum(array_column($trips, 'booked_seats'));
$total_revenue = 0;

foreach ($trips as $trip) {
    $total_revenue += $trip['booked_seats'] * $trip['price'];
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($company['name']); ?> - Seferler</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h2><?php echo htmlspecialchars($company['name']); ?> - Sefer Yönetimi</h2>
            <a href="admin_panel.php" class="btn btn-secondary">← Admin Paneline Dön</a>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card" style="border: 2px solid blue;">
                <div class="number"><?php echo $total_trips; ?></div>
                <div class="label">Toplam Sefer</div>
            </div>
            <div class="stat-card" style="border: 2px solid green;">
                <div class="number"><?php echo $total_capacity; ?></div>
                <div class="label">Toplam Kapasite</div>
            </div>
            <div class="stat-card" style="border: 2px solid orange;">
                <div class="number"><?php echo $total_booked; ?></div>
                <div class="label">Satılan Bilet</div>
            </div>
            <div class="stat-card" style="border: 2px solid red;">
                <div class="number"><?php echo number_format($total_revenue); ?> TL</div>
                <div class="label">Toplam Gelir</div>
            </div>
        </div>
        
        <!-- sefer tablosu -->
        <div class="table">
            <h3>Sefer Listesi</h3>
            <table>
                <thead>
                    <tr>
                        <th>Sefer ID</th>
                        <th>Güzergah</th>
                        <th>Kalkış</th>
                        <th>Varış</th>
                        <th>Fiyat</th>
                        <th>Kapasite</th>
                        <th>Dolu</th>
                        <th>Boş</th>
                        <th>Doluluk %</th>
                        <th>Durum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trips as $trip): ?>
                        <?php 
                        $occupancy_rate = $trip['capacity'] > 0 ? round(($trip['booked_seats'] / $trip['capacity']) * 100, 1) : 0;
                        $is_full = $trip['available_seats'] <= 0;
                        ?>
                        <tr class="<?php echo $is_full ? 'trip-full' : ''; ?>">
                            <td><?php echo substr($trip['id'], 0, 8); ?>...</td>
                            <td>
                                <strong><?php echo htmlspecialchars($trip['departure_city']); ?></strong> → 
                                <strong><?php echo htmlspecialchars($trip['destination_city']); ?></strong>
                            </td>
                            <td><?php echo date('d.m.Y H:i', strtotime($trip['departure_time'])); ?></td>
                            <td><?php echo date('d.m.Y H:i', strtotime($trip['arrival_time'])); ?></td>
                            <td><?php echo number_format($trip['price']); ?> TL</td>
                            <td><?php echo $trip['capacity']; ?></td>
                            <td><?php echo $trip['booked_seats']; ?></td>
                            <td><?php echo $trip['available_seats']; ?></td>
                            <td>
                                <span class="occupancy-rate <?php echo $occupancy_rate > 80 ? 'high' : ($occupancy_rate > 50 ? 'medium' : 'low'); ?>">
                                    %<?php echo $occupancy_rate; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($is_full): ?>
                                    <span class="status-full">DOLU</span>
                                <?php else: ?>
                                    <span class="status-available">SATIŞTA</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (empty($trips)): ?>
            <div class="message info">
                <h3>Henüz Sefer Yok</h3>
                <p>Bu firma için henüz hiç sefer oluşturulmamış.</p>
                <p>Firma admini giriş yaparak sefer ekleyebilir.</p>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>
    
    <style>
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .trip-full {
            background-color: #ffe6e6;
        }
        
        .occupancy-rate.high {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .occupancy-rate.medium {
            color: #f39c12;
            font-weight: bold;
        }
        
        .occupancy-rate.low {
            color: #27ae60;
            font-weight: bold;
        }
        
        .status-full {
            background-color: #e74c3c;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .status-available {
            background-color: #27ae60;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
    </style>
</body>
</html>
