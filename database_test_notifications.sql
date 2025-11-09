-- Test Bildirimleri Tablosu
-- OBS widget'larında session cookie'ler çalışmayabildiği için,
-- test bildirimlerini veritabanında saklıyoruz
-- 
-- NOT: Bu dosyayı çalıştırmadan önce `deprem_obs` veritabanını seçtiğinizden emin olun
-- phpMyAdmin'de sol menüden veritabanını seçin veya: USE `deprem_obs`;

-- Test bildirimleri tablosu (eğer yoksa)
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

-- Eski test bildirimlerini temizlemek için event (opsiyonel)
-- Bu event her 5 dakikada bir çalışır ve süresi dolmuş test bildirimlerini siler
SET GLOBAL event_scheduler = ON;

CREATE EVENT IF NOT EXISTS `cleanup_test_notifications`
ON SCHEDULE EVERY 5 MINUTE
DO
  DELETE FROM `test_notifications` 
  WHERE `expires_at` < NOW() OR `expires_at` IS NULL AND `created_at` < DATE_SUB(NOW(), INTERVAL 1 MINUTE);

