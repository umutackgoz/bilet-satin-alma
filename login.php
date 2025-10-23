<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/config.php';
require_once 'includes/functions.php'; 

// giris yapmissa yonlendir
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = 'Email ve şifre alanları boş bırakılamaz.';
    } else {
        $user = getUserByEmail($email);
        
        if ($user) {
            if (password_verify($password, $user['password'])) {
                // şifreyi kontrol ettim
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_full_name'] = $user['full_name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_company_id'] = $user['company_id'];
                
                // role kontrol ettim
                if ($user['role'] === 'admin') {
                    header('Location: admin_panel.php');
                } elseif ($user['role'] === 'company') {
                    header('Location: company_admin.php');
                } else {
                    header('Location: index.php');
                }
                exit();
            } else {
                $error = 'Email veya şifre hatalı.';
            }
        } else {
            $error = 'Email veya şifre hatalı.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - şubilet</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container">
        <div class="auth-container">
            <div class="auth-card">
                <div class="auth-header">
                    <h2>Giriş Yap</h2>
                    <p>Hesabınıza giriş yaparak bilet satın alabilirsiniz</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="message error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" class="auth-form">
                    <div class="form-group">
                        <label for="email">Email Adresi:</label>
                        <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Şifre:</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-full">
                            Giriş Yap
                        </button>
                    </div>
                    
                    <div class="auth-footer">
                        <p>Hesabınız yok mu? <a href="register.php" class="auth-link">Hemen kayıt olun</a></p>
                        <div class="test-account">
                            <small>Admin giriş: admin@proton.me / admin123</small>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>