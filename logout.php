<?php
// Oturumu başlat
session_start();

// Tüm oturum değişkenlerini yok et
session_unset();

// Oturumu tamamen sonlandır
session_destroy();

// Kullanıcıyı giriş sayfasına yönlendirdim
header('Location: login.php');
exit();
?>