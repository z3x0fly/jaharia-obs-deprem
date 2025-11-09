/**
 * Deprem OBS Overlay JavaScript
 */

class EarthquakeOverlay {
    constructor(settings) {
        this.settings = settings;
        this.earthquakes = [];
        this.pusher = null;
        this.channel = null;
        this.refreshInterval = null;
        this.lastUpdate = null;
        this.alertTimeout = null;
        this.currentAlert = null;
        this.audioContext = null;
        this.settingsWatcherInterval = null;
        this.settingsChannel = null;
        this.shownTestAlerts = new Set(); // Gösterilen test alert'lerini takip et
        this.alertAudio = null; // Alert ses dosyası
        
        this.init();
    }
    
    init() {
        // CSS stillerini uygula
        this.applyStyles();
        
        // AudioContext'i önceden başlat (ses için)
        this.initAudioContext();
        
        // Overlay görünürlüğünü HEMEN güncelle (başlangıçta)
        this.updateOverlayVisibility();
        
        // Test bildirimi dinleyicisi (her zaman çalışmalı - alert için)
        this.initTestNotificationListener();
        
        // Son depremleri göster/gizle ayarını kontrol et
        const showEarthquakes = (this.settings.show_earthquakes !== null && 
                                 this.settings.show_earthquakes !== undefined && 
                                 this.settings.show_earthquakes !== 0 && 
                                 this.settings.show_earthquakes !== false &&
                                 this.settings.show_earthquakes !== '0');
        
        if (showEarthquakes) {
            // İlk veri yükleme
            this.loadEarthquakes();
            
            // Anlık bildirimler ve WebSocket
            const showRealtime = (this.settings.show_realtime_notifications !== 0 && this.settings.show_realtime_notifications !== false) || 
                                (this.settings.show_realtime_notifications === undefined && this.settings.websocket_enabled !== 0);
            
            if (showRealtime && this.settings.websocket_enabled && PUSHER_KEY) {
                this.initWebSocket();
            }
            
            // Otomatik yenileme
            if (this.settings.auto_refresh) {
                const interval = (this.settings.refresh_interval || 30) * 1000;
                this.refreshInterval = setInterval(() => {
                    this.loadEarthquakes();
                }, interval);
            }
            
            // Bağlantı durumu güncellemesi
            this.updateConnectionStatus('connected');
        } else {
            // Deprem listesi gizli
            const listContainer = document.getElementById('earthquake-list');
            if (listContainer) {
                listContainer.innerHTML = '<div class="empty-state"><div class="empty-state-icon">🌍</div><p>Deprem listesi kapalı</p></div>';
            }
            // Overlay'i kesinlikle gizle
            this.updateOverlayVisibility();
        }
        
        // Ayarları periyodik olarak kontrol et (overlay görünürlüğü için)
        this.startSettingsWatcher();
    }
    
    initAudioContext() {
        // AudioContext'i önceden oluştur ve resume et
        try {
            if (!this.audioContext) {
                this.audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }
            
            // AudioContext'i resume et (tarayıcı otomatik oynatma politikası)
            if (this.audioContext.state === 'suspended') {
                // Sayfa yüklendiğinde bir kez resume etmeyi dene
                const resumeOnce = () => {
                    this.audioContext.resume().then(() => {
                        console.log('AudioContext initialized and resumed');
                        // Başarılı olduğunda listener'ları kaldır
                        document.removeEventListener('click', resumeOnce);
                        document.removeEventListener('touchstart', resumeOnce);
                        document.removeEventListener('keydown', resumeOnce);
                    }).catch((error) => {
                        console.warn('AudioContext resume failed:', error);
                    });
                };
                
                // İlk kullanıcı etkileşiminde resume et
                document.addEventListener('click', resumeOnce, { once: true });
                document.addEventListener('touchstart', resumeOnce, { once: true });
                document.addEventListener('keydown', resumeOnce, { once: true });
                
                // Hemen de dene (OBS Browser Source'da çalışabilir)
                this.audioContext.resume().then(() => {
                    console.log('AudioContext resumed immediately');
                    document.removeEventListener('click', resumeOnce);
                    document.removeEventListener('touchstart', resumeOnce);
                    document.removeEventListener('keydown', resumeOnce);
                }).catch(() => {
                    // Bekle, kullanıcı etkileşimi gerekebilir
                    console.log('AudioContext suspended, waiting for user interaction...');
                });
            } else {
                console.log('AudioContext already active');
            }
        } catch (error) {
            console.warn('AudioContext initialization failed:', error);
        }
    }
    
    updateOverlayVisibility() {
        const overlay = document.getElementById('earthquake-overlay');
        if (!overlay) {
            console.warn('Overlay element not found!');
            return;
        }
        
        const showEarthquakes = (this.settings.show_earthquakes !== null && 
                                 this.settings.show_earthquakes !== undefined && 
                                 this.settings.show_earthquakes !== 0 && 
                                 this.settings.show_earthquakes !== false &&
                                 this.settings.show_earthquakes !== '0');
        
        console.log('Updating overlay visibility:', showEarthquakes, 'show_earthquakes value:', this.settings.show_earthquakes);
        
        // Force update - önce tüm stilleri temizle
        if (showEarthquakes) {
            // Göster
            overlay.classList.remove('hidden');
            document.body.classList.add('show-earthquakes');
            overlay.removeAttribute('style');
            overlay.style.cssText = 'display: block !important; visibility: visible !important; opacity: 1 !important; position: fixed !important;';
        } else {
            // Gizle - çoklu yöntemle
            overlay.classList.add('hidden');
            document.body.classList.remove('show-earthquakes');
            overlay.style.cssText = 'display: none !important; visibility: hidden !important; opacity: 0 !important; position: absolute !important; left: -9999px !important; pointer-events: none !important;';
        }
    }
    
    startSettingsWatcher() {
        // Her 1 saniyede bir ayarları kontrol et (overlay görünürlüğü için - daha hızlı tepki)
        if (this.settingsWatcherInterval) {
            clearInterval(this.settingsWatcherInterval);
        }
        this.settingsWatcherInterval = setInterval(() => {
            this.checkSettingsUpdate();
        }, 1000); // 2 saniyeden 1 saniyeye düşürdük
        
        // İlk kontrolü hemen yap
        this.checkSettingsUpdate();
        
        // BroadcastChannel ile settings değişikliklerini dinle (anlık güncelleme için)
        if (typeof BroadcastChannel !== 'undefined') {
            if (this.settingsChannel) {
                this.settingsChannel.close();
            }
            this.settingsChannel = new BroadcastChannel('earthquake_settings');
            this.settingsChannel.onmessage = (event) => {
                if (event.data && event.data.type === 'settings_updated') {
                    console.log('Settings updated via BroadcastChannel, checking...');
                    // Hemen kontrol et
                    this.checkSettingsUpdate();
                }
            };
        }
    }
    
    async checkSettingsUpdate() {
        try {
            // API Base URL'yi temizle
            let apiBaseUrl = (window.API_BASE_URL || API_BASE_URL || '').toString();
            apiBaseUrl = apiBaseUrl.replace(/[\/\\]+$/, '');
            apiBaseUrl = apiBaseUrl.replace(/\\/g, '/');
            
            const response = await fetch(apiBaseUrl + '/api/settings.php', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                credentials: 'include',
                cache: 'no-cache'
            });
            
            if (response.ok) {
                const data = await response.json();
                if (data.success && data.data) {
                    // show_earthquakes değerini normalize et (null, undefined, string "0" kontrolü)
                    const newShowEarthquakes = (data.data.show_earthquakes !== null && 
                                                data.data.show_earthquakes !== undefined && 
                                                data.data.show_earthquakes !== 0 && 
                                                data.data.show_earthquakes !== false &&
                                                data.data.show_earthquakes !== '0');
                    
                    const currentShowEarthquakes = (this.settings.show_earthquakes !== null && 
                                                   this.settings.show_earthquakes !== undefined && 
                                                   this.settings.show_earthquakes !== 0 && 
                                                   this.settings.show_earthquakes !== false &&
                                                   this.settings.show_earthquakes !== '0');
                    
                    // show_earthquakes değiştiyse güncelle
                    if (newShowEarthquakes !== currentShowEarthquakes) {
                        console.log('show_earthquakes changed:', currentShowEarthquakes, '->', newShowEarthquakes, 
                                   'old value:', this.settings.show_earthquakes, 'new value:', data.data.show_earthquakes);
                        
                        // Ayarları güncelle
                        this.settings = Object.assign({}, this.settings, data.data);
                        
                        // Overlay görünürlüğünü güncelle
                        this.updateOverlayVisibility();
                        
                        // Liste açıldıysa verileri yükle ve servisleri başlat
                        if (newShowEarthquakes) {
                            console.log('Loading earthquakes, starting services...');
        this.loadEarthquakes();
        
                            // WebSocket'i yeniden başlat
        const showRealtime = (this.settings.show_realtime_notifications !== 0 && this.settings.show_realtime_notifications !== false) || 
                            (this.settings.show_realtime_notifications === undefined && this.settings.websocket_enabled !== 0);
        
        if (showRealtime && this.settings.websocket_enabled && PUSHER_KEY) {
                                if (this.pusher) {
                                    this.pusher.disconnect();
                                }
            this.initWebSocket();
        }
        
                            // Auto-refresh'i yeniden başlat
                            if (this.refreshInterval) {
                                clearInterval(this.refreshInterval);
                            }
        if (this.settings.auto_refresh) {
            const interval = (this.settings.refresh_interval || 30) * 1000;
            this.refreshInterval = setInterval(() => {
                this.loadEarthquakes();
            }, interval);
        }
                        } else {
                            // Liste kapatıldıysa servisleri durdur
                            console.log('Stopping services, hiding overlay...');
                            if (this.refreshInterval) {
                                clearInterval(this.refreshInterval);
                                this.refreshInterval = null;
                            }
                            if (this.pusher) {
                                this.pusher.disconnect();
                                this.pusher = null;
                            }
                        }
                    } else {
                        // Diğer ayarları güncelle (show_alerts, sound_enabled, vb.)
                        const oldShowAlerts = (this.settings.show_alerts !== 0 && this.settings.show_alerts !== false);
                        const newShowAlerts = (data.data.show_alerts !== 0 && data.data.show_alerts !== false);
                        
                        if (oldShowAlerts !== newShowAlerts) {
                            console.log('show_alerts changed:', oldShowAlerts, '->', newShowAlerts);
                        }
                        
                        // Ayarları güncelle (show_earthquakes dışında)
                        this.settings = Object.assign({}, this.settings, data.data);
                    }
                }
            } else {
                console.warn('Settings API response not OK:', response.status);
            }
        } catch (error) {
            // Hata durumunda sessizce devam et (OBS'de session çalışmayabilir)
            console.warn('Settings check error:', error);
        }
    }
    
    initTestNotificationListener() {
        // BroadcastChannel ile test bildirimlerini dinle
        if (typeof BroadcastChannel !== 'undefined') {
            const channel = new BroadcastChannel('earthquake_test');
            channel.addEventListener('message', (event) => {
                if (event.data && event.data.type === 'test_earthquake') {
                    console.log('Test earthquake received:', event.data.data);
                    this.handleTestEarthquake(event.data.data);
                }
            });
        }
        
        // localStorage'dan test bildirimlerini kontrol et
        if (typeof Storage !== 'undefined') {
            try {
                const testData = localStorage.getItem('earthquake_test');
                if (testData) {
                    const parsed = JSON.parse(testData);
                    if (parsed.type === 'test_earthquake' && parsed.timestamp) {
                        // 5 saniye içindeki test bildirimlerini göster
                        if (Date.now() - parsed.timestamp < 5000) {
                            this.handleTestEarthquake(parsed.data);
                        }
                        // Test verisini temizle
                        localStorage.removeItem('earthquake_test');
                    }
                }
            } catch (e) {
                console.warn('Error reading test notification from localStorage:', e);
            }
            
            // Periyodik olarak localStorage'ı kontrol et
            setInterval(() => {
                try {
                    const testData = localStorage.getItem('earthquake_test');
                    if (testData) {
                        const parsed = JSON.parse(testData);
                        if (parsed.type === 'test_earthquake' && parsed.timestamp) {
                            if (Date.now() - parsed.timestamp < 5000) {
                                this.handleTestEarthquake(parsed.data);
                            }
                            localStorage.removeItem('earthquake_test');
                        }
                    }
                } catch (e) {
                    // Ignore
                }
            }, 1000);
        }
    }
    
    handleTestEarthquake(testData) {
        console.log('Handling test earthquake:', testData);
        
        // Test bildirimi için benzersiz bir ID oluştur
        const testId = testData.id || 
                      `${testData.lat || 0}_${testData.lon || 0}_${testData.magnitude || 0}_${Date.now()}`;
        
        // Bu test bildirimi daha önce gösterildi mi kontrol et
        if (this.shownTestAlerts.has(testId)) {
            console.log('Test alert already shown, skipping:', testId);
            return; // Daha önce gösterildi, tekrar gösterme
        }
        
        // Gösterildi olarak işaretle
        this.shownTestAlerts.add(testId);
        
        // 2 dakika sonra gösterildi listesinden çıkar (tekrar test edilebilmesi için)
        setTimeout(() => {
            this.shownTestAlerts.delete(testId);
        }, 120000);
        
        // Test depremi listeye ekle (liste açıksa)
        const showEarthquakes = this.settings.show_earthquakes !== 0 && this.settings.show_earthquakes !== false;
        if (showEarthquakes) {
        if (Array.isArray(this.earthquakes)) {
            this.earthquakes.unshift(testData);
        } else {
            this.earthquakes = [testData];
        }
        
        // Limit'e göre kes
        if (this.earthquakes.length > (this.settings.limit_count || 10)) {
            this.earthquakes = this.earthquakes.slice(0, this.settings.limit_count || 10);
        }
        
        // Listeyi güncelle
        this.updateEarthquakes(this.earthquakes);
        this.updateLastUpdate();
        }
        
        // Alert göster (test bildirimlerinde her zaman göster, liste ayarından bağımsız)
        this.showAlertIfEnabled(testData, true); // true = test bildirimi, magnitude kontrolünü bypass et
    }
    
    applyStyles() {
        const overlay = document.getElementById('earthquake-overlay');
        if (!overlay) return;
        
        // Renkler
        overlay.style.color = this.settings.text_color || '#FFFFFF';
        overlay.style.backgroundColor = this.settings.bg_color || '#000000';
        overlay.style.opacity = this.settings.bg_opacity || 0.8;
        
        // Font
        overlay.style.fontSize = (this.settings.font_size || 14) + 'px';
        overlay.style.fontFamily = this.settings.font_family || 'Arial, sans-serif';
        
        // Boyutlar
        overlay.style.width = (this.settings.width || 400) + 'px';
        overlay.style.maxHeight = (this.settings.max_height || 600) + 'px';
        
        // Köşe yuvarlaklığı
        overlay.style.borderRadius = (this.settings.border_radius || 8) + 'px';
        
        // Pozisyon
        overlay.className = 'earthquake-overlay position-' + (this.settings.position || 'bottom-right');
    }
    
    async loadEarthquakes() {
        try {
            // API Base URL'yi temizle (trailing slash ve backslash'leri kaldır)
            let apiBaseUrl = (window.API_BASE_URL || API_BASE_URL || '').toString();
            apiBaseUrl = apiBaseUrl.replace(/[\/\\]+$/, ''); // Trailing slash ve backslash'leri temizle
            apiBaseUrl = apiBaseUrl.replace(/\\/g, '/'); // Backslash'leri forward slash'e çevir
            
            const apiUrl = apiBaseUrl + '/api/earthquakes.php';
            console.log('Fetching earthquakes from:', apiUrl);
            
            const response = await fetch(apiUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                credentials: 'include' // Session cookie'leri gönder
            });
            
            console.log('Response status:', response.status);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            // Response'un JSON olup olmadığını kontrol et
            const contentType = response.headers.get('content-type');
            let data;
            
            if (contentType && contentType.includes('application/json')) {
                data = await response.json();
            } else {
                // HTML veya başka bir format dönüyor, text olarak oku
                const text = await response.text();
                console.error('Non-JSON response received:', text.substring(0, 500));
                
                // HTML hatası olabilir, parse etmeye çalış
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    // JSON değil, HTML hatası
                    throw new Error('API HTML hatası döndü. Muhtemelen sunucu hatası var.');
                }
            }
            
            console.log('Response data:', data);
            
            if (data.success && data.data) {
                // Test depremi varsa özel işle - AMA sadece handleTestEarthquake ile göster
                // Burada alert gösterme, çünkü yenilemede tekrar tekrar çalışmasın
                if (data.test_earthquake) {
                    console.log('Test earthquake detected in response - alert will be handled by handleTestEarthquake');
                    // Test depremi alert'i sadece handleTestEarthquake ile gösterilecek
                    // Burada alert gösterme, çünkü yenilemede tekrar tekrar çalışmasın
                }
                
                this.updateEarthquakes(data.data);
                this.updateLastUpdate();
                this.updateConnectionStatus('connected');
            } else {
                console.error('API response error:', data);
                this.showError(data.error || 'Veri yüklenemedi');
                this.updateConnectionStatus('disconnected');
            }
        } catch (error) {
            console.error('Deprem verileri yüklenirken hata:', error);
            this.showError('Bağlantı hatası: ' + error.message);
            this.updateConnectionStatus('disconnected');
        }
    }
    
    updateEarthquakes(newEarthquakes) {
        const listContainer = document.getElementById('earthquake-list');
        if (!listContainer) {
            console.error('earthquake-list container not found');
            return;
        }
        
        if (!Array.isArray(newEarthquakes)) {
            console.error('newEarthquakes is not an array:', newEarthquakes);
            this.showError('Geçersiz veri formatı');
            return;
        }
        
        // Yeni depremleri kontrol et (benzersiz ID oluştur: lat+lon+time kombinasyonu)
        const existingKeys = new Set((this.earthquakes || []).map(eq => {
            return `${eq.lat || 0}_${eq.lon || 0}_${eq.occurred_at || ''}_${eq.magnitude || 0}`;
        }));
        
        // Liste güncelle
        this.earthquakes = newEarthquakes;
        
        if (newEarthquakes.length === 0) {
            listContainer.innerHTML = '<div class="empty-state"><div class="empty-state-icon">🌍</div><p>Henüz deprem kaydı yok</p></div>';
            return;
        }
        
        console.log('Updating earthquakes list, count:', newEarthquakes.length);
        
        // HTML oluştur
        listContainer.innerHTML = newEarthquakes.map((eq, index) => {
            if (!eq) {
                console.warn('Invalid earthquake data at index', index, ':', eq);
                return '';
            }
            
            // Benzersiz key oluştur
            const uniqueKey = `${eq.lat || 0}_${eq.lon || 0}_${eq.occurred_at || ''}_${eq.magnitude || 0}`;
            const isNewItem = !existingKeys.has(uniqueKey);
            
            const magnitude = parseFloat(eq.magnitude) || 0;
            const magnitudeClass = this.getMagnitudeClass(magnitude);
            const time = eq.occurred_at ? this.formatTime(eq.occurred_at) : 'Bilinmiyor';
            const place = eq.place || 'Bilinmeyen Konum';
            const depth = parseFloat(eq.depth_km) || 0;
            const lat = parseFloat(eq.lat) || 0;
            const lon = parseFloat(eq.lon) || 0;
            
            // ID için benzersiz bir değer kullan
            const itemId = eq.id !== undefined ? eq.id : `eq_${index}_${Date.now()}`;
            
            return `
                <div class="earthquake-item ${isNewItem && this.settings.animation_enabled ? 'new' : ''}" data-id="${this.escapeHtml(String(itemId))}" data-key="${uniqueKey}">
                    <div class="earthquake-header">
                        <span class="magnitude ${magnitudeClass}">${magnitude.toFixed(1)} M</span>
                        <span class="place">${this.escapeHtml(place)}</span>
                    </div>
                    <div class="earthquake-details">
                        ${this.settings.show_time ? `<div class="detail-item time">🕐 ${time}</div>` : ''}
                        ${this.settings.show_depth ? `<div class="detail-item">📍 Derinlik: ${depth.toFixed(1)} km</div>` : ''}
                        ${this.settings.show_location && lat && lon ? `<div class="detail-item">🌐 ${lat.toFixed(4)}, ${lon.toFixed(4)}</div>` : ''}
                    </div>
                </div>
            `;
        }).filter(html => html !== '').join('');
        
        // Yeni depremler için alert göster (liste ayarından bağımsız)
        // SADECE yeni depremler için alert göster (daha önce görülmemiş)
        // TEST depremlerini burada gösterme (handleTestEarthquake ile gösterilecek)
            newEarthquakes.forEach(eq => {
            // Test depremi mi kontrol et
            const isTest = (eq.place && eq.place.includes('TEST')) || 
                          (eq.source === 'test') ||
                          (eq.id && eq.id.startsWith('test_'));
            
            // Test depremlerini burada gösterme (handleTestEarthquake ile gösterilecek)
            if (isTest) {
                return; // Test depremi, burada alert gösterme
            }
            
                const uniqueKey = `${eq.lat || 0}_${eq.lon || 0}_${eq.occurred_at || ''}_${eq.magnitude || 0}`;
            if (!existingKeys.has(uniqueKey)) {
                // Yeni deprem - alert göster (eğer açıksa ve zaman kontrolünden geçerse)
                this.showAlertIfEnabled(eq, false);
                }
            });
    }
    
    getMagnitudeClass(magnitude) {
        if (magnitude >= 5.0) return 'major';
        if (magnitude >= 4.0) return 'medium';
        return 'minor';
    }
    
    formatTime(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diff = Math.floor((now - date) / 1000); // saniye cinsinden
        
        if (diff < 60) {
            return `${diff} saniye önce`;
        } else if (diff < 3600) {
            const minutes = Math.floor(diff / 60);
            return `${minutes} dakika önce`;
        } else if (diff < 86400) {
            const hours = Math.floor(diff / 3600);
            return `${hours} saat önce`;
        } else {
            return date.toLocaleDateString('tr-TR', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    initWebSocket() {
        const pusherKey = window.PUSHER_KEY || PUSHER_KEY || this.settings.pusher_key || '';
        const wsAuthEndpoint = window.WS_AUTH_ENDPOINT || WS_AUTH_ENDPOINT || '';
        
        if (!pusherKey || pusherKey === '') {
            console.warn('Pusher key bulunamadı, WebSocket devre dışı');
            return;
        }
        
        try {
            this.pusher = new Pusher(pusherKey, {
                cluster: 'eu',
                authEndpoint: wsAuthEndpoint || undefined,
                auth: {
                    headers: this.settings.api_token ? {
                        'Authorization': 'Bearer ' + this.settings.api_token
                    } : {}
                }
            });
            
            // Bağlantı durumu
            this.pusher.connection.bind('connected', () => {
                console.log('WebSocket bağlantısı kuruldu');
                this.updateConnectionStatus('connected');
            });
            
            this.pusher.connection.bind('disconnected', () => {
                console.log('WebSocket bağlantısı kesildi');
                this.updateConnectionStatus('disconnected');
            });
            
            this.pusher.connection.bind('connecting', () => {
                this.updateConnectionStatus('connecting');
            });
            
            // Kanal aboneliği
            this.channel = this.pusher.subscribe('private-earthquakes.tr');
            
            // Event dinleme
            this.channel.bind('earthquake.detected', (data) => {
                console.log('Yeni deprem tespit edildi:', data);
                this.handleNewEarthquake(data);
            });
            
        } catch (error) {
            console.error('WebSocket bağlantı hatası:', error);
            this.updateConnectionStatus('disconnected');
        }
    }
    
    handleNewEarthquake(data) {
        // Anlık bildirimler açık mı kontrol et
        const showRealtime = (this.settings.show_realtime_notifications !== 0 && this.settings.show_realtime_notifications !== false) || 
                            (this.settings.show_realtime_notifications === undefined && this.settings.websocket_enabled !== 0);
        
        if (!showRealtime) {
            return; // Anlık bildirimler kapalı
        }
        
        // Son depremleri göster açık mı kontrol et
        const showEarthquakes = this.settings.show_earthquakes !== 0 && this.settings.show_earthquakes !== false;
        if (!showEarthquakes) {
            return; // Deprem listesi kapalı
        }
        
        // Yeni depremi listeye ekle
        this.earthquakes.unshift(data);
        
        // Limit'e göre kes
        if (this.earthquakes.length > (this.settings.limit_count || 10)) {
            this.earthquakes = this.earthquakes.slice(0, this.settings.limit_count || 10);
        }
        
        // Listeyi güncelle
        this.updateEarthquakes(this.earthquakes);
        this.updateLastUpdate();
        
        // Alert göster (eğer açıksa) - ses alert içinde çalacak
        this.showAlertIfEnabled(data);
    }
    
    showAlertIfEnabled(earthquakeData, isTest = false) {
        // Alert açık mı kontrol et (liste ayarından bağımsız)
        const showAlerts = (this.settings.show_alerts !== 0 && this.settings.show_alerts !== false) || 
                          (this.settings.show_alerts === undefined);
        
        if (!showAlerts) {
            return; // Alert kapalı
        }
        
        // Test bildirimlerinde zaman ve magnitude kontrolünü bypass et
        if (isTest) {
            this.showAlert(earthquakeData);
            return;
        }
        
        // Zaman kontrolü: Sadece son 20 dakika içindeki depremler için alert göster
        const occurredAt = earthquakeData.occurred_at;
        if (!occurredAt) {
            console.log('Alert skipped: No time information available');
            return;
        }
        
        // Zaman bilgisini parse et
        let earthquakeTime;
        try {
            earthquakeTime = new Date(occurredAt);
            // Geçersiz tarih kontrolü
            if (isNaN(earthquakeTime.getTime())) {
                console.log('Alert skipped: Invalid date format:', occurredAt);
                return;
            }
        } catch (e) {
            console.log('Alert skipped: Date parse error:', occurredAt, e);
            return;
        }
        
        const now = new Date();
        const diffMs = now.getTime() - earthquakeTime.getTime();
        const diffMinutes = diffMs / (1000 * 60); // dakika cinsinden
        
        if (diffMinutes > 20) {
            console.log('Alert skipped: Earthquake is older than 20 minutes:', 
                       diffMinutes.toFixed(1), 'minutes ago', 
                       'Time:', occurredAt, 
                       'Now:', now.toISOString());
            return; // 20 dakikadan eski depremler için alert gösterme
        }
        
        if (diffMinutes < 0) {
            console.log('Alert skipped: Earthquake time is in the future:', diffMinutes.toFixed(1), 'minutes');
            return; // Gelecekteki depremler için alert gösterme
        }
        
        // Minimum büyüklük kontrolü (alert_magnitude ayarına göre)
        const minMagnitude = parseFloat(this.settings.alert_magnitude) || 4.0;
        const magnitude = parseFloat(earthquakeData.magnitude) || 0;
        
        if (magnitude >= minMagnitude) {
            this.showAlert(earthquakeData);
        } else {
            console.log('Alert skipped: Magnitude too low:', magnitude, '<', minMagnitude);
        }
    }
    
    showAlert(earthquakeData) {
        const alertElement = document.getElementById('earthquake-alert');
        if (!alertElement) {
            console.warn('Alert element not found!');
            return;
        }
        
        console.log('Showing alert for earthquake:', earthquakeData);
        
        // Önceki alert timeout'unu iptal et
        if (this.alertTimeout) {
            clearTimeout(this.alertTimeout);
            this.alertTimeout = null;
        }
        
        // Hide class'ını kaldır (eğer varsa)
        alertElement.classList.remove('hide');
        
        // Alert verilerini doldur
        const magnitude = parseFloat(earthquakeData.magnitude) || 0;
        const place = earthquakeData.place || 'Bilinmeyen Konum';
        const depth = parseFloat(earthquakeData.depth_km) || 0;
        const time = earthquakeData.occurred_at ? this.formatTime(earthquakeData.occurred_at) : 'Az önce';
        
        // Magnitude class'ını belirle
        const magnitudeClass = this.getMagnitudeClass(magnitude);
        
        // Alert içeriğini güncelle
        const magnitudeEl = document.getElementById('alert-magnitude');
        const placeEl = document.getElementById('alert-place');
        const timeEl = document.getElementById('alert-time');
        const depthEl = document.getElementById('alert-depth');
        
        if (magnitudeEl) {
            magnitudeEl.textContent = magnitude.toFixed(1) + ' M';
            magnitudeEl.className = 'alert-magnitude ' + magnitudeClass;
        }
        
        if (placeEl) {
            placeEl.textContent = this.escapeHtml(place);
        }
        
        if (timeEl) {
            timeEl.textContent = '🕐 ' + time;
        }
        
        if (depthEl) {
            depthEl.textContent = '📍 ' + depth.toFixed(1) + ' km';
        }
        
        // Alert'i göster - animasyon için kısa gecikme
        // Önce hide class'ını kaldır, sonra show ekle
        alertElement.style.display = 'block';
        
        // AudioContext'i resume et (alert gösterildiğinde - kullanıcı etkileşimi simülasyonu)
        if (this.audioContext && this.audioContext.state === 'suspended') {
            // Alert gösterildiğinde AudioContext'i resume etmeyi dene
            this.audioContext.resume().then(() => {
                console.log('AudioContext resumed via alert display');
            }).catch((error) => {
                console.warn('AudioContext resume failed on alert:', error);
            });
        }
        
        // Kısa bir gecikme ile animasyonu başlat
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                alertElement.classList.add('show');
                this.currentAlert = earthquakeData;
                
                // Ses çal (eğer açıksa) - alert gösterildiğinde
        const soundEnabled = (this.settings.sound_enabled !== 0 && this.settings.sound_enabled !== false) || 
                            (this.settings.sound_enabled === undefined && this.settings.alert_sound !== 0);
        
                if (soundEnabled) {
                    console.log('Playing siren sound');
                    // Ses için küçük bir gecikme (animasyon ile senkronize)
                    setTimeout(() => {
                        this.playSirenSound();
                    }, 200);
                } else {
                    console.log('Sound is disabled');
                }
            });
        });
        
        // 10 saniye sonra otomatik kapat
        this.alertTimeout = setTimeout(() => {
            this.hideAlert();
        }, 10000);
    }
    
    hideAlert() {
        const alertElement = document.getElementById('earthquake-alert');
        if (!alertElement) {
            return;
        }
        
        // Timeout'u temizle
        if (this.alertTimeout) {
            clearTimeout(this.alertTimeout);
            this.alertTimeout = null;
        }
        
        // Eğer zaten gizliyse, bir şey yapma
        if (!alertElement.classList.contains('show')) {
            return;
        }
        
        // Hide animasyonunu başlat
        alertElement.classList.remove('show');
        alertElement.classList.add('hide');
        
        // Animasyon bitince tamamen gizle ve display: none yap
        setTimeout(() => {
            alertElement.style.display = 'none';
            alertElement.classList.remove('hide');
            alertElement.classList.remove('show');
            this.currentAlert = null;
        }, 500);
    }
    
    playAlertSound() {
        // Eski beep sesi (geriye uyumluluk için)
        this.playSirenSound();
    }
    
    playSirenSound() {
        // MP3 dosyasını kullan (10 saniyelik alert sesi)
        try {
            // Önceki sesi durdur (eğer çalıyorsa)
            if (this.alertAudio) {
                this.alertAudio.pause();
                this.alertAudio.currentTime = 0;
                this.alertAudio = null;
            }
            
            // Yeni Audio objesi oluştur
            const audioUrl = 'https://github.com/anilized/obs-earthquake-overlay/raw/refs/heads/develop/public/assets/default_alert.mp3';
            this.alertAudio = new Audio(audioUrl);
            
            // Ses ayarları
            this.alertAudio.volume = 0.8; // Ses seviyesi (%80)
            this.alertAudio.preload = 'auto';
            
            // Hata yönetimi
            this.alertAudio.onerror = (error) => {
                console.warn('Alert ses dosyası yüklenemedi:', error);
                // Fallback: Basit beep sesi
                this.playSirenSoundFallback();
            };
            
            // Ses bittiğinde
            this.alertAudio.onended = () => {
                console.log('Alert sesi bitti (10 saniye)');
            };
            
            // Ses çal
            const playPromise = this.alertAudio.play();
            
            if (playPromise !== undefined) {
                playPromise.then(() => {
                    console.log('Alert sesi çalıyor (MP3)');
                }).catch((error) => {
                    console.warn('Ses çalma hatası (kullanıcı etkileşimi gerekebilir):', error);
                    // Fallback: Basit beep sesi
                    this.playSirenSoundFallback();
                });
            }
        } catch (error) {
            console.warn('Alert sesi çalınamadı:', error);
            this.playSirenSoundFallback();
        }
    }
    
    playSirenSoundFallback() {
        // Fallback: Basit beep sesi
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.value = 800;
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.5);
        } catch (fallbackError) {
            console.warn('Fallback ses de çalınamadı:', fallbackError);
        }
    }
    
    updateConnectionStatus(status) {
        const statusDot = document.getElementById('connection-status');
        if (statusDot) {
            statusDot.className = 'status-dot ' + status;
        }
    }
    
    updateLastUpdate() {
        const lastUpdate = document.getElementById('last-update');
        if (lastUpdate) {
            const now = new Date();
            lastUpdate.textContent = now.toLocaleTimeString('tr-TR');
            this.lastUpdate = now;
        }
    }
    
    showError(message) {
        const listContainer = document.getElementById('earthquake-list');
        if (listContainer) {
            listContainer.innerHTML = `<div class="empty-state"><div class="empty-state-icon">⚠️</div><p>${this.escapeHtml(message)}</p></div>`;
        }
    }
    
    destroy() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
        }
        
        if (this.settingsWatcherInterval) {
            clearInterval(this.settingsWatcherInterval);
        }
        
        if (this.alertTimeout) {
            clearTimeout(this.alertTimeout);
        }
        
        if (this.pusher) {
            this.pusher.disconnect();
        }
        
        if (this.settingsChannel) {
            this.settingsChannel.close();
        }
        
        if (this.alertAudio) {
            this.alertAudio.pause();
            this.alertAudio = null;
        }
        
        if (this.audioContext && this.audioContext.state !== 'closed') {
            this.audioContext.close();
        }
    }
}

// Initialize function
function initEarthquakeOverlay() {
    console.log('Initializing EarthquakeOverlay...');
    console.log('Settings variable:', typeof settings !== 'undefined' ? settings : 'undefined');
    console.log('API_BASE_URL:', typeof API_BASE_URL !== 'undefined' ? API_BASE_URL : 'undefined');
    
    // Varsayılan ayarlar
    var defaultSettings = {
        api_token: '',
        pusher_key: '',
        min_magnitude: 0,
        limit_count: 10,
        near_location: '',
        radius_km: 100,
        auto_refresh: 1,
        refresh_interval: 30,
        show_earthquakes: 1,
        show_time: 1,
        show_location: 1,
        show_depth: 1,
        show_magnitude: 1,
        text_color: '#FFFFFF',
        bg_color: '#000000',
        bg_opacity: 0.8,
        font_size: 14,
        font_family: 'Arial, sans-serif',
        position: 'bottom-right',
        width: 400,
        max_height: 600,
        border_radius: 8,
        animation_enabled: 1,
        alert_sound: 0,
        alert_magnitude: 4.0,
        websocket_enabled: 1,
        show_realtime_notifications: 1,
        sound_enabled: 0,
        show_alerts: 1
    };
    
    // Settings'i kontrol et ve varsayılanlarla birleştir
    var finalSettings = typeof settings !== 'undefined' && settings ? Object.assign({}, defaultSettings, settings) : defaultSettings;
    var finalApiBaseUrl = typeof API_BASE_URL !== 'undefined' && API_BASE_URL ? API_BASE_URL : '';
    
    // API_BASE_URL yoksa, mevcut sayfanın URL'sinden oluştur
    if (!finalApiBaseUrl) {
        var currentUrl = window.location.href;
        var urlParts = currentUrl.split('/');
        urlParts.pop(); // index.php'yi kaldır
        finalApiBaseUrl = urlParts.join('/');
        console.log('API_BASE_URL auto-detected:', finalApiBaseUrl);
    }
    
    // Global değişkenleri güncelle
    window.API_BASE_URL = finalApiBaseUrl;
    window.WS_AUTH_ENDPOINT = typeof WS_AUTH_ENDPOINT !== 'undefined' ? WS_AUTH_ENDPOINT : '';
    window.PUSHER_KEY = typeof PUSHER_KEY !== 'undefined' ? PUSHER_KEY : '';
    
    try {
        window.earthquakeOverlay = new EarthquakeOverlay(finalSettings);
        console.log('EarthquakeOverlay initialized successfully');
    } catch (error) {
        console.error('Error initializing EarthquakeOverlay:', error);
        const listContainer = document.getElementById('earthquake-list');
        if (listContainer) {
            listContainer.innerHTML = '<div class="empty-state"><div class="empty-state-icon">⚠️</div><p>Başlatma hatası: ' + (error.message || 'Bilinmeyen hata') + '</p></div>';
        }
    }
}

// Sayfa yüklendiğinde başlat
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initEarthquakeOverlay);
} else {
    // DOM zaten yüklü, hemen başlat
    initEarthquakeOverlay();
}

// Sayfa kapanırken temizle
window.addEventListener('beforeunload', () => {
    if (window.earthquakeOverlay) {
        window.earthquakeOverlay.destroy();
    }
});

