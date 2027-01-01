# Panduan Pemasangan di Pelayan cPanel (Dari `git pull` ke Produksi)

Panduan ini menerangkan langkah pemasangan sistem **RKAT Desa Setia Wira** daripada repositori Git ke pelayan **cPanel Shared Hosting** (**PHP 8.3** & MySQL).

> **Penting:** Pastikan versi PHP untuk domain ini di cPanel ditetapkan kepada **PHP 8.3** melalui **MultiPHP Manager**. Jika arahan `php` di Terminal bukan versi 8.3, gunakan `/opt/cpanel/ea-php83/root/usr/bin/php`.

---

## 1. Cipta Pangkalan Data MySQL di cPanel

1. Log masuk ke **cPanel** dan buka menu **MySQL® Databases** (atau **Manage My Databases**).
2. **Create New Database:** Cipta pangkalan data baharu (contoh: `cpaneluser_rkat_dsw`).
3. **Add New User:** Cipta pengguna MySQL dengan kata laluan yang kuat (contoh: `cpaneluser_dswadmin`).
4. **Add User To Database:** Pautkan pengguna tersebut ke pangkalan data tadi dan tandakan **ALL PRIVILEGES**, kemudian klik **Make Changes**.
5. Catat nama pangkalan data, nama pengguna, dan kata laluan untuk dimasukkan ke fail `.env`.

---

## 2. Tarik Kod (`git pull`) ke Pelayan

Buka **Terminal** di cPanel (atau SSH) dan tarik kod ke direktori aplikasi (contoh: `/home/cpaneluser/dsw`):

```bash
cd ~
git clone <URL_REPO_GIT_ANDA> dsw
cd dsw
```

*(Jika sudah clone sebelum ini, jalankan `git pull origin main` sahaja).*

---

## 3. Pasang Dependensi PHP & Bina Aset Frontend

```bash
composer install --no-dev --optimize-autoloader
```

*(Jika `public/build` tiada atau perlu dibina semula dan Node.js tersedia di pelayan, jalankan `npm install && npm run build`; jika tiada Node.js di cPanel, jalankan `npm run build` di komputer tempatan dan muat naik folder `public/build`).*

---

## 4. Konfigurasi Fail `.env` (Tukar SQLite ke MySQL)

Salin `.env.example` kepada `.env`:

```bash
cp .env.example .env
```

Sunting fail `.env` dan tukar tetapan berikut untuk **cPanel / MySQL**:

```env
APP_NAME="RKAT Desa Setia Wira"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com

# Tukar daripada sqlite kepada mysql
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cpaneluser_rkat_dsw
DB_USERNAME=cpaneluser_dswadmin
DB_PASSWORD=kata_laluan_mysql_anda

# Integrasi WhatsApp OTP (wasapla.org)
WASAPLA_DEMO_MODE=false
WASAPLA_API_URL=https://wasapla.org/api/send-message
WASAPLA_API_KEY=kunci_api_wasapla_anda
WASAPLA_DEVICE_ID=id_peranti_wasapla_anda
```

---

## 5. Jana Kunci Aplikasi, Migrasi, Seeder & Storage Link

Jalankan arahan berikut di dalam folder `/home/cpaneluser/dsw`:

```bash
php artisan key:generate --force
php artisan migrate --seed --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> **Nota Import Blok J:** Fail `Penghuni Blok J.xlsx` tidak disimpan dalam Git atas faktor privasi. Selepas sistem berjalan, log masuk sebagai **Admin** atau **Pengurus Blok J**, buka menu **Blok A–J & Penghuni → Blok J**, dan muat naik fail `Penghuni Blok J.xlsx` menggunakan butang **Import Excel**.

---

## 6. Halakan Domain (`public_html`) ke Folder `public`

Pilih salah satu kaedah berikut:

* **Kaedah A (Disyorkan — Addon Domain / Subdomain):**  
  Dalam cPanel → **Domains**, tetapkan **Document Root** terus ke `/home/cpaneluser/dsw/public`.
* **Kaedah B (Domain Utama `public_html`):**  
  Alih atau sandarkan kandungan asal `public_html`, kemudian cipta *symlink*:
  ```bash
  rm -rf ~/public_html
  ln -s ~/dsw/public ~/public_html
  ```

Pastikan kebenaran folder boleh ditulis oleh pelayan web:
```bash
chmod -R 775 storage bootstrap/cache
```

---

## 7. Tetapkan Cron Job di cPanel

Buka cPanel → **Cron Jobs** dan tambah tugas berkala setiap minit (`* * * * *`):

```bash
* * * * * /usr/local/bin/php /home/cpaneluser/dsw/artisan schedule:run >> /dev/null 2>&1
```

---

## 8. Kemas Kini Masa Hadapan (`git pull`)

Setiap kali ada kemas kini baharu daripada Git:

```bash
cd ~/dsw
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
