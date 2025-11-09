<?php
/**
 * OBS Overlay Ana Sayfa
 */
require_once __DIR__ . '/config.php';

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Kullanıcı ayarlarını al
$pdo = getDBConnection();
$userId = $_SESSION['user_id'] ?? bin2hex(random_bytes(16));
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = $userId;
}

$stmt = $pdo->prepare("SELECT * FROM user_settings WHERE user_id = ?");
$stmt->execute([$userId]);
$settings = $stmt->fetch();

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
    <?php
    // Base URL'yi hesapla
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['PHP_SELF']);
    $baseUrl = rtrim($protocol . '://' . $host . $path, '/');
    ?>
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
        'show_earthquakes' => 1,
        'show_realtime_notifications' => 1,
        'sound_enabled' => 0,
        'show_alerts' => 1
            ];
        }
        
        // JSON encode - güvenli mod
        $settingsJson = json_encode($cleanSettings, JSON_UNESCAPED_UNICODE | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS);
        if ($settingsJson === false) {
            // JSON encode başarısız oldu, varsayılan değerleri kullan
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
        console.log('Settings loaded:', settings);
        console.log('API Base URL:', API_BASE_URL);
        console.log('WS Auth Endpoint:', WS_AUTH_ENDPOINT);
    </script>
    <script src="<?php echo $baseUrl; ?>/assets/js/overlay.js"></script>
</body>
</html>

