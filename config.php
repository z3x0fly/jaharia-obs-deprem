<?php
/**
 * Deprem OBS Plugin - Yapılandırma Dosyası
 */

// Veritabanı Yapılandırması
define('DB_HOST', 'localhost');
define('DB_NAME', 'obs');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// API Yapılandırması
define('API_BASE_URL', 'https://deprem.jaharia.dev/api');
define('API_TOKEN', ''); // Kullanıcılar kendi token'larını ayarlayacak
define('WS_AUTH_ENDPOINT', 'https://deprem.jaharia.dev/api/ws/auth');
define('PUSHER_KEY', ''); // Pusher key buraya eklenecek

// Uygulama Ayarları
define('SESSION_NAME', 'deprem_obs_session');
define('DEFAULT_LIMIT', 10);
define('DEFAULT_MIN_MAG', 0);

// SSL Ayarları (Development için)
define('SSL_VERIFY_PEER', false); // Production'da true yapın
define('SSL_VERIFY_HOST', false); // Production'da true yapın

// Timezone
date_default_timezone_set('Europe/Istanbul');

// Hata Raporlama (Production'da kapatılmalı)
// API endpoint'lerinde display_errors kapatılacak, burada sadece log açık
error_reporting(E_ALL);
ini_set('display_errors', 0); // API'lerde HTML hata göstermeyelim
ini_set('log_errors', 1);

// Veritabanı Bağlantısı
function getDBConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("Veritabanı bağlantı hatası: " . $e->getMessage());
        }
    }
    
    return $pdo;
}

// Güvenli JSON çıktısı
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// CORS Headers (Sadece API endpoint'lerinde kullanılmalı)
function setCorsHeaders() {
    if (!headers_sent()) {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
}
?>

