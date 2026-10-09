# CarbonFP - Karbon Ayak İzi Hesaplama ve Raporlama Sistemi

![CarbonFP Logo](https://via.placeholder.com/800x200/0d9488/ffffff?text=CarbonFP)

CarbonFP, Türkiye'deki şirketlerin karbon emisyonlarını hesaplamak, raporlamak ve doğrulamak için geliştirilmiş profesyonel bir SaaS web uygulamasıdır.

## 🚀 Özellikler

### 👤 Kullanıcı Rolleri
- **Admin**: Sistem yönetimi, şirket ve kullanıcı yönetimi
- **Company**: Emisyon kaynağı ekleme, rapor oluşturma
- **Verifier**: Rapor doğrulama ve onaylama

### 📊 Emisyon Yönetimi
- Kapsam 1, 2 ve 3 emisyon kaynakları takibi
- Otomatik emisyon hesaplama (miktar × emisyon faktörü)
- Detaylı kategorizasyon ve açıklama alanları
- Çoklu birim desteği (kWh, L, m³, kg, km, vb.)

### 📄 Rapor Oluşturma
- Yıllık karbon ayak izi raporları
- Profesyonel PDF çıktısı
- QR kod ile doğrulama
- SHA256 hash ile veri bütünlüğü
- Kapsamlı emisyon dökümü

### ✅ Doğrulama Sistemi
- Bağımsız doğrulayıcı onayı
- Rapor durumu takibi (Beklemede/Onaylandı/Reddedildi)
- Doğrulama notları ve timestamp
- Public verification sayfası

### 🔒 Güvenlik
- Laravel Breeze authentication
- CSRF koruması
- Role-based access control
- Password hashing (bcrypt)
- Rate limiting

## 🛠️ Teknoloji Stack

- **Backend**: Laravel 11 + PHP 8.3
- **Frontend**: Blade Templates + TailwindCSS + Alpine.js
- **Database**: MySQL 8+
- **PDF**: DomPDF
- **QR Code**: SimpleSoftwareIO/simple-qrcode
- **Container**: Docker + Docker Compose

## 📦 Kurulum

### Gereksinimler
- PHP 8.3+
- Composer
- Node.js 20+
- MySQL 8+
- WAMP/XAMPP (Windows için önerilen)
- Docker (opsiyonel)

### 1. 🌐 Tarayıcıdan Otomatik Kurulum (En Kolay - Önerilen) ⭐

**WAMP Server kullanıyorsanız, sadece tarayıcınızla kurulum yapabilirsiniz!**

```
1. WAMP Server'ı başlatın (yeşil ikon)
2. Tarayıcıda açın: http://localhost/carbon/install.php
3. Formu doldurun ve "Kurulumu Başlat" butonuna tıklayın
4. Bekleyin... (5-10 dakika)
5. Tamamlandı! 🎉
```

**Detaylı bilgi:** `TARAYICI_KURULUM.md` dosyasına bakın.

---

### 2. Docker ile Kurulum

```bash
# Repository'yi klonlayın
git clone https://github.com/yourusername/carbonfp.git
cd carbonfp

# Docker container'ları başlatın
docker-compose up -d

# Container içine girin
docker exec -it carbonfp_app bash

# .env dosyasını oluşturun
cp env.example .env

# Uygulama anahtarını oluşturun
php artisan key:generate

# Veritabanı migration'larını çalıştırın
php artisan migrate --seed

# Storage link oluşturun
php artisan storage:link
```

Uygulama şu adreste çalışacaktır: http://localhost:8000

### 3. Manuel Kurulum (Terminal/PowerShell)

```bash
# Repository'yi klonlayın
git clone https://github.com/yourusername/carbonfp.git
cd carbonfp

# Composer bağımlılıklarını yükleyin
composer install

# NPM bağımlılıklarını yükleyin
npm install

# .env dosyasını oluşturun
cp env.example .env

# .env dosyasını düzenleyin ve veritabanı bilgilerinizi girin
nano .env

# Uygulama anahtarını oluşturun
php artisan key:generate

# Veritabanı migration'larını çalıştırın
php artisan migrate --seed

# Storage link oluşturun
php artisan storage:link

# Asset'leri build edin
npm run build

# Development server'ı başlatın
php artisan serve
```

Uygulama şu adreste çalışacaktır: http://localhost:8000

## 🔑 Varsayılan Kullanıcılar

Seed işlemi sonrası aşağıdaki kullanıcılar oluşturulur:

| Rol | Email | Şifre |
|-----|-------|-------|
| Admin | admin@carbonfp.com | admin123 |
| Verifier | verifier@carbonfp.com | verifier123 |
| Company | company@carbonfp.com | company123 |

## 📁 Proje Yapısı

```
carbonfp/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/          # Admin panel controller'ları
│   │   │   ├── Company/        # Şirket panel controller'ları
│   │   │   ├── Verifier/       # Doğrulayıcı panel controller'ları
│   │   │   └── ...
│   │   └── Middleware/
│   ├── Models/                 # Eloquent modeller
│   └── Services/               # Business logic servisleri
├── database/
│   ├── migrations/             # Veritabanı migration'ları
│   ├── seeders/                # Test verisi seeder'ları
│   └── factories/              # Model factory'leri
├── resources/
│   ├── views/
│   │   ├── admin/              # Admin panel view'ları
│   │   ├── company/            # Şirket panel view'ları
│   │   ├── verifier/           # Doğrulayıcı panel view'ları
│   │   ├── pdf/                # PDF template'leri
│   │   └── layouts/            # Layout template'leri
│   ├── css/                    # TailwindCSS
│   └── js/                     # Alpine.js
├── routes/
│   ├── web.php                 # Web routes
│   ├── api.php                 # API routes
│   └── auth.php                # Authentication routes
├── docker/                     # Docker configuration
├── lang/tr/                    # Türkçe dil dosyaları
└── docker-compose.yml
```

## 🎯 Kullanım

### Şirket Kullanıcısı Olarak

1. **Giriş Yapın**: company@carbonfp.com / company123
2. **Emisyon Kaynağı Ekleyin**: 
   - "Emisyon Kaynakları" menüsünden yeni kaynak ekleyin
   - Kapsam, kategori, miktar ve birimi girin
   - Emisyon faktörünü seçin
3. **Rapor Oluşturun**:
   - "Raporlarım" > "Rapor Oluştur"
   - Yıl seçin ve raporu oluşturun
   - PDF'i indirin veya görüntüleyin

### Doğrulayıcı Olarak

1. **Giriş Yapın**: verifier@carbonfp.com / verifier123
2. **Bekleyen Doğrulamaları Görün**
3. **Raporu İnceleyin**:
   - Emisyon kaynaklarını kontrol edin
   - Hesaplamaları doğrulayın
4. **Onaylayın veya Reddedin**:
   - Not ekleyin
   - Durumu güncelleyin

### Admin Olarak

1. **Giriş Yapın**: admin@carbonfp.com / admin123
2. **Şirketleri Yönetin**: Yeni şirket ekleyin, düzenleyin
3. **Kullanıcıları Yönetin**: Rol atayın, yeni kullanıcı oluşturun
4. **Raporları İzleyin**: Tüm raporları görüntüleyin ve yönetin

## 🌐 API Endpoints

### Public Verification API
```bash
GET /api/v1/verify/{report_code}
```

Response:
```json
{
  "success": true,
  "data": {
    "report_code": "CFP-2024-XXXXXXXX",
    "company_name": "Örnek Şirket",
    "year": 2024,
    "total_emission": 125.45,
    "verified": true,
    "verified_at": "2024-01-15 14:30:00",
    "hash": "sha256_hash_here"
  }
}
```

## 🧪 Testing

```bash
# Run tests
php artisan test

# Run with coverage
php artisan test --coverage
```

## 📊 Veritabanı Şeması

### Ana Tablolar

- **users**: Kullanıcı hesapları ve rol bilgileri
- **companies**: Şirket bilgileri
- **emission_sources**: Emisyon kaynak verileri
- **reports**: Oluşturulan raporlar
- **verifications**: Doğrulama kayıtları

İlişkiler:
- User → Company (belongsTo)
- Company → Reports (hasMany)
- Company → EmissionSources (hasMany)
- Report → Verification (hasOne)

## 🔮 Gelecek Özellikler (Roadmap)

- [ ] TÜRKAK partner API entegrasyonu
- [ ] E-imza ve timestamp doğrulama modülü
- [ ] Subdomain tabanlı multi-tenant yapı
- [ ] Excel/CSV veri import/export
- [ ] Grafik ve dashboard göstergeleri
- [ ] Email bildirimleri
- [ ] API token authentication
- [ ] Mobil uygulama desteği

## 🤝 Katkıda Bulunma

1. Fork yapın
2. Feature branch oluşturun (`git checkout -b feature/AmazingFeature`)
3. Değişikliklerinizi commit edin (`git commit -m 'Add some AmazingFeature'`)
4. Branch'inizi push edin (`git push origin feature/AmazingFeature`)
5. Pull Request oluşturun

## 📝 Lisans

Bu proje MIT lisansı altında lisanslanmıştır. Detaylar için `LICENSE` dosyasına bakın.

## 📧 İletişim

Proje Sahibi - [@yourusername](https://github.com/yourusername)

Proje Link: [https://github.com/yourusername/carbonfp](https://github.com/yourusername/carbonfp)

## 🙏 Teşekkürler

- [Laravel](https://laravel.com)
- [TailwindCSS](https://tailwindcss.com)
- [Alpine.js](https://alpinejs.dev)
- [DomPDF](https://github.com/barryvdh/laravel-dompdf)
- [SimpleSoftwareIO QR Code](https://github.com/SimpleSoftwareIO/simple-qrcode)

---

⭐ Bu projeyi faydalı bulduysanız yıldız vermeyi unutmayın!

