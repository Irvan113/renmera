# CinemaGear Hub - Platform Rental Kamera & Studio Gear

Aplikasi web rental kamera dan peralatan produksi sinematografi profesional berbasis **Laravel 12**, **Inertia.js v2**, dan **Vue 3 (Composition API)** dengan sistem desain *Studio Gear & Cinema Rental* (Tailwind CSS).

---

## 🚀 Fitur Utama

### 1. Modul Publik (Katalog & Pelanggan - Tanpa Login/Registrasi)
- **Persistent Sticky Header**: Logo toko dinamis, Search bar pencarian kamera/lensa/lighting realtime, tombol Keranjang dengan badge counter jumlah alat.
- **Carousel Hero Slider**: Slider promosi dinamis (hingga 10 slide foto).
- **Horizontal Info Notice Banner**: Informasi syarat & ketentuan sewa cepat (cukup KTP/KTM & verifikasi WA).
- **Blok Filter & Urutkan**: Filter kategori interaktif (Kamera, Lensa, Lighting, Audio, Stabilizer, Aksesoris) dan dropdown pengurutan harga/nama.
- **Grid Katalog Barang**: Kartu alat lengkap dengan perbandingan harga sewa 1 Hari (24 Jam) vs Setengah Hari (12 Jam), tombol tambah ke keranjang, dan link ke detail barang.
- **Halaman Detail Barang**: Galeri multi-foto alat (hingga 20 gambar), spesifikasi teknis, harga 24h & 12h, tombol tambah ke keranjang (hanya menambahkan alat tersebut), dan rekomendasi peralatan lainnya.
- **Halaman Isi Keranjang & Checkout WhatsApp**:
  - Daftar alat yang disewa dengan opsi ubah durasi (24 Jam / 12 Jam).
  - Tombol **"Salin Daftar Keranjang"** memicu pop-up **"Berhasil di salin!"**.
  - Seketika disusul pesan modal dialog: **"silahkan hubungi admin untuk melakukan pemesanan"** dengan tombol **[Batal]** dan **[Hubungi]** yang langsung membuka WhatsApp admin dengan draft format pesanan terisi rapi.
- **Global Footer Konsisten**: Nama tempat rental & alamat studio di kiri, Official Partnership berskala fleksibel di tengah, kontak WhatsApp & Instagram di kanan.

---

### 2. Modul Super Admin (Back-Office Operasional - Wajib Login)
- **Autentikasi**: Login Superadmin dengan username dan password khusus.
- **11 Menu Navigasi Sidebar Terstruktur**:
  1. **Dashboard**: Menampilkan metrik utama *Jumlah Barang Sedang Dipinjam* vs *Jumlah Barang Tersedia untuk Dipinjam* di gudang.
  2. **Kelola Katalog**: Multi-image uploader (hingga 20 foto per alat), deskripsi, spesifikasi teknis, harga 24h & 12h, dan stok.
  3. **Kelola Kategori**: Tambah dan hapus kategori peralatan yang otomatis menjadi filter di katalog publik.
  4. **Kelola Carousel, Banner & Logo Toko**:
     - Carousel: Maksimal 10 foto slide, fitur tarik slide secara spesifik dari beranda.
     - Banner: Slot tunggal (1 foto banner horizontal), tombol ganti foto lama secara langsung.
     - Logo Toko: 1 foto logo berlaku ke seluruh bagian website dengan konfirmasi peringatan *"apakah anda yakin untuk mengganti? Foto yang digantikan akan di hapus!"*.
  5. **Kelola Diskon Promosi & Paket Kombo**:
     - Diskon promosi otomatis tampil di detail barang.
     - Paket kombo menggabungkan beberapa alat; otomatis tampil di katalog jika ada paket aktif, dan otomatis tersembunyi jika kosong.
  6. **Kelola Partnership**: Upload logo partner dan follow-up link (maksimal 20 partner; semakin banyak partner, ukuran logo otomatis menyesuaikan mengecil).
  7. **Kelola Data Peminjam**:
     - Seluruh field form wajib diisi: Nama lengkap, No WA, Email, Alamat domisili, Foto Selfie, Foto KTP.
     - Tampilan card memanjang ke samping dan menurun ke bawah (bukan card berjejer menyamping).
     - Otomatis diurutkan dari A ke Z berdasarkan nama peminjam.
     - Paginasi maksimal 10 data per halaman.
  8. **Kelola Booking, Status Peminjaman Alat & Perpanjangan**:
     - Klik sebuah alat -> Buka halaman detail alat (nama alat di judul atas dan daftar customer peminjam di bawahnya).
     - Tambah peminjam baru hanya bisa memilih customer yang sudah ada di Data Peminjam.
     - Peminjam otomatis hilang dari daftar peminjam aktif saat tanggal selesai pinjam tercapai (auto-archive).
     - Klik peminjam -> Form edit perpanjangan tanggal sewa, tombol Simpan, dan tombol Hapus.
  9. **Invoice**: Pembuatan invoice resmi sewa dengan Live Preview interaktif, kalkulasi DP, dan status pelunasan.
  10. **Riwayat Peminjaman**: Tabel arsip permanen menampilkan nama peminjam dan nama alat yang dipinjam.
  11. **Kelola Admin**: Manajemen akun staf admin (username dan password).

---

## 🔑 Kredensial Default Superadmin

- **URL Login**: `/admin/login`
- **Username**: `superadmin`
- **Password**: `password123`

> ⚠️ **Penting:** Segera ganti password default setelah instalasi pertama melalui menu **Kelola Admin**.

---

## 🛠️ Persyaratan Sistem

| Perangkat Lunak | Versi Minimal | Keterangan |
| --- | --- | --- |
| PHP | 8.2+ | Ekstensi: `openssl`, `pdo`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd` |
| Composer | 2.x | Dependency manager PHP |
| Node.js & NPM | 18+ | Untuk build frontend (Vite) |
| MySQL | 8.0+ | Atau gunakan SQLite untuk setup cepat |
| Git | Terbaru | Untuk clone repository |

---

## 🪟 Instalasi di Windows

### 1. Install PHP, Composer, Node.js, dan MySQL

Cara termudah menggunakan **PowerShell** (jalankan sebagai Administrator):

```powershell
# PHP 8.3 (otomatis ditambahkan ke PATH)
winget install --id PHP.PHP.8.3 -e

# Node.js LTS
winget install --id OpenJS.NodeJS.LTS -e

# Git
winget install --id Git.Git -e

# MySQL Server (pilih "Server only" saat installer berjalan)
winget install --id Oracle.MySQL -e
```

Untuk **Composer**, unduh dan jalankan installer dari <https://getcomposer.org/download/>, atau:

```powershell
winget install --id Composer.Composer -e
```

> Jika `php`, `composer`, atau `npm` belum dikenali, tutup lalu buka kembali PowerShell/terminal agar PATH ter-refresh.
>
> Alternatif all-in-one: gunakan **Laragon** (<https://laragon.org>) yang sudah membundel PHP, Composer, MySQL, dan Node.js.

Verifikasi instalasi:

```powershell
php -v
composer -V
node -v
npm -v
```

### 2. Clone Repository

```powershell
git clone https://github.com/Irvan113/renmera.git
cd renmera
```

### 3. Install Dependency Backend

```powershell
composer install
```

### 4. Siapkan File Environment

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

### 5. Siapkan Database

**Opsi A — MySQL (disarankan untuk produksi):**

```powershell
mysql -u root -p -e "CREATE DATABASE cinemagear_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Buka `.env` lalu sesuaikan:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cinemagear_hub
DB_USERNAME=root
DB_PASSWORD=password_mysql_anda
```

**Opsi B — SQLite (paling cepat, tanpa server database):**

```powershell
New-Item -ItemType File -Path database\database.sqlite -Force
```

Buka `.env` lalu pastikan:

```env
DB_CONNECTION=sqlite
```

> Jika menggunakan SQLite, baris `DB_HOST` s/d `DB_PASSWORD` boleh dihapus/dikomentari.

### 6. Migrasi & Seed Data Awal

```powershell
php artisan migrate --seed
```

### 7. Buat Symlink Storage

```powershell
php artisan storage:link
```

> **Windows:** pembuatan symlink bisa gagal jika belum ada izin Administrator. Jalankan PowerShell sebagai Administrator, atau aktifkan **Developer Mode** (Settings → Privacy & Security → For developers). Jika tetap gagal, jalankan `mklink /D public\storage storage\app\public` dari Command Prompt sebagai Administrator.

### 8. Install Dependency Frontend & Build

```powershell
npm install
npm run build
```

### 9. Jalankan Aplikasi

```powershell
php artisan serve
```

Buka <http://localhost:8000> di browser.

---

## 🍎 Instalasi di macOS

### 1. Install Homebrew (jika belum ada)

```bash
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"
```

### 2. Install PHP, Composer, Node.js, dan MySQL

```bash
brew install php composer node mysql git
```

Jalankan service MySQL:

```bash
brew services start mysql
```

Verifikasi instalasi:

```bash
php -v
composer -V
node -v
npm -v
```

### 3. Clone Repository

```bash
git clone https://github.com/Irvan113/renmera.git
cd renmera
```

### 4. Install Dependency Backend

```bash
composer install
```

### 5. Siapkan File Environment

```bash
cp .env.example .env
php artisan key:generate
```

### 6. Siapkan Database

**Opsi A — MySQL (disarankan untuk produksi):**

```bash
mysql -u root -e "CREATE DATABASE cinemagear_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Buka `.env` lalu sesuaikan:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cinemagear_hub
DB_USERNAME=root
DB_PASSWORD=
```

> Jika MySQL dari Homebrew menggunakan password root, isi `DB_PASSWORD` sesuai password tersebut.

**Opsi B — SQLite (paling cepat):**

```bash
touch database/database.sqlite
```

Lalu set di `.env`:

```env
DB_CONNECTION=sqlite
```

### 7. Migrasi & Seed Data Awal

```bash
php artisan migrate --seed
```

### 8. Buat Symlink Storage

```bash
php artisan storage:link
```

### 9. Install Dependency Frontend & Build

```bash
npm install
npm run build
```

### 10. Jalankan Aplikasi

```bash
php artisan serve
```

Buka <http://localhost:8000> di browser.

---

## 💻 Menjalankan untuk Development (Harian)

Buka **dua terminal** di folder project:

**Terminal 1 — Laravel:**

```bash
php artisan serve
```

**Terminal 2 — Vite (hot reload):**

```bash
npm run dev
```

Akses aplikasi di <http://localhost:8000>. Setiap perubahan file Vue/CSS akan langsung ter-reload.

> Di Windows, Anda juga bisa memakai `run-dev.bat` (jalankan server Laravel + Vite sekaligus). Sesuaikan path PHP pada file tersebut jika lokasi instalasi PHP Anda berbeda.

### Perintah Berguna

```bash
php artisan migrate:fresh --seed   # Reset database + isi ulang data contoh
php artisan optimize:clear         # Bersihkan cache config/route/view
npm run build                      # Build frontend untuk produksi
```

---

## 🔐 Konfigurasi Tambahan

- **Nama toko, logo, banner, carousel, dan kontak** diatur dari halaman admin (bukan dari file `.env`).
- **Upload gambar** disimpan di `storage/app/public` dan diakses melalui `public/storage`.
- Folder `storage/app/public` **tidak diikutsertakan di Git**, jadi foto upload tidak akan terbawa saat clone. Upload ulang melalui admin setelah instalasi.

---

## 🧰 Troubleshooting

| Masalah | Solusi |
| --- | --- |
| `Vite manifest not found` | Jalankan `npm run build`, atau jalankan `npm run dev` bersamaan dengan `php artisan serve`. |
| `could not find driver` (SQLite) | Aktifkan ekstensi `pdo_sqlite` di `php.ini`. |
| `SQLSTATE[HY000] [1049] Unknown database` | Pastikan database `cinemagear_hub` sudah dibuat dan `DB_DATABASE` di `.env` benar. |
| `SQLSTATE[HY000] [2002] Connection refused` | Pastikan service MySQL berjalan (`brew services start mysql` di macOS, atau cek Services di Windows). |
| `No application encryption key has been specified` | Jalankan `php artisan key:generate`. |
| Gambar upload tidak tampil | Jalankan `php artisan storage:link` lalu cek folder `public/storage`. |
| Error permission di macOS | `chmod -R 775 storage bootstrap/cache`. |
| Tampilan/route masih lama setelah edit | `php artisan optimize:clear` lalu refresh browser. |

---

## 📄 Lisensi

Project ini menggunakan lisensi [MIT](https://opensource.org/licenses/MIT).