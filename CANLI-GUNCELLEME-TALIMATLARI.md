# 🚀 CarbonFP - Belge Sistemi Güncellemesi (Canlı Sunucu)

## 📦 GÜNCELLEME İÇERİĞİ

Bu güncelleme ile **Belge Sistemi** tamamen entegre edildi:

### ✨ Yeni Özellikler:
- ✅ Firma belge yüklediğinde snapshot'lar otomatik güncellenir
- ✅ Verifier belge talep ettiğinde snapshot'lar güncellenir
- ✅ Belge talep bildirimleri firma ekranında görünür
- ✅ Verifier her zaman güncel belgeleri görür
- ✅ `document_request_count` alanı eklendi (talep takibi için)

---

## 📋 ADIM 1: DOSYALARI YÜKLE

Aşağıdaki 5 dosyayı canlı sunucuya (public_html/) yükleyin:

```
✅ app/Http/Controllers/Company/DocumentController.php
✅ app/Http/Controllers/Verifier/MessageController.php
✅ app/Services/ReportService.php
✅ app/Models/ReportEmissionSource.php
✅ public/update-document-system.php
```

**DİKKAT:** Dosya yollarını aynen koruyun!

---

## 🔧 ADIM 2: VERİTABANI GÜNCELLEMESİ

### 2.1 Browser'dan Aç
```
https://savaskara.com/update-document-system.php
```

### 2.2 Şifre Gir
```
CarbonFP2025!
```

### 2.3 Güncellemeyi Başlat
"🚀 Güncellemeyi Başlat" butonuna tıklayın.

### 2.4 Sonucu Kontrol Edin
Şu mesajları görmelisiniz:

```
✅ document_request_count kolonu eklendi
✅ X snapshot kaydı güncellendi
✅ GÜNCELLEME TAMAMLANDI!
```

---

## 🗑️ ADIM 3: TEMİZLİK

### Güvenlik için şu dosyayı SİLİN:
```bash
rm public/update-document-system.php
```

veya FTP ile manuel silin.

---

## 🧹 ADIM 4: CACHE TEMİZLİĞİ

SSH ile bağlanın ve şu komutları çalıştırın:

```bash
cd public_html
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
```

---

## ✅ ADIM 5: TEST

### Test Senaryosu:

1. **Verifier olarak giriş yapın**
   - Bir verification sayfasına gidin
   - Emission source'ların belgelerini görüyor musunuz? ✅

2. **Belge Talebi Yapın**
   - Bir emission source için "📝 Talep Et" butonuna tıklayın
   - Talep mesajı yazın ve gönderin ✅

3. **Firma olarak giriş yapın**
   - "Emisyon Kaynakları" sayfasına gidin
   - Sayfanın üstünde "⚠️ Verifier'dan X Belge Talebi Var!" görüyor musunuz? ✅

4. **Belge Yükleyin**
   - İlgili emission source için belge yükleyin ✅

5. **Verifier ekranına geri dönün**
   - Yeni yüklediğiniz belgeleri görüyor musunuz? ✅

---

## ⚠️ SORUN GİDERME

### Eğer snapshot'larda belgeler görünmüyorsa:

1. `update-document-system.php` başarıyla çalıştı mı?
2. Cache temizliği yapıldı mı?
3. Browser cache'ini temizleyin (Ctrl+F5)

### Veritabanı güncellemesi çalışmıyorsa:

SSH ile bağlanın ve manuel çalıştırın:

```sql
-- 1. Kontrol et
SHOW COLUMNS FROM report_emission_sources LIKE 'document_request_count';

-- 2. Yoksa ekle
ALTER TABLE report_emission_sources 
ADD COLUMN document_request_count INT DEFAULT 0 AFTER document_notes;

-- 3. Snapshot'ları güncelle
UPDATE report_emission_sources res
INNER JOIN emission_sources es ON res.emission_source_id = es.id
SET 
    res.supporting_documents = es.supporting_documents,
    res.primary_document_type = es.primary_document_type,
    res.document_notes = es.document_notes,
    res.document_request_count = COALESCE(es.document_request_count, 0),
    res.documents_verified = es.documents_verified,
    res.documents_verified_at = es.documents_verified_at,
    res.documents_verified_by = es.documents_verified_by
WHERE res.supporting_documents IS NULL
AND es.supporting_documents IS NOT NULL;
```

---

## 📞 DESTEK

Herhangi bir sorun olursa:
- Hata mesajlarının tam metnini kaydedin
- Hangi adımda takıldığınızı not edin
- Log dosyalarını kontrol edin: `storage/logs/laravel.log`

---

## ✨ GÜNCELLEME SONRASI

Artık belge sistemi tamamen entegre! 🎉

- Verifier belgeler isteyebilir ✅
- Firma belgeler yükleyebilir ✅
- Her şey real-time senkronize ✅
- Snapshot'lar otomatik güncellenir ✅

---

**Güncelleme Tarihi:** 2024
**Versiyon:** Belge Sistemi v2.0



