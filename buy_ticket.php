<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/config.php';
require_once 'includes/functions.php'; 

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'user') {
    header('Location: login.php');
    exit();
}

$pdo = getDB();

$trip_id = $_GET['id'] ?? '';
$trip = getTripById($trip_id);
// kullanici bilgisini çektim
$user = getUserById($_SESSION['user_id']); 

if (!$trip) {
    header('Location: index.php');
    exit();
}

$booked_seats = getBookedSeats($trip_id);
$available_seats = [];

// uygun koltuklari olusturdum
for ($i = 1; $i <= $trip['capacity']; $i++) {
    if (!in_array($i, $booked_seats)) {
        $available_seats[] = $i;
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_seats = $_POST['selected_seats'] ?? [];
    $coupon_code = $_POST['coupon_code'] ?? '';
    $coupon_id = null;
    
    // array kontrolu yaptim
    if (!is_array($selected_seats) || count($selected_seats) === 0) {
        $error = 'En az bir koltuk seçmelisiniz.';
    } else {
        
        // koltuk kontrolu yaptim
        $subtotal = count($selected_seats) * $trip['price'];
        $total_price = $subtotal;
        
        // kupon kontrolu yaptım
        if ($coupon_code) {
            $coupon = getCouponByCode($coupon_code);
            if ($coupon) {
                $discount_amount = $subtotal * ($coupon['discount'] / 100);
                $total_price = $subtotal - $discount_amount;
                $coupon_id = $coupon['id'];
            }
        }
        
        // bakiye kontrolu yaptim
        $user_balance_check = getUserById($_SESSION['user_id'])['balance'];
        if ($user_balance_check < $total_price) {
            $error = 'Hesabınızda yeterli bakiye yok. Mevcut bakiye: ' . $user_balance_check . ' TL';
        } else {
            try {
                $ticket_id = purchaseTicket($_SESSION['user_id'], $trip_id, $selected_seats, $total_price, $coupon_id);
                $success = 'Bilet başarıyla alındı! Bilet Numaranız: ' . $ticket_id . '!';
            } catch (Exception $e) {
                $error = 'Bilet satın alma sırasında hata oluştu: ' . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bilet Satın Alma - şubilet</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <h2>Bilet Satın Alma Sayfası</h2>
        
        <div class="trip-card">
            <h3><?php echo htmlspecialchars($trip['company_name']); ?></h3>
            <p><strong>Güzergah:</strong> <?php echo htmlspecialchars($trip['departure_city']); ?> &rarr; <?php echo htmlspecialchars($trip['destination_city']); ?></p>
            <p><strong>Kalkış Tarihi/Saati:</strong> <?php echo date('d.m.Y H:i', strtotime($trip['departure_time'])); ?></p>
            <p><strong>Tek Koltuk Fiyatı:</strong> <?php echo $trip['price']; ?> TL</p>
            <p style="color: #4ade80;"><strong>Mevcut Bakiyeniz:</strong> <?php echo $user['balance']; ?> TL</p>
        </div>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="message success"><?php echo $success; ?></div>
            <div style="text-align: center; margin: 20px 0;">
                <a href="my_tickets.php" class="btn btn-primary">Biletlerime Git</a>
                <a href="index.php" class="btn btn-secondary">Ana Sayfaya Dön</a>
            </div>
        <?php else: ?>
            
            <form method="POST" class="seat-selection">
                <h3>Koltuk Seçimi Yapın</h3>
                <p>Seçtiğiniz koltuklar için ödeme yapacaksınız.</p>
                
                <div class="seat-grid">
                    <?php for ($i = 1; $i <= $trip['capacity']; $i++): ?>
                        <?php $is_occupied = in_array($i, $booked_seats); ?>
                        <div class="seat-container">
                            <input type="checkbox" 
                                   id="seat_cbox_<?php echo $i; ?>" 
                                   name="selected_seats[]" 
                                   value="<?php echo $i; ?>"
                                   <?php echo $is_occupied ? 'disabled' : ''; ?>>
                            <label for="seat_cbox_<?php echo $i; ?>" 
                                   class="seat <?php echo $is_occupied ? 'occupied' : ''; ?>">
                                <?php echo $i; ?>
                            </label>
                        </div>
                    <?php endfor; ?>
                </div>
                
                <?php if (!empty($available_seats)): ?>
                    <div style="margin-top: 30px;">
                        <h3>Kupon Kodunuz Var mı?</h3>
                        <div class="form-group">
                            <input type="text" id="coupon_code" name="coupon_code" placeholder="Kupon Kodunu Buraya Giriniz">
                            <button type="button" id="apply_coupon" class="btn btn-primary" style="margin-left: 10px;">Uygula</button>
                        </div>
                        <div id="coupon_result" style="margin-top: 10px;"></div>
                    </div>
                    
                    <!-- Fiyat Özeti -->
                    <div id="price_summary" style="margin-top: 30px; padding: 20px; background: var(--bg-card); border-radius: var(--radius-lg); border: 1px solid var(--glass-border);">
                        <h3>Fiyat Özeti</h3>
                        <div id="price_details">
                            <p>Seçilen Koltuk Sayısı: <span id="selected_seats_count">0</span></p>
                            <p>Birim Fiyat: <span id="unit_price"><?php echo $trip['price']; ?></span> TL</p>
                            <p>Ara Toplam: <span id="subtotal">0</span> TL</p>
                            <p id="discount_line" style="display: none;">İndirim: <span id="discount_amount">0</span> TL</p>
                            <hr style="margin: 10px 0;">
                            <p><strong>Toplam: <span id="total_price">0</span> TL</strong></p>
                        </div>
                    </div>
                    
                    <div style="margin-top: 30px; text-align: center;">
                        <button type="submit" class="btn btn-success">Ödemeyi Yap & Bilet Al</button>
                        <a href="trip_details.php?id=<?php echo $trip_id; ?>" class="btn btn-secondary">Vazgeç</a>
                    </div>
                <?php else: ?>
                    <div class="message error">Bu sefer için uygun koltuk kalmamış.</div>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>
    
    <script>
        // kupon ve fiyat hesaplama
        let appliedCoupon = null;
        const unitPrice = <?php echo $trip['price']; ?>;
        
        // koltuk secimi degistiginde fiyati guncelledim
        function updatePriceSummary() {
            const selectedSeats = document.querySelectorAll('input[name="selected_seats[]"]:checked');
            const seatCount = selectedSeats.length;
            const subtotal = seatCount * unitPrice;
            
            document.getElementById('selected_seats_count').textContent = seatCount;
            document.getElementById('subtotal').textContent = subtotal.toFixed(2);
            
            let totalPrice = subtotal;
            let discountAmount = 0;
            
            // kupon indirimi hesapladim
            if (appliedCoupon) {
                discountAmount = subtotal * (appliedCoupon.discount / 100);
                totalPrice = subtotal - discountAmount;
                
                document.getElementById('discount_line').style.display = 'block';
                document.getElementById('discount_amount').textContent = discountAmount.toFixed(2);
            } else {
                document.getElementById('discount_line').style.display = 'none';
            }
            
            document.getElementById('total_price').textContent = totalPrice.toFixed(2);
        }
        
        // kupon uygula butonu için
        document.getElementById('apply_coupon').addEventListener('click', function() {
            const couponCode = document.getElementById('coupon_code').value.trim();
            const resultDiv = document.getElementById('coupon_result');
            
            if (!couponCode) {
                resultDiv.innerHTML = '<div class="message error">Lütfen kupon kodunu giriniz.</div>';
                return;
            }
            
            // ajax ile kupon kontrolu yaptim
            fetch('check_coupon.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'coupon_code=' + encodeURIComponent(couponCode)
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);
                if (data.success) {
                    appliedCoupon = data.coupon;
                    resultDiv.innerHTML = '<div class="message success">Kupon başarıyla uygulandı! İndirim: %' + data.coupon.discount + '</div>';
                    updatePriceSummary();
                } else {
                    appliedCoupon = null;
                    resultDiv.innerHTML = '<div class="message error">' + data.message + '</div>';
                    updatePriceSummary();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                resultDiv.innerHTML = '<div class="message error">Kupon kontrolü sırasında hata oluştu: ' + error.message + '</div>';
            });
        });
        
        // koltuk secimi degistiginde fiyati guncelledim
        document.querySelectorAll('input[name="selected_seats[]"]').forEach(checkbox => {
            checkbox.addEventListener('change', updatePriceSummary);
        });
        
        // sayfa yuklenince fiyati guncelledim
        document.addEventListener('DOMContentLoaded', function() {
            updatePriceSummary();
        });
    </script>
</body>
</html>