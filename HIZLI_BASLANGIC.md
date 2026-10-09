# 🚀 CarbonFP - Hızlı Başlangıç (WAMP)

## ⚡ 5 Dakikada Kurulum

### 1. Veritabanı Oluştur
```
http://localhost/phpmyadmin
Yeni veritabanı: carbonfp
```

### 2. Komutları Çalıştır

```bash
# Proje dizinine git
cd c:\wamp64\www\carbon

# .env dosyasını oluştur
copy env.example .env

# Bağımlılıkları yükle
composer install
npm install

# Laravel'i yapılandır
php artisan key:generate
php artisan migrate --seed
php artisan storage:link

# Asset'leri build et
npm run build
```

### 3. Tarayıcıda Aç

```
http://localhost/carbon/public
```

### 4. Giriş Yap

**Admin:**
- Email: admin@carbonfp.com
- Şifre: admin123

**Şirket:**
- Email: company@carbonfp.com
- Şifre: company123

**Doğrulayıcı:**
- Email: verifier@carbonfp.com
- Şifre: verifier123

---

## 📝 .env Ayarları (Önemli)

`.env` dosyasını açın ve kontrol edin:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=carbonfp
DB_USERNAME=root
DB_PASSWORD=           # WAMP şifreniz varsa buraya yazın
```

---

## ❌ Sorun mu var?

### Beyaz sayfa görüyorum
```bash
php artisan config:clear
php artisan cache:clear
```

### CSS yüklenmiyor
```bash
npm run build
```

### 404 hatası
WAMP -> Apache -> Apache Modules -> ✓ rewrite_module

### Permission denied
```bash
icacls "storage" /grant Users:F /T
icacls "bootstrap\cache" /grant Users:F /T
```

---

## 🎯 İlk Adımlar

1. ✅ Admin ile giriş yap
2. ✅ Şirket bilgilerini düzenle
3. ✅ Emisyon kaynağı ekle
4. ✅ Rapor oluştur
5. ✅ PDF'i indir

---

## 📞 Yardım

Detaylı kurulum için: `KURULUM_WAMP.md`
Genel bilgi için: `README.md`

