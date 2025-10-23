<?php
session_start();

// giris yapıp yapmadığını kontrol ettim
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

require_once 'includes/config.php';
require_once 'includes/functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($full_name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Tüm alanlar doldurulmalıdır.';
    } elseif ($password !== $confirm_password) {
        $error = 'Şifreler eşleşmiyor.';
    } elseif (strlen($password) < 6) {
        $error = 'Şifre en az 6 karakter olmalıdır.';
    } else {
        // email kontrolu yaptim
        $existingUser = getUserByEmail($email);
        if ($existingUser) {
            $error = 'Bu email adresi zaten kayıtlı.';
        } else {
            try {
                // kullanıcı oluşturdum
                createUser($full_name, $email, $password);
                $success = 'Kayıt başarılı! Şimdi lütfen <a href="login.php">giriş yapın</a>.'; // HTML etiketi eklemek
            } catch (Exception $e) {
                $error = 'Kayıt sırasında bir hata oluştu: ' . $e->getMessage();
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
    <title>Kayıt Ol - şubilet</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div style="max-width: 400px; margin: 50px auto;">
            <h2>Yeni Kullanıcı Kaydı</h2>
            
            <?php if ($error): ?>
                <div class="message error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="message success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" class="search-form">
                <div class="form-group">
                    <label for="full_name">Adınız Soyadınız:</label>
                    <input type="text" id="full_name" name="full_name" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">E-posta Adresiniz:</label>
                    <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Şifre Belirleyin:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Şifreyi Tekrar Girin:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-success">Kayıt İşlemini Tamamla</button>
                </div>
                
                <div class="form-group" style="text-align: center; margin-top: 15px;">
                    <p>Zaten hesabınız var mı? Buradan <a href="login.php">Giriş Yapın</a></p>
                </div>
            </form>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>