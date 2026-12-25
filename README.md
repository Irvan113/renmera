# CinemaGear Hub

Panduan instalasi project setelah clone/pull dari GitHub.

## Persyaratan

- PHP 8.2+ (ekstensi: `openssl`, `pdo`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`)
- Composer 2.x
- Node.js 18+ dan NPM
- MySQL 8+ **atau** SQLite
- Git

---

## Instalasi di Windows

### 1. Install kebutuhan dasar (PowerShell)

```powershell
winget install --id PHP.PHP.8.3 -e
winget install --id OpenJS.NodeJS.LTS -e
winget install --id Git.Git -e
winget install --id Composer.Composer -e
winget install --id Oracle.MySQL -e
```

Tutup lalu buka kembali terminal agar PATH ter-refresh, kemudian cek:

```powershell
php -v
composer -V
node -v
npm -v
```

### 2. Clone / masuk ke folder project

```powershell
git clone https://github.com/Irvan113/renmera.git
cd renmera
```

Jika project sudah ada, cukup:

```powershell
cd renmera
git pull origin main
```

### 3. Install dependency

```powershell
composer install
npm install
```

### 4. Siapkan environment

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

### 5. Siapkan database

**MySQL:**

```powershell
mysql -u root -p -e "CREATE DATABASE cinemagear_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Edit `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cinemagear_hub
DB_USERNAME=root
DB_PASSWORD=password_mysql_anda
```

**SQLite (tanpa server database):**

```powershell
New-Item -ItemType File -Path database\database.sqlite -Force
```

Edit `.env`:

```env
DB_CONNECTION=sqlite
```

### 6. Migrasi dan seed database

```powershell
php artisan migrate --seed
```

### 7. Buat symlink storage

```powershell
php artisan storage:link
```

Jika gagal, jalankan PowerShell sebagai Administrator atau aktifkan **Developer Mode**, lalu ulangi perintah di atas. Alternatif dari Command Prompt (Administrator):

```cmd
mklink /D public\storage storage\app\public
```

### 8. Build frontend dan jalankan

```powershell
npm run build
php artisan serve
```

Buka <http://localhost:8000>.

---

## Instalasi di macOS

### 1. Install Homebrew (jika belum ada)

```bash
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"
```

### 2. Install kebutuhan dasar

```bash
brew install php composer node mysql git
brew services start mysql
```

Cek instalasi:

```bash
php -v
composer -V
node -v
npm -v
```

### 3. Clone / masuk ke folder project

```bash
git clone https://github.com/Irvan113/renmera.git
cd renmera
```

Jika project sudah ada, cukup:

```bash
cd renmera
git pull origin main
```

### 4. Install dependency

```bash
composer install
npm install
```

### 5. Siapkan environment

```bash
cp .env.example .env
php artisan key:generate
```

### 6. Siapkan database

**MySQL:**

```bash
mysql -u root -e "CREATE DATABASE cinemagear_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Edit `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cinemagear_hub
DB_USERNAME=root
DB_PASSWORD=
```

**SQLite (tanpa server database):**

```bash
touch database/database.sqlite
```

Edit `.env`:

```env
DB_CONNECTION=sqlite
```

### 7. Migrasi dan seed database

```bash
php artisan migrate --seed
```

### 8. Buat symlink storage

```bash
php artisan storage:link
```

Jika muncul error permission:

```bash
chmod -R 775 storage bootstrap/cache
```

### 9. Build frontend dan jalankan

```bash
npm run build
php artisan serve
```

Buka <http://localhost:8000>.

---

## Menjalankan untuk Development

Buka dua terminal di folder project.

Terminal 1:

```bash
php artisan serve
```

Terminal 2:

```bash
npm run dev
```

Akses <http://localhost:8000>.

---

## Cadangan (Backup)

`run-server.bat` membuat cadangan database dan foto satu kali per hari saat server dinyalakan. Letaknya di `storage/app/cadangan`, dan 30 cadangan database terakhir disimpan.

**Pindahkan ke drive lain** dengan mengisi `.env`, karena cadangan di drive yang sama ikut hilang bila drive itu rusak:

```env
BACKUP_PATH=E:/cadangan-renmera
```

```bash
php artisan cadangan:buat        # Buat cadangan sekarang
php artisan cadangan:pulihkan    # Pilih cadangan, lalu kembalikan database dan foto yang hilang
```

Folder cadangan berisi foto KTP peminjam, termasuk yang sudah dihapus dari aplikasi. Jangan taruh di folder yang dibagikan ke orang lain.

---

## Membuka Situs untuk Umum

1. Siapkan hosting dengan PHP 8.2+ (ekstensi `gd` dan `pdo_mysql`), MySQL, dan HTTPS. Arahkan domain ke folder `public`, bukan ke folder utama. Jangan memakai `php artisan serve`.
2. Isi `.env` di hosting:

   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://domain-anda.com
   DB_USERNAME=akun_khusus
   DB_PASSWORD=password_yang_kuat
   BACKUP_PATH=/folder/di/luar/aplikasi
   ```

   Bila hosting memakai proxy atau CDN, isi juga `TRUSTED_PROXIES` dengan alamat IP-nya.
3. Jalankan:

   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan key:generate          # hanya sekali, saat pertama memasang
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize
   ```
4. Pasang cron agar cadangan dibuat tiap malam pukul 02.00:

   ```cron
   * * * * * cd /folder/aplikasi && php artisan schedule:run >> /dev/null 2>&1
   ```
5. Ganti semua password bawaan lewat menu Kelola Admin.
6. Jalankan `php artisan siap:online` dan bereskan semua yang masih `[BELUM]`.
7. Daftarkan `https://domain-anda.com/sitemap.xml` di Google Search Console.

---

## Perintah Berguna

```bash
php artisan foto:kecilkan          # Kecilkan foto lama (foto asli tidak dihapus)
php artisan siap:online            # Periksa kesiapan sebelum situs dibuka untuk umum
php artisan migrate:fresh --seed   # Reset database dan isi ulang data awal
php artisan optimize:clear         # Bersihkan cache config/route/view
```

---

## Troubleshooting

| Masalah | Solusi |
| --- | --- |
| `Vite manifest not found` | Jalankan `npm run build` atau `npm run dev`. |
| `could not find driver` (SQLite) | Aktifkan ekstensi `pdo_sqlite` di `php.ini`. |
| `Unknown database` | Pastikan database sudah dibuat dan `DB_DATABASE` di `.env` benar. |
| `Connection refused` (MySQL) | Pastikan service MySQL berjalan. macOS: `brew services start mysql`. |
| `No application encryption key` | Jalankan `php artisan key:generate`. |
| Foto di bawah 5 MB ditolak | Jalankan server lewat `php artisan serve` atau `run-server.bat`. Di hosting, batas unggah diatur di `public/.user.ini`. |
| Gambar upload tidak tampil | Jalankan `php artisan storage:link`. |
| Ikon tampil sebagai tulisan | Tambahkan nama ikonnya di `config/icons.php`. |
| Error permission di macOS | `chmod -R 775 storage bootstrap/cache`. |