<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pdo = getDB();
$success = '';
$error = '';

// bilet iptali
if (isset($_POST['cancel_ticket'])) {
    $ticket_id = $_POST['ticket_id'];
    $user_id = $_SESSION['user_id'];
    
    // biletin durmunu kontrol ettim
    $stmt = $pdo->query("SELECT t.status, trip.departure_time FROM Tickets t JOIN Trips trip ON t.trip_id = trip.id WHERE t.id = '$ticket_id' AND t.user_id = '$user_id'");
    $ticket_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $ticket_status = $ticket_data['status'] ?? 'yok';
    
    if ($ticket_status === 'canceled') {
        $error = 'Bu bilet zaten iptal edilmiş.';
    } else if ($ticket_status === 'yok') {
        $error = 'Bilet bulunamadı veya size ait değil.';
    } else {
        
        // 1 saat kurali
        $departure_time = strtotime($ticket_data['departure_time']);
        $current_time = time(); 
        $time_remaining = $departure_time - $current_time;
        
        if ($time_remaining < 3600) { // 1 saat = 3600 saniye
            $remaining_minutes = round($time_remaining / 60, 0);
            $error = "Bilet sadece sefer saatinden en az 1 saat önce iptal edilebilir. Kalan süre: {$remaining_minutes} dakika.";
        } else {
            try {
                // bileti iptasl ettim
                cancelTicket($ticket_id);
                $success = 'Bilet başarıyla iptal edildi ve ücret hesabınıza iade edildi.';
            } catch (Exception $e) {
                $error = 'İptal işlemi başarısız oldu: ' . $e->getMessage();
            }
        }
    }
}

// bilet listesi çektim
$tickets = getUserTrips($_SESSION['user_id']);
foreach ($tickets as &$ticket) {
    // koltuk numaralarını çektim
    $seat_stmt = $pdo->query("SELECT seat_number FROM Booked_Seats WHERE ticket_id = '{$ticket['id']}'");
    $seat_numbers = array_column($seat_stmt->fetchAll(PDO::FETCH_ASSOC), 'seat_number');
    $ticket['seat_numbers'] = implode(', ', $seat_numbers);
    
    $departure_time = strtotime($ticket['departure_time']);
    $current_time = time();
    $ticket['time_remaining'] = $departure_time - $current_time;
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biletlerim - şubilet</title>
    <link rel="stylesheet" href="css/style.css"> 
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <h2>Aldığım Biletler ve Hesap Bilgileri</h2> 
        
        <?php
        $user = getUserById($_SESSION['user_id']);
        ?>
        
        <div class="profile-card">
            <h3>Hesap Durumu</h3>
            <div class="profile-info">
                <div style="border: 1px solid #30363d; padding: 10px;">
                    <label>Mevcut Bakiyeniz:</label>
                    <p style="color: #4ade80;"><strong><?php echo $user['balance']; ?> TL</strong></p>
                </div>
                <div>
                    <label>Ad Soyad:</label>
                    <p><strong><?php echo htmlspecialchars($user['full_name']); ?></strong></p>
                </div>
                <div>
                    <label>E-posta:</label>
                    <p><strong><?php echo htmlspecialchars($user['email']); ?></strong></p>
                </div>
            </div>
        </div>
        
        <?php if ($success): ?>
            <div class="message success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <h3>Bilet Listem</h3>
        
        <?php if (empty($tickets)): ?>
            <div class="message info">Hiç biletiniz yok. Hemen bir tane alın!</div>
        <?php else: ?>
            <div class="table">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 10%;">Bilet ID</th>
                            <th style="width: 10%;">Firma Adı</th>
                            <th style="width: 15%;">Güzergah (Kalkış-Varış)</th>
                            <th style="width: 15%;">Kalkış Tarih ve Saat</th>
                            <th style="width: 10%;">Koltuk No(lar)</th>
                            <th style="width: 8%;">Toplam Tutar</th>
                            <th style="width: 12%;">Bilet Durumu</th> 
                            <th style="width: 20%;">Yapılacak İşlemler</th> </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $ticket): ?>
                            <tr>
                                <td><?php echo $ticket['id']; ?></td>
                                <td><?php echo htmlspecialchars($ticket['company_name']); ?></td>
                                <td><?php echo htmlspecialchars($ticket['departure_city']); ?> &rarr; <?php echo htmlspecialchars($ticket['destination_city']); ?></td>
                                <td><?php echo date('d.m.Y H:i', strtotime($ticket['departure_time'])); ?></td>
                                <td><?php echo !empty($ticket['seat_numbers']) ? $ticket['seat_numbers'] : 'Yok'; ?></td>
                                <td><?php echo $ticket['total_price']; ?> TL</td>
                                <td>
                                    <?php
                                    // mantik yazdim
                                    if ($ticket['time_remaining'] <= 0) {
                                        echo '<span style="color: #fca5a5;">SEFER BİTTİ</span>';
                                    } elseif ($ticket['status'] === 'canceled') {
                                        echo '<span style="color: red;">İPTAL EDİLDİ</span>'; 
                                    } elseif ($ticket['status'] === 'active') {
                                        echo '<span style="color: green;">AKTİF</span>'; 
                                    }
                                    ?>
                                </td>
                                <td>
                                    <div class="action-group">
                                    <?php if ($ticket['status'] === 'active'): ?>
                                        
                                        <a href="print_ticket.php?id=<?php echo $ticket['id']; ?>" class="btn btn-primary" target="_blank">PDF Bilet</a>
                                        
                                        <?php 
                                            // 1 saat kurali kontrol ettim
                                            if ($ticket['time_remaining'] >= 3600): 
                                        ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                                                <button type="submit" name="cancel_ticket" class="btn btn-danger">İptal Et</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="action-status-text">İptal Hakkı Bitti</span>
                                        <?php endif; ?>
                                        
                                    <?php else: ?>
                                        <span class="action-status-text">İşlem Yapılamaz</span>
                                    <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="index.php" class="btn btn-secondary">Ana Sayfaya Geri Dön</a>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>