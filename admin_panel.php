<?php
session_start();

require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$pdo = getDB();
$success = '';
$error = '';

// form gonderme islemleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_company'])) {
        $name = trim($_POST['company_name']);
        if (empty($name)) {
            $error = 'Firma adı boş olamaz.';
        } else {
            try {
                // company olusturdum
                createCompany($name);
                $success = 'Firma başarıyla oluşturuldu.';
            } catch (Exception $e) {
                $error = 'Firma oluşturulurken hata oluştu: ' . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['create_company_admin'])) {
        $full_name = trim($_POST['admin_full_name']);
        $email = trim($_POST['admin_email']);
        $password = $_POST['admin_password'];
        $company_id = $_POST['company_id'];
        
        if (empty($full_name) || empty($email) || empty($password) || empty($company_id)) {
            $error = 'Tüm alanlar doldurulmalıdır.';
        } else {
            try {
                // user oluşturdum
                createUser($full_name, $email, $password, 'company', $company_id);
                $success = 'Firma Admin başarıyla oluşturuldu.';
            } catch (Exception $e) {
                $error = 'Firma Admin oluşturulurken hata oluştu: ' . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['create_coupon'])) {
        $code = trim($_POST['coupon_code']);
        $discount = (float) $_POST['coupon_discount'];
        $usage_limit = (int) $_POST['coupon_usage_limit'];
        $expire_date_input = $_POST['coupon_expire_date']; 
        $expire_date = $expire_date_input . ' 23:59:59';
        
        if (empty($code) || $discount <= 0 || $usage_limit <= 0 || empty($expire_date_input)) {
            $error = 'Tüm kupon alanları düzgün doldurulmalıdır.';
        } else {
            try {
                // kupon olusturdum
                createCoupon($code, $discount, $usage_limit, $expire_date);
                $success = 'Kupon başarıyla oluşturuldu.';
            } catch (Exception $e) {
                $error = 'Kupon oluşturulurken hata oluştu: ' . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['delete_coupon'])) {
        $coupon_id = $_POST['coupon_id'];
        if (!empty($coupon_id)) {
            try {
                deleteCoupon($coupon_id);
                $success = 'Kupon başarıyla silindi.';
            } catch (Exception $e) {
                $error = 'Kupon silinirken hata oluştu: ' . $e->getMessage();
            }
        }
    }
}

// firmalari ve adminleri sunucudan çektim
$companies = getCompanies();
$stmt = $pdo->query("SELECT u.*, bc.name as company_name FROM User u LEFT JOIN Bus_Company bc ON u.company_id = bc.id WHERE u.role = 'company'");
$company_admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stats = [
    'total_companies' => count($companies),
    'total_company_admins' => count($company_admins),
    'total_users' => $pdo->query("SELECT COUNT(*) FROM User WHERE role = 'user'")->fetchColumn(),
    'total_trips' => $pdo->query("SELECT COUNT(*) FROM Trips")->fetchColumn()
];

// kupon listesini çektim
$stmt = $pdo->query("SELECT * FROM Coupons ORDER BY created_at DESC");
$coupons = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Yönetim Paneli</title> <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <h2>Sistem Yöneticisi Paneli</h2>
        
        <?php if ($success): ?>
            <div class="message success">BAŞARILI: <?php echo $success; ?></div> <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error">HATA: <?php echo $error; ?></div> <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card" style="border: 2px solid blue;">
                <div class="number"><?php echo $stats['total_companies']; ?></div>
                <div class="label">Toplam Firma Sayısı</div>
            </div>
            <div class="stat-card" style="border: 2px solid green;">
                <div class="number"><?php echo $stats['total_company_admins']; ?></div>
                <div class="label">Kayıtlı Firma Admin</div>
            </div>
            <div class="stat-card" style="border: 2px solid orange;">
                <div class="number"><?php echo $stats['total_users']; ?></div>
                <div class="label">Normal Kullanıcı</div>
            </div>
            <div class="stat-card" style="border: 2px solid red;">
                <div class="number"><?php echo $stats['total_trips']; ?></div>
                <div class="label">Tüm Seferler</div>
            </div>
        </div>
        
        <div class="admin-grid">
            <div class="admin-card">
                <h3>Yeni Otobüs Firması Oluşturma</h3>
                <form method="POST">
                    <div class="form-group">
                        <label for="company_name">Firma Adı:</label>
                        <input type="text" id="company_name" name="company_name" required>
                    </div>
                    <button type="submit" name="create_company" class="btn btn-primary">Firma Kaydet</button>
                </form>
            </div>
            
            <div class="admin-card">
                <h3>Yeni Firma Admini Tanımlama</h3>
                <form method="POST">
                    <div class="form-group">
                        <label for="admin_full_name">Ad Soyad (Admin):</label>
                        <input type="text" id="admin_full_name" name="admin_full_name" required>
                    </div>
                    <div class="form-group">
                        <label for="admin_email">Email Adresi:</label>
                        <input type="email" id="admin_email" name="admin_email" required>
                    </div>
                    <div class="form-group">
                        <label for="admin_password">Admin Şifresi:</label>
                        <input type="password" id="admin_password" name="admin_password" required>
                    </div>
                    <div class="form-group">
                        <label for="company_id">Atanacak Firma Seç:</label>
                        <select id="company_id" name="company_id" required>
                            <option value="">Firma Seçin</option>
                            <?php foreach ($companies as $company): ?>
                                <option value="<?php echo $company['id']; ?>"><?php echo htmlspecialchars($company['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="create_company_admin" class="btn btn-primary">Firma Admini Oluştur</button>
                </form>
            </div>
            
            <div class="admin-card">
                <h3>Global İndirim Kuponu Oluştur</h3>
                <form method="POST">
                    <div class="form-group">
                        <label for="coupon_code">Kupon Kodu:</label>
                        <input type="text" id="coupon_code" name="coupon_code" required>
                    </div>
                    <div class="form-group">
                        <label for="coupon_discount">İndirim Yüzdesi (1-100):</label>
                        <input type="number" id="coupon_discount" name="coupon_discount" min="1" max="100" required>
                    </div>
                    <div class="form-group">
                        
                        <label for="coupon_usage_limit">Kaç Kez Kullanılacak:</label>
                        <input type="number" id="coupon_usage_limit" name="coupon_usage_limit" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="coupon_expire_date">Son Kullanma Tarihi:</label>
                        <input type="date" id="coupon_expire_date" name="coupon_expire_date" required>
                    </div>
                    <button type="submit" name="create_coupon" class="btn btn-primary">Yeni Kupon Yap</button>
                </form>
            </div>
        </div>
        
        <div class="table">
            <h3>Kayıtlı Otobüs Firmaları</h3>
            <table>
                <thead>
                    <tr>
                        <th>Firma ID</th>
                        <th>Firma Adı</th>
                        <th>Kayıt Tarihi</th>
                        <th>İşlemler </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($companies as $company): ?>
                        <tr>
                            <td><?php echo $company['id']; ?></td>
                            <td><?php echo htmlspecialchars($company['name']); ?></td>
                            <td><?php echo date('d.m.Y H:i', strtotime($company['created_at'])); ?></td>
                            <td>
                                <a href="company_trips.php?id=<?php echo $company['id']; ?>" class="btn btn-secondary">Seferlerini Gör</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="table" style="margin-top: 30px;">
            <h3>Atanmış Firma Admin Kullanıcıları</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Adı Soyadı</th>
                        <th>Email Adresi</th>
                        <th>Atandığı Firma</th>
                        <th>Oluşturulma Tarihi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($company_admins as $admin): ?>
                        <tr>
                            <td><?php echo $admin['id']; ?></td>
                            <td><?php echo htmlspecialchars($admin['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($admin['email']); ?></td>
                            <td><?php echo htmlspecialchars($admin['company_name'] ?? 'YOK'); ?></td>
                            <td><?php echo date('d.m.Y H:i', strtotime($admin['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="table" style="margin-top: 30px;">
            <h3>Oluşturulmuş Tüm Kuponlar</h3>
            <table>
                <thead>
                    <tr>
                        <th>Kupon ID</th>
                        <th>Kodu</th>
                        <th>İndirim %</th>
                        <th>Kalan Limit</th>
                        <th>Son Geçerlilik</th>
                        <th>Aktiflik Durumu</th>
                        <th>Oluşturma</th>
                        <th>İşlemler</th>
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
                                
                                if ($expire < $now) {
                                    echo '<span style="color: #e74c3c;">SÜRESİ GEÇMİŞ</span>';
                                } elseif ($coupon['usage_limit'] <= 0) {
                                    echo '<span style="color: #e74c3c;">LİMİT DOLDU</span>';
                                } else {
                                    echo '<span style="color: #27ae60;">GEÇERLİ</span>';
                                }
                                ?>
                            </td>
                            <td><?php echo date('d.m.Y H:i', strtotime($coupon['created_at'])); ?></td>
                            <td>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Bu kuponu silmek istediğinizden emin misiniz?');">
                                    <input type="hidden" name="coupon_id" value="<?php echo $coupon['id']; ?>">
                                    <button type="submit" name="delete_coupon" class="btn btn-danger" style="background-color: #e74c3c; color: white; border: none; padding: 5px 10px; border-radius: 3px; cursor: pointer;">Sil</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="index.php" class="btn btn-secondary">Ana Sayfaya Geri Dön</a>
        </div>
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
        });
    </script>
</body>
</html>