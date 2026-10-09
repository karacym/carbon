# CarbonFP - WAMP Server Kurulum Kılavuzu

## 🖥️ Sistem Gereksinimleri

- **Windows 10/11**
- **WAMP Server 3.3+** (veya XAMPP)
- **PHP 8.3+**
- **MySQL 8.0+**
- **Composer**
- **Node.js 20+**

---

## 📋 Adım Adım Kurulum

### 1️⃣ WAMP Server'ı Başlatın

```
1. WAMP ikonu yeşil olmalı (tüm servisler çalışıyor)
2. Apache: Port 80
3. MySQL: Port 3306
```

### 2️⃣ Veritabanını Oluşturun

**phpMyAdmin üzerinden:**
```
1. Tarayıcıda açın: http://localhost/phpmyadmin
2. Yeni veritabanı oluşturun:
   - Veritabanı adı: carbonfp
   - Karakter seti: utf8mb4_unicode_ci
```

**Veya MySQL Console'dan:**
```sql
CREATE DATABASE carbonfp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3️⃣ .env Dosyasını Yapılandırın

Proje dizininde `.env` dosyası oluşturun:

```bash
# PowerShell'de:
cd c:\wamp64\www\carbon
copy env.example .env
```

`.env` dosyasını düzenleyin:

```env
APP_NAME=CarbonFP
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_TIMEZONE=Europe/Istanbul
APP_URL=http://localhost/carbon/public

APP_LOCALE=tr
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=tr_TR

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=carbonfp
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120

CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=log
MAIL_FROM_ADDRESS="hello@carbonfp.com"
MAIL_FROM_NAME="${APP_NAME}"
```

### 4️⃣ Composer Bağımlılıklarını Yükleyin

```bash
composer install
```

**Hata alırsanız:**
```bash
composer install --ignore-platform-reqs
```

### 5️⃣ NPM Bağımlılıklarını Yükleyin

```bash
npm install
```

### 6️⃣ Laravel Yapılandırması

```bash
# Uygulama anahtarını oluştur
php artisan key:generate

# Veritabanı tablolarını oluştur ve test verileri ekle
php artisan migrate --seed

# Storage linkini oluştur
php artisan storage:link

# Config cache'i temizle (hata alırsanız)
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

### 7️⃣ Asset'leri Build Edin

**Development için:**
```bash
npm run dev
```

**Production için:**
```bash
npm run build
```

### 8️⃣ Dosya İzinlerini Kontrol Edin

Windows'ta genellikle gerekli değildir, ancak hata alırsanız:

```bash
# storage ve bootstrap/cache dizinlerine yazma izni
icacls "c:\wamp64\www\carbon\storage" /grant Users:F /T
icacls "c:\wamp64\www\carbon\bootstrap\cache" /grant Users:F /T
```

### 9️⃣ Virtual Host Yapılandırması (Opsiyonel ama Önerilen)

**httpd-vhosts.conf** dosyasını düzenleyin:
```
c:\wamp64\bin\apache\apache2.4.XX\conf\extra\httpd-vhosts.conf
```

Ekleyin:
```apache
<VirtualHost *:80>
    ServerName carbonfp.local
    DocumentRoot "c:/wamp64/www/carbon/public"
    
    <Directory "c:/wamp64/www/carbon/public">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

**hosts** dosyasını düzenleyin:
```
C:\Windows\System32\drivers\etc\hosts
```

Ekleyin:
```
127.0.0.1    carbonfp.local
```

WAMP'ı yeniden başlatın.

---

## 🌐 Uygulamaya Erişim

### Virtual Host İLE:
```
http://carbonfp.local
```

### Virtual Host OLMADAN:
```
http://localhost/carbon/public
```

**Veya Laravel Built-in Server ile:**
```bash
php artisan serve
```
Sonra: `http://localhost:8000`

---

## 👥 Giriş Bilgileri

| Rol | Email | Şifre |
|-----|-------|-------|
| **Admin** | admin@carbonfp.com | admin123 |
| **Verifier** | verifier@carbonfp.com | verifier123 |
| **Company** | company@carbonfp.com | company123 |

---

## 🔧 Sık Karşılaşılan Sorunlar

### ❌ Problem: "Class not found" Hatası
```bash
composer dump-autoload
```

### ❌ Problem: "No application encryption key"
```bash
php artisan key:generate
```

### ❌ Problem: 404 Hatası (Anasayfa hariç)
**Çözüm 1:** `.htaccess` dosyasını kontrol edin
```apache
# public/.htaccess dosyası otomatik oluşturulmalı
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
```

**Çözüm 2:** Apache mod_rewrite aktif mi?
```
WAMP -> Apache -> Apache Modules -> rewrite_module (✓ işaretli olmalı)
```

### ❌ Problem: CSS/JS yüklenmiyor
```bash
npm run build
php artisan config:clear
```

### ❌ Problem: "Permission denied" storage hatası
```bash
icacls "storage" /grant Users:F /T
icacls "bootstrap/cache" /grant Users:F /T
```

### ❌ Problem: MySQL bağlantı hatası
```
1. WAMP -> MySQL -> MySQL Console
2. Şifreyi kontrol edin
3. .env dosyasındaki DB_PASSWORD'ü güncelleyin
```

### ❌ Problem: "Vite manifest not found"
```bash
npm install
npm run build
```

---

## 🗄️ Veritabanı Yönetimi

### phpMyAdmin
```
http://localhost/phpmyadmin
Kullanıcı: root
Şifre: (boş veya WAMP şifreniz)
```

### MySQL Console
```
WAMP İkonu -> MySQL -> MySQL Console
```

### Veritabanını Sıfırlama
```bash
php artisan migrate:fresh --seed
```

---

## 📊 Performans İyileştirmeleri (Production)

```bash
# Config cache
php artisan config:cache

# Route cache
php artisan route:cache

# View cache
php artisan view:cache

# Asset optimization
npm run build

# Composer optimize
composer install --optimize-autoloader --no-dev
```

---

## 🔄 Güncelleme

```bash
# Git pull (eğer kullanıyorsanız)
git pull origin main

# Bağımlılıkları güncelle
composer update
npm update

# Veritabanını güncelle
php artisan migrate

# Cache'i temizle
php artisan optimize:clear
```

---

## 📱 Mobil Cihazlardan Erişim (Aynı Ağda)

1. Bilgisayarınızın IP adresini bulun:
```bash
ipconfig
# IPv4 Address örn: 192.168.1.100
```

2. WAMP'ta "Put Online" yapın

3. Firewall'da 80 portunu açın

4. Mobil cihazdan:
```
http://192.168.1.100/carbon/public
```

---

## 🆘 Destek

Sorun yaşarsanız:

1. **Log dosyalarını kontrol edin:**
   - Laravel: `storage/logs/laravel.log`
   - Apache: `c:\wamp64\logs\apache_error.log`
   - PHP: `c:\wamp64\logs\php_error.log`

2. **Debug modunu açın:**
   ```env
   APP_DEBUG=true
   ```

3. **Cache'i temizleyin:**
   ```bash
   php artisan optimize:clear
   ```

---

## ✅ Kurulum Kontrol Listesi

- [ ] WAMP yeşil ikon
- [ ] MySQL çalışıyor
- [ ] Veritabanı oluşturuldu (carbonfp)
- [ ] .env dosyası yapılandırıldı
- [ ] composer install çalıştırıldı
- [ ] npm install çalıştırıldı
- [ ] php artisan key:generate çalıştırıldı
- [ ] php artisan migrate --seed çalıştırıldı
- [ ] php artisan storage:link çalıştırıldı
- [ ] npm run build çalıştırıldı
- [ ] http://localhost/carbon/public açılıyor
- [ ] Admin ile giriş yapılabiliyor

---

## 🎉 Başarılı Kurulum!

Tebrikler! CarbonFP başarıyla WAMP server üzerinde kuruldu.

**Sonraki adımlar:**
1. Admin paneline giriş yapın
2. Şirket bilgilerinizi güncelleyin
3. Emisyon kaynaklarını eklemeye başlayın
4. İlk raporunuzu oluşturun

**Keyifli kullanımlar!** 🌱

