<?php
/**
 * Kullanıcı Ayarları API Endpoint
 */

require_once __DIR__ . '/../config.php';

// CORS headers
setCorsHeaders();
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDBConnection();

// Kullanıcı ID'sini al (session veya parametre olarak)
function getUserId() {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['user_id'] = bin2hex(random_bytes(16)); // UUID benzeri ID
    }
    
    return $_SESSION['user_id'];
}

// GET: Ayarları getir
if ($method === 'GET') {
    $userId = getUserId();
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM user_settings WHERE user_id = ?");
        $stmt->execute([$userId]);
        $settings = $stmt->fetch();
        
        if (!$settings) {
            // Varsayılan ayarları oluştur
            $stmt = $pdo->prepare("
                INSERT INTO user_settings (user_id) 
                VALUES (?)
            ");
            $stmt->execute([$userId]);
            
            $stmt = $pdo->prepare("SELECT * FROM user_settings WHERE user_id = ?");
            $stmt->execute([$userId]);
            $settings = $stmt->fetch();
        }
        
        // Hassas bilgileri temizle (gerekirse)
        unset($settings['id']);
        
        // User ID'yi ekle (widget URL için gerekli)
        if (!isset($settings['user_id'])) {
            $settings['user_id'] = $userId;
        }
        
        jsonResponse([
            'success' => true,
            'data' => $settings
        ]);
        
    } catch (PDOException $e) {
        jsonResponse([
            'success' => false,
            'error' => 'Veritabanı hatası: ' . $e->getMessage()
        ], 500);
    }
}

// POST/PUT: Ayarları kaydet
if ($method === 'POST' || $method === 'PUT') {
    $userId = getUserId();
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    try {
        // Mevcut ayarları kontrol et
        $stmt = $pdo->prepare("SELECT id FROM user_settings WHERE user_id = ?");
        $stmt->execute([$userId]);
        $exists = $stmt->fetch();
        
        // İzin verilen alanlar
        $allowedFields = [
            'api_token', 'pusher_key', 'min_magnitude', 'limit_count',
            'near_location', 'radius_km', 'auto_refresh', 'refresh_interval',
            'show_earthquakes', 'show_time', 'show_location', 'show_depth', 'show_magnitude',
            'text_color', 'bg_color', 'bg_opacity', 'font_size', 'font_family',
            'position', 'width', 'max_height', 'border_radius',
            'animation_enabled', 'alert_sound', 'alert_magnitude', 'websocket_enabled',
            'show_realtime_notifications', 'sound_enabled', 'show_alerts'
        ];
        
        // Güncellenecek alanları hazırla
        $updateFields = [];
        $updateValues = [];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $updateFields[] = "`$field` = ?";
                $updateValues[] = $input[$field];
            }
        }
        
        if (empty($updateFields)) {
            jsonResponse([
                'success' => false,
                'error' => 'Güncellenecek alan bulunamadı'
            ], 400);
        }
        
        if ($exists) {
            // Güncelle
            $updateValues[] = $userId;
            $sql = "UPDATE user_settings SET " . implode(', ', $updateFields) . " WHERE user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($updateValues);
        } else {
            // Yeni kayıt oluştur
            $updateValues[] = $userId;
            $fields = array_merge(['user_id'], array_map(function($f) {
                return str_replace(['`', ' = ?'], '', $f);
            }, $updateFields));
            $placeholders = array_fill(0, count($fields), '?');
            
            $sql = "INSERT INTO user_settings (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($updateValues);
        }
        
        // Güncellenmiş ayarları getir
        $stmt = $pdo->prepare("SELECT * FROM user_settings WHERE user_id = ?");
        $stmt->execute([$userId]);
        $settings = $stmt->fetch();
        unset($settings['id']);
        
        // User ID'yi ekle (widget URL için gerekli)
        if (!isset($settings['user_id'])) {
            $settings['user_id'] = $userId;
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'Ayarlar kaydedildi',
            'data' => $settings
        ]);
        
    } catch (PDOException $e) {
        jsonResponse([
            'success' => false,
            'error' => 'Veritabanı hatası: ' . $e->getMessage()
        ], 500);
    }
}

// DELETE: Ayarları sıfırla
if ($method === 'DELETE') {
    $userId = getUserId();
    
    try {
        $stmt = $pdo->prepare("DELETE FROM user_settings WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        jsonResponse([
            'success' => true,
            'message' => 'Ayarlar sıfırlandı'
        ]);
        
    } catch (PDOException $e) {
        jsonResponse([
            'success' => false,
            'error' => 'Veritabanı hatası: ' . $e->getMessage()
        ], 500);
    }
}

jsonResponse([
    'success' => false,
    'error' => 'Geçersiz istek metodu'
], 405);

