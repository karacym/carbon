# 🌱 CarbonFP - Periyod Bazlı Raporlama Sistemi

## ✅ TAMAMLANAN İŞLER

### 1. **PHP Kurulum Dosyası** ✅
- `install-period-system.php` oluşturuldu
- Veritabanı migration'ları otomatik yapıyor
- Hem localhost hem canlı sunucuda çalışıyor

### 2. **Model Güncellemeleri** ✅
- **EmissionSource.php**
  - `period_type` ve `period_value` alanları eklendi
  - `scopeForReportPeriod()` - Hiyerarşik filtreleme
  - `status` field (draft/locked/verified)
  - Periyot display metodları
  
- **Report.php**
  - `report_type` ve `report_period` alanları eklendi
  - `getAvailableEmissionSources()` - Periyot bazlı kaynak getirme
  - `generateReportCodeWithPeriod()` - Akıllı rapor kodu
  - Periyot display metodları

### 3. **Service Güncellemeleri** ✅
- **ReportService.php**
  - `generateReport()` → Periyot parametreleri eklendi
  - `calculatePeriodDates()` → Otomatik tarih hesaplama
  - `createEmissionSnapshot()` → Hiyerarşik snapshot
  
- **EmissionCalculatorService.php**
  - `calculateTotalsByScopeForPeriod()` → Periyot bazlı hesaplama

### 4. **Controller Güncellemeleri** ✅
- **EmissionSourceController.php**
  - `store()` ve `update()` → Periyot validation
  - `destroy()` → Status kontrolü
  
- **ReportController.php**
  - `store()` → Periyot bazlı rapor oluşturma
  - Duplicate periyot kontrolü

---

## 🚀 KURULUM TALİMATLARI

### Localhost'ta Kurulum:

#### 1. Veritabanını Güncelle
```bash
# Tarayıcıdan erişin:
http://localhost/carbon/public/install-period-system.php

# Veritabanı bilgilerini girin:
- Sunucu: localhost
- Veritabanı: carbonfp
- Kullanıcı: root
- Şifre: (boş veya şifreniz)
- Kurulum Şifresi: CarbonFP2025!
```

#### 2. Cache Temizle
```bash
cd C:\wamp64\www\carbon
php artisan cache:clear
php artisan view:clear
php artisan config:clear
```

#### 3. Test Et
```
1. Firma hesabıyla giriş yap
2. Emisyon Kaynağı Ekle sayfasına git
3. Periyot seçeneklerini göreceksiniz (YENİ)
4. Rapor Oluştur sayfasına git
5. Rapor tipi seçeneklerini göreceksiniz (YENİ)
```

### Canlı Sunucuda Kurulum:

#### 1. Dosyaları Yükle
```
app/Models/EmissionSource.php
app/Models/Report.php
app/Services/ReportService.php
app/Services/EmissionCalculatorService.php
app/Http/Controllers/Company/EmissionSourceController.php
app/Http/Controllers/Company/ReportController.php
app/Http/Controllers/Admin/ReportController.php
app/Http/Controllers/Verifier/VerificationController.php
install-period-system.php
```

#### 2. Kurulumu Çalıştır
```
https://savaskara.com/install-period-system.php
```

#### 3. Kurulum Dosyasını SİL
```
ÖNEMLİ: Kurulum tamamlandıktan sonra install-period-system.php'yi SİLİN!
```

---

## 📊 SİSTEM MANTIĞI (HİYERARŞİK)

### Veri Girişi:
```
Firma emisyon kaynağı eklerken seçer:
├─ Yıllık → Tüm yıl için geçerli
├─ Çeyreklik → Q1, Q2, Q3, Q4
└─ Aylık → 1-12 (Ocak-Aralık)
```

### Rapor Oluşturma (Hiyerarşik Eşleşme):
```
Yıllık Rapor:
└─ TÜM veriler dahil (aylık + çeyreklik + yıllık)

Çeyreklik Rapor (Örn: Q2):
├─ Yıllık veriler ✓
├─ Q2 çeyreklik verileri ✓
└─ Nisan, Mayıs, Haziran aylık verileri ✓

Aylık Rapor (Örn: Haziran):
├─ Yıllık veriler ✓
├─ Q2 çeyreklik verileri ✓
└─ Haziran aylık verileri ✓
```

### Kilitleme Sistemi:
```
Emisyon Kaynağı Durumları:
├─ draft → Düzenlenebilir, silinebilir
├─ locked → Raporda kullanıldı, sadece belge eklenebilir
└─ verified → Onaylandı, hiçbir değişiklik yapılamaz
```

---

## ⚠️ YAPILMASI GEREKENLER (VİEW DOSYALARI)

### 1. Emisyon Kaynağı Formu
Dosya: `resources/views/company/emissions/create.blade.php`

Eklenecek Alan:
```html
<!-- Raporlama Periyodu -->
<div class="mb-4">
    <label class="block text-gray-700 text-sm font-bold mb-2">
        Raporlama Periyodu *
    </label>
    
    <!-- Periyot Tipi -->
    <select name="period_type" id="period_type" class="..." required>
        <option value="annual">Yıllık</option>
        <option value="quarterly">Çeyreklik</option>
        <option value="monthly">Aylık</option>
    </select>
</div>

<!-- Çeyrek Seçimi (Çeyreklik seçilirse görünür) -->
<div id="quarterSelect" class="mb-4" style="display:none;">
    <label>Çeyrek Seçin</label>
    <select name="period_value" class="...">
        <option value="Q1">1. Çeyrek (Ocak-Mart)</option>
        <option value="Q2">2. Çeyrek (Nisan-Haziran)</option>
        <option value="Q3">3. Çeyrek (Temmuz-Eylül)</option>
        <option value="Q4">4. Çeyrek (Ekim-Aralık)</option>
    </select>
</div>

<!-- Ay Seçimi (Aylık seçilirse görünür) -->
<div id="monthSelect" class="mb-4" style="display:none;">
    <label>Ay Seçin</label>
    <select name="period_value" class="...">
        <option value="1">Ocak</option>
        <option value="2">Şubat</option>
        <!-- ... 12'ye kadar -->
    </select>
</div>

<script>
document.getElementById('period_type').addEventListener('change', function() {
    const type = this.value;
    document.getElementById('quarterSelect').style.display = type === 'quarterly' ? 'block' : 'none';
    document.getElementById('monthSelect').style.display = type === 'monthly' ? 'block' : 'none';
});
</script>
```

### 2. Rapor Oluşturma Formu
Dosya: `resources/views/company/reports/create.blade.php`

Benzer şekilde periyot seçimi eklenecek.

---

## 📋 TEST SENARYOLARI

### Senaryo 1: Aylık Veri + Yıllık Rapor
```
1. Ocak için elektrik verisi gir (Aylık, Ocak)
2. Şubat için elektrik verisi gir (Aylık, Şubat)
3. Yıllık rapor oluştur
   → Sonuç: Ocak + Şubat verileri dahil ✓
```

### Senaryo 2: Karışık Veri + Çeyreklik Rapor
```
1. Ocak elektrik (Aylık)
2. Q1 doğalgaz (Çeyreklik)
3. Yıllık ulaşım (Yıllık)
4. Q1 raporu oluştur
   → Sonuç: Ocak + Q1 + Yıllık veriler dahil ✓
```

### Senaryo 3: Çoklu Rapor
```
1. Haziran verileri gir
2. Haziran raporu oluştur → Haziran verileri kilitlenir 🔒
3. Q2 raporu oluştur → Haziran verileri yine dahil ✓
4. Yıllık rapor oluştur → Haziran verileri yine dahil ✓

HER RAPOR BAĞIMSIZ SNAPSHOT!
```

---

## 🎯 SONRAKİ ADIMLAR

1. ✅ Backend tamamlandı
2. ⏳ View dosyalarını güncelle (Manuel olarak eklenecek)
3. ⏳ Localhost'ta test et
4. ⏳ Canlıya yükle ve test et

---

## 💡 İPUÇLARI

- **Periyot Kavramı**: Bir veri "aylık" olarak girilirse, hem o ayın raporunda, hem o çeyrektein raporunda, hem de yıllık raporda kullanılır (hiyerarşik mantık).

- **Kilitleme**: Rapor oluşturulduğunda veriler "locked" durumuna geçer ama aynı veriler başka raporlarda da kullanılabilir.

- **Snapshot**: Her rapor kendi snapshot'ına sahiptir. Firma daha sonra veriyi değiştirse bile rapordaki veri değişmez.

- **Çakışma Kontrolü**: Aynı periyot için birden fazla rapor oluşturulamaz. Örneğin: 2025 Haziran raporu varsa, tekrar 2025 Haziran raporu oluşturamazsınız.

---

## 🐛 SORUN GİDERME

### Hata: "Table doesn't have a column named 'period_type'"
**Çözüm**: `install-period-system.php` çalıştırılmadı. Kurulum dosyasını çalıştırın.

### Hata: "Call to undefined method forReportPeriod()"
**Çözüm**: Model dosyaları güncel değil. `EmissionSource.php` modelini güncelleyin.

### Hata: "Too few arguments to function generateReport()"
**Çözüm**: `ReportService.php` güncel değil. Service dosyasını güncelleyin.

---

**Sorularınız için:** @cursor 🚀



