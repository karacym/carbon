# 🌐 CarbonFP - Tarayıcı Üzerinden Otomatik Kurulum

## ⚡ 1 Dakikada Kurulum!

Artık hiçbir komut yazmadan, sadece tarayıcınızı kullanarak CarbonFP'yi kurabilirsiniz!

---

## 🚀 Kurulum Adımları

### 1️⃣ WAMP Server'ı Başlatın

- WAMP ikonunun **yeşil** olduğundan emin olun
- Apache ve MySQL servislerinin çalıştığını kontrol edin

### 2️⃣ Tarayıcıda Kurulum Sayfasını Açın

Tarayıcınıza şu adresi yazın:

```
http://localhost/carbon/install.php
```

### 3️⃣ Veritabanı Bilgilerini Girin

Açılan formda:

- **Veritabanı Adı:** `carbonfp` (varsayılan)
- **MySQL Kullanıcı Adı:** `root` (varsayılan)
- **MySQL Şifre:** Boş bırakın (WAMP'ta genellikle şifre yoktur)
- **MySQL Host:** `127.0.0.1` (varsayılan)
- **MySQL Port:** `3306` (varsayılan)

### 4️⃣ "Kurulumu Başlat" Butonuna Tıklayın

Script otomatik olarak:

✅ Sistem gereksinimlerini kontrol eder  
✅ Veritabanını oluşturur  
✅ .env dosyasını yapılandırır  
✅ Composer bağımlılıklarını yükler  
✅ NPM bağımlılıklarını yükler  
✅ Laravel anahtarını oluşturur  
✅ Veritabanı tablolarını oluşturur  
✅ Test verilerini ekler  
✅ Storage linkini oluşturur  
✅ Asset'leri build eder  

### 5️⃣ Kurulum Tamamlandı! 🎉

İşlemler tamamlandığında, "Uygulamayı Başlat" butonuna tıklayın.

---

## 🔑 Giriş Bilgileri

Kurulum sonrası bu bilgilerle giriş yapabilirsiniz:

| Rol | Email | Şifre |
|-----|-------|-------|
| 👨‍💼 **Admin** | admin@carbonfp.com | admin123 |
| 🏢 **Şirket** | company@carbonfp.com | company123 |
| ✅ **Doğrulayıcı** | verifier@carbonfp.com | verifier123 |

---

## 📊 Kurulum Ekran Görüntüsü

Kurulum sırasında:

```
┌─────────────────────────────────────────┐
│  🌱 CarbonFP                            │
│  Karbon Ayak İzi Yönetim Sistemi       │
│                                         │
│  [====================] 100%            │
│                                         │
│  ✅ Adım 1: Sistem Kontrol Edildi      │
│  ✅ Adım 2: Veritabanı Oluşturuldu     │
│  ✅ Adım 3: .env Yapılandırıldı        │
│  ✅ Adım 4: Composer Yüklendi          │
│  ✅ Adım 5: NPM Yüklendi               │
│  ✅ Adım 6: Key Oluşturuldu            │
│  ✅ Adım 7: Tablolar Oluşturuldu       │
│  ✅ Adım 8: Test Verileri Eklendi      │
│  ✅ Adım 9: Storage Link Oluşturuldu   │
│  ✅ Adım 10: Asset'ler Build Edildi    │
│  ✅ Adım 11: Kurulum Tamamlandı        │
│                                         │
│  🎉 Kurulum Başarıyla Tamamlandı!      │
│                                         │
│  [🚀 Uygulamayı Başlat]                │
└─────────────────────────────────────────┘
```

---

## ⚠️ Önemli Notlar

### Kurulum Süresi
- **Composer install:** 2-3 dakika
- **NPM install:** 3-5 dakika
- **NPM build:** 1-2 dakika
- **Toplam:** ~5-10 dakika

Sayfayı kapatmayın, işlem devam ediyor!

### Tekrar Kurulum
Sistemi tekrar kurmak isterseniz:

```
http://localhost/carbon/install.php?force=1
```

### Güvenlik
Kurulum tamamlandıktan sonra `install.php` dosyasını silebilirsiniz:

```
C:\wamp64\www\carbon\install.php
```

---

## ❌ Sorun Giderme

### Beyaz Sayfa Görüyorum
1. WAMP'ın çalıştığından emin olun (yeşil ikon)
2. `http://localhost` adresinin açıldığını kontrol edin
3. PHP hatalarını kontrol edin: WAMP -> PHP -> PHP Error Log

### "Permission Denied" Hatası
PowerShell'i yönetici olarak açın:

```powershell
icacls "C:\wamp64\www\carbon\storage" /grant Users:F /T
icacls "C:\wamp64\www\carbon\bootstrap\cache" /grant Users:F /T
```

### MySQL Bağlantı Hatası
1. phpMyAdmin'i açın: `http://localhost/phpmyadmin`
2. Kullanıcı adı ve şifreyi kontrol edin
3. Formdaki bilgileri düzeltip tekrar deneyin

### Composer/NPM Bulunamadı
Terminal/PowerShell'de kontrol edin:

```bash
composer --version
npm --version
```

Kurulu değilse:
- **Composer:** https://getcomposer.org/download/
- **Node.js (NPM dahil):** https://nodejs.org/

### "Maximum execution time" Hatası
`php.ini` dosyasını düzenleyin:

```
max_execution_time = 300
```

---

## 🎯 Kurulum Sonrası

### İlk Adımlar

1. ✅ Admin ile giriş yapın
2. ✅ Varsayılan şifreleri değiştirin
3. ✅ Şirket bilgilerinizi güncelleyin
4. ✅ Logo yükleyin
5. ✅ İlk emisyon kaynağınızı ekleyin

### Uygulamaya Erişim

**Standart:**
```
http://localhost/carbon/public
```

**Virtual Host ile (önerilen):**
```
http://carbonfp.local
```

Virtual Host için `KURULUM_WAMP.md` dosyasına bakın.

---

## 📝 Sonraki Adımlar

1. **Şirket Ayarları:** Logo ve bilgileri güncelleyin
2. **Kullanıcı Yönetimi:** Yeni kullanıcılar ekleyin
3. **Emisyon Kaynakları:** İlk kaynaklarınızı ekleyin
4. **Rapor Oluşturma:** İlk raporunuzu oluşturun
5. **Doğrulama:** Raporları doğrulayın

---

## 🆘 Yardım

- **Detaylı Kurulum:** `KURULUM_WAMP.md`
- **Hızlı Başlangıç:** `HIZLI_BASLANGIC.md`
- **Genel Bilgi:** `README.md`

---

## 🎉 Başarılı Kurulum!

CarbonFP başarıyla kuruldu ve kullanıma hazır!

**Keyifli kullanımlar!** 🌱💚

