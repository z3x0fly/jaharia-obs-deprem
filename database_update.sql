-- Veritabanı Güncelleme - Yeni Ayarlar
-- Bu dosyayı çalıştırarak mevcut veritabanını güncelleyebilirsiniz


-- show_earthquakes sütunu ekle (eğer yoksa)
SET @dbname = DATABASE();
SET @tablename = 'user_settings';
SET @columnname = 'show_earthquakes';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (COLUMN_NAME = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' TINYINT(1) DEFAULT 1 COMMENT \'Son depremleri göster (1: açık, 0: kapalı)\' AFTER `websocket_enabled`;')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- show_realtime_notifications sütunu ekle (eğer yoksa)
SET @columnname = 'show_realtime_notifications';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (COLUMN_NAME = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' TINYINT(1) DEFAULT 1 COMMENT \'Anlık bildirimleri göster (1: açık, 0: kapalı)\' AFTER `show_earthquakes`;')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- sound_enabled sütunu ekle (eğer yoksa)
SET @columnname = 'sound_enabled';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (COLUMN_NAME = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' TINYINT(1) DEFAULT 0 COMMENT \'Ses açık/kapalı (1: açık, 0: kapalı)\' AFTER `alert_sound`;')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- show_alerts sütunu ekle (eğer yoksa)
SET @columnname = 'show_alerts';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (COLUMN_NAME = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' TINYINT(1) DEFAULT 1 COMMENT \'Deprem uyarıları göster (1: açık, 0: kapalı)\' AFTER `show_realtime_notifications`;')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Mevcut kayıtları güncelle (varsayılan değerler)
UPDATE `user_settings` 
SET 
    `show_earthquakes` = COALESCE(`show_earthquakes`, 1),
    `show_realtime_notifications` = CASE 
        WHEN `show_realtime_notifications` IS NULL THEN COALESCE(`websocket_enabled`, 1)
        ELSE `show_realtime_notifications`
    END,
    `sound_enabled` = CASE 
        WHEN `sound_enabled` IS NULL THEN COALESCE(`alert_sound`, 0)
        ELSE `sound_enabled`
    END,
    `show_alerts` = COALESCE(`show_alerts`, 1);

