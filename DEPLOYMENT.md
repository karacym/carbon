# 🚀 CarbonFP Canlıya Alma Rehberi

## 📋 İçindekiler
1. [Ön Hazırlık](#ön-hazırlık)
2. [Sunucu Gereksinimleri](#sunucu-gereksinimleri)
3. [Dosya Yükleme](#dosya-yükleme)
4. [Veritabanı Kurulumu](#veritabanı-kurulumu)
5. [Environment Ayarları](#environment-ayarları)
6. [Web Sunucu Yapılandırması](#web-sunucu-yapılandırması)
7. [Güvenlik Ayarları](#güvenlik-ayarları)
8. [Son Kontroller](#son-kontroller)
9. [İzleme ve Bakım](#izleme-ve-bakım)
10. [Sorun Giderme](#sorun-giderme)

---

## 🎯 Ön Hazırlık

### 1. Yerel Veritabanı Yedeği
```bash
# Windows (WAMP)
C:\wamp64\bin\mysql\mysql8.x.x\bin\mysqldump.exe -u root -p carbon > backup_carbon_2025.sql

# Linux/Mac
mysqldump -u root -p carbon > backup_carbon_2025.sql
```

### 2. Dosya Kontrolü
Aşağıdaki dosyaların yüklenmeyeceğinden emin olun:
- `.env` (yeni oluşturulacak)
- `.git` klasörü
- `node_modules` klasörü
- `storage/logs/*` dosyaları
- Geliştirme test dosyaları

### 3. Composer ve NPM Güncellemeleri
```bash
composer install --optimize-autoloader --no-dev
npm install
npm run build
```

---

## 💻 Sunucu Gereksinimleri

### Minimum Gereksinimler:
- **PHP:** 8.2 veya üzeri
- **MySQL:** 5.7 veya üzeri / MariaDB 10.3+
- **Disk:** 5 GB (başlangıç)
- **RAM:** 2 GB (önerilen 4 GB)
- **SSL Sertifikası:** Let's Encrypt (ücretsiz)

### PHP Eklentileri (Gerekli):
```
php-cli
php-fpm
php-mysql
php-mbstring
php-xml
php-curl
php-zip
php-gd
php-bcmath
php-json
php-tokenizer
```

### Kontrol Komutu:
```bash
php -m | grep -E "mbstring|xml|curl|zip|gd|bcmath|pdo_mysql"
```

---

## 📤 Dosya Yükleme

### 1. FTP/SFTP ile Yükleme
Tüm dosyaları sunucuya yükleyin (`.env` hariç):

**Yüklenecek Klasörler:**
```
├── app/
├── bootstrap/
├── config/
├── database/
├── public/
├── resources/
├── routes/
├── storage/ (boş klasör yapısı)
├── vendor/ (composer install sonrası)
├── artisan
├── composer.json
├── composer.lock
└── package.json
```

### 2. Dosya İzinleri (Linux/cPanel)
```bash
# Sunucuda çalıştırın
cd /home/kullanici/public_html/carbon

# Storage ve cache klasörlerine yazma izni
chmod -R 775 storage
chmod -R 775 bootstrap/cache

# Sahiplik ayarları (shared hosting'de genellikle gerekli değil)
chown -R kullanici:kullanici storage
chown -R kullanici:kullanici bootstrap/cache
```

---

## 🗄️ Veritabanı Kurulumu

### 1. Yeni Veritabanı Oluşturma (cPanel)
1. cPanel → **MySQL Veritabanları**
2. Yeni veritabanı oluştur: `carbonfp_db`
3. Yeni kullanıcı oluştur: `carbonfp_user`
4. Güçlü şifre belirle
5. Kullanıcıya **TÜM YETKİLERİ** ver

### 2. Veritabanını İçe Aktar
```bash
# SSH ile
mysql -u carbonfp_user -p carbonfp_db < backup_carbon_2025.sql

# veya cPanel → phpMyAdmin → İçe Aktar
```

### 3. Veritabanı Karakterseti Kontrolü
```sql
ALTER DATABASE carbonfp_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

---

## ⚙️ Environment Ayarları

### 1. `.env` Dosyası Oluşturma
```bash
cp .env.example .env
nano .env  # veya cPanel dosya yöneticisi
```

### 2. `.env` Yapılandırması

#### 🔴 UYGULAMA AYARLARI
```env
APP_NAME=CarbonFP
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=Europe/Istanbul
APP_URL=https://carbon.savaskara.com
APP_LOCALE=tr
APP_FALLBACK_LOCALE=tr

# Yeni key oluştur: php artisan key:generate
APP_KEY=base64:xxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

#### 🔴 VERİTABANI AYARLARI
```env
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=carbonfp_db
DB_USERNAME=carbonfp_user
DB_PASSWORD=guclu_sifre_buraya
```

#### 🔴 MAIL AYARLARI (Gmail - Geçici)
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=karacym@gmail.com
MAIL_PASSWORD="gmail_uygulama_sifreniz"
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@carbonfp.com
MAIL_FROM_NAME="${APP_NAME}"
```

#### 🔴 MAIL AYARLARI (Kendi Domain - Önerilen)
```env
MAIL_MAILER=smtp
MAIL_HOST=mail.carbonfp.com
MAIL_PORT=587
MAIL_USERNAME=info@carbonfp.com
MAIL_PASSWORD=mail_sifreniz
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@carbonfp.com
MAIL_FROM_NAME="${APP_NAME}"
```

#### 🔴 QR CODE & VERIFICATION
```env
QR_BASE_URL=https://carbon.savaskara.com/verify
```

#### 🔴 SESSION & CACHE
```env
SESSION_DRIVER=file
SESSION_LIFETIME=120
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
```

### 3. Application Key Oluşturma
```bash
php artisan key:generate
```

---

## 🌐 Web Sunucu Yapılandırması

### A. APACHE (Shared Hosting / cPanel)

#### 1. DocumentRoot Ayarı
cPanel → **Etki Alanları** → Domain seçin:

**Document Root:**
```
/home/kullanici/public_html/carbon/public
```

veya alt klasörde ise:
```
/home/kullanici/domains/carbon.savaskara.com/public_html/public
```

#### 2. Ana `.htaccess` (Proje kök dizini)
Dosya: `/carbon/.htaccess`
```apache
<IfModule mod_rewrite.c>
    # Prevent Directory Listing
    Options -Indexes
    
    # Redirect all requests to public folder
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```

#### 3. Public `.htaccess` Kontrolü
Dosya: `/carbon/public/.htaccess`
```apache
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Redirect Trailing Slashes If Not A Folder...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
```

#### 4. PHP Version Kontrolü (cPanel)
cPanel → **MultiPHP Manager** → Domain seçin → **PHP 8.2** veya **8.3**

### B. NGINX (VPS/Dedicated)

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name carbon.savaskara.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name carbon.savaskara.com;
    root /var/www/carbon/public;

    # SSL Certificates
    ssl_certificate /etc/letsencrypt/live/carbon.savaskara.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/carbon.savaskara.com/privkey.pem;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

---

## 🔒 Güvenlik Ayarları

### 1. SSL Sertifikası Kurulumu

#### Let's Encrypt (Ücretsiz)
```bash
# cPanel → SSL/TLS Status → AutoSSL Çalıştır

# veya Certbot ile (VPS)
sudo certbot --nginx -d carbon.savaskara.com
```

### 2. `.env` Dosyası Güvenliği
```bash
# .env dosyasını gizle
chmod 600 .env

# .htaccess ile koruma (zaten varsayılan)
<Files .env>
    Order allow,deny
    Deny from all
</Files>
```

### 3. Dizin Koruması
`.htaccess` dosyasında `-Indexes` kontrolü:
```apache
Options -Indexes -MultiViews
```

### 4. Güvenlik Başlıkları (HTTPS)
```apache
# .htaccess'e ekleyin
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "SAMEORIGIN"
    Header set X-XSS-Protection "1; mode=block"
    Header set Referrer-Policy "strict-origin-when-cross-origin"
</IfModule>
```

---

## 🚀 Laravel Optimizasyonları

### 1. Cache Oluşturma
```bash
# SSH bağlantısı ile
cd /home/kullanici/public_html/carbon

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 2. Storage Link
```bash
php artisan storage:link
```

### 3. Composer Optimize
```bash
composer install --optimize-autoloader --no-dev
composer dump-autoload -o
```

---

## ✅ Son Kontroller

### 1. Sistem Kontrolü
Site açıldıktan sonra test edin:

- [ ] Ana sayfa açılıyor mu? → `https://carbon.savaskara.com`
- [ ] Login çalışıyor mu? → `https://carbon.savaskara.com/login`
- [ ] Kayıt çalışıyor mu? → `https://carbon.savaskara.com/register`
- [ ] Email doğrulama maili geliyor mu?
- [ ] Dashboard açılıyor mu?
- [ ] Rapor oluşturma çalışıyor mu?
- [ ] PDF indirme çalışıyor mu?
- [ ] QR doğrulama çalışıyor mu? → `https://carbon.savaskara.com/verify`
- [ ] Favicon tüm sayfalarda görünüyor mu?

### 2. Email Test
```bash
# Test mail gönder
php artisan tinker

>>> Mail::raw('Production test', function($m) { $m->to('karacym@gmail.com')->subject('Test'); });
```

### 3. Hata Log Kontrolü
```bash
# storage/logs/laravel.log dosyasını kontrol edin
tail -f storage/logs/laravel.log
```

### 4. Performans Testi
- [ ] Sayfa yükleme hızı (< 3 saniye)
- [ ] PDF oluşturma hızı
- [ ] Veritabanı sorguları

---

## 📊 İzleme ve Bakım

### 1. Günlük Kontroller
- Log dosyalarını inceleyin: `storage/logs/laravel.log`
- Disk kullanımını kontrol edin
- Veritabanı boyutunu kontrol edin

### 2. Haftalık Bakım
- Veritabanı yedeği
- Log dosyalarını temizleme
- Güvenlik güncellemeleri

### 3. Aylık Bakım
- Composer güncellemeleri: `composer update`
- PHP versiyonu kontrolü
- SSL sertifikası yenileme kontrolü

### 4. Otomatik Yedekleme (Cron)
```bash
# cPanel → Cron Jobs
# Her gece 02:00'de
0 2 * * * cd /home/kullanici/public_html/carbon && /usr/bin/mysqldump -u user -p'pass' carbon > /home/kullanici/backups/carbon_$(date +\%Y\%m\%d).sql
```

---

## 🐛 Sorun Giderme

### "500 Internal Server Error"
```bash
# 1. Hata loglarını kontrol et
tail -50 storage/logs/laravel.log

# 2. Storage izinlerini kontrol et
chmod -R 775 storage bootstrap/cache

# 3. Cache'i temizle
php artisan cache:clear
php artisan config:clear
php artisan view:clear
```

### "CSRF Token Mismatch"
```bash
# Session klasörü izinlerini kontrol et
chmod -R 775 storage/framework/sessions

# Config cache'i temizle
php artisan config:clear
```

### "Permission Denied"
```bash
# Storage ve bootstrap/cache izinleri
find storage -type f -exec chmod 664 {} \;
find storage -type d -exec chmod 775 {} \;
find bootstrap/cache -type f -exec chmod 664 {} \;
find bootstrap/cache -type d -exec chmod 775 {} \;
```

### "Database Connection Error"
```bash
# 1. .env dosyasındaki DB bilgilerini kontrol et
# 2. MySQL servisinin çalıştığını kontrol et
# 3. Kullanıcı izinlerini kontrol et

# Test bağlantısı
php artisan tinker
>>> DB::connection()->getPdo();
```

### "Mail Gönderilmiyor"
```bash
# 1. .env mail ayarlarını kontrol et
# 2. Gmail app password'ü kontrol et
# 3. SMTP portlarının açık olduğunu kontrol et
# 4. Log'u kontrol et
tail -f storage/logs/laravel.log | grep -i mail
```

### "Route Not Found"
```bash
# Route cache'i temizle
php artisan route:clear
php artisan route:cache
```

---

## 📞 Destek ve İletişim

### Önemli Dosyalar:
- `.env` - Yapılandırma dosyası
- `storage/logs/laravel.log` - Hata logları
- `public/.htaccess` - Web sunucu kuralları
- `config/app.php` - Uygulama ayarları

### Yardımcı Komutlar:
```bash
# Laravel versiyonu
php artisan --version

# Sistem bilgisi
php artisan about

# Route listesi
php artisan route:list

# Tüm cache'i temizle
php artisan optimize:clear
```

---

## 🎉 Başarılı Deployment!

Tebrikler! CarbonFP sisteminiz artık canlıda! 

### Sonraki Adımlar:
1. ✅ Admin kullanıcısı oluştur
2. ✅ Test firması kaydet
3. ✅ Test raporu oluştur
4. ✅ Sistem ayarlarını yapılandır
5. ✅ Kullanıcılara duyuru yap

### Performans İyileştirmeleri (İleride):
- [ ] Redis cache kullanımı
- [ ] Queue system (Laravel Horizon)
- [ ] CDN entegrasyonu
- [ ] Database indexleme optimizasyonu
- [ ] Mailgun/SendGrid entegrasyonu

---

**Son Güncelleme:** 11 Kasım 2025  
**Version:** 1.0  
**Hazırlayan:** CarbonFP Development Team

