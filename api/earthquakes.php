<?php
/**
 * Deprem Verileri API Endpoint
 */

// Hata gösterimini kapat (sadece JSON döndüreceğiz)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Output buffering başlat (hata mesajlarını yakalamak için)
ob_start();

try {
    require_once __DIR__ . '/../config.php';
    
    // CORS headers
    setCorsHeaders();
    header('Content-Type: application/json; charset=utf-8');
    
    // Output buffer'ı temizle
    ob_clean();
} catch (Exception $e) {
    // Config yükleme hatası
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Yapılandırma hatası: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    jsonResponse([
        'success' => false,
        'error' => 'Sadece GET metodu destekleniyor'
    ], 405);
}

// Kullanıcı ayarlarını al
function getUserSettings() {
    try {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            @session_start(); // @ ile hata bastırma (OBS'de session sorunları olabilir)
        }
        
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM user_settings WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $settings = $stmt->fetch();
        
        // Yeni sütunlar için varsayılan değerler ekle (eğer eksikse)
        if ($settings && is_array($settings)) {
            // Eğer yeni sütunlar eksikse, varsayılan değerler ekle
            if (!isset($settings['show_earthquakes']) || $settings['show_earthquakes'] === null) {
                $settings['show_earthquakes'] = 1;
            }
            if (!isset($settings['show_realtime_notifications']) || $settings['show_realtime_notifications'] === null) {
                $settings['show_realtime_notifications'] = isset($settings['websocket_enabled']) ? $settings['websocket_enabled'] : 1;
            }
            if (!isset($settings['sound_enabled']) || $settings['sound_enabled'] === null) {
                $settings['sound_enabled'] = isset($settings['alert_sound']) ? $settings['alert_sound'] : 0;
            }
            if (!isset($settings['show_alerts']) || $settings['show_alerts'] === null) {
                $settings['show_alerts'] = 1;
            }
        }
        
        return $settings;
    } catch (PDOException $e) {
        // Veritabanı hatası - sütun eksik olabilir
        error_log('getUserSettings PDO error: ' . $e->getMessage());
        if (strpos($e->getMessage(), 'Unknown column') !== false) {
            error_log('Database column missing. Please run database_update.sql: ' . $e->getMessage());
        }
        return null;
    } catch (Exception $e) {
        // Diğer hatalar
        error_log('getUserSettings error: ' . $e->getMessage());
        return null;
    }
}

// Session başlatma (test depremi için)
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    @session_start();
}

$settings = getUserSettings();
$useAuth = $settings && !empty($settings['api_token']) && trim($settings['api_token']) !== '';

// Query parametrelerini hazırla
$params = [];

// Kullanıcı ayarlarından parametreleri al
if ($settings) {
    if (!empty($settings['min_magnitude']) && $settings['min_magnitude'] > 0) {
        $params['min_mag'] = $settings['min_magnitude'];
    }
    
    if (!empty($settings['limit_count'])) {
        $params['limit'] = min($settings['limit_count'], 200); // Max 200
    } else {
        $params['limit'] = DEFAULT_LIMIT;
    }
    
    if (!empty($settings['near_location'])) {
        $params['near'] = $settings['near_location'];
        if (!empty($settings['radius_km'])) {
            $params['radius_km'] = $settings['radius_km'];
        }
    }
} else {
    $params['limit'] = DEFAULT_LIMIT;
}

// URL parametrelerini de kontrol et (öncelikli)
if (isset($_GET['limit'])) {
    $params['limit'] = min(intval($_GET['limit']), 200);
}
if (isset($_GET['min_mag'])) {
    $params['min_mag'] = floatval($_GET['min_mag']);
}
if (isset($_GET['near'])) {
    $params['near'] = $_GET['near'];
}
if (isset($_GET['radius_km'])) {
    $params['radius_km'] = floatval($_GET['radius_km']);
}
if (isset($_GET['since'])) {
    $params['since'] = $_GET['since'];
}

// API isteği yapma fonksiyonu
function makeApiRequest($url, $headers, $params) {
    $fullUrl = $url . (!empty($params) ? '?' . http_build_query($params) : '');
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $fullUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_SSL_VERIFYPEER => defined('SSL_VERIFY_PEER') ? SSL_VERIFY_PEER : false,
        CURLOPT_SSL_VERIFYHOST => defined('SSL_VERIFY_HOST') ? (SSL_VERIFY_HOST ? 2 : 0) : 0,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    $curlErrno = curl_errno($ch);
    curl_close($ch);
    
    return [
        'response' => $response,
        'httpCode' => $httpCode,
        'error' => $error,
        'curlErrno' => $curlErrno,
        'url' => $fullUrl
    ];
}

// İlk API URL'ini belirle
$apiUrl = $useAuth 
    ? API_BASE_URL . '/earthquakes'
    : API_BASE_URL . '/public/earthquakes';

$headers = ['Accept: application/json'];
if ($useAuth) {
    $headers[] = 'Authorization: Bearer ' . trim($settings['api_token']);
}

// İlk isteği yap
$result = makeApiRequest($apiUrl, $headers, $params);

// Eğer authenticated endpoint başarısız olduysa ve token varsa, public endpoint'i dene
if (($result['curlErrno'] !== 0 || $result['error'] || $result['httpCode'] !== 200) && $useAuth) {
    // Public endpoint'e fallback
    $apiUrl = API_BASE_URL . '/public/earthquakes';
    $headers = ['Accept: application/json']; // Token'ı kaldır
    $result = makeApiRequest($apiUrl, $headers, $params);
    $useAuth = false; // Public endpoint kullanılıyor
}

// Hata kontrolü
if ($result['curlErrno'] !== 0 || $result['error']) {
    // Output buffer'ı kontrol et
    $obContent = ob_get_contents();
    if ($obContent) {
        ob_clean();
    }
    jsonResponse([
        'success' => false,
        'error' => 'API bağlantı hatası: ' . ($result['error'] ?: 'Bilinmeyen hata (CURL Error: ' . $result['curlErrno'] . ')'),
        'url' => $result['url']
    ], 500);
}

if ($result['httpCode'] !== 200) {
    // Output buffer'ı kontrol et
    $obContent = ob_get_contents();
    if ($obContent) {
        ob_clean();
    }
    
    // Response'un HTML olup olmadığını kontrol et
    $responseText = $result['response'];
    if (strpos($responseText, '<') !== false && strpos($responseText, '>') !== false) {
        // HTML hatası var, sadece ilk satırı al
        $lines = explode("\n", $responseText);
        $firstLine = isset($lines[0]) ? strip_tags($lines[0]) : 'HTML hatası';
        jsonResponse([
            'success' => false,
            'error' => 'API hatası: HTTP ' . $result['httpCode'] . ' - ' . substr($firstLine, 0, 200),
            'httpCode' => $result['httpCode']
        ], 200);
    }
    
    $errorData = json_decode($responseText, true);
    jsonResponse([
        'success' => false,
        'error' => 'API hatası: HTTP ' . $result['httpCode'] . ($errorData && isset($errorData['message']) ? ' - ' . $errorData['message'] : ''),
        'httpCode' => $result['httpCode'],
        'response' => substr($responseText, 0, 500)
    ], 200);
}

// Output buffer'ı kontrol et (PHP hataları olabilir)
$obContent = ob_get_contents();
if ($obContent && trim($obContent) !== '') {
    // PHP hatası var, temizle ve hata döndür
    ob_clean();
    error_log('API Output Buffer Content: ' . $obContent);
    jsonResponse([
        'success' => false,
        'error' => 'PHP hatası: ' . substr(strip_tags($obContent), 0, 500),
        'debug' => 'Output buffer contains data'
    ], 500);
}

$data = json_decode($result['response'], true);

if (json_last_error() !== JSON_ERROR_NONE) {
    // Output buffer'ı kontrol et
    $obContent = ob_get_contents();
    if ($obContent) {
        ob_clean();
    }
    
    // Response'un HTML olup olmadığını kontrol et
    if (strpos($result['response'], '<') !== false) {
        jsonResponse([
            'success' => false,
            'error' => 'API HTML hatası döndü. Muhtemelen PHP hatası var.',
            'raw_response_preview' => substr(strip_tags($result['response']), 0, 200)
        ], 500);
    }
    
    jsonResponse([
        'success' => false,
        'error' => 'JSON parse hatası: ' . json_last_error_msg(),
        'raw_response' => substr($result['response'], 0, 500)
    ], 500);
}

// Veri kontrolü
if (!is_array($data)) {
    jsonResponse([
        'success' => false,
        'error' => 'Geçersiz veri formatı',
        'data_type' => gettype($data)
    ], 500);
}

// Test depremi kontrol et (session ve veritabanından - user_id eşleşmesi ile)
$testEarthquake = null;
$currentUserId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// Önce veritabanından kontrol et (OBS için - session cookie'ler çalışmayabilir)
if ($currentUserId) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT earthquake_data FROM test_notifications WHERE user_id = ? AND (expires_at > NOW() OR expires_at IS NULL AND created_at > DATE_SUB(NOW(), INTERVAL 30 SECOND)) ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$currentUserId]);
        $testNotification = $stmt->fetch();
        
        if ($testNotification && !empty($testNotification['earthquake_data'])) {
            $testEarthquake = json_decode($testNotification['earthquake_data'], true);
        }
    } catch (Exception $e) {
        // DB hatası kritik değil, session'a geç
        error_log('Test notification DB read error: ' . $e->getMessage());
    }
}

// Session'dan da kontrol et (tarayıcı için)
if (!$testEarthquake && isset($_SESSION['test_earthquake'])) {
    $testData = $_SESSION['test_earthquake'];
    $testUserId = isset($testData['user_id']) ? $testData['user_id'] : null;
    
    // User ID eşleşmesi kontrolü (eğer test bildirimi user_id ile gönderildiyse)
    $userIdMatches = !$testUserId || !$currentUserId || $testUserId === $currentUserId;
    
    // 30 saniye içindeki test bildirimlerini göster (OBS için daha uzun süre)
    $timeDiff = time() - $testData['timestamp'];
    if ($timeDiff < 30 && $userIdMatches) {
        $testEarthquake = $testData['data'];
    } else {
        // Süresi dolmuş, temizle
        if ($timeDiff >= 30) {
            unset($_SESSION['test_earthquake']);
        }
    }
}

// Test depremi varsa listeye ekle
if ($testEarthquake && is_array($data)) {
    // Test depremi listede var mı kontrol et
    $found = false;
    foreach ($data as $eq) {
        if (isset($eq['id']) && $eq['id'] === $testEarthquake['id']) {
            $found = true;
            break;
        }
    }
    // Yoksa başa ekle
    if (!$found) {
        array_unshift($data, $testEarthquake);
    }
}

// Output buffer'ı temizle (başarılı durumda)
ob_clean();

// Başarılı yanıt
jsonResponse([
    'success' => true,
    'data' => $data,
    'count' => is_array($data) ? count($data) : 0,
    'useAuth' => $useAuth,
    'endpoint' => $useAuth ? 'authenticated' : 'public',
    'test_earthquake' => $testEarthquake ? true : false
]);

