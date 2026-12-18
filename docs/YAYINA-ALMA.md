# Lunaria — Yayına alma rehberi

Bu rehber siteyi bilgisayarından gerçek bir web adresine taşımanın adımlarını anlatır.
Ödev için en önemli tarih: **15 Ocak 2027, 15:54** (Moodle).

## 1) Hosting seçimi

Sitenin ihtiyaçları: **PHP 8.1+**, **MySQL**, **~300 MB disk** (fotoğraflar), `.htaccess` desteği (Apache), dosya yükleme.

| Seçenek | Fiyat | Artı | Eksi |
|---|---|---|---|
| **InfinityFree** (ücretsiz) | 0 | PHP + MySQL var, ödev için yeterli, ücretsiz alt alan adı (`xxx.infinityfreeapp.com`) | Yavaş olabilir, bazen kısa kesintiler, fotoğraf yüklemek için FTP gerekir |
| **Ücretsiz alt alan adı + ücretli hosting** (ör. Hostinger, Hetzner, cPanel'li herhangi bir firma) | ayda yaklaşık 2–5 € | Hızlı, kesintisiz, SSL, e-posta | Para öder, kart gerekir |
| **Domain satın al** (`.com` / `.eu`) | yılda yaklaşık 10–15 € | Kendi adresin, kalıcı | Hosting ayrıca gerekir |

**Önerim:** Ödev için önce ücretsiz bir hostingde yayınla (teslim güvenli olsun). Siteyi gerçek bir ürün yapmak istediğinde ücretli hosting + domain al; aynı paket oraya da yüklenir.

> Domain ve hosting satın almak sana ait bir karar ve ödemedir; ben bunları senin yerine yapmam.

## 2) Yayın paketini hazırla (bilgisayarında)

```powershell
cd C:\Users\kayag\Desktop\TravelProject
.\scripts\build_release.ps1
```

`release\lunaria-<tarih>.zip` oluşur (~250 MB). İçinde yerel veritabanın, test hesapların ve ham fotoğrafların **yoktur**.

## 3) Hostinge yükle

1. Hosting panelinden **MySQL veritabanı** oluştur. Veritabanı adı, kullanıcı, şifre ve sunucu adresini (genelde `localhost`, bazen `sqlXXX.hosting.com`) not al.
2. Paketi aç, **hepsini** web klasörüne (`htdocs` veya `public_html`) yükle: FTP ile (FileZilla) ya da panelin dosya yöneticisiyle. Büyük `media` klasörü için FTP daha güvenlidir.
   - Klasör yapısı aynen kalmalı: `app`, `content`, `database`, `public`, `storage`, `.htaccess`.
   - Kökteki `.htaccess` ziyaretçileri yalnızca `public` klasörüne yönlendirir; diğer klasörler dışarıdan erişilemez.
3. `app/config.local.example.php` dosyasının adını **`config.local.php`** yap ve doldur: alan adın, veritabanı bilgileri, uzun rastgele bir `install_key`.
4. Tarayıcıda şunu aç: `https://SENIN-ADRESIN/install.php?key=INSTALL_KEY`
   - `OK Imported 3 countries, 3 cities, ...` yazısını görmelisin. Tablolar oluşur, şehir içeriği yüklenir.
5. **`public/install.php` dosyasını sunucudan sil** ve `config.local.php` içindeki `install_key` satırını kaldır.

## 4) Kontrol listesi

- [ ] Ana sayfa açılıyor, harita ve yükleme animasyonu çalışıyor
- [ ] Şehir sayfaları (Kraków, Praha, Berlin) ve fotoğraflar görünüyor
- [ ] Kayıt ol → giriş yap → profil fotoğrafı yükle
- [ ] Bir hikâye yaz, fotoğraf ekle, yayınla
- [ ] İkinci hesapla beğen, yorum yap, takip et
- [ ] Telefonda aç (iki ya da üç ekranı gez)
- [ ] `https://SENIN-ADRESIN/sitemap.xml` ve `/robots.txt` açılıyor
- [ ] Adres çubuğunda kilit simgesi (HTTPS) var; yoksa hosting panelinden ücretsiz SSL sertifikasını etkinleştir

## 5) Ödev teslimi (Moodle)

```powershell
C:\Users\kayag\Desktop\venv\Scripts\python.exe scripts\make_submission_pdf.py "https://SENIN-ADRESIN" "Ad Soyad" "ÖğrenciNo"
```

`docs\submission.pdf` oluşur: ad-soyad, ders adı, akademik yıl ve tıklanabilir site bağlantısı. Bunu Moodle'daki **Term paper - project** bölümüne yükle (son tarih: 15 Ocak 2027, 15:54).

## 6) Yeni ülke eklediğinde

1. Fotoğrafları `photos-raw/<ülke>/<şehir>/` klasörüne koy.
2. `venv\Scripts\python.exe scripts\optimize_photos.py`
3. `content/places.json` dosyasına ülke/şehir bilgilerini ekle.
4. Yeni `media` klasörünü ve `content/places.json`, `database/photos.json` dosyalarını hostinge yükle.
5. `config.local.php` içine geçici olarak yeni bir `install_key` koy, `install.php`'yi yükle, adresini bir kez aç, sonra yine sil.

## 7) Yedek

- **Veritabanı:** hosting panelindeki phpMyAdmin → *Export* (haftada bir).
- **Yüklenen dosyalar:** `public/uploads` klasörünü FTP ile indir.
- Hosting değiştirirsen aynı paketi + bu iki yedeği yüklemen yeterli.

## 8) Sorun giderme

| Belirti | Çözüm |
|---|---|
| "Something went wrong" sayfası | `storage/error.log` dosyasını aç, son satır hatayı söyler (genelde yanlış veritabanı bilgisi) |
| Sayfalar açılıyor ama resimler yok | `public/media` klasörü eksik yüklenmiş; FTP'de dosya sayısına bak (1704 olmalı) |
| Sayfa `public/` ile açılıyor ya da 404 | Kök `.htaccess` yüklenmemiş (gizli dosya; FTP'de "gizli dosyaları göster" aç) |
| Fotoğraf yüklenmiyor | Hostingin `upload_max_filesize` değeri 20 MB altında olabilir; panelden PHP ayarını artır |
| Giriş sonrası hemen çıkış yapılıyor | Siteyi `http`'den `https`'e geçirdikten sonra tarayıcı çerezlerini temizle |