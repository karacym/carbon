# 🏭 PROFESYONEL DOĞRULAMA SİSTEMİ - KULLANIM KILAVUZU

## 📊 SİSTEM ÖZETİ

### ✅ TAMAMLANAN ÖZELLİKLER (12/15)

#### 1. 🗄️ VERİTABANI YAPISI
- ✅ `emission_sources`: Belge yükleme + Risk skoru alanları
- ✅ `verifications`: Gelişmiş doğrulama alanları (Desktop/Site Visit/vb.)
- ✅ `verification_messages`: Soru-cevap sistemi
- ✅ `reports`: Risk skoru alanları

#### 2. 🔧 BACKEND SERVİSLER
- ✅ **RiskScoreService**: ISO 14064-3 standartlarına uygun risk analizi
  - Belge kontrolü (0-30 puan)
  - Veri tutarlılığı (0-25 puan)
  - Yıl bazlı karşılaştırma (0-20 puan)
  - Sektör karşılaştırması (0-25 puan)
  
- ✅ **DocumentController**: Belge yönetimi
  - Yükle (PDF, JPG, PNG, Excel - max 10MB)
  - İndir
  - Görüntüle (inline preview)
  - Sil

- ✅ **Otomatik Sektör Ortalaması**: Sistemdeki verilerden hesaplama

#### 3. 📄 BELGE YÖNETİMİ
- ✅ Emisyon kaynağı bazında belge yükleme
- ✅ Kabul edilen belgeler:
  - 📄 Fatura (invoice)
  - 🧾 Fiş (receipt)
  - 📋 İrsaliye (waybill)
  - 🏭 Üretim kaydı (production_record)
  - ✈️ Seyahat formu (travel_form)
  - 🗑️ Atık kaydı (waste_record)
- ✅ Maksimum dosya boyutu: 10 MB
- ✅ Verifier belgeleri görüntüleyebilir/indirebilir

#### 4. 🎯 RİSK SKORU SİSTEMİ (ISO 14064-3)
**Risk Seviyeleri:**
- 🟢 0-20: Düşük Risk → Desktop Review
- 🟡 21-50: Orta Risk → Detaylı İnceleme
- 🔴 51-75: Yüksek Risk → Yerinde Denetim Önerilir
- ⚫ 76-100: Kritik Risk → Yerinde Denetim ZORUNLU

**Risk Kriterleri:**
```
1. BELGE KONTROLÜ (0-30 puan)
   - Belge yok: +30
   - Belge eksik: +15
   - Belge bulanık: +10

2. VERİ TUTARLILIĞI (0-25 puan)
   - Negatif değer: +25
   - Sıfır emisyon: +20
   - Anormal yüksek: +15

3. YIL BAZLI KARŞILAŞTIRMA (0-20 puan)
   - İlk yıl: +5
   - >%300 fark: +20
   - >%150 fark: +10
   - >%70 düşüş: +20

4. SEKTÖR KARŞILAŞTIRMASI (0-25 puan)
   - Sektör ort. %70 altında: +25
   - Sektör ort. %40 altında: +15
   - Veri yetersiz: +5
```

#### 5. 👨‍🔬 DOĞRULAMA SEÇENEKLERİ
**Verifier 4 Karar Verebilir:**

1. **Desktop Review (Uzaktan Onay)**
   - Risk düşük/orta
   - Belgeler yeterli
   - Veriler tutarlı
   - → Onay verilir

2. **Site Visit Required (Yerinde Denetim)**
   - Risk yüksek/kritik
   - Belgeler şüpheli
   - Veriler tutarsız
   - → Randevu planlanır
   - → Yerinde denetim yapılır
   - → Denetim raporu yüklenir

3. **Additional Docs Required (Ek Belge İste)**
   - Belgeler eksik
   - Açıklama gerekli
   - → Belge listesi gönderilir
   - → Süre verilir (örn: 7 gün)

4. **Rejected (Reddet)**
   - Belgeler sahte/yetersiz
   - Veriler tutarsız
   - → Ret nedeni yazılır

#### 6. 💬 SORU-CEVAP SİSTEMİ
- ✅ Verifier ↔ Firma iletişimi
- ✅ Emisyon kaynağı bazında soru sorma
- ✅ Mesaj tipleri:
  - question (Soru)
  - answer (Cevap)
  - document_request (Belge talebi)
  - clarification (Açıklama)
  - note (Not)
- ✅ Okundu bilgisi

#### 7. 🏭 YERİNDE DENETİM SÜRECİ
**Adımlar:**
1. Verifier "Site Visit Required" seçer
2. Randevu tarihi belirlenir
3. Durum: requested → scheduled → completed
4. Yerinde denetim yapılır
5. Denetim raporu (PDF) yüklenir
6. Final karar verilir (Onay/Red)

---

## 🎯 KULLANIM AKIŞI

### **FİRMA TARAFINDA:**
1. Emisyon kaynağı ekler
2. **Belge yükler** (fatura, fiş, vb.)
3. Rapor oluşturur
4. Verifier'ın kararını bekler
5. Ek belge istenirse yükler
6. Yerinde denetim gerekiyorsa randevu verir

### **VERİFİER TARAFINDA:**
1. Bekleyen raporları görür
2. **Risk skorunu** kontrol eder
3. **Belgeleri** inceler
4. **Soru sorar** (gerekirse)
5. Karar verir:
   - ✅ Onay (Desktop Review)
   - 🏭 Yerinde Denetim
   - 📄 Ek Belge İste
   - ❌ Reddet

---

## 📋 VERİTABANI YAPISI

### `emission_sources` Tablosu (YENİ ALANLAR):
```sql
supporting_documents JSON -- Belge listesi
primary_document_type ENUM -- Birincil belge tipi
document_notes TEXT -- Belge notları
documents_verified BOOLEAN -- Verifier onayı
documents_verified_at TIMESTAMP
documents_verified_by FOREIGN KEY (users)
risk_score INT (0-100) -- Otomatik risk skoru
risk_details JSON -- Risk detayları
risk_calculated_at TIMESTAMP
```

### `verifications` Tablosu (YENİ ALANLAR):
```sql
verification_type ENUM (desktop_review, site_visit, additional_docs_required, rejected)
site_visit_required BOOLEAN
site_visit_status ENUM (not_required, requested, scheduled, completed, cancelled)
site_visit_scheduled_date DATE
site_visit_completed_date DATE
site_visit_notes TEXT
site_visit_report_path VARCHAR
site_visit_requested_by ENUM (verifier, company)
additional_documents_requested TEXT
additional_documents_deadline DATE
additional_documents_received BOOLEAN
report_risk_score INT
report_risk_details JSON
desktop_review_completed_at TIMESTAMP
documents_reviewed_at TIMESTAMP
```

### `verification_messages` Tablosu (YENİ):
```sql
id BIGINT PRIMARY KEY
verification_id FOREIGN KEY
sender_id FOREIGN KEY (users)
sender_type ENUM (verifier, company)
message TEXT
message_type ENUM (question, answer, document_request, clarification, note, system)
attachments JSON
is_read BOOLEAN
read_at TIMESTAMP
read_by FOREIGN KEY (users)
emission_source_id FOREIGN KEY (opsiyonel - spesifik kaynak için)
created_at, updated_at TIMESTAMPS
```

---

## 🔍 RİSK SKORU DETAYLARI

Örnek risk raporu:
```json
{
  "score": 45,
  "level": "medium",
  "recommendation": "Orta Risk: Belgelerin detaylı incelenmesi gerekli.",
  "details": {
    "document_risk": {
      "score": 15,
      "document_ratio": 60.0,
      "issues": ["Belge oranı düşük: %60"]
    },
    "data_consistency": {
      "score": 10,
      "issues": ["Elektrik: Anormal yüksek tüketim"]
    },
    "year_over_year": {
      "score": 10,
      "change_percent": -45.5,
      "issues": ["%45.5 düşüş (yüksek)"]
    },
    "sector_comparison": {
      "score": 10,
      "difference_percent": -35.2,
      "issues": ["Sektör ortalamasının %35.2 altında"]
    }
  }
}
```

---

## 📁 DOSYA YAPISI

### Yüklenen Belgeler:
```
storage/app/public/emission_documents/
├── {company_id}_{emission_source_id}_{timestamp}_fatura.pdf
├── {company_id}_{emission_source_id}_{timestamp}_fis.jpg
└── ...
```

### Yerinde Denetim Raporları:
```
storage/app/public/site_visit_reports/
├── {verification_id}_{timestamp}_denetim_raporu.pdf
└── ...
```

---

## 🚀 SONRAKI ADIMLAR (Frontend)

Kalan işler (3/15):
1. Verifier paneli: Belge inceleme arayüzü
2. Verifier paneli: Risk skoru gösterimi
3. Mesajlaşma arayüzleri

**Not:** Backend %100 hazır! Frontend'i de tamamlayacağım.

---

## 📞 DESTEKLENMİŞ STANDARTLAR

- ✅ ISO 14064-1:2018 (Sera Gazı Envanteri)
- ✅ ISO 14064-3:2019 (Doğrulama ve Validasyon)
- ✅ GHG Protocol Corporate Standard
- ✅ AB CBAM Metodolojisi
- ✅ CDP (Carbon Disclosure Project)

---

**Sistem artık çalışır durumda!**
Frontend tamamlanınca tam profesyonel olacak.

