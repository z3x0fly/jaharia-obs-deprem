# 🌍 Deprem OBS Overlay - Jaharia Community

Türkiye Deprem API'si için web tabanlı OBS Studio overlay eklentisi. Gerçek zamanlı deprem verilerini OBS yayınınızda göstermenizi sağlar. **Jaharia Community** tarafından geliştirilmiştir.

[![GitHub](https://img.shields.io/github/license/z3x0fly/jaharia-obs-deprem)](https://github.com/z3x0fly/jaharia-obs-deprem)
[![Discord](https://img.shields.io/discord/your-server-id?label=Discord&logo=discord)](https://discord.gg/jahrein)

## 📋 Özellikler

### 🎯 Ana Özellikler

- ⚡ **Gerçek Zamanlı Veri**: WebSocket (Pusher) ile anlık deprem bildirimleri
- 🎨 **Özelleştirilebilir Tasarım**: Renk, font, pozisyon ve boyut ayarları
- 🔍 **Gelişmiş Filtreleme**: Büyüklük, konum ve tarih bazlı filtreleme
- 💾 **Kullanıcı Ayarları**: Her kullanıcı kendi ayarlarını kaydedebilir
- 📊 **Detaylı Bilgi**: Büyüklük, konum, derinlik ve zaman bilgisi
- 🔔 **Sesli Uyarı**: Belirli büyüklüğün üzerindeki depremler için sesli uyarı (MP3)
- 🌐 **WebSocket Desteği**: Pusher ile gerçek zamanlı bağlantı
- 📱 **Responsive**: Tüm ekran boyutlarında çalışır

### 🚨 Alert Sistemi

- **Popup Alert**: Deprem tespit edildiğinde ekran ortasında büyük alert popup
- **Zaman Filtresi**: Sadece son 20 dakika içindeki büyük depremler için alert
- **Sesli Uyarı**: 10 saniyelik profesyonel alert sesi (MP3)
- **Otomatik Kapanma**: Alert 10 saniye sonra otomatik olarak kapanır
- **Bağımsız Kontrol**: Alert, liste görünürlüğünden bağımsız olarak çalışır
- **Test Bildirimi**: Test bildirimleri için özel alert sistemi

### 🎛️ Kontrol Özellikleri

- **Liste Aç/Kapat**: Panelden deprem listesini açıp kapatabilme
- **Alert Aç/Kapat**: Panelden alert popup'ını açıp kapatabilme
- **Anlık Güncelleme**: Ayarlar değiştiğinde overlay anında güncellenir
- **Test Bildirimi**: Settings panelinden test bildirimi gönderme

## 🚀 Kurulum

### Gereksinimler

- PHP 7.4 veya üzeri
- MySQL 5.7 veya üzeri (veya MariaDB)
- Web sunucusu (Apache/Nginx)
- cURL extension (PHP)
- PDO extension (PHP)
- PDO MySQL extension (PHP)

### Adım 1: Repository'yi Klonlayın

```bash
git clone https://github.com/z3x0fly/jaharia-obs-deprem.git
cd jaharia-obs-deprem
```

### Adım 2: Yapılandırmayı Düzenleyin

`config.php` dosyasını açın ve veritabanı bilgilerinizi güncelleyin:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'deprem_obs');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_CHARSET', 'latin1'); // veya utf8mb4
```

### Adım 3: Veritabanını Kurun

#### Yöntem 1: Otomatik Kurulum (Önerilen)

1. `install.php` dosyasını açın ve kurulum anahtarını görün
2. Tarayıcınızda şu URL'yi açın (anahtarı install.php dosyasından alın):
   ```
   install.php?key=install_[MD5_HASH]
   ```
3. Kurulum scripti veritabanını ve tabloları otomatik olarak oluşturacaktır.
4. Kurulum tamamlandıktan sonra **install.php dosyasını SİLİN!**

#### Yöntem 2: Manuel Kurulum

**ÖNEMLİ**: Veritabanını manuel olarak oluşturmanız gerekiyor:

```sql
CREATE DATABASE `deprem_obs` CHARACTER SET latin1 COLLATE latin1_swedish_ci;
```

Sonra SQL dosyasını çalıştırın:

```bash
mysql -u root -p deprem_obs < database.sql
```

Veya phpMyAdmin üzerinden:
1. Veritabanını oluşturun: `deprem_obs` (latin1_swedish_ci)
2. `database.sql` dosyasını içe aktarın

### Adım 4: API Token Alın

1. [Deprem API Admin Paneli](https://deprem.jaharia.dev/admin) adresine gidin
2. Yeni bir kullanıcı oluşturun
3. Kullanıcıya "API Anahtarı Oluştur" butonuna tıklayın
4. Token'ı kopyalayın

### Adım 5: Ayarları Yapın

1. Tarayıcınızda `settings.php` sayfasını açın
2. API token'ınızı girin
3. İstediğiniz ayarları yapın:
   - **Son Depremleri Göster**: Liste görünürlüğü
   - **Deprem Uyarıları**: Alert popup görünürlüğü
   - **Sesli Uyarı**: Alert sesi aç/kapat
   - **Alert Minimum Büyüklük**: Alert için minimum deprem büyüklüğü
4. "Ayarları Kaydet" butonuna tıklayın

### Adım 6: OBS Studio'ya Ekleyin

1. OBS Studio'yu açın
2. "Sources" bölümüne sağ tıklayın
3. "Browser" seçeneğini seçin
4. "Create New" seçeneğini seçin
5. Ayarlar sayfasındaki "OBS Browser Source URL" bölümünden URL'yi kopyalayın
6. URL'yi yapıştırın
7. Genişlik ve yüksekliği ayarlayın (varsayılan: 400x600)
8. "Refresh browser when scene becomes active" seçeneğini işaretleyin (opsiyonel)
9. "OK" butonuna tıklayın

## 📖 Kullanım

### Ayarlar Sayfası (`settings.php`)

#### API Ayarları
- **API Token**: Deprem API token'ınız
- **Pusher Key**: WebSocket için Pusher key (opsiyonel)

#### Filtre Ayarları
- **Minimum Büyüklük**: Gösterilecek minimum deprem büyüklüğü
- **Gösterilecek Deprem Sayısı**: Listede gösterilecek maksimum deprem sayısı
- **Yakınlık Araması**: Belirli bir konum çevresindeki depremleri filtrele
- **Yakınlık Yarıçapı**: Yakınlık araması için yarıçap (km)

#### Görüntüleme Ayarları
- **Son Depremleri Göster**: Deprem listesini göster/gizle
- **Deprem Uyarıları**: Alert popup'ını göster/gizle
- **Zaman Göster**: Deprem zamanını göster/gizle
- **Konum Göster**: Deprem konumunu göster/gizle
- **Derinlik Göster**: Deprem derinliğini göster/gizle
- **Büyüklük Göster**: Deprem büyüklüğünü göster/gizle

#### Görünüm Ayarları
- **Metin Rengi**: Overlay metin rengi
- **Arka Plan Rengi**: Overlay arka plan rengi
- **Arka Plan Opaklığı**: Arka plan şeffaflığı (0-1)
- **Font Boyutu**: Metin font boyutu
- **Font Ailesi**: Metin font ailesi
- **Pozisyon**: Overlay pozisyonu (sol üst, sağ üst, sol alt, sağ alt)
- **Genişlik**: Overlay genişliği (px)
- **Maksimum Yükseklik**: Overlay maksimum yüksekliği (px)
- **Köşe Yuvarlaklığı**: Overlay köşe yuvarlaklığı (px)

#### Yenileme Ayarları
- **Otomatik Yenileme**: Belirli aralıklarla otomatik yenileme
- **Yenileme Aralığı**: Yenileme aralığı (saniye)
- **WebSocket Bağlantısı**: Gerçek zamanlı WebSocket bağlantısı
- **Animasyonlar**: Deprem giriş animasyonları

#### Uyarı Ayarları
- **Sesli Uyarı**: Alert sesi aç/kapat
- **Alert Minimum Büyüklük**: Alert için minimum deprem büyüklüğü (varsayılan: 4.0)

#### Test Bildirimi
- **Test Bildirimi Gönder**: Test deprem bildirimi gönder (alert testi için)

### OBS Browser Source URL

Ayarlar sayfasında "OBS Browser Source URL" bölümünden overlay URL'ini kopyalayabilirsiniz. Bu URL'yi OBS Studio'da Browser Source olarak kullanın.

### Alert Sistemi

- Alert popup, son 20 dakika içindeki büyük depremler için otomatik olarak gösterilir
- Alert, liste görünürlüğünden bağımsız olarak çalışır
- Alert, 10 saniye sonra otomatik olarak kapanır
- Alert gösterildiğinde 10 saniyelik ses çalar (eğer sesli uyarı açıksa)
- Test bildirimleri her zaman alert gösterir (zaman kontrolü yok)

## 🔧 API Endpoints

### `/api/settings.php`

Kullanıcı ayarlarını yönetmek için API endpoint'i.

**GET**: Ayarları getir
```bash
GET /api/settings.php
```

**POST**: Ayarları kaydet
```bash
POST /api/settings.php
Content-Type: application/json

{
  "api_token": "your_token",
  "min_magnitude": 3.0,
  "show_earthquakes": 1,
  "show_alerts": 1,
  "sound_enabled": 1,
  "alert_magnitude": 4.0,
  ...
}
```

**DELETE**: Ayarları sıfırla
```bash
DELETE /api/settings.php
```

### `/api/earthquakes.php`

Deprem verilerini getirmek için API endpoint'i.

**GET**: Deprem listesini getir
```bash
GET /api/earthquakes.php?limit=10&min_mag=3.0
```

### `/api/test-notification.php`

Test bildirimi göndermek için API endpoint'i.

**POST**: Test bildirimi gönder
```bash
POST /api/test-notification.php
Content-Type: application/json

{
  "magnitude": 4.5,
  "place": "Istanbul (TEST)",
  "depth_km": 10.0,
  "lat": 41.0082,
  "lon": 28.9784
}
```

## 📁 Dosya Yapısı

```
jaharia-obs-deprem/
├── config.php                      # Yapılandırma dosyası
├── database.sql                    # Veritabanı şeması
├── database_update.sql             # Veritabanı güncelleme scripti
├── database_test_notifications.sql # Test bildirimleri tablosu
├── reset_database.sql              # Veritabanı sıfırlama scripti
├── index.php                       # OBS overlay ana sayfa
├── widget.php                      # OBS widget sayfası
├── settings.php                    # Ayarlar sayfası
├── install.php                     # Kurulum scripti (silinmeli)
├── api/
│   ├── settings.php                # Ayarlar API endpoint
│   ├── earthquakes.php             # Deprem verileri API endpoint
│   └── test-notification.php       # Test bildirimi API endpoint
├── assets/
│   ├── css/
│   │   ├── overlay.css             # Overlay stil dosyası
│   │   └── settings.css            # Ayarlar sayfası stil dosyası
│   └── js/
│       ├── overlay.js              # Overlay JavaScript
│       └── settings.js             # Ayarlar sayfası JavaScript
└── README.md                       # Bu dosya
```

## 🔒 Güvenlik

- Production ortamında `config.php` dosyasındaki `error_reporting` ve `display_errors` ayarlarını kapatın
- API token'ları güvenli bir şekilde saklayın
- Veritabanı kullanıcısı için sadece gerekli izinleri verin
- HTTPS kullanın (özellikle production'da)
- `install.php` dosyasını kurulumdan sonra silin
- Session güvenliğini sağlayın

## 🐛 Sorun Giderme

### Overlay görünmüyor
- OBS Browser Source URL'sinin doğru olduğundan emin olun
- Tarayıcı konsolunda hata olup olmadığını kontrol edin (F12)
- API token'ının geçerli olduğundan emin olun
- Ayarlar sayfasında "Son Depremleri Göster" seçeneğinin açık olduğundan emin olun

### Alert görünmüyor
- Ayarlar sayfasında "Deprem Uyarıları" seçeneğinin açık olduğundan emin olun
- Alert minimum büyüklük ayarını kontrol edin
- Sadece son 20 dakika içindeki depremler için alert gösterilir
- Test bildirimi göndererek alert sistemini test edin

### Ses çalmıyor
- Ayarlar sayfasında "Sesli Uyarı" seçeneğinin açık olduğundan emin olun
- Tarayıcı ses izinlerini kontrol edin
- OBS'de ses seviyesini kontrol edin
- Tarayıcı konsolunda hata mesajlarını kontrol edin

### Liste açıp kapatamıyorum
- Ayarlar sayfasında "Son Depremleri Göster" seçeneğini kontrol edin
- Sayfayı yenileyin (F5)
- Tarayıcı konsolunda hata mesajlarını kontrol edin
- Settings watcher'ın çalıştığından emin olun (1 saniyede bir kontrol eder)

### Veriler yüklenmiyor
- API token'ının doğru girildiğinden emin olun
- İnternet bağlantınızı kontrol edin
- API endpoint'lerinin erişilebilir olduğundan emin olun
- Tarayıcı konsolunda hata mesajlarını kontrol edin

### WebSocket bağlantısı kurulmuyor
- Pusher key'in doğru girildiğinden emin olun
- API token'ının WebSocket için yetkilendirildiğinden emin olun
- Tarayıcı konsolunda hata mesajlarını kontrol edin
- Firewall ayarlarını kontrol edin

### Veritabanı hatası
- Veritabanı bağlantı bilgilerini kontrol edin
- Veritabanının oluşturulduğundan emin olun
- Tabloların oluşturulduğundan emin olun
- Kullanıcı izinlerini kontrol edin

## 📝 Lisans

Bu proje açık kaynak kodludur ve özgürce kullanılabilir.

## 🙏 Teşekkürler

- **[Jaharia Community](https://discord.gg/jahrein)** - Deprem API'si ve topluluk desteği için
- **[Boğaziçi Üniversitesi Kandilli Rasathanesi](http://www.koeri.boun.edu.tr/)** - Deprem verileri için
- **[OBS Studio](https://obsproject.com/)** - Harika yayıncılık yazılımı için

## 🔗 Bağlantılar

- **GitHub Repository**: [https://github.com/z3x0fly/jaharia-obs-deprem](https://github.com/z3x0fly/jaharia-obs-deprem)
- **Jaharia Community Discord**: [https://discord.gg/jahrein](https://discord.gg/jahrein)
- **Deprem API Dokümantasyonu**: [https://deprem.jaharia.dev](https://deprem.jaharia.dev)
- **OBS Studio**: [https://obsproject.com/](https://obsproject.com/)

## 💡 Katkıda Bulunma

Katkılarınızı bekliyoruz! Lütfen:

1. Repository'yi fork edin
2. Yeni bir branch oluşturun (`git checkout -b feature/amazing-feature`)
3. Değişikliklerinizi commit edin (`git commit -m 'Add some amazing feature'`)
4. Branch'inizi push edin (`git push origin feature/amazing-feature`)
5. Pull Request açın

## 📧 İletişim & Destek

Sorularınız, önerileriniz veya hata bildirimleri için:

- **Discord**: [Jaharia Community Discord](https://discord.gg/jahrein) sunucusuna katılın
- **GitHub Issues**: [Issue açın](https://github.com/z3x0fly/jaharia-obs-deprem/issues)

## 🎯 Özellikler Roadmap

- [ ] Çoklu dil desteği
- [ ] Daha fazla alert sesi seçeneği
- [ ] Alert tasarımı özelleştirme
- [ ] Deprem haritası görünümü
- [ ] İstatistikler ve grafikler
- [ ] Mobil uygulama desteği

## 📊 Versiyon Geçmişi

### v1.0.0 (2025)
- İlk sürüm
- Temel overlay özellikleri
- Alert popup sistemi
- Sesli uyarı sistemi
- Test bildirimi sistemi
- WebSocket desteği
- Özelleştirilebilir tasarım

---

**Not**: Bu plugin, Türkiye Deprem API'sini kullanmaktadır. API'yi kullanmadan önce [dokümantasyonu](https://deprem.jaharia.dev) okuyunuz.

**Jaharia Community** tarafından sevgiyle geliştirilmiştir. 💙
