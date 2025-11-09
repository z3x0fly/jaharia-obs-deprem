/**
 * Ayarlar Sayfası JavaScript
 */

class SettingsManager {
    constructor() {
        this.settings = {};
        this.apiBaseUrl = window.location.origin + window.location.pathname.replace('settings.php', '');
        this.init();
    }
    
    async init() {
        await this.loadSettings();
        this.setupEventListeners();
        this.updatePreview();
    }
    
    async loadSettings() {
        try {
            const response = await fetch(this.apiBaseUrl + '/api/settings.php');
            const data = await response.json();
            
            if (data.success && data.data) {
                this.settings = data.data;
                this.populateForm();
            }
        } catch (error) {
            console.error('Ayarlar yüklenirken hata:', error);
            this.showMessage('Ayarlar yüklenirken hata oluştu', 'error');
        }
    }
    
    populateForm() {
        // API Ayarları
        if (this.settings.api_token) {
            document.getElementById('api_token').value = this.settings.api_token;
        }
        if (this.settings.pusher_key) {
            document.getElementById('pusher_key').value = this.settings.pusher_key;
        }
        
        // Filtre Ayarları
        if (this.settings.min_magnitude !== undefined) {
            document.getElementById('min_magnitude').value = this.settings.min_magnitude;
        }
        if (this.settings.limit_count !== undefined) {
            document.getElementById('limit_count').value = this.settings.limit_count;
        }
        if (this.settings.near_location) {
            document.getElementById('near_location').value = this.settings.near_location;
        }
        if (this.settings.radius_km !== undefined) {
            document.getElementById('radius_km').value = this.settings.radius_km;
        }
        
        // Görünüm Ayarları
        if (this.settings.text_color) {
            document.getElementById('text_color').value = this.settings.text_color;
        }
        if (this.settings.bg_color) {
            document.getElementById('bg_color').value = this.settings.bg_color;
        }
        if (this.settings.bg_opacity !== undefined) {
            document.getElementById('bg_opacity').value = this.settings.bg_opacity;
            document.getElementById('bg_opacity_value').textContent = Math.round(this.settings.bg_opacity * 100) + '%';
        }
        if (this.settings.font_size !== undefined) {
            document.getElementById('font_size').value = this.settings.font_size;
        }
        if (this.settings.font_family) {
            document.getElementById('font_family').value = this.settings.font_family;
        }
        if (this.settings.position) {
            document.getElementById('position').value = this.settings.position;
        }
        if (this.settings.width !== undefined) {
            document.getElementById('width').value = this.settings.width;
        }
        if (this.settings.max_height !== undefined) {
            document.getElementById('max_height').value = this.settings.max_height;
        }
        if (this.settings.border_radius !== undefined) {
            document.getElementById('border_radius').value = this.settings.border_radius;
        }
        
        // Görüntüleme Ayarları
        document.getElementById('show_earthquakes').checked = this.settings.show_earthquakes !== 0 && this.settings.show_earthquakes !== false;
        document.getElementById('show_time').checked = this.settings.show_time !== 0;
        document.getElementById('show_location').checked = this.settings.show_location !== 0;
        document.getElementById('show_depth').checked = this.settings.show_depth !== 0;
        document.getElementById('show_magnitude').checked = this.settings.show_magnitude !== 0;
        
        // Yenileme Ayarları
        document.getElementById('auto_refresh').checked = this.settings.auto_refresh !== 0;
        if (this.settings.refresh_interval !== undefined) {
            document.getElementById('refresh_interval').value = this.settings.refresh_interval;
        }
        document.getElementById('show_realtime_notifications').checked = (this.settings.show_realtime_notifications !== 0 && this.settings.show_realtime_notifications !== false) || (this.settings.show_realtime_notifications === undefined && this.settings.websocket_enabled !== 0);
        document.getElementById('websocket_enabled').checked = this.settings.websocket_enabled !== 0;
        document.getElementById('animation_enabled').checked = this.settings.animation_enabled !== 0;
        document.getElementById('show_alerts').checked = (this.settings.show_alerts !== 0 && this.settings.show_alerts !== false) || (this.settings.show_alerts === undefined);
        
        // Uyarı Ayarları
        document.getElementById('sound_enabled').checked = (this.settings.sound_enabled !== 0 && this.settings.sound_enabled !== false) || (this.settings.sound_enabled === undefined && this.settings.alert_sound !== 0);
        document.getElementById('alert_sound').checked = this.settings.alert_sound !== 0;
        if (this.settings.alert_magnitude !== undefined) {
            document.getElementById('alert_magnitude').value = this.settings.alert_magnitude;
        }
        
        // Widget URL'i güncelle
        this.updateWidgetUrl();
    }
    
    setupEventListeners() {
        // Kaydet butonu
        document.getElementById('save_btn').addEventListener('click', () => {
            this.saveSettings();
        });
        
        // Sıfırla butonu
        document.getElementById('reset_btn').addEventListener('click', () => {
            if (confirm('Tüm ayarları varsayılan değerlere sıfırlamak istediğinize emin misiniz?')) {
                this.resetSettings();
            }
        });
        
        // Önizleme butonu
        document.getElementById('preview_btn').addEventListener('click', () => {
            this.openPreview();
        });
        
        // Test bildirimi butonu
        document.getElementById('test_notification_btn').addEventListener('click', () => {
            this.sendTestNotification();
        });
        
        // Opacity slider
        document.getElementById('bg_opacity').addEventListener('input', (e) => {
            const value = parseFloat(e.target.value);
            document.getElementById('bg_opacity_value').textContent = Math.round(value * 100) + '%';
            this.updatePreview();
        });
        
        // Genişlik/Yükseklik değişikliklerinde preview güncelle
        document.getElementById('width').addEventListener('input', () => {
            this.updatePreview();
            this.updateWidgetUrl();
        });
        document.getElementById('max_height').addEventListener('input', () => {
            this.updatePreview();
            this.updateWidgetUrl();
        });
        
        // API token değiştiğinde widget URL'i güncelle
        document.getElementById('api_token').addEventListener('input', () => {
            this.updateWidgetUrl();
        });
        
        // Widget URL type değiştiğinde güncelle
        document.getElementById('widget_url_type').addEventListener('change', () => {
            this.updateWidgetUrl();
        });
    }
    
    async sendTestNotification() {
        const resultDiv = document.getElementById('test_result');
        const btn = document.getElementById('test_notification_btn');
        
        // User ID'yi al (settings'ten)
        const userId = this.settings.user_id || null;
        
        btn.disabled = true;
        btn.textContent = '⏳ Gönderiliyor...';
        resultDiv.innerHTML = '<p style="color: #17a2b8;">Test bildirimi gönderiliyor...</p>';
        
        const testData = {
            magnitude: parseFloat(document.getElementById('test_magnitude').value) || 4.5,
            place: document.getElementById('test_place').value || 'İstanbul (TEST)',
            depth_km: parseFloat(document.getElementById('test_depth').value) || 10.0,
            lat: parseFloat(document.getElementById('test_lat').value) || 41.0082,
            lon: parseFloat(document.getElementById('test_lon').value) || 28.9784
        };
        
        try {
            // FormData ile gönder
            const formData = new FormData();
            formData.append('magnitude', testData.magnitude);
            formData.append('place', testData.place);
            formData.append('depth_km', testData.depth_km);
            formData.append('lat', testData.lat);
            formData.append('lon', testData.lon);
            
            // User ID'yi ekle (OBS widget'ı için gerekli)
            if (userId) {
                formData.append('user_id', userId);
                console.log('Sending test notification with user_id:', userId);
            }
            
            const response = await fetch(this.apiBaseUrl + '/api/test-notification.php', {
                method: 'POST',
                body: formData,
                credentials: 'include'
            });
            
            const data = await response.json();
            
            if (data.success) {
                resultDiv.innerHTML = `
                    <p style="color: #28a745;">✅ Test bildirimi başarıyla gönderildi!</p>
                    <p><strong>Overlay sayfasını yenileyin (F5) veya 5-10 saniye bekleyin.</strong> Test depremi otomatik olarak görünecektir.</p>
                    <p style="color: #17a2b8; font-size: 12px; margin-top: 5px;">💡 İpucu: Overlay otomatik yenileme açıksa, test depremi bir sonraki yenilemede görünecektir.</p>
                    <details style="margin-top: 10px;">
                        <summary style="cursor: pointer; color: #667eea;">Test Verisi Detayları</summary>
                        <pre style="background: #f4f4f4; padding: 10px; border-radius: 4px; margin-top: 5px; overflow-x: auto;">${JSON.stringify(data.data, null, 2)}</pre>
                    </details>
                `;
                
                // Overlay'e test verisini gönder (eğer açıksa - opsiyonel)
                this.sendToOverlay(data.data);
            } else {
                resultDiv.innerHTML = `<p style="color: #dc3545;">❌ Hata: ${data.error || 'Bilinmeyen hata'}</p>`;
            }
        } catch (error) {
            console.error('Test notification error:', error);
            resultDiv.innerHTML = `<p style="color: #dc3545;">❌ Hata: ${error.message}</p>`;
        } finally {
            btn.disabled = false;
            btn.textContent = '🚨 Test Bildirimi Gönder';
        }
    }
    
    sendToOverlay(testData) {
        // Overlay sayfasını açık olan pencerelerde test verisini göster
        // Bu, overlay'in localStorage veya BroadcastChannel kullanarak test verisini almasını sağlar
        try {
            // BroadcastChannel kullan (modern tarayıcılar)
            if (typeof BroadcastChannel !== 'undefined') {
                const channel = new BroadcastChannel('earthquake_test');
                channel.postMessage({
                    type: 'test_earthquake',
                    data: testData
                });
                console.log('Test notification sent via BroadcastChannel');
            }
            
            // localStorage fallback
            if (typeof Storage !== 'undefined') {
                localStorage.setItem('earthquake_test', JSON.stringify({
                    type: 'test_earthquake',
                    data: testData,
                    timestamp: Date.now()
                }));
                console.log('Test notification stored in localStorage');
            }
        } catch (error) {
            console.warn('Could not send test notification to overlay:', error);
        }
    }
    
    notifyOverlaySettingsUpdate() {
        // Overlay'e ayarların güncellendiğini bildir (anlık güncelleme için)
        try {
            // BroadcastChannel kullan (modern tarayıcılar)
            if (typeof BroadcastChannel !== 'undefined') {
                const channel = new BroadcastChannel('earthquake_settings');
                channel.postMessage({
                    type: 'settings_updated',
                    timestamp: Date.now()
                });
                console.log('Settings update notification sent via BroadcastChannel');
            }
        } catch (error) {
            console.warn('Could not send settings update notification:', error);
        }
    }
    
    async saveSettings() {
        const settings = {
            api_token: document.getElementById('api_token').value.trim(),
            pusher_key: document.getElementById('pusher_key').value.trim(),
            min_magnitude: parseFloat(document.getElementById('min_magnitude').value) || 0,
            limit_count: parseInt(document.getElementById('limit_count').value) || 10,
            near_location: document.getElementById('near_location').value.trim(),
            radius_km: parseFloat(document.getElementById('radius_km').value) || 100,
            text_color: document.getElementById('text_color').value,
            bg_color: document.getElementById('bg_color').value,
            bg_opacity: parseFloat(document.getElementById('bg_opacity').value) || 0.8,
            font_size: parseInt(document.getElementById('font_size').value) || 14,
            font_family: document.getElementById('font_family').value,
            position: document.getElementById('position').value,
            width: parseInt(document.getElementById('width').value) || 400,
            max_height: parseInt(document.getElementById('max_height').value) || 600,
            border_radius: parseInt(document.getElementById('border_radius').value) || 8,
            show_earthquakes: document.getElementById('show_earthquakes').checked ? 1 : 0,
            show_time: document.getElementById('show_time').checked ? 1 : 0,
            show_location: document.getElementById('show_location').checked ? 1 : 0,
            show_depth: document.getElementById('show_depth').checked ? 1 : 0,
            show_magnitude: document.getElementById('show_magnitude').checked ? 1 : 0,
            auto_refresh: document.getElementById('auto_refresh').checked ? 1 : 0,
            refresh_interval: parseInt(document.getElementById('refresh_interval').value) || 30,
            show_realtime_notifications: document.getElementById('show_realtime_notifications').checked ? 1 : 0,
            websocket_enabled: document.getElementById('websocket_enabled').checked ? 1 : 0,
            animation_enabled: document.getElementById('animation_enabled').checked ? 1 : 0,
            show_alerts: document.getElementById('show_alerts').checked ? 1 : 0,
            sound_enabled: document.getElementById('sound_enabled').checked ? 1 : 0,
            alert_sound: document.getElementById('alert_sound').checked ? 1 : 0,
            alert_magnitude: parseFloat(document.getElementById('alert_magnitude').value) || 4.0
        };
        
        try {
            const response = await fetch(this.apiBaseUrl + '/api/settings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(settings)
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.settings = data.data;
                this.showMessage('Ayarlar başarıyla kaydedildi!', 'success');
                this.updatePreview();
                this.updateWidgetUrl(); // Widget URL'i güncelle
                
                // Overlay'e bildirim gönder (anlık güncelleme için)
                this.notifyOverlaySettingsUpdate();
            } else {
                this.showMessage('Ayarlar kaydedilirken hata oluştu: ' + (data.error || 'Bilinmeyen hata'), 'error');
            }
        } catch (error) {
            console.error('Ayarlar kaydedilirken hata:', error);
            this.showMessage('Ayarlar kaydedilirken hata oluştu', 'error');
        }
    }
    
    async resetSettings() {
        try {
            const response = await fetch(this.apiBaseUrl + '/api/settings.php', {
                method: 'DELETE'
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.settings = {};
                this.populateForm();
                this.showMessage('Ayarlar sıfırlandı!', 'success');
                this.updatePreview();
            } else {
                this.showMessage('Ayarlar sıfırlanırken hata oluştu', 'error');
            }
        } catch (error) {
            console.error('Ayarlar sıfırlanırken hata:', error);
            this.showMessage('Ayarlar sıfırlanırken hata oluştu', 'error');
        }
    }
    
    updatePreview() {
        const width = document.getElementById('width').value || 400;
        const height = document.getElementById('max_height').value || 600;
        
        document.getElementById('preview_width').textContent = width;
        document.getElementById('preview_height').textContent = height;
    }
    
    updateWidgetUrl() {
        const urlType = document.getElementById('widget_url_type').value;
        const baseUrl = this.apiBaseUrl;
        let widgetUrl = '';
        
        if (urlType === 'session') {
            // Session ile - index.php kullan
            widgetUrl = baseUrl + '/index.php';
        } else if (urlType === 'user_id') {
            // User ID ile
            if (this.settings.user_id) {
                widgetUrl = baseUrl + '/widget.php?user_id=' + encodeURIComponent(this.settings.user_id);
            } else {
                widgetUrl = baseUrl + '/widget.php?user_id=YOUR_USER_ID';
            }
        } else if (urlType === 'token') {
            // Token ile
            const token = document.getElementById('api_token').value.trim();
            if (token) {
                widgetUrl = baseUrl + '/widget.php?token=' + encodeURIComponent(token);
            } else {
                widgetUrl = baseUrl + '/widget.php?token=YOUR_API_TOKEN';
            }
        }
        
        document.getElementById('obs_url').value = widgetUrl;
    }
    
    async copyWidgetUrl() {
        const urlInput = document.getElementById('obs_url');
        const url = urlInput.value;
        
        if (!url || url.includes('YOUR_')) {
            alert('Lütfen önce API token\'ınızı girin ve ayarları kaydedin!');
            return;
        }
        
        urlInput.select();
        urlInput.setSelectionRange(0, 99999);
        
        try {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                await navigator.clipboard.writeText(url);
                alert('✅ Widget URL\'si kopyalandı!');
            } else {
                document.execCommand('copy');
                alert('✅ Widget URL\'si kopyalandı!');
            }
        } catch (error) {
            alert('❌ Kopyalama başarısız. Lütfen URL\'yi manuel olarak kopyalayın.');
        }
    }
    
    openPreview() {
        const overlayUrl = this.apiBaseUrl + '/index.php';
        window.open(overlayUrl, '_blank', 'width=800,height=600');
    }
    
    showMessage(message, type) {
        const messageEl = document.getElementById('message');
        messageEl.textContent = message;
        messageEl.className = 'message ' + type;
        
        setTimeout(() => {
            messageEl.className = 'message';
            messageEl.textContent = '';
        }, 5000);
    }
}

// Widget URL güncelleme fonksiyonu (global)
function updateWidgetUrl() {
    if (window.settingsManager) {
        window.settingsManager.updateWidgetUrl();
    }
}

// Widget URL kopyalama fonksiyonu (global)
async function copyWidgetUrl() {
    if (window.settingsManager) {
        await window.settingsManager.copyWidgetUrl();
    }
}

// Sayfa yüklendiğinde başlat
document.addEventListener('DOMContentLoaded', () => {
    window.settingsManager = new SettingsManager();
});

