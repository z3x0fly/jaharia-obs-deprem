<?php
/**
 * Deprem OBS Plugin - Kurulum Scripti
 * 
 * Bu dosya veritabanını oluşturur ve gerekli tabloları kurar.
 * Kurulum tamamlandıktan sonra bu dosyayı SİLİN!
 */

// Güvenlik kontrolü
$installKey = $_GET['key'] ?? '';
$expectedKey = 'install_' . md5('deprem_obs_2024');

if ($installKey !== $expectedKey) {
    $keyHash = md5('deprem_obs_2024');
    die('
    <!DOCTYPE html>
    <html lang="tr">
    <head>
        <meta charset="UTF-8">
        <title>Kurulum Anahtarı Gerekli</title>
        <style>
            body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f5f5f5; }
            .container { background: white; padding: 30px; border-radius: 10px; max-width: 600px; margin: 0 auto; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            h1 { color: #dc3545; }
            .key { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0; font-family: monospace; word-break: break-all; }
            a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>❌ Kurulum Anahtarı Gerekli</h1>
            <p>Kurulum için aşağıdaki URL\'yi kullanın:</p>
            <div class="key">install.php?key=install_' . $keyHash . '</div>
            <a href="install.php?key=install_' . $keyHash . '">Kurulumu Başlat</a>
        </div>
    </body>
    </html>
    ');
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
    <title>Deprem OBS Plugin - Kurulum</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .container {
            max-width: 800px;
            background: white;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }
        h1 { color: #333; margin-bottom: 20px; }
        .step { margin-bottom: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px; }
        .step h2 { color: #667eea; margin-bottom: 10px; }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .info { color: #17a2b8; }
        pre { background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto; margin-top: 10px; }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        .btn:hover { background: #5568d3; }
        .warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🌍 Deprem OBS Plugin - Kurulum</h1>
        
        <?php
        require_once __DIR__ . '/config.php';
        
        $steps = [];
        $allSuccess = true;
        
        // Adım 1: Veritabanı bağlantısı kontrolü
        $steps[] = ['name' => 'Veritabanı Bağlantısı', 'status' => 'checking'];
        try {
            $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            $steps[count($steps) - 1]['status'] = 'success';
            $steps[count($steps) - 1]['message'] = 'Veritabanı sunucusuna bağlantı başarılı';
        } catch (PDOException $e) {
            $steps[count($steps) - 1]['status'] = 'error';
            $steps[count($steps) - 1]['message'] = 'Bağlantı hatası: ' . $e->getMessage();
            $allSuccess = false;
        }
        
        // Adım 2: Veritabanı oluşturma
        if ($allSuccess) {
            $steps[] = ['name' => 'Veritabanı Oluşturma', 'status' => 'checking'];
            try {
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $steps[count($steps) - 1]['status'] = 'success';
                $steps[count($steps) - 1]['message'] = 'Veritabanı oluşturuldu: ' . DB_NAME;
            } catch (PDOException $e) {
                $steps[count($steps) - 1]['status'] = 'error';
                $steps[count($steps) - 1]['message'] = 'Veritabanı oluşturma hatası: ' . $e->getMessage();
                $allSuccess = false;
            }
        }
        
        // Adım 3: Veritabanını seçme
        if ($allSuccess) {
            $steps[] = ['name' => 'Veritabanı Seçimi', 'status' => 'checking'];
            try {
                $pdo->exec("USE `" . DB_NAME . "`");
                $steps[count($steps) - 1]['status'] = 'success';
                $steps[count($steps) - 1]['message'] = 'Veritabanı seçildi';
            } catch (PDOException $e) {
                $steps[count($steps) - 1]['status'] = 'error';
                $steps[count($steps) - 1]['message'] = 'Veritabanı seçim hatası: ' . $e->getMessage();
                $allSuccess = false;
            }
        }
        
        // Adım 4: Tabloları oluşturma
        if ($allSuccess) {
            $steps[] = ['name' => 'Tabloları Oluşturma', 'status' => 'checking'];
            try {
                $sql = file_get_contents(__DIR__ . '/database.sql');
                
                // CREATE DATABASE ve USE komutlarını çıkar
                $sql = preg_replace('/CREATE DATABASE.*?;/is', '', $sql);
                $sql = preg_replace('/USE.*?;/is', '', $sql);
                
                // SQL yorumlarını temizle (-- ile başlayan satırlar ve /* */ blokları)
                $lines = explode("\n", $sql);
                $cleanLines = [];
                $inComment = false;
                
                foreach ($lines as $line) {
                    $trimmed = trim($line);
                    
                    // Çok satırlı yorum kontrolü
                    if (preg_match('/\/\*/', $line)) {
                        $inComment = true;
                    }
                    if (preg_match('/\*\//', $line)) {
                        $inComment = false;
                        continue;
                    }
                    if ($inComment) {
                        continue;
                    }
                    
                    // Tek satırlı yorumları atla
                    if (strpos($trimmed, '--') === 0) {
                        continue;
                    }
                    
                    // Boş satırları atla
                    if (empty($trimmed)) {
                        continue;
                    }
                    
                    $cleanLines[] = $line;
                }
                
                $sql = implode("\n", $cleanLines);
                
                // SQL komutlarını ayır ve çalıştır
                $statements = array_filter(array_map('trim', explode(';', $sql)));
                
                foreach ($statements as $statement) {
                    $statement = trim($statement);
                    if (!empty($statement) && !preg_match('/^\s*--/', $statement)) {
                        $pdo->exec($statement);
                    }
                }
                
                $steps[count($steps) - 1]['status'] = 'success';
                $steps[count($steps) - 1]['message'] = 'Tüm tablolar başarıyla oluşturuldu';
            } catch (PDOException $e) {
                $steps[count($steps) - 1]['status'] = 'error';
                $steps[count($steps) - 1]['message'] = 'Tablo oluşturma hatası: ' . $e->getMessage() . '<br><small>SQL: ' . htmlspecialchars(substr($statement ?? '', 0, 200)) . '</small>';
                $allSuccess = false;
            }
        }
        
        // Adım 5: Tabloları kontrol etme
        if ($allSuccess) {
            $steps[] = ['name' => 'Tabloları Kontrol Etme', 'status' => 'checking'];
            try {
                $tables = ['user_settings', 'earthquake_cache'];
                $missingTables = [];
                
                foreach ($tables as $table) {
                    $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
                    if ($stmt->rowCount() === 0) {
                        $missingTables[] = $table;
                    }
                }
                
                if (empty($missingTables)) {
                    $steps[count($steps) - 1]['status'] = 'success';
                    $steps[count($steps) - 1]['message'] = 'Tüm tablolar mevcut: ' . implode(', ', $tables);
                } else {
                    $steps[count($steps) - 1]['status'] = 'error';
                    $steps[count($steps) - 1]['message'] = 'Eksik tablolar: ' . implode(', ', $missingTables);
                    $allSuccess = false;
                }
            } catch (PDOException $e) {
                $steps[count($steps) - 1]['status'] = 'error';
                $steps[count($steps) - 1]['message'] = 'Kontrol hatası: ' . $e->getMessage();
                $allSuccess = false;
            }
        }
        
        // Sonuçları göster
        foreach ($steps as $step) {
            echo '<div class="step">';
            echo '<h2>' . $step['name'] . '</h2>';
            
            if ($step['status'] === 'success') {
                echo '<p class="success">✅ ' . $step['message'] . '</p>';
            } elseif ($step['status'] === 'error') {
                echo '<p class="error">❌ ' . $step['message'] . '</p>';
            } else {
                echo '<p class="info">⏳ ' . ($step['message'] ?? 'Kontrol ediliyor...') . '</p>';
            }
            
            echo '</div>';
        }
        
        if ($allSuccess) {
            echo '<div class="warning">';
            echo '<strong>⚠️ ÖNEMLİ GÜVENLİK UYARISI:</strong><br>';
            echo 'Kurulum tamamlandı! Lütfen <strong>install.php</strong> dosyasını SİLİN!';
            echo '</div>';
            
            echo '<a href="settings.php" class="btn">Ayarlar Sayfasına Git</a>';
        } else {
            echo '<div class="warning">';
            echo '<strong>❌ Kurulum başarısız!</strong><br>';
            echo 'Lütfen hataları düzeltin ve tekrar deneyin.';
            echo '</div>';
        }
        ?>
    </div>
</body>
</html>

