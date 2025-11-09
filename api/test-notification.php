<?php
/**
 * Test Bildirimi API Endpoint
 * Overlay'e test deprem verisi gönderir
 */

require_once __DIR__ . '/../config.php';

// CORS headers
setCorsHeaders();
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'POST') {
    jsonResponse([
        'success' => false,
        'error' => 'Sadece POST metodu destekleniyor'
    ], 405);
}

// Session kontrolü
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    @session_start();
}

// User ID'yi al (session'dan veya POST'tan)
$userId = null;
if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
} elseif (isset($_POST['user_id']) && !empty($_POST['user_id'])) {
    $userId = $_POST['user_id'];
    // Session'a da kaydet
    $_SESSION['user_id'] = $userId;
}

if (!$userId) {
    jsonResponse([
        'success' => false,
        'error' => 'User ID bulunamadı'
    ], 401);
}

// Test deprem verisi oluştur
$testEarthquake = [
    'id' => 'test_' . time(),
    'magnitude' => isset($_POST['magnitude']) ? floatval($_POST['magnitude']) : 4.5,
    'depth_km' => isset($_POST['depth_km']) ? floatval($_POST['depth_km']) : 10.0,
    'lat' => isset($_POST['lat']) ? floatval($_POST['lat']) : 41.0082, // İstanbul
    'lon' => isset($_POST['lon']) ? floatval($_POST['lon']) : 28.9784,
    'place' => isset($_POST['place']) ? $_POST['place'] : 'İstanbul (TEST)',
    'source' => 'test',
    'occurred_at' => date('c'), // ISO 8601 format
    'time' => time() * 1000 // Unix timestamp in milliseconds
];

// Test depremi session'a kaydet (user_id ile - overlay için)
$_SESSION['test_earthquake'] = [
    'data' => $testEarthquake,
    'timestamp' => time(),
    'user_id' => $userId
];

// Ayrıca veritabanında da sakla (OBS widget'ları için - session cookie'ler çalışmayabilir)
try {
    $pdo = getDBConnection();
    
    // Eski test bildirimlerini temizle (1 dakikadan eski)
    $stmt = $pdo->prepare("DELETE FROM test_notifications WHERE user_id = ? AND (expires_at < NOW() OR expires_at IS NULL AND created_at < DATE_SUB(NOW(), INTERVAL 1 MINUTE))");
    $stmt->execute([$userId]);
    
    // Yeni test bildirimini kaydet (30 saniye geçerli)
    $earthquakeJson = json_encode($testEarthquake, JSON_UNESCAPED_UNICODE);
    $expiresAt = date('Y-m-d H:i:s', time() + 30); // 30 saniye sonra
    
    $stmt = $pdo->prepare("INSERT INTO test_notifications (user_id, earthquake_data, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $earthquakeJson, $expiresAt]);
    
} catch (Exception $e) {
    // DB hatası kritik değil, session yeterli (tablo yoksa hata vermez)
    error_log('Test notification DB error: ' . $e->getMessage());
    // Tablo yoksa oluşturmayı dene (opsiyonel)
    if (strpos($e->getMessage(), "doesn't exist") !== false || strpos($e->getMessage(), "Unknown table") !== false) {
        error_log('Test notifications table does not exist. Please run database_test_notifications.sql');
    }
}

// Başarılı yanıt
jsonResponse([
    'success' => true,
    'message' => 'Test bildirimi oluşturuldu',
    'data' => $testEarthquake,
    'user_id' => $userId,
    'session_id' => session_id(),
    'note' => 'Test bildirimi gönderildi. Widget sayfasını yenileyin veya birkaç saniye bekleyin.'
]);

