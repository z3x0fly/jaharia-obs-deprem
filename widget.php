<?php
/**
 * OBS Widget Sayfası - User ID veya Token ile
 * Bu sayfa user_id veya token parametresi ile kullanıcı ayarlarını yükler
 */
require_once __DIR__ . '/config.php';

// Hata gösterimini kapat
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Output buffering
ob_start();

// Session başlat - ÖNEMLİ: Cookie domain ve path ayarları OBS için kritik
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    // OBS için session cookie ayarları
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    @session_start();
}

// Kullanıcı ID'sini al (URL parametresinden veya session'dan)
$userId = null;
$userToken = isset($_GET['token']) ? $_GET['token'] : null;
$userIdParam = isset($_GET['user_id']) ? $_GET['user_id'] : null;

// Token veya user_id ile kullanıcıyı bul
$pdo = getDBConnection();

if ($userToken) {
    // Token ile kullanıcıyı bul
    $stmt = $pdo->prepare("SELECT user_id FROM user_settings WHERE api_token = ? LIMIT 1");
    $stmt->execute([$userToken]);
    $result = $stmt->fetch();
    if ($result) {
        $userId = $result['user_id'];
        // Session'a kaydet
        $_SESSION['user_id'] = $userId;
    }
} elseif ($userIdParam) {
    // User ID ile kullanıcıyı bul
    $userId = $userIdParam;
    // Session'a kaydet - ÖNEMLİ: OBS için session'ı güncelle
    $_SESSION['user_id'] = $userId;
} elseif (isset($_SESSION['user_id'])) {
    // Session'dan al
    $userId = $_SESSION['user_id'];
} else {
    // Yeni kullanıcı oluştur
    $userId = bin2hex(random_bytes(16));
    $_SESSION['user_id'] = $userId;
}

// Kullanıcı ayarlarını al
$settings = null;
if ($userId) {
    $stmt = $pdo->prepare("SELECT * FROM user_settings WHERE user_id = ?");
    $stmt->execute([$userId]);
    $settings = $stmt->fetch();
    
    // User ID'yi settings'e ekle (widget URL için)
    if ($settings) {
        $settings['user_id'] = $userId;
    }
}

// Varsayılan ayarlar
if (!$settings) {
    $settings = [
        'api_token' => '',
        'pusher_key' => '',
        'min_magnitude' => 0,
        'limit_count' => 10,
        'near_location' => '',
        'radius_km' => 100,
        'auto_refresh' => 1,
        'refresh_interval' => 30,
        'show_earthquakes' => 1,
        'show_time' => 1,
        'show_location' => 1,
        'show_depth' => 1,
        'show_magnitude' => 1,
        'text_color' => '#FFFFFF',
        'bg_color' => '#000000',
        'bg_opacity' => 0.8,
        'font_size' => 14,
        'font_family' => 'Arial, sans-serif',
        'position' => 'bottom-right',
        'width' => 400,
        'max_height' => 600,
        'border_radius' => 8,
        'animation_enabled' => 1,
        'alert_sound' => 0,
        'alert_magnitude' => 4.0,
        'websocket_enabled' => 1,
        'show_realtime_notifications' => 1,
        'sound_enabled' => 0,
        'show_alerts' => 1
    ];
} else {
    // Eksik ayarları varsayılan değerlerle doldur
    $defaults = [
        'show_earthquakes' => 1,
        'show_realtime_notifications' => isset($settings['websocket_enabled']) ? $settings['websocket_enabled'] : 1,
        'sound_enabled' => isset($settings['alert_sound']) ? $settings['alert_sound'] : 0,
        'show_alerts' => 1
    ];
    
    foreach ($defaults as $key => $value) {
        if (!isset($settings[$key]) || $settings[$key] === null) {
            $settings[$key] = $value;
        }
    }
}

// Output buffer'ı temizle
ob_clean();

// Base URL'yi hesapla
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$path = dirname($_SERVER['PHP_SELF']);
$baseUrl = rtrim($protocol . '://' . $host . $path, '/');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
        <!--
⠀⠀⠀⠀⠀⠀⢠⣾⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀     ⣳⡄⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⣿⣿⣶⣄⣀⠀⠀⠀⠀⠀⠀⠈⢳⣦⣀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⣀⣴⡞⠁⠀⠀⠀⠀⠀   ⠀⣀⣠⣶⣿⣿⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠘⠷⣽⣻⢿⣿⣶⣤⣄⡀⠀⠀⠀⠹⣿⣷⣄⢶⣄⠹⣿⣿⣿⣿⣿⣿⣿⣿⠏⣠⡶⣠⣾⣿⠏⠀⠀⠀⢀⣠⣤⣶⣿⡿⣟⣯⡾⠃⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⢱⠈⠛⢷⣮⣟⠿⣿⣿⣿⣶⣦⣄⡘⢿⣿⡎⣿⣷⡹⣿⣿⣿⣿⣿⣿⢏⣾⡿⢱⣿⡿⢃⣠⣴⣶⣿⣿⣿⠿⣻⣽⡾⠛⠁⡎⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠀⢣⢳⣄⡉⠻⢿⣶⣝⡻⢿⣿⢟⣼⣷⣿⣿⣿⣿⣷⣽⣿⡿⢿⣿⣯⣾⣿⣿⣿⣿⣿⣧⡻⣿⡿⢟⣫⣶⡿⠟⢉⣠⡞⡼⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠀⠈⢧⡹⣿⣦⣀⠈⠛⢿⡷⣠⣛⠿⣿⣿⣏⣍⢿⣿⣿⡇⣿⣿⢸⣿⣾⡿⣩⣹⣿⣿⠿⣛⣄⢾⡿⠛⠁⣀⣴⣿⢏⡼⠁⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⢀⣀⡀⠳⡜⢿⣿⣷⡄⠀⢘⠻⢿⣿⣮⣝⡺⢿⣷⡽⣿⣿⢻⡟⣿⣿⢯⣾⡿⢗⣫⣵⣿⡿⠟⡃⠀⢠⣾⣿⡿⢣⠞⢀⣀⡀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠈⠉⠛⠻⠿⢿⣆⠙⢦⣙⠿⢀⣰⣿⣷⡀⠈⣝⡻⢿⣷⣯⣓⢹⣿⢸⡇⣿⡏⣚⣽⣾⡿⢟⣫⠁⢀⣾⣿⣆⡀⠿⣋⡴⠋⣰⡿⠿⠟⠛⠉⠁⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⣀⣄⡺⢿⣿⣿⣟⣷⣄⠘⠛⠛⠈⠛⠻⢼⣿⡟⢳⣿⡧⠿⠛⠁⠛⠛⠃⣀⣾⣹⣿⣿⡿⢗⣠⣀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⢀⣀⣤⣶⣾⣿⣿⣿⣿⣷⣬⣛⠿⣮⣝⣻⣿⣓⡍⣷⢸⣿⣿⡇⢸⣿⣿⡇⣶⢩⣚⣿⣟⣫⣵⠿⣛⣥⣶⣿⣿⣿⣿⣷⣶⣤⣀⡀⠀⠀⠀⠀⠀⠀
⠀⢀⣀⣤⣶⣾⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣷⣦⣝⠻⢿⣿⣿⡿⣼⣿⣿⣿⣿⣿⣿⣧⢿⣿⣿⡿⠟⣫⣴⣾⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣷⣶⣤⣀⡀⠀
⠈⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠀⠉⢻⣝⡻⢿⣿⣿⣿⣿⡿⢟⣫⡟⠉⠀⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠉⠁
⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⣀⣤⣴⣾⣿⣿⣿⣿⡶⠄⠸⣿⣿⣄⡀⠀⠀⢀⣠⣿⣿⡇⠠⢶⣿⣿⣿⣿⣷⣦⣤⣀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⣠⣴⣾⣿⣿⣿⣿⣿⣿⡿⠟⠉⠀⠀⠀⠛⠛⠛⠛⢛⡛⠛⠛⠛⠛⠀⠀⠀⠉⠻⢿⣿⣿⣿⣿⣿⣿⣷⣦⣄⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠀⢀⣾⣿⣿⣿⣿⣿⣿⣿⠟⠋⠀⠀⠀⠀⠀⠀⢸⣧⢠⡀⠀⠀⢀⡄⣼⡇⠀⠀⠀⠀⠀⠀⠙⠻⣿⣿⣿⣿⣿⣿⣿⣷⡀⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⣠⣿⣿⣿⣿⣿⣿⠟⠋⠀⠀⠀⠀⠀⠀⣀⡀⠀⢸⠃⠸⠁⠏⠹⠈⠇⠘⡇⠀⢀⣀⠀⠀⠀⠀⠀⠀⠉⠻⣿⣿⣿⣿⣿⣿⣄⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⢀⣼⣿⣿⣿⣿⠟⠋⠀⠀⠀⠀⠀⠀⣀⣴⣿⠟⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠻⣿⣦⣀⠀⠀⠀⠀⠀⠀⠙⠻⣿⣿⣿⣿⣧⡀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⢠⣾⣿⣿⠟⠋⠀⠀⠀⠀⠀⠀⣠⣴⣾⣿⣿⠏⠀⠀⠀⣿⡄⢀⠀⠀⠀⠀⡀⢠⣿⠀⠀⠀⠹⣿⣿⣷⣦⣄⠀⠀⠀⠀⠀⠀⠙⠻⣿⣿⣷⡄⠀⠀⠀⠀
⠀⠀⠀⣰⣿⠟⠋⠀⠀⠀⠀⠀⠀⠀⠀⠀⣿⣿⣿⣿⠃⠀⠀⠀⠀⢹⠇⢸⣷⣄⣠⣾⡇⠸⡟⠀⠀⠀⠀⠘⣿⣿⣿⣿⠀⠀⠀⠀⠀⠀⠀⠀⠀⠙⠻⣿⣆⠀⠀⠀
⠀⠀⠞⠋⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⢸⣿⣿⡿⠁⠀⠀⠀⠀⠀⢸⢸⢸⣿⣿⣿⣿⡇⡇⡇⠀⠀⠀⠀⠀⠈⢿⣿⣿⡇⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠙⠳⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⣾⣿⡟⠀⠀⠀⠀⠀⠀⠀⢸⡜⠰⣿⣿⣿⣿⠆⢣⡇⠀⠀⠀⠀⠀⠀⠀⢻⣿⣷⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⢰⣿⠏⠀⠀⠀⠀⠀⠀⠀⠀⠀⡇⠀⠈⠁⠈⠁⠀⢸⠀⠀⠀⠀⠀⠀⠀⠀⠀⠹⣿⡆⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⣼⠋⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⡇⡄⠀⠀⠀⠀⢠⢸⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠘⣧⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠁⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⢃⡷⢠⣤⣤⡄⢾⡸⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠈⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⢨⣥⣬⣉⣉⣥⣬⡅⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠘⠿⢿⣿⣿⡿⠿⠃⠀⠀

   ********  **       ** **    ** ****     ** ******   **       ******** ** *******   *******  
  **//////**/**      /**//**  ** /**/**   /**/*////** /**      /**///// /**/**////** /**////** 
 **      // /**   *  /** //****  /**//**  /**/*   /** /**      /**      /**/**    /**/**    /**
/**         /**  *** /**  //**   /** //** /**/******  /**      /******* /**/**    /**/**    /**
/**    *****/** **/**/**   /**   /**  //**/**/*//// **/**      /**////  /**/**    /**/**    /**
//**  ////**/**** //****   /**   /**   //****/*    /**/**      /**      /**/**    ** /**    ** 
 //******** /**/   ///**   /**   /**    //***/******* /********/********/**/*******  /*******  
  ////////  //       //    //    //      /// ///////  //////// //////// // ///////   ///////   
  
  dc/w0fly⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀
-->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deprem OBS Overlay</title>
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/overlay.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Open+Sans:wght@400;600&family=Montserrat:wght@400;600&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <script src="https://js.pusher.com/8.2/pusher.min.js"></script>
</head>
<body>
    <div id="earthquake-overlay" class="earthquake-overlay position-<?php echo htmlspecialchars($settings['position']); ?>">
        <div class="overlay-header">
            <h3>🌍 Son Depremler</h3>
            <div class="status-indicator">
                <span id="connection-status" class="status-dot"></span>
                <span id="last-update"></span>
            </div>
        </div>
        <div id="earthquake-list" class="earthquake-list">
            <div class="loading">Yükleniyor...</div>
        </div>
    </div>

    <!-- Deprem Uyarı Popup -->
    <div id="earthquake-alert" class="earthquake-alert">
        <button class="alert-close" onclick="window.earthquakeOverlay?.hideAlert()">×</button>
        <div class="alert-header">
            <div class="alert-icon">🚨</div>
            <div class="alert-magnitude" id="alert-magnitude">0.0</div>
        </div>
        <div class="alert-title">YENİ DEPREM TESPİT EDİLDİ!</div>
        <div class="alert-place" id="alert-place">Yükleniyor...</div>
        <div class="alert-details">
            <div class="alert-detail-item" id="alert-time">🕐 -</div>
            <div class="alert-detail-item" id="alert-depth">📍 - km</div>
        </div>
    </div>

    <script>
        // Ayarları PHP'den JavaScript'e aktar
        <?php
        // Settings array'ini temizle ve güvenli hale getir
        $cleanSettings = [];
        if ($settings) {
            foreach ($settings as $key => $value) {
                // Null değerleri boş string'e çevir
                if ($value === null) {
                    $cleanSettings[$key] = '';
                } else {
                    $cleanSettings[$key] = $value;
                }
            }
        } else {
            // Varsayılan ayarları kullan
            $cleanSettings = [
                'api_token' => '',
                'pusher_key' => '',
                'min_magnitude' => 0,
                'limit_count' => 10,
                'near_location' => '',
                'radius_km' => 100,
                'auto_refresh' => 1,
                'refresh_interval' => 30,
                'show_time' => 1,
                'show_location' => 1,
                'show_depth' => 1,
                'show_magnitude' => 1,
                'text_color' => '#FFFFFF',
                'bg_color' => '#000000',
                'bg_opacity' => 0.8,
                'font_size' => 14,
                'font_family' => 'Arial, sans-serif',
                'position' => 'bottom-right',
                'width' => 400,
                'max_height' => 600,
                'border_radius' => 8,
                'animation_enabled' => 1,
                'alert_sound' => 0,
                'alert_magnitude' => 4.0,
                'websocket_enabled' => 1,
                'show_realtime_notifications' => 1,
                'sound_enabled' => 0,
                'show_alerts' => 1
            ];
        }
        
        // JSON encode - güvenli mod
        $settingsJson = json_encode($cleanSettings, JSON_UNESCAPED_UNICODE | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS);
        if ($settingsJson === false) {
            $settingsJson = '{}';
        }
        
        // Base URL'yi JavaScript için escape et (JSON encode kullan)
        // Trailing slash'i kaldır
        $baseUrlClean = rtrim($baseUrl, '/');
        $baseUrlEscaped = json_encode($baseUrlClean, JSON_UNESCAPED_SLASHES);
        $wsAuthEndpointEscaped = json_encode(WS_AUTH_ENDPOINT, JSON_UNESCAPED_SLASHES);
        $pusherKeyEscaped = json_encode(PUSHER_KEY, JSON_UNESCAPED_SLASHES);
        ?>
        var settings = <?php echo $settingsJson; ?>;
        var API_BASE_URL = <?php echo $baseUrlEscaped; ?>;
        var WS_AUTH_ENDPOINT = <?php echo $wsAuthEndpointEscaped; ?>;
        var PUSHER_KEY = (settings.pusher_key && settings.pusher_key.trim && settings.pusher_key.trim() !== '') ? settings.pusher_key : <?php echo $pusherKeyEscaped; ?>;
        
        // Debug
        console.log('Widget Settings loaded:', settings);
        console.log('API Base URL:', API_BASE_URL);
    </script>
    <script src="<?php echo $baseUrl; ?>/assets/js/overlay.js"></script>
</body>
</html>

