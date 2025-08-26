<p align="center">
  <img src="https://menumood.com/logo-mail.png" alt="MenuMood Logo" width="200"/>
</p>

<h1 align="center">MenuMood</h1>

<p align="center">
  Modern, şık ve çok dilli QR Menü Sistemi<br>
  <strong>Laravel 11 + Vuexy + Blade + Breeze</strong>
</p>

---

## 🚀 Özellikler

- ✅ Laravel 11 tabanlı mimari
- ✅ Breeze + Blade + Laravel Auth
- ✅ Vuexy temasıyla modern kullanıcı arayüzü
- ✅ Çoklu dil desteği (17+ dil)
- ✅ Mobil uyumlu yönetim paneli
- ✅ QR Kod ile menüye erişim
- ✅ Garson, Mutfak, Kasa rollerine özel yönetim
- ✅ Email doğrulama ve özel mail şablonları
- ✅ Light/Dark tema geçiş desteği (Vuexy Template Customizer)

## ⚙️ Kurulum

### Gereksinimler

- PHP >= 8.2
- Composer
- MySQL
- Node.js + Yarn (veya npm)
- Laravel CLI (`composer global require laravel/installer`)

### Adımlar

```bash
git clone https://github.com/ascanipek/menumood.git
cd menumood

composer install
cp .env.example .env
php artisan key:generate

# Veritabanı ayarları sonrası
php artisan migrate

yarn && yarn dev
```


<hr>

<p align="center">
  <sub>Made with ❤️ in Eskişehir, Türkiye</sub><br>
  <strong>MIT License</strong><br>
  <a href="https://github.com/ascanipek">Abdullah S. Canipek</a><br>
  <em>MenuMood © 2025</em><br>
  <small><code>🚀  Empowering Local Businesses</code></small>
</p>