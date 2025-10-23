<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
    exit();
}

$coupon_code = $_POST['coupon_code'] ?? '';

if (empty($coupon_code)) {
    echo json_encode(['success' => false, 'message' => 'Kupon kodu boş olamaz.']);
    exit();
}

try {
    $coupon = getCouponByCode($coupon_code);
    
    if (!$coupon) {
        echo json_encode(['success' => false, 'message' => 'Geçersiz kupon kodu: ' . $coupon_code]);
        exit();
    }
    
    error_log("Kupon bulundu: " . json_encode($coupon));
    
    // kupon suresi kontrol ettim
    $current_date = date('Y-m-d');
    if ($coupon['expire_date'] < $current_date) {
        echo json_encode(['success' => false, 'message' => 'Bu kuponun süresi dolmuş. Son kullanım: ' . $coupon['expire_date']]);
        exit();
    }
    
    // kupon aktif mi kontrol ettim
    if (!$coupon['is_active']) {
        echo json_encode(['success' => false, 'message' => 'Bu kupon aktif değil.']);
        exit();
    }
    
    // kullanim limiti kontrol ettim
    if ($coupon['usage_limit'] <= 0) {
        echo json_encode(['success' => false, 'message' => 'Bu kuponun kullanım limiti dolmuş. Kalan limit: ' . $coupon['usage_limit']]);
        exit();
    }
    
    echo json_encode([
        'success' => true,
        'coupon' => [
            'id' => $coupon['id'],
            'code' => $coupon['code'],
            'discount' => $coupon['discount'],
            'usage_limit' => $coupon['usage_limit'],
            'expire_date' => $coupon['expire_date'],
            'is_active' => $coupon['is_active']
        ],
        'message' => 'Kupon başarıyla uygulandı!'
    ]);
    
} catch (Exception $e) {
    error_log("Kupon kontrolü hatası: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Kupon kontrolü sırasında hata oluştu: ' . $e->getMessage()]);
}
?>
