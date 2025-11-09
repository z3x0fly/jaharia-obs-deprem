<?php
/**
 * Ayarlar Sayfası
 */
require_once __DIR__ . '/config.php';

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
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
    <title>Deprem OBS Plugin - Ayarlar</title>
    <link rel="stylesheet" href="assets/css/settings.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>🌍 Deprem OBS Plugin Ayarları</h1>
            <p>OBS Browser Source için deprem overlay ayarlarını buradan yapabilirsiniz.</p>
        </header>

        <div class="settings-grid">
            <!-- API Ayarları -->
            <section class="settings-section">
                <h2>🔐 API Ayarları</h2>
                <div class="form-group">
                    <label for="api_token">API Token</label>
                    <input type="text" id="api_token" placeholder="Bearer token'ınızı girin">
                    <small>API token almak için: <a href="https://deprem.jaharia.dev/admin" target="_blank">Admin Panel</a></small>
                </div>
                <div class="form-group">
                    <label for="pusher_key">Pusher Key (Opsiyonel)</label>
                    <input type="text" id="pusher_key" placeholder="Pusher key'inizi girin">
                    <small>WebSocket için gerekli</small>
                </div>
            </section>

            <!-- Filtre Ayarları -->
            <section class="settings-section">
                <h2>🔍 Filtre Ayarları</h2>
                <div class="form-group">
                    <label for="min_magnitude">Minimum Büyüklük</label>
                    <input type="number" id="min_magnitude" step="0.1" min="0" max="10" value="0">
                    <small>Bu büyüklüğün altındaki depremler gösterilmez</small>
                </div>
                <div class="form-group">
                    <label for="limit_count">Gösterilecek Deprem Sayısı</label>
                    <input type="number" id="limit_count" min="1" max="200" value="10">
                </div>
                <div class="form-group">
                    <label for="near_location">Yakınlık Araması (Opsiyonel)</label>
                    <input type="text" id="near_location" placeholder="41.0082,28.9784">
                    <small>Format: enlem,boylam (örnek: İstanbul: 41.0082,28.9784)</small>
                </div>
                <div class="form-group">
                    <label for="radius_km">Yakınlık Yarıçapı (km)</label>
                    <input type="number" id="radius_km" step="0.1" min="1" value="100">
                </div>
            </section>

            <!-- Görünüm Ayarları -->
            <section class="settings-section">
                <h2>🎨 Görünüm Ayarları</h2>
                <div class="form-group">
                    <label for="text_color">Metin Rengi</label>
                    <input type="color" id="text_color" value="#FFFFFF">
                </div>
                <div class="form-group">
                    <label for="bg_color">Arka Plan Rengi</label>
                    <input type="color" id="bg_color" value="#000000">
                </div>
                <div class="form-group">
                    <label for="bg_opacity">Arka Plan Opaklığı</label>
                    <input type="range" id="bg_opacity" min="0" max="1" step="0.01" value="0.8">
                    <span id="bg_opacity_value">80%</span>
                </div>
                <div class="form-group">
                    <label for="font_size">Font Boyutu (px)</label>
                    <input type="number" id="font_size" min="8" max="72" value="14">
                </div>
                <div class="form-group">
                    <label for="font_family">Font Ailesi</label>
                    <select id="font_family">
                        <option value="Arial, sans-serif">Arial</option>
                        <option value="'Roboto', sans-serif">Roboto</option>
                        <option value="'Open Sans', sans-serif">Open Sans</option>
                        <option value="'Montserrat', sans-serif">Montserrat</option>
                        <option value="'Poppins', sans-serif">Poppins</option>
                        <option value="monospace">Monospace</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="position">Pozisyon</label>
                    <select id="position">
                        <option value="top-left">Sol Üst</option>
                        <option value="top-right">Sağ Üst</option>
                        <option value="bottom-left">Sol Alt</option>
                        <option value="bottom-right" selected>Sağ Alt</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="width">Genişlik (px)</label>
                    <input type="number" id="width" min="200" max="1000" value="400">
                </div>
                <div class="form-group">
                    <label for="max_height">Maksimum Yükseklik (px)</label>
                    <input type="number" id="max_height" min="200" max="1200" value="600">
                </div>
                <div class="form-group">
                    <label for="border_radius">Köşe Yuvarlaklığı (px)</label>
                    <input type="number" id="border_radius" min="0" max="50" value="8">
                </div>
            </section>

            <!-- Görüntüleme Ayarları -->
            <section class="settings-section">
                <h2>👁️ Görüntüleme Ayarları</h2>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="show_earthquakes" checked>
                        <strong>Son Depremleri Göster</strong>
                    </label>
                    <small>Bu seçenek kapalıyken deprem listesi gösterilmez</small>
                </div>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="show_time" checked>
                        Zaman Göster
                    </label>
                </div>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="show_location" checked>
                        Konum Göster
                    </label>
                </div>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="show_depth" checked>
                        Derinlik Göster
                    </label>
                </div>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="show_magnitude" checked>
                        Büyüklük Göster
                    </label>
                </div>
            </section>

            <!-- Yenileme Ayarları -->
            <section class="settings-section">
                <h2>🔄 Yenileme Ayarları</h2>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="auto_refresh" checked>
                        Otomatik Yenileme
                    </label>
                </div>
                <div class="form-group">
                    <label for="refresh_interval">Yenileme Aralığı (saniye)</label>
                    <input type="number" id="refresh_interval" min="5" max="300" value="30">
                </div>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="show_realtime_notifications" checked>
                        <strong>Anlık Bildirimler (Gerçek Zamanlı)</strong>
                    </label>
                    <small>Yeni depremler anında gösterilir (WebSocket)</small>
                </div>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="websocket_enabled" checked>
                        WebSocket Bağlantısı
                    </label>
                </div>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="animation_enabled" checked>
                        Animasyonlar
                    </label>
                </div>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="show_alerts" checked>
                        <strong>Deprem Uyarıları (Alert Popup)</strong>
                    </label>
                    <small>Yeni depremlerde ekranda büyük uyarı popup'ı gösterilir</small>
                </div>
            </section>

            <!-- Uyarı Ayarları -->
            <section class="settings-section">
                <h2>🔔 Uyarı Ayarları</h2>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="sound_enabled">
                        <strong>Ses Açık</strong>
                    </label>
                    <small>Yeni depremlerde ses çalınır</small>
                </div>
                <div class="form-group checkbox-group">
                    <label>
                        <input type="checkbox" id="alert_sound">
                        Sesli Uyarı (Eski - Kullanılmayacak)
                    </label>
                    <small style="color: #dc3545;">Yukarıdaki "Ses Açık" seçeneğini kullanın</small>
                </div>
                <div class="form-group">
                    <label for="alert_magnitude">Sesli Uyarı Minimum Büyüklük</label>
                    <input type="number" id="alert_magnitude" step="0.1" min="0" max="10" value="4.0">
                    <small>Sadece bu büyüklüğün üzerindeki depremlerde ses çalar</small>
                </div>
            </section>
        </div>

        <!-- OBS Browser Source URL -->
        <section class="obs-url-section">
            <h2>📺 OBS Browser Source URL</h2>
            <p style="margin-bottom: 15px; color: #555;">Aşağıdaki URL'leri OBS Studio'da Browser Source olarak kullanabilirsiniz:</p>
            
            <div class="form-group" style="margin-bottom: 15px;">
                <label for="widget_url_type"><strong>Widget URL Türü:</strong></label>
                <select id="widget_url_type" onchange="updateWidgetUrl()" style="width: 100%; padding: 10px; margin-top: 5px;">
                    <option value="session">Session ile (Önerilen - Aynı tarayıcıda çalışır)</option>
                    <option value="user_id">User ID ile (Token olmadan)</option>
                    <option value="token">Token ile (En güvenli - API token kullanır)</option>
                </select>
            </div>
            
            <div class="url-box">
                <input type="text" id="obs_url" readonly value="">
                <button onclick="copyWidgetUrl()">📋 Kopyala</button>
            </div>
            
            <div style="margin-top: 15px; padding: 10px; background: #e3f2fd; border-radius: 5px;">
                <strong>💡 Kullanım:</strong>
                <ul style="margin: 10px 0; padding-left: 20px;">
                    <li><strong>Session ile:</strong> Aynı tarayıcıda ayarlar sayfasından widget'ı açarsanız çalışır</li>
                    <li><strong>User ID ile:</strong> User ID'yi URL'de taşır, token gerektirmez</li>
                    <li><strong>Token ile:</strong> API token'ınızı URL'de kullanır, en güvenli yöntem</li>
                </ul>
            </div>
            
            <p class="help-text" style="margin-top: 15px;">
                <strong>Genişlik:</strong> <span id="preview_width">400</span>px | 
                <strong>Yükseklik:</strong> <span id="preview_height">600</span>px
            </p>
        </section>

        <!-- Test Bildirimi -->
        <section class="settings-section" style="grid-column: 1 / -1;">
            <h2>🧪 Test Bildirimi</h2>
            <p>Overlay'de test deprem bildirimi göndermek için aşağıdaki formu kullanın.</p>
            <div class="form-group">
                <label for="test_magnitude">Büyüklük</label>
                <input type="number" id="test_magnitude" step="0.1" min="0" max="10" value="4.5">
            </div>
            <div class="form-group">
                <label for="test_place">Konum</label>
                <input type="text" id="test_place" value="İstanbul (TEST)">
            </div>
            <div class="form-group">
                <label for="test_depth">Derinlik (km)</label>
                <input type="number" id="test_depth" step="0.1" min="0" value="10.0">
            </div>
            <div class="form-group">
                <label for="test_lat">Enlem</label>
                <input type="number" id="test_lat" step="0.0001" value="41.0082">
            </div>
            <div class="form-group">
                <label for="test_lon">Boylam</label>
                <input type="number" id="test_lon" step="0.0001" value="28.9784">
            </div>
            <button id="test_notification_btn" class="btn btn-info">🚨 Test Bildirimi Gönder</button>
            <div id="test_result" style="margin-top: 10px;"></div>
        </section>

        <!-- Butonlar -->
        <div class="action-buttons">
            <button id="save_btn" class="btn btn-primary">💾 Ayarları Kaydet</button>
            <button id="reset_btn" class="btn btn-secondary">🔄 Varsayılanlara Dön</button>
            <button id="preview_btn" class="btn btn-info">👁️ Önizleme</button>
        </div>

        <div id="message" class="message"></div>
    </div>

    <script src="assets/js/settings.js"></script>
</body>
</html>

