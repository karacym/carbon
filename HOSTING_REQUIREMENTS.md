# 🚀 CarbonFP - Hosting Gereksinimleri ve Canlıya Alma Rehberi

## 📋 Hosting Sunucudan Talep Edilmesi Gerekenler

### 1️⃣ **PHP Gereksinimleri**
```
✅ PHP Versiyonu: 8.3+
✅ PHP Extensions:
   - php-cli
   - php-mbstring
   - php-xml
   - php-curl
   - php-zip
   - php-gd (QR kod için)
   - php-bcmath
   - php-mysqli / php-pdo_mysql
   - php-tokenizer
   - php-fileinfo
```

### 2️⃣ **MySQL Gereksinimleri**
```
✅ MySQL Versiyonu: 8.0+
✅ Karakter Seti: utf8mb4_unicode_ci
✅ Max Packet Size: En az 16MB (büyük PDF'ler için)
```

### 3️⃣ **Dizin İzinleri (CHMOD)**
```
✅ storage/ klasörü ve alt klasörleri: 755 (Yazılabilir)
✅ bootstrap/cache/ klasörü: 755 (Yazılabilir)
✅ public/storage/ → symlink (Storage link)
✅ .env dosyası: 644 (Okunabilir, yazılabilir)
```

### 4️⃣ **Apache/Nginx Ayarları**
```
✅ mod_rewrite aktif olmalı (Apache)
✅ .htaccess dosyalarına izin verilmeli (AllowOverride All)
✅ Document Root: /public klasörü olmalı
✅ URL Rewriting: Aktif
```

### 5️⃣ **Server Özellikleri**
```
✅ Memory Limit: En az 256MB (PHP)
✅ Max Execution Time: En az 300 saniye (PDF oluşturma için)
✅ Max Upload Size: En az 10MB (Belge yükleme için)
✅ Post Max Size: En az 10MB
```

---

## 🔧 Hosting Panelinden Yapılması Gerekenler

### **cPanel Kullanıyorsanız:**

#### 1. **PHP Versiyonunu Ayarlayın**
```
cPanel > Select PHP Version > 8.3+
```

#### 2. **PHP Extensions'ları Aktif Edin**
```
cPanel > Select PHP Version > Extensions
✅ mbstring
✅ xml
✅ curl
✅ zip
✅ gd
✅ bcmath
✅ mysqli
✅ pdo_mysql
✅ tokenizer
✅ fileinfo
```

#### 3. **PHP Ayarlarını Düzenleyin**
```
cPanel > Select PHP Version > Options

memory_limit = 256M
max_execution_time = 300
upload_max_filesize = 10M
post_max_size = 10M
```

#### 4. **MySQL Veritabanı Oluşturun**
```
cPanel > MySQL Databases
1. Yeni veritabanı oluştur: savaska2_kiralama
2. Yeni kullanıcı oluştur: savaska2_savas
3. Kullanıcıyı veritabanına ekle (TÜM YETKİLER)
4. Karakter seti: utf8mb4_unicode_ci
```

#### 5. **SSH Erişimi (Opsiyonel ama Tavsiye Edilir)**
```
cPanel > SSH Access > Etkinleştir
```

---

## 🚀 Canlıya Alma Adımları

### **Yöntem 1: Kurulum Sihirbazı ile (Önerilen) ⭐**

1. Tüm dosyaları FTP ile yükleyin
2. Tarayıcıdan açın: `https://savaskara.com/install.php`
3. Formu doldurun:
   - Veritabanı bilgileri
   - Mail sunucu bilgileri
   - Uygulama URL'si
4. "Kurulumu Başlat" butonuna tıklayın
5. Kurulum tamamlandıktan sonra `install.php` dosyasını silin!

**Kurulum Sihirbazı Otomatik Yapar:**
- ✅ .env dosyası oluşturur
- ✅ APP_KEY üretir (Laravel formatında)
- ✅ Storage/Bootstrap izinlerini düzenler
- ✅ Controller.php base class'ı oluşturur
- ✅ Cache'leri temizler
- ✅ Veritabanı bağlantısını test eder
- ✅ .htaccess dosyalarını kontrol eder
- ✅ Storage link'i oluşturur

---

### **Yöntem 2: SSH ile Manuel Kurulum**

```bash
# 1. Proje dizinine gidin
cd /home/savaska2/public_html

# 2. .env dosyasını oluşturun (icerik.txt'den)
nano .env

# 3. APP_KEY oluşturun
php artisan key:generate

# 4. Cache temizleyin
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

# 5. Storage link oluşturun
php artisan storage:link

# 6. İzinleri düzenleyin
chmod -R 755 storage
chmod -R 755 bootstrap/cache

# 7. Veritabanı migration (eğer daha önce yapılmadıysa)
php artisan migrate --seed
```

---

## ⚠️ Yaygın Hatalar ve Çözümler

### **Hata 1: 500 Internal Server Error**
```
Sebep: APP_KEY boş veya geçersiz
Çözüm:
1. .env dosyasında APP_KEY olduğundan emin olun
2. Şu formatta olmalı: base64:XXXXXXXXXXXXXXXXX
3. install.php ile yeniden kurulum yapın
```

### **Hata 2: The stream or file could not be opened**
```
Sebep: Storage dizin izinleri yok
Çözüm:
1. chmod -R 755 storage
2. chmod -R 755 bootstrap/cache
3. cPanel File Manager'dan izinleri kontrol edin
```

### **Hata 3: No application encryption key has been specified**
```
Sebep: APP_KEY yok veya boş
Çözüm:
1. install.php ile kurulum yapın (otomatik oluşturur)
2. VEYA: php artisan key:generate (SSH ile)
3. VEYA: Manuel olarak üretin:
   - Online: https://generate-random.org/laravel-key-generator
   - Format: base64:xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

### **Hata 4: SQLSTATE[42000]: Syntax error**
```
Sebep: MySQL versiyonu eski veya encoding hatası
Çözüm:
1. MySQL 8+ kullanın
2. Veritabanı karakter seti: utf8mb4_unicode_ci
3. config/database.php'de charset ve collation kontrol edin
```

### **Hata 5: Class "App\Http\Controllers\Controller" not found**
```
Sebep: Base Controller class eksik
Çözüm:
1. install.php ile kurulum yapın (otomatik oluşturur)
2. VEYA: app/Http/Controllers/Controller.php dosyasını manuel oluşturun
```

---

## 🔒 Güvenlik Kontrol Listesi

Canlıya almadan önce:

```
✅ .env dosyası root dizinde (public dışında)
✅ APP_DEBUG=false (production için)
✅ APP_ENV=production
✅ APP_KEY güçlü ve unique
✅ install.php silindi
✅ storage/ ve bootstrap/cache/ yazılabilir
✅ .htaccess dosyaları yerinde
✅ Veritabanı şifresi güçlü
✅ Admin şifreleri değiştirildi
```

---

## 📞 Hosting Desteğinden İstenecek Şeyler

Eğer kendiniz yapamıyorsanız, hosting desteğinden şunları isteyin:

```
Merhaba,

Laravel 11 tabanlı bir web uygulaması kuruyorum. Lütfen aşağıdaki ayarlamaları yapabilir misiniz?

1. PHP 8.3+ versiyonu aktif edilsin
2. Şu PHP extensions aktif edilsin:
   - mbstring, xml, curl, zip, gd, bcmath, mysqli, pdo_mysql, tokenizer, fileinfo
3. PHP ayarları:
   - memory_limit: 256M
   - max_execution_time: 300
   - upload_max_filesize: 10M
   - post_max_size: 10M
4. Document Root: /public klasörü olarak ayarlansın
5. mod_rewrite aktif edilsin (Apache)
6. storage/ ve bootstrap/cache/ klasörlerine yazma izni (755)
7. Symlink oluşturma izni (php artisan storage:link için)

Teşekkürler!
```

---

## ✅ Kurulum Doğrulama

Kurulum tamamlandıktan sonra test edin:

```
1. ✅ Anasayfa açılıyor mu? (https://savaskara.com)
2. ✅ Login sayfası çalışıyor mu? (/login)
3. ✅ Admin giriş yapabiliyor mu? (admin@carbonfp.com)
4. ✅ Dashboard açılıyor mu?
5. ✅ PDF oluşturuluyor mu? (Rapor oluştur)
6. ✅ QR kod doğrulama çalışıyor mu? (/verify/{code})
7. ✅ Email gönderimi çalışıyor mu? (Test et)
8. ✅ Dosya yükleme çalışıyor mu? (Belge yükle)
```

---

## 🎯 Performans Optimizasyonu (Opsiyonel)

Canlıya aldıktan sonra:

```bash
# Config cache oluştur (Performans +30%)
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Composer optimize
composer install --optimize-autoloader --no-dev

# NPM production build (eğer değiştirdiyseniz)
npm run build
```

---

## 📚 Ek Kaynaklar

- Laravel Deployment: https://laravel.com/docs/11.x/deployment
- cPanel Laravel Kurulum: https://docs.cpanel.net/knowledge-base/web-services/how-to-install-a-laravel-application/
- Shared Hosting Laravel: https://devmarketer.io/learn/deploy-laravel-5-app-shared-hosting-complete-guide/

---

**Not:** Herhangi bir sorun yaşarsanız `storage/logs/laravel.log` dosyasını kontrol edin!

