# 🚀 CarbonFP Periyod Sistemi - Deployment Rehberi

## 📦 GÜNCELLENMİŞ DOSYALAR

### Backend (PHP)
```
✅ app/Models/EmissionSource.php
✅ app/Models/Report.php
✅ app/Services/ReportService.php
✅ app/Services/EmissionCalculatorService.php
✅ app/Services/RiskScoreService.php
✅ app/Http/Controllers/Company/EmissionSourceController.php
✅ app/Http/Controllers/Company/ReportController.php
✅ app/Http/Controllers/Admin/ReportController.php
✅ app/Http/Controllers/Verifier/VerificationController.php
```

### Frontend (Blade)
```
✅ resources/views/company/emissions/create.blade.php
✅ resources/views/company/reports/create.blade.php
```

### Kurulum/Güncelleme Dosyaları
```
✅ install-period-system.php (Veritabanı kurulumu)
✅ public/update-system-live.php (Canlı sunucu güncelleyici)
✅ PERIOD-SYSTEM-README.md (Dokümantasyon)
✅ DEPLOYMENT-GUIDE.md (Bu dosya)
```

---

## 🏠 LOCALHOST KURULUMU

### Adım 1: Veritabanını Güncelle
```bash
# Tarayıcıdan:
http://localhost/carbon/public/install-period-system.php

# Bilgiler:
Veritabanı: localhost
DB Adı: carbonfp
Kullanıcı: root
Şifre: (boş veya şifreniz)
Kurulum Şifresi: CarbonFP2025!
```

### Adım 2: Cache Temizle
```bash
cd C:\wamp64\www\carbon
php artisan cache:clear
php artisan view:clear
php artisan config:clear
```

### Adım 3: Test Et
```
1. http://localhost/carbon/public/company/emissions/create
   → Periyot seçeneklerini göreceksiniz

2. Bir veri ekleyin (Aylık - Haziran)

3. http://localhost/carbon/public/company/reports/create
   → Rapor tipi seçeneklerini göreceksiniz

4. Haziran raporu oluşturun
   → Sadece Haziran + Q2 + Yıllık veriler dahil olmalı
```

---

## 🌐 CANLI SUNUCU KURULUMU

### YÖNTEM 1: Otomatik Güncelleme (Önerilen) ⚡

#### 1. Dosyaları Hazırla
```bash
# Localhost'ta:
# Tüm güncellenmiş dosyaları bir ZIP'e koy
# (Veya manuel olarak tek tek yükle)
```

#### 2. Yükle
```
FTP/cPanel ile yükle:
├─ install-period-system.php → public_html/
├─ public/update-system-live.php → public_html/public/
└─ Güncellenmiş dosyalar (tek tek veya ZIP)
```

#### 3. Veritabanını Güncelle
```
https://savaskara.com/install-period-system.php

Bilgiler:
- Veritabanı: localhost (veya hosting'inizin adresi)
- DB Adı: savaska2_carbonfp (veya sizinkisi)
- Kullanıcı: savaska2_carbonfp
- Şifre: ******
- Kurulum Şifresi: CarbonFP2025!
```

#### 4. Cache Temizle
```bash
# SSH ile:
cd /home/savaska2/public_html
php artisan cache:clear
php artisan view:clear
php artisan config:clear
```

**VEYA** hosting panel'den cache klasörlerini temizle:
```
storage/framework/cache/
storage/framework/views/
```

#### 5. Test Et
```
https://savaskara.com/company/emissions/create
→ Periyot seçenekleri olmalı

https://savaskara.com/company/reports/create
→ Rapor tipi seçenekleri olmalı
```

#### 6. Kurulum Dosyalarını SİL
```
❌ install-period-system.php
❌ public/update-system-live.php
```

---

### YÖNTEM 2: Manuel Güncelleme 📂

Tüm dosyaları FTP/cPanel File Manager ile tek tek yükleyin:

```
LOCALHOST → CANLI SUNUCU

app/Models/EmissionSource.php 
→ /home/savaska2/public_html/app/Models/EmissionSource.php

app/Models/Report.php
→ /home/savaska2/public_html/app/Models/Report.php

app/Services/ReportService.php
→ /home/savaska2/public_html/app/Services/ReportService.php

... (diğer dosyalar)
```

Sonra Yöntem 1'in 3-6 adımlarını uygulayın.

---

## 🧪 TEST SENARYOLARI

### Test 1: Aylık Veri + Aylık Rapor
```
1. Emisyon Kaynağı Ekle
   - Yıl: 2025
   - Periyot: Aylık → Haziran
   - Kategori: Elektrik
   - Miktar: 5000 kWh

2. Rapor Oluştur
   - Yıl: 2025
   - Tip: Aylık → Haziran

SONUÇ: Rapor oluşturulmalı, Haziran elektrik verisi dahil ✓
```

### Test 2: Karışık Veriler + Çeyreklik Rapor
```
1. Emisyon Kaynakları Ekle:
   - Nisan elektrik (Aylık)
   - Mayıs elektrik (Aylık)
   - Q2 doğalgaz (Çeyreklik)
   - 2025 ulaşım (Yıllık)

2. Rapor Oluştur:
   - Yıl: 2025
   - Tip: Çeyreklik → Q2

SONUÇ: Tüm 4 kaynak dahil olmalı ✓
```

### Test 3: Kilitleme Kontrolü
```
1. Haziran raporu oluştur
2. Haziran elektrik verisini düzenlemeyi dene

SONUÇ: "Kilitli, düzenlenemez" hatası almalısınız ✓
```

### Test 4: Çoklu Rapor
```
1. Haziran raporu oluştur
2. Q2 raporu oluştur
3. Yıllık rapor oluştur

SONUÇ: Her 3 rapor da başarıyla oluşturulmalı ✓
Her rapor kendi snapshot'ına sahip ✓
```

---

## 🐛 SORUN GİDERME

### Hata: "Unknown column 'period_type'"
**Sebep:** Veritabanı güncellenmemiş  
**Çözüm:** `install-period-system.php` çalıştırın

### Hata: "Call to undefined method forReportPeriod()"
**Sebep:** Model dosyaları eski  
**Çözüm:** EmissionSource.php modelini güncelleyin

### Hata: "Too few arguments to function generateReport()"
**Sebep:** ReportService eski, Controller yeni  
**Çözüm:** Tüm dosyaları güncelleyin

### Hata: "Class 'ZipArchive' not found"
**Sebep:** ZIP extension yüklü değil  
**Çözüm:** Manuel güncelleme yapın (Yöntem 2)

---

## ✅ KONTROL LİSTESİ

### Localhost:
- [ ] install-period-system.php çalıştırıldı
- [ ] Cache temizlendi
- [ ] Emisyon kaynağı formunda periyot seçeneği var
- [ ] Rapor oluşturma formunda rapor tipi var
- [ ] Test verileri eklendi
- [ ] Test raporu oluşturuldu

### Canlı Sunucu:
- [ ] Yedek alındı
- [ ] Dosyalar yüklendi
- [ ] install-period-system.php çalıştırıldı
- [ ] Cache temizlendi
- [ ] Test edildi
- [ ] Kurulum dosyaları silindi

---

## 📞 DESTEK

Sorun yaşarsanız:
1. Laravel log dosyasını kontrol edin: `storage/logs/laravel.log`
2. Browser console'u kontrol edin (F12)
3. PHP error log'unu kontrol edin

**Başarılar! 🎉**



