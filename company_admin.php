<?php
session_start();

require_once 'includes/config.php';
require_once 'includes/functions.php';

// fırma admın rolu kontrolu yaptım
requireRole(['company']);

$pdo = getDB();
$user = getUserById($_SESSION['user_id']);
$company = getCompanyById($user['company_id']);
$success = '';
$error = '';

// post ıstegını olusşturdum
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_trip'])) {
        $departure_city = trim($_POST['departure_city']);
        $destination_city = trim($_POST['destination_city']);
        $departure_date = $_POST['departure_date'];
        $departure_hour = $_POST['departure_hour'];
        $arrival_date = $_POST['arrival_date'];
        $arrival_hour = $_POST['arrival_hour'];
        $price = (int) $_POST['price']; 
        $capacity = (int) $_POST['capacity'];
        
        $departure_time = $departure_date . ' ' . $departure_hour;
        $arrival_time = $arrival_date . ' ' . $arrival_hour;
        
        if (empty($departure_city) || empty($destination_city) || empty($departure_date) || empty($departure_hour) || empty($arrival_date) || empty($arrival_hour) || $price <= 0 || $capacity <= 0) {
            $error = 'Tüm sefer alanları düzgün doldurulmalıdır.';
        } else {
            try {
                createTrip($user['company_id'], $departure_city, $destination_city, $departure_time, $arrival_time, $price, $capacity);
                $success = 'Sefer başarıyla oluşturuldu.';
            } catch (Exception $e) {
                $error = 'Sefer oluşturulurken hata oluştu: ' . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['update_trip'])) {
        $trip_id = $_POST['trip_id'];
        $departure_city = trim($_POST['departure_city']);
        $destination_city = trim($_POST['destination_city']);
        $departure_date = $_POST['departure_date'];
        $departure_hour = $_POST['departure_hour'];
        $arrival_date = $_POST['arrival_date'];
        $arrival_hour = $_POST['arrival_hour'];
        $price = (int) $_POST['price'];
        $capacity = (int) $_POST['capacity'];
        
        $departure_time = $departure_date . ' ' . $departure_hour;
        $arrival_time = $arrival_date . ' ' . $arrival_hour;
        
        if (empty($departure_city) || empty($destination_city) || empty($departure_date) || empty($departure_hour) || empty($arrival_date) || empty($arrival_hour) || $price <= 0 || $capacity <= 0) {
            $error = 'Tüm sefer alanları düzgün doldurulmalıdır.';
        } else {
            try {
                $sql = "UPDATE Trips SET departure_city = '$departure_city', destination_city = '$destination_city', departure_time = '$departure_time', arrival_time = '$arrival_time', price = $price, capacity = $capacity WHERE id = '$trip_id' AND company_id = '{$user['company_id']}'";
                $pdo->exec($sql);
                $success = 'Sefer başarıyla güncellendi.';
            } catch (Exception $e) {
                $error = 'Sefer güncellenirken hata oluştu: ' . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['delete_trip'])) {
        $trip_id = $_POST['trip_id'];
        
        try {
            // bilet kontrolu yaptim
            $stmt = $pdo->query("SELECT COUNT(*) FROM Tickets WHERE trip_id = '$trip_id'");
            $ticket_count = $stmt->fetchColumn();
            
            if ($ticket_count > 0) {
                $error = 'Bu sefere ait biletler olduğu için sefer silinemez.';
            } else {
                $pdo->exec("DELETE FROM Trips WHERE id = '$trip_id' AND company_id = '{$user['company_id']}'");
                $success = 'Sefer başarıyla silindi.';
            }
        } catch (Exception $e) {
            $error = 'Sefer silinirken hata oluştu: ' . $e->getMessage();
        }
    }
    
    // kupon olusturma isteği oluşturdum
    if (isset($_POST['create_coupon'])) {
        $code = trim($_POST['coupon_code']);
        $discount = (float) $_POST['coupon_discount'];
        $usage_limit = (int) $_POST['coupon_usage_limit'];
        $expire_date = $_POST['coupon_expire_date'];
        $expire_time = $_POST['coupon_expire_time'];
        $expire_datetime = $expire_date . ' ' . $expire_time;
        
        if (empty($code) || $discount <= 0 || $usage_limit <= 0 || empty($expire_date)) {
            $error = 'Tüm kupon alanları düzgün doldurulmalıdır.';
        } else {
            try {
                // kuponu oluşturdum
                createCoupon($code, $discount, $usage_limit, $expire_datetime);
                $success = 'Kupon başarıyla oluşturuldu.';
            } catch (Exception $e) {
                $error = 'Kupon oluşturulurken hata oluştu: ' . $e->getMessage();
            }
        }
    }
}

// firma seferlerini çektim
$stmt = $pdo->query("SELECT * FROM Trips WHERE company_id = '{$user['company_id']}' ORDER BY departure_time ASC");
$trips = $stmt->fetchAll(PDO::FETCH_ASSOC);

// sefer istatistiklerini çektim
$total_trips = count($trips);
$future_trips = array_filter($trips, function($trip) {
    return strtotime($trip['departure_time']) > time();
});

$stmt = $pdo->query("SELECT COUNT(*) FROM Tickets t JOIN Trips tr ON t.trip_id = tr.id WHERE tr.company_id = '{$user['company_id']}' AND t.status = 'active'");
$total_tickets = $stmt->fetchColumn();

// kupon istatistiklerini çektim
$stmt = $pdo->query("SELECT COUNT(*) FROM Coupons");
$total_coupons = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Firma Yönetimi - <?php echo htmlspecialchars($company['name']); ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <h2>Firma Yönetim Sayfası - <?php echo htmlspecialchars($company['name']); ?></h2>
        
        <?php if ($success): ?>
            <div class="message success">BAŞARILI: <?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error">HATA: <?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card" style="border: 1px solid #3498db;">
                <div class="number"><?php echo $total_trips; ?></div>
                <div class="label">Toplam Seferiniz</div>
            </div>
            <div class="stat-card" style="border: 1px solid #27ae60;">
                <div class="number"><?php echo count($future_trips); ?></div>
                <div class="label">Gelecek Aktif Seferler</div>
            </div>
            <div class="stat-card" style="border: 1px solid #e74c3c;">
                <div class="number"><?php echo $total_tickets; ?></div>
                <div class="label">Aktif Satılan Bilet</div>
            </div>
            <div class="stat-card" style="border: 1px solid #95a5a6;">
                <div class="number"><?php echo $total_coupons; ?></div>
                <div class="label">Tüm Sistem Kuponları</div>
            </div>
        </div>
        
        <div class="search-form">
            <h3>Yeni Otobüs Seferi Oluşturma Formu</h3>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="departure_city">Kalkış Şehri:</label>
                        <input type="text" id="departure_city" name="departure_city" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="destination_city">Varış Şehri:</label>
                        <input type="text" id="destination_city" name="destination_city" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="departure_date">Kalkış Tarihi:</label>
                        <input type="date" id="departure_date" name="departure_date" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="departure_hour">Kalkış Saati:</label>
                        <input type="time" id="departure_hour" name="departure_hour" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="arrival_date">Varış Tarihi:</label>
                        <input type="date" id="arrival_date" name="arrival_date" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="arrival_hour">Varış Saati:</label>
                        <input type="time" id="arrival_hour" name="arrival_hour" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Bilet Fiyatı (TL, Min 1):</label>
                        <input type="number" id="price" name="price" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="capacity">Koltuk Kapasitesi (Min 1):</label>
                        <input type="number" id="capacity" name="capacity" min="1" required>
                    </div>
                </div>
                
                <div class="form-row">
                    
                    <div class="form-group">
                        <button type="submit" name="create_trip" class="btn btn-success">Seferi Veritabanına Kaydet</button>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="search-form">
            <h3>Firma İndirim Kuponu Oluştur</h3>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="coupon_code">Kupon Kodu:</label>
                        <input type="text" id="coupon_code" name="coupon_code" >
                    </div>
                    
                    <div class="form-group">
                        <label for="coupon_discount">İndirim Yüzdesi (1-100):</label>
                        <input type="number" id="coupon_discount" name="coupon_discount" min="1" max="100" >
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="coupon_usage_limit">Kullanım Limiti (Adet):</label>
                        <input type="number" id="coupon_usage_limit" name="coupon_usage_limit" min="1" >
                    </div>
                    
                    <div class="form-group">
                        <label for="coupon_expire_date">Son Kullanma Tarihi:</label>
                        <input type="date" id="coupon_expire_date" name="coupon_expire_date" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="coupon_expire_time">Son Kullanma Saati:</label>
                        <input type="time" id="coupon_expire_time" name="coupon_expire_time" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <button type="submit" name="create_coupon" class="btn btn-success">Yeni Kupon Oluştur</button>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="table">
            <h3>Seferlerimin Listesi</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Güzergah</th>
                        <th>Kalkış Zamanı</th>
                        <th>Varış Zamanı</th>
                        <th>Fiyat</th>
                        <th>Kapasite</th>
                        <th>Sefer Durumu</th>
                        <th>Yapılacak İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trips as $trip): ?>
                        <tr>
                            <td><?php echo $trip['id']; ?></td>
                            <td><?php echo htmlspecialchars($trip['departure_city']); ?> &rarr; <?php echo htmlspecialchars($trip['destination_city']); ?></td>
                            <td><?php echo date('d.m.Y H:i', strtotime($trip['departure_time'])); ?></td>
                            <td><?php echo date('d.m.Y H:i', strtotime($trip['arrival_time'])); ?></td>
                            <td><?php echo $trip['price']; ?> TL</td>
                            <td><?php echo $trip['capacity']; ?></td>
                            <td>
                                <?php
                                $departure_time = strtotime($trip['departure_time']);
                                $current_time = time();
                                
                                if ($departure_time <= $current_time) {
                                    echo '<span style="color: #e74c3c; font-weight: bold;">TAMAMLANDI</span>';
                                } else {
                                    echo '<span style="color: #27ae60; font-weight: bold;">AKTİF</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <a href="trip_details.php?id=<?php echo $trip['id']; ?>" class="btn btn-primary">Detaylar</a>
                                
                                <?php if ($departure_time > $current_time): ?>
                                    <button onclick="editTrip('<?php echo $trip['id']; ?>', '<?php echo htmlspecialchars($trip['departure_city']); ?>', '<?php echo htmlspecialchars($trip['destination_city']); ?>', '<?php echo date('Y-m-d\TH:i', strtotime($trip['departure_time'])); ?>', '<?php echo date('Y-m-d\TH:i', strtotime($trip['arrival_time'])); ?>', '<?php echo $trip['price']; ?>', '<?php echo $trip['capacity']; ?>')" class="btn btn-secondary" style="margin-left: 5px;">Düzenle</button>
                                    
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Bu seferi silmek istediğinizden emin misiniz? Bilet varsa silinmez!')">
                                        <input type="hidden" name="trip_id" value="<?php echo $trip['id']; ?>">
                                        <button type="submit" name="delete_trip" class="btn btn-danger" style="margin-left: 5px;">Seferi Sil</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="table" style="margin-top: 30px;">
            <h3>Tüm Sistemdeki Kuponlar </h3>
            <?php 
            $stmt = $pdo->query("SELECT * FROM Coupons ORDER BY created_at DESC");
            $coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);
            ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kodu</th>
                        <th>İndirim %</th>
                        <th>Kullanım Limiti</th>
                        <th>Son Kullanım Tarihi</th>
                        <th>Durum</th>
                        <th>Oluşturma Tarihi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($coupons as $coupon): ?>
                        <tr>
                            <td><?php echo $coupon['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($coupon['code']); ?></strong></td>
                            <td><?php echo $coupon['discount']; ?>%</td>
                            <td><?php echo $coupon['usage_limit']; ?></td>
                            <td><?php echo date('d.m.Y H:i', strtotime($coupon['expire_date'])); ?></td>
                            <td>
                                <?php
                                $now = time();
                                $expire = strtotime($coupon['expire_date']);
                                
                                // kupon durumu kontrol ettim
                                if (!$coupon['is_active']) {
                                    echo '<span style="color: #e74c3c;">Pasif</span>';
                                } elseif ($expire < $now) {
                                    echo '<span style="color: #e74c3c;">Süresi Dolmuş</span>';
                                } elseif ($coupon['usage_limit'] <= 0) {
                                    echo '<span style="color: #e74c3c;">Limit Bitti</span>';
                                } else {
                                    echo '<span style="color: #27ae60;">Aktif ve Geçerli</span>';
                                }
                                ?>
                            </td>
                            <td><?php echo date('d.m.Y H:i', strtotime($coupon['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="index.php" class="btn btn-secondary">Ana Sayfa</a>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 8px; max-width: 500px; width: 90%; color: #333;">
            <h3>Sefer Bilgilerini Düzenle</h3>
            <form method="POST" id="editForm">
                <input type="hidden" name="trip_id" id="edit_trip_id">
                
                <div class="form-group">
                    <label for="edit_departure_city">Kalkış Şehri:</label>
                    <input type="text" id="edit_departure_city" name="departure_city" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_destination_city">Varış Şehri:</label>
                    <input type="text" id="edit_destination_city" name="destination_city" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_departure_date">Kalkış Tarihi:</label>
                    <input type="date" id="edit_departure_date" name="departure_date" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_departure_hour">Kalkış Saati:</label>
                    <input type="time" id="edit_departure_hour" name="departure_hour" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_arrival_date">Varış Tarihi:</label>
                    <input type="date" id="edit_arrival_date" name="arrival_date" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_arrival_hour">Varış Saati:</label>
                    <input type="time" id="edit_arrival_hour" name="arrival_hour" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_price">Bilet Fiyatı (TL):</label>
                    <input type="number" id="edit_price" name="price" min="1" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_capacity">Koltuk Kapasitesi:</label>
                    <input type="number" id="edit_capacity" name="capacity" min="1" required>
                </div>
                
                <div style="text-align: center; margin-top: 20px;">
                    <button type="submit" name="update_trip" class="btn btn-success">Seferi Güncelle</button>
                    <button type="button" onclick="closeEditModal()" class="btn btn-secondary" style="margin-left: 10px;">İptal Et</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // modal disina tiklandiginda kapatılmasını sağladım
        document.getElementById('editModal').onclick = function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        };
        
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
        
        function fixModalDateInputs() {
            const modalDateInputs = document.querySelectorAll('#editModal input[type="date"]');
            modalDateInputs.forEach(input => {
                input.style.textAlign = 'center';
                input.style.padding = '0';
                input.style.lineHeight = '1';
                input.style.verticalAlign = 'middle';
            });
        }
        
        function editTrip(id, departure_city, destination_city, departure_time, arrival_time, price, capacity) {
            document.getElementById('edit_trip_id').value = id;
            document.getElementById('edit_departure_city').value = departure_city;
            document.getElementById('edit_destination_city').value = destination_city;
            
            const departureDate = departure_time.split('T')[0];
            const departureTime = departure_time.split('T')[1];
            const arrivalDate = arrival_time.split('T')[0];
            const arrivalTime = arrival_time.split('T')[1];
            
            document.getElementById('edit_departure_date').value = departureDate;
            document.getElementById('edit_departure_hour').value = departureTime;
            document.getElementById('edit_arrival_date').value = arrivalDate;
            document.getElementById('edit_arrival_hour').value = arrivalTime;
            
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_capacity').value = capacity;
            document.getElementById('editModal').style.display = 'block';
            
            setTimeout(() => fixModalDateInputs(), 100);
            setTimeout(() => fixModalDateInputs(), 500);
        }
    </script>
</body>
</html>