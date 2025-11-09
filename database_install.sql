-- Deprem OBS Plugin - Veritabanı Kurulum Kılavuzu
-- 
-- ADIM 1: Veritabanını phpMyAdmin veya MySQL yöneticiniz üzerinden manuel olarak oluşturun:
-- 
-- CREATE DATABASE `deprem_obs` CHARACTER SET latin1 COLLATE latin1_swedish_ci;
-- 
-- ADIM 2: Oluşturduğunuz veritabanını seçin ve aşağıdaki SQL'i çalıştırın:
-- (Bu dosyayı çalıştırmadan önce veritabanını seçtiğinizden emin olun)

-- Kullanıcı ayarları tablosu
CREATE TABLE IF NOT EXISTS `user_settings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Kullanıcı benzersiz ID (UUID veya session ID)',
  `api_token` VARCHAR(255) DEFAULT NULL COMMENT 'API token',
  `pusher_key` VARCHAR(255) DEFAULT NULL COMMENT 'Pusher key',
  `min_magnitude` DECIMAL(3,1) DEFAULT 0.0 COMMENT 'Minimum deprem büyüklüğü',
  `limit_count` INT(11) DEFAULT 10 COMMENT 'Gösterilecek deprem sayısı',
  `near_location` VARCHAR(100) DEFAULT NULL COMMENT 'Yakınlık araması için konum (lat,lon)',
  `radius_km` DECIMAL(10,2) DEFAULT 100.00 COMMENT 'Yakınlık araması yarıçapı (km)',
  `auto_refresh` TINYINT(1) DEFAULT 1 COMMENT 'Otomatik yenileme (1: açık, 0: kapalı)',
  `refresh_interval` INT(11) DEFAULT 30 COMMENT 'Yenileme aralığı (saniye)',
  `show_time` TINYINT(1) DEFAULT 1 COMMENT 'Zaman gösterimi',
  `show_location` TINYINT(1) DEFAULT 1 COMMENT 'Konum gösterimi',
  `show_depth` TINYINT(1) DEFAULT 1 COMMENT 'Derinlik gösterimi',
  `show_magnitude` TINYINT(1) DEFAULT 1 COMMENT 'Büyüklük gösterimi',
  `text_color` VARCHAR(7) DEFAULT '#FFFFFF' COMMENT 'Metin rengi (hex)',
  `bg_color` VARCHAR(7) DEFAULT '#000000' COMMENT 'Arka plan rengi (hex)',
  `bg_opacity` DECIMAL(3,2) DEFAULT 0.80 COMMENT 'Arka plan opaklığı (0-1)',
  `font_size` INT(11) DEFAULT 14 COMMENT 'Font boyutu (px)',
  `font_family` VARCHAR(100) DEFAULT 'Arial, sans-serif' COMMENT 'Font ailesi',
  `position` VARCHAR(20) DEFAULT 'bottom-right' COMMENT 'Pozisyon (top-left, top-right, bottom-left, bottom-right)',
  `width` INT(11) DEFAULT 400 COMMENT 'Genişlik (px)',
  `max_height` INT(11) DEFAULT 600 COMMENT 'Maksimum yükseklik (px)',
  `border_radius` INT(11) DEFAULT 8 COMMENT 'Köşe yuvarlaklığı (px)',
  `animation_enabled` TINYINT(1) DEFAULT 1 COMMENT 'Animasyon açık/kapalı',
  `alert_sound` TINYINT(1) DEFAULT 0 COMMENT 'Sesli uyarı',
  `alert_magnitude` DECIMAL(3,1) DEFAULT 4.0 COMMENT 'Sesli uyarı için minimum büyüklük',
  `websocket_enabled` TINYINT(1) DEFAULT 1 COMMENT 'WebSocket bağlantısı',
  `show_earthquakes` TINYINT(1) DEFAULT 1 COMMENT 'Son depremleri göster (1: açık, 0: kapalı)',
  `show_realtime_notifications` TINYINT(1) DEFAULT 1 COMMENT 'Anlık bildirimleri göster (1: açık, 0: kapalı)',
  `sound_enabled` TINYINT(1) DEFAULT 0 COMMENT 'Ses açık/kapalı (1: açık, 0: kapalı)',
  `show_alerts` TINYINT(1) DEFAULT 1 COMMENT 'Deprem uyarıları göster (1: açık, 0: kapalı)',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- Deprem geçmişi (cache için)
CREATE TABLE IF NOT EXISTS `earthquake_cache` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `earthquake_id` VARCHAR(100) NOT NULL UNIQUE COMMENT 'API\'den gelen deprem ID',
  `magnitude` DECIMAL(3,1) NOT NULL,
  `depth_km` DECIMAL(6,2) NOT NULL,
  `lat` DECIMAL(10,7) NOT NULL,
  `lon` DECIMAL(10,7) NOT NULL,
  `place` VARCHAR(255) NOT NULL,
  `source` VARCHAR(50) DEFAULT 'kandilli',
  `occurred_at` DATETIME NOT NULL,
  `cached_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_earthquake_id` (`earthquake_id`),
  INDEX `idx_occurred_at` (`occurred_at`),
  INDEX `idx_magnitude` (`magnitude`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- Test bildirimleri tablosu
CREATE TABLE IF NOT EXISTS `test_notifications` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` VARCHAR(100) NOT NULL COMMENT 'Kullanıcı ID',
  `earthquake_data` TEXT NOT NULL COMMENT 'Test deprem verisi (JSON)',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `expires_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'Bildirim süresi dolduğunda otomatik silinir',
  PRIMARY KEY (`id`),
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_expires_at` (`expires_at`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

