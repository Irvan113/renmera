# AGENTS.md — CinemaGear Hub (`cinemagear/camera-rental`)

## 1. Tech Stack & Struktur Inti
- **Backend:** PHP 8.2+, Laravel 12, MySQL (`DB_CONNECTION=mysql`), Storage disk `public` (`public/storage/`).
- **Frontend:** Inertia.js v2 (`@inertiajs/vue3`), Vue 3 (`<script setup>`), Tailwind CSS v3, Vite 6.
- **Routing & Shared Props:** Semua rute di `routes/web.php` (tanpa REST API terpisah; pakai `router` / `useForm` Inertia). `HandleInertiaRequests.php` membagikan `auth.user`, `shop`, dan `flash`.

## 2. ATURAN WAJIB: UI/UX FREEZE (Kunci Tampilan)
- **Dilarang Mengubah UI/UX yang Sudah Jadi:** Jangan ubah tata letak, class Tailwind, palet warna, tipografi, animasi, modal, maupun struktur `CatalogLayout.vue` dan 11 urutan menu sidebar `AdminLayout.vue` kecuali diminta secara eksplisit oleh user.
- **Perbaikan Bug = Minimal Diff:** Saat memperbaiki bug backend (middleware, validasi, stok, invoice, storage cleanup), pertahankan bentuk dan nama JSON/Inertia props yang sudah diterima halaman Vue agar tampilan tidak rusak.
- **Jika Menyentuh Vue:** Hanya ubah logika script/binding data yang rusak (misal merender prop `promotions` yang sudah dikirim ke `Show.vue`) dengan mengikuti gaya komponen eksisting.

## 3. Batasan Domain & Aturan Data
- **Publik (Tanpa Auth):**
  - `/` & `/katalog`: `CarouselSlider` (maks 10), `BannerNotice` (1 banner), `ComboPackage` (hanya tampil jika aktif & `product_ids` tidak kosong), `FilterBar`, grid `ProductCard`.
  - `/katalog/{slug}`: Galeri maks 20 foto, harga `24_jam` vs `12_jam`, kalkulasi/tampilan `promotions` aktif, rekomendasi alat.
  - `/keranjang`: 100% `localStorage` (`cinemagear_cart_items`) via `Composables/useCart.js` + `WhatsAppModal.vue`.
- **Admin (`/admin/*` - Wajib `auth` + `superadmin`):**
  - `SuperAdminMiddleware` wajib memverifikasi role user secara ketat (`$request->user()?->role === 'superadmin'` atau pemisahan akses role sesuai skema DB).
  - Upload gambar (`GearCatalogController`, `MediaCmsController`, `PartnershipController`, `BorrowerController`): Wajib validasi `image|mimes:jpg,jpeg,png,webp` dan **wajib menghapus file fisik lama** di `Storage::disk('public')` saat data diubah/dihapus.
  - Booking (`BookingController`): Wajib cek ketersediaan stok (`total_stock` vs rental aktif pada rentang tanggal) sebelum menyimpan agar tidak overbooking, bungkus dengan `DB::transaction()`.
  - Invoice (`InvoiceController`): Penomoran `invoice_number` harus aman dari duplikat setelah penghapusan (gunakan `DB::transaction()` + nomor urut berbasis ID/tanggal/ULID, bukan `Invoice::count() + 1`).

## 4. Protokol Eksekusi OpenCode (Hemat Token)
- **Dilarang Menimpa `AGENTS.md`:** Jangan hapus atau timpa file ini.
- **Batch Read & Write:** Baca seluruh file target dalam 1 putaran sebelum mengedit, lalu tulis perubahan sekaligus.
- **Build 1x di Akhir:** Jalankan `npm run build` **hanya 1 kali** di akhir sesi jika ada file `resources/js/` yang diubah.
- **Tanpa Browser Otomatis:** Jangan gunakan Playwright/browser MCP; berikan checklist pengujian manual singkat kepada user di akhir tugas.