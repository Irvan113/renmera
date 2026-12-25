<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Carousel;
use App\Models\Banner;
use App\Models\ShopSetting;
use App\Models\Partnership;
use App\Models\Promotion;
use App\Models\ComboPackage;
use App\Models\Borrower;
use App\Models\Rental;
use App\Models\Invoice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seeder ini mengosongkan beberapa tabel dan mengembalikan password bawaan,
        // jadi hanya berjalan pada database yang masih kosong.
        if (User::exists() || Product::exists() || Borrower::exists() || Rental::exists() || Invoice::exists()) {
            $this->command?->warn('Database sudah berisi data, jadi data awal tidak diisi ulang.');
            $this->command?->warn('Untuk menghapus SEMUA data dan mulai dari awal: php artisan migrate:fresh --seed');

            return;
        }

        // Matikan pengecekan foreign key sementara agar TRUNCATE tidak gagal
        // pada tabel yang direferensikan (mis. borrowers <- rentals/invoices).
        Schema::disableForeignKeyConstraints();

        // 1. Akun Super Admin & Admin. Password acak, karena kode ini bisa dibaca umum.
        $password = Str::password(14, symbols: false).'a1#';
        $this->command?->warn("Password awal akun superadmin dan adminops: {$password}");
        $this->command?->warn('Catat sekarang, lalu ganti lewat menu Kelola Admin.');

        User::updateOrCreate(
            ['username' => 'superadmin'],
            [
                'name' => 'Superadmin CinemaGear',
                'email' => 'superadmin@cinemagear.id',
                'password' => Hash::make($password),
                'role' => 'superadmin',
            ]
        );

        User::updateOrCreate(
            ['username' => 'adminops'],
            [
                'name' => 'Arga Wicaksono',
                'email' => 'arga.ops@cinemagear.id',
                'password' => Hash::make($password),
                'role' => 'admin',
            ]
        );

        // 2. Shop Settings Global (Terkoneksi ke local storage)
        $settings = [
            'shop_name' => 'CinemaGear Hub',
            'shop_tagline' => 'Studio Rental • Jakarta Selatan',
            'logo_url' => $this->sampleImage('/storage/brand/logo.svg', ''),
            'whatsapp_number' => '6281234567890',
            'phone_number' => '+62 812-3456-7890',
            'instagram_account' => '@cinemagear.rental',
            'address' => 'Jl. Kemang Timur No. 42B, Bangka, Mampang Prapatan, Jakarta Selatan 12730',
            'contact_person' => '6281234567890',
            'operational_hours' => 'Senin - Minggu (08:00 - 21:00 WIB)',
            'shop_description' => 'Pusat penyewaan kamera sinema, lensa bioskop, lighting profesional & grip gear terkalibrasi di Jakarta.',
        ];
        foreach ($settings as $key => $val) {
            ShopSetting::updateOrCreate(['key' => $key], ['value' => $val]);
        }

        // 3. Kategori Peralatan
        $categoriesData = [
            ['name' => 'Kamera', 'slug' => 'kamera', 'icon' => 'photo_camera', 'description' => 'Cinema & Mirrorless', 'sort_order' => 1],
            ['name' => 'Lensa', 'slug' => 'lensa', 'icon' => 'camera', 'description' => 'Prime, Zoom & Cine Glass', 'sort_order' => 2],
            ['name' => 'Lighting', 'slug' => 'lighting', 'icon' => 'wb_incandescent', 'description' => 'COB, Tube & Softbox', 'sort_order' => 3],
            ['name' => 'Audio', 'slug' => 'audio', 'icon' => 'mic', 'description' => 'Wireless, Shotgun & Recorder', 'sort_order' => 4],
            ['name' => 'Stabilizer', 'slug' => 'stabilizer', 'icon' => 'videocam', 'description' => 'Gimbal, Tripod & Rigging', 'sort_order' => 5],
            ['name' => 'Aksesoris', 'slug' => 'aksesoris', 'icon' => 'tune', 'description' => 'Monitor, Cage & Wireless Video', 'sort_order' => 6],
        ];

        $categories = [];
        foreach ($categoriesData as $c) {
            $categories[$c['slug']] = Category::updateOrCreate(['slug' => $c['slug']], $c);
        }

        // 4. Produk & Multi-Image Galeri
        $cam = $categories['kamera'];
        $len = $categories['lensa'];
        $lig = $categories['lighting'];
        $aud = $categories['audio'];
        $stb = $categories['stabilizer'];

        // Produk 1: Sony Alpha A7 IV
        $p1 = Product::updateOrCreate(
            ['slug' => 'sony-alpha-a7-iv'],
            [
                'category_id' => $cam->id,
                'name' => 'Sony Alpha A7 IV (Body Only)',
                'brand' => 'Sony',
                'model_code' => 'CG-CAM-A7M4',
                'specifications' => "Sensor: 33MP Full-Frame Exmor R CMOS\nVideo: 4K 60p 10-Bit 4:2:2 All-Intra\nDynamic Range: 15+ Stops S-Cinetone / S-Log3\nMount: Sony E-Mount\nISO Range: 100 - 51,200 (Exp 204,800)\nStabilisasi: 5-Axis In-Body Image Stabilization (5.5 stops)\nSlot Media: Dual CFexpress Type A / SD UHS-II",
                'description' => 'Kamera all-rounder standar industri periklanan, short movie, dan dokumenter. Menghadirkan reproduksi warna S-Cinetone yang natural dan autofokus realtime tracking tercepat di kelasnya. Unit selalu melewati pembersihan sensor standar bioskop sebelum serah terima.',
                'price_full_day' => 350000,
                'price_half_day' => 220000,
                'total_stock' => 5,
                'is_available' => true,
            ]
        );

        ProductImage::where('product_id', $p1->id)->delete();
        ProductImage::create([
            'product_id' => $p1->id,
            'image_path' => $this->sampleImage('/storage/products/sony-alpha-a7-iv-1.jpg'),
            'caption' => 'Foto Depan Unit',
            'is_primary' => true,
            'sort_order' => 1,
        ]);
        ProductImage::create([
            'product_id' => $p1->id,
            'image_path' => $this->sampleImage('/storage/products/sony-alpha-a7-iv-2.jpg'),
            'caption' => 'Sensor Exposure Bersih',
            'is_primary' => false,
            'sort_order' => 2,
        ]);

        // Produk 2: Sony FX3 Cinema Line
        $p2 = Product::updateOrCreate(
            ['slug' => 'sony-fx3-cinema-line'],
            [
                'category_id' => $cam->id,
                'name' => 'Sony FX3 Cinema Line Full-Frame Rig',
                'brand' => 'Sony',
                'model_code' => 'CG-CAM-FX3',
                'specifications' => "Sensor: 12.1MP Full-Frame Back-Illuminated\nVideo: 4K 120fps High Frame Rate\nAudio: XLR Top Handle Included\nCooling: Internal Active Cooling Fan (No Overheating)\nMount: Sony E-Mount\nDual Native Base ISO: 800 & 12,800",
                'description' => 'Kamera cinema flagship pilihan indie filmmakers dan video komersial. Sudah include top handle audio XLR, cage Tilta, baterai cadangan 3x, dan memori CFexpress Tough 160GB.',
                'price_full_day' => 650000,
                'price_half_day' => 450000,
                'total_stock' => 3,
                'is_available' => true,
            ]
        );
        ProductImage::where('product_id', $p2->id)->delete();
        ProductImage::create([
            'product_id' => $p2->id,
            'image_path' => $this->sampleImage('/storage/products/sony-fx3-cinema-line-3.jpg'),
            'caption' => 'Cinema Rig FX3',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        // Produk 3: Sony FE 24-70mm f/2.8 GM II
        $p3 = Product::updateOrCreate(
            ['slug' => 'sony-fe-24-70mm-f2-8-gm-ii'],
            [
                'category_id' => $len->id,
                'name' => 'Sony FE 24-70mm f/2.8 GM II',
                'brand' => 'Sony G-Master',
                'model_code' => 'CG-LEN-2470GM2',
                'specifications' => "Focal Length: 24-70mm\nAperture: f/2.8 Constant Circular 11-Blade\nWeight: 695g (22% lighter than Mk 1)\nFocus: 4 XD Linear Motors\nFilter Thread: 82mm",
                'description' => 'Lensa zoom standar terbaik dengan ketajaman kristal dari tengah hingga sudut edge. Sangat responsif untuk video tracking dengan de-click aperture ring.',
                'price_full_day' => 250000,
                'price_half_day' => 160000,
                'total_stock' => 4,
                'is_available' => true,
            ]
        );
        ProductImage::where('product_id', $p3->id)->delete();
        ProductImage::create([
            'product_id' => $p3->id,
            'image_path' => $this->sampleImage('/storage/products/sony-fe-24-70mm-f2-8-gm-ii-4.jpg'),
            'caption' => 'Sony 24-70 GM II Studio Shot',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        // Produk 4: Aputure Light Storm 300d II
        $p4 = Product::updateOrCreate(
            ['slug' => 'aputure-light-storm-300d-ii'],
            [
                'category_id' => $lig->id,
                'name' => 'Aputure LS 300d II + Light Dome 150cm',
                'brand' => 'Aputure',
                'model_code' => 'CG-LIG-300D2',
                'specifications' => "Output: 55,000 Lux @ 0.5m with Fresnel 2X\nColor Temp: 5500K Daylight\nCRI/TLCI: 96+\nMount: Standard Bowens S-Mount\nWireless: Sidus Link App Control / 2.4GHz Remote",
                'description' => 'Pilihan utama pencahayaan komersial dan drama. Termasuk ballast kontroler pintar, kabel tahan banting, tas padded, softbox Light Dome 150cm dan C-stand heavy duty.',
                'price_full_day' => 300000,
                'price_half_day' => 200000,
                'total_stock' => 3,
                'is_available' => true,
            ]
        );
        ProductImage::where('product_id', $p4->id)->delete();
        ProductImage::create([
            'product_id' => $p4->id,
            'image_path' => $this->sampleImage('/storage/products/aputure-light-storm-300d-ii-5.jpg'),
            'caption' => 'Aputure Rig Lighting',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        // Produk 5: DJI RS3 Pro Gimbal Combo
        $p5 = Product::updateOrCreate(
            ['slug' => 'dji-rs3-pro-combo'],
            [
                'category_id' => $stb->id,
                'name' => 'DJI RS 3 Pro Gimbal Stabilizer Combo',
                'brand' => 'DJI',
                'model_code' => 'CG-STB-RS3P',
                'specifications' => "Payload Capacity: 4.5kg (Carbon Fiber Arms)\nAutomated Axis Locks: Yes\nLiDAR Range Finder Support: Yes\nScreen: 1.8-inch OLED Full-Color Touchscreen",
                'description' => 'Stabilizer kamera cinema profesional. Sanggup menopang rig FX3 / FX6 dengan lensa zoom. Dilengkapi focus motor, RavenEye transmission, dan brief handle.',
                'price_full_day' => 280000,
                'price_half_day' => 180000,
                'total_stock' => 2,
                'is_available' => true,
            ]
        );
        ProductImage::where('product_id', $p5->id)->delete();
        ProductImage::create([
            'product_id' => $p5->id,
            'image_path' => $this->sampleImage('/storage/products/dji-rs3-pro-combo-6.jpg'),
            'caption' => 'DJI RS3 Pro Rig',
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        // 5. Carousel Hero Slider (Maks 10)
        Carousel::truncate();
        Carousel::create([
            'title' => 'Paket Hemat Indie Film: Sony FX3 Cinema Line + G-Master Lens Kit',
            'subtitle' => 'Diskon Sewa 25% Akhir Pekan. Termasuk top handle audio XLR, cage Tilta, baterai cadangan 3x, dan memori CFexpress Tough 160GB.',
            'badge_text' => 'Promo Spesial Weekend',
            'image_path' => $this->sampleImage('/storage/carousels/slide-1.jpg'),
            'button_text' => 'Klaim Promo Sekarang',
            'target_url' => '/katalog?kategori=kamera',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Carousel::create([
            'title' => 'Lighting Commercial Bundle: Aputure 300d II + Light Dome 150cm',
            'subtitle' => 'Pilihan tepat untuk iklan TVC dan video klip dengan output 55000 Lux Daylight seimbang. Termasuk C-stand heavy duty.',
            'badge_text' => 'Lighting Commercial Bundle',
            'image_path' => $this->sampleImage('/storage/carousels/slide-2.jpg'),
            'button_text' => 'Cek Jadwal Unit',
            'target_url' => '/katalog?kategori=lighting',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        // 6. Banner Horizontal (Slot Tunggal 1 Foto)
        Banner::truncate();
        if ($bannerImage = $this->sampleImage('/storage/banners/banner-main.jpg', '')) {
            Banner::create([
                'title' => 'Syarat & Ketentuan Sewa Cepat: Cukup KTP/KTM Asli & Verifikasi WA 5 Menit',
                'subtitle' => 'Diskon Mahasiswa & Komunitas Film 10% Setiap Hari • Tanpa deposit rumit untuk akun terverifikasi',
                'image_path' => $bannerImage,
                'button_text' => 'Verifikasi Instan via WA',
                'button_url' => 'https://wa.me/6281234567890',
                'is_active' => true,
            ]);
        }

        // 7. Partnerships (Maks 20 - Local SVG Logos)
        Partnership::truncate();
        $partners = [
            ['name' => 'Sony Cinema Line', 'logo_path' => $this->sampleImage('/storage/partnerships/sony-cinema-line.svg'), 'target_url' => 'https://sony.com'],
            ['name' => 'Canon Cinema EOS', 'logo_path' => $this->sampleImage('/storage/partnerships/canon-cinema-eos.svg'), 'target_url' => 'https://canon.com'],
            ['name' => 'RED Digital Cinema', 'logo_path' => $this->sampleImage('/storage/partnerships/red-digital-cinema.svg'), 'target_url' => 'https://red.com'],
            ['name' => 'Aputure Lighting', 'logo_path' => $this->sampleImage('/storage/partnerships/aputure-lighting.svg'), 'target_url' => 'https://aputure.com'],
            ['name' => 'DJI Enterprise', 'logo_path' => $this->sampleImage('/storage/partnerships/dji-enterprise.svg'), 'target_url' => 'https://dji.com'],
            ['name' => 'Tilta Armament', 'logo_path' => $this->sampleImage('/storage/partnerships/tilta-armament.svg'), 'target_url' => 'https://tilta.com'],
            ['name' => 'Rode Microphones', 'logo_path' => $this->sampleImage('/storage/partnerships/rode-microphones.svg'), 'target_url' => 'https://rode.com'],
            ['name' => 'Nanlite Studio', 'logo_path' => $this->sampleImage('/storage/partnerships/nanlite-studio.svg'), 'target_url' => 'https://nanlite.com'],
        ];
        foreach ($partners as $idx => $p) {
            $p['sort_order'] = $idx + 1;
            Partnership::create($p);
        }

        // 8. Diskon Promosi & Paket Kombo
        Promotion::truncate();
        Promotion::create([
            'title' => 'Diskon Weekend Creator 20%',
            'description' => 'Diskon 20% otomatis untuk seluruh paket body Sony dan lensa G-Master pada sewa Sabtu-Minggu.',
            'discount_percentage' => 20,
            'is_active' => true,
            'valid_from' => now()->startOfDay(),
            'valid_until' => now()->addDays(30),
        ]);

        ComboPackage::truncate();
        ComboPackage::create([
            'name' => 'Paket Indie Film Pro (Sony FX3 + 24-70 GM II + RS3 Pro)',
            'badge' => 'Hemat Rp 280.000',
            'description' => 'Paket sinema lengkap siap pakai untuk produksi film pendek, video klip, dan iklan. Termasuk cage Tilta, wireless follow focus, dan 4x baterai cadangan.',
            'price' => 900000,
            'product_ids' => [$p2->id, $p3->id, $p5->id],
            'image_path' => $this->sampleImage('/storage/combos/combo-1.jpg'),
            'is_active' => true,
        ]);

        // 9. Data Peminjam (Wajib: Nama, No WA, Alamat, Email, Selfie, KTP)
        // Bersihkan dulu tabel anak (invoices, rentals) sebelum borrowers agar aman.
        Invoice::truncate();
        Rental::truncate();
        Borrower::truncate();
        $borrowersData = [
            [
                'name' => 'Aditya Pratama',
                'whatsapp_number' => '081299887711',
                'email' => 'aditya.pratama@filmcrew.id',
                'address' => 'Kemang Timur No. 12, RT 04/RW 03, Mampang Prapatan, Jakarta Selatan 12730',
                'selfie_path' => $this->sampleImage('/storage/borrowers/selfie-aditya-pratama.jpg', '/images/placeholder-avatar.svg'),
                'ktp_path' => $this->sampleImage('/storage/borrowers/ktp-aditya-pratama.jpg', '/images/placeholder-avatar.svg'),
                'completed_rentals_count' => 4,
            ],
            [
                'name' => 'Budi Santoso',
                'whatsapp_number' => '081311223344',
                'email' => 'budi.santoso.dp@gmail.com',
                'address' => 'Jl. Tebet Barat Dalam Raya No. 45, Tebet, Jakarta Selatan 12810',
                'selfie_path' => $this->sampleImage('/storage/borrowers/selfie-budi-santoso.jpg', '/images/placeholder-avatar.svg'),
                'ktp_path' => $this->sampleImage('/storage/borrowers/ktp-budi-santoso.jpg', '/images/placeholder-avatar.svg'),
                'completed_rentals_count' => 9,
            ],
            [
                'name' => 'Citra Kirana',
                'whatsapp_number' => '081744556677',
                'email' => 'citra.kirana@framehouse.co',
                'address' => 'Bintaro Sektor 7, Discovery Cielo No. B-18, Tangerang Selatan 15224',
                'selfie_path' => $this->sampleImage('/storage/borrowers/selfie-citra-kirana.jpg', '/images/placeholder-avatar.svg'),
                'ktp_path' => $this->sampleImage('/storage/borrowers/ktp-citra-kirana.jpg', '/images/placeholder-avatar.svg'),
                'completed_rentals_count' => 2,
            ],
            [
                'name' => 'Dian Sastro',
                'whatsapp_number' => '081890901234',
                'email' => 'dian.sastrowardoyo@lumina.id',
                'address' => 'Apartemen Senopati Suites Tower 2 Lt. 14, Senayan, Kebayoran Baru, Jakarta Selatan',
                'selfie_path' => $this->sampleImage('/storage/borrowers/selfie-dian-sastro.jpg', '/images/placeholder-avatar.svg'),
                'ktp_path' => $this->sampleImage('/storage/borrowers/ktp-dian-sastro.jpg', '/images/placeholder-avatar.svg'),
                'completed_rentals_count' => 7,
            ],
            [
                'name' => 'Eko Prasetyo',
                'whatsapp_number' => '085298765432',
                'email' => 'eko.prasetyo.audio@gmail.com',
                'address' => 'Jl. Margonda Raya No. 102, RT 02/RW 08, Beji, Kota Depok, Jawa Barat 16424',
                'selfie_path' => $this->sampleImage('/storage/borrowers/selfie-eko-prasetyo.jpg', '/images/placeholder-avatar.svg'),
                'ktp_path' => $this->sampleImage('/storage/borrowers/ktp-eko-prasetyo.jpg', '/images/placeholder-avatar.svg'),
                'completed_rentals_count' => 3,
            ]
        ];

        $borrowers = [];
        foreach ($borrowersData as $b) {
            $borrowers[] = Borrower::create($b);
        }

        // 10. Rental / Peminjaman Aktif
        $r1 = Rental::create([
            'product_id' => $p1->id,
            'borrower_id' => $borrowers[0]->id, // Aditya Pratama
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(2),
            'duration_type' => '24_jam',
            'rental_fee' => 700000,
            'status' => 'active',
            'notes' => 'Commercial shooting di Jagorawi, include cage dan strap.',
        ]);

        $r2 = Rental::create([
            'product_id' => $p2->id,
            'borrower_id' => $borrowers[1]->id, // Budi Santoso
            'start_date' => now()->subDays(2),
            'end_date' => now()->addDay(),
            'duration_type' => '24_jam',
            'rental_fee' => 1950000,
            'status' => 'active',
            'notes' => 'Indie film project Day 1-3.',
        ]);

        // Riwayat Sewa Selesai (Arsip)
        Rental::create([
            'product_id' => $p3->id,
            'borrower_id' => $borrowers[2]->id, // Citra Kirana
            'start_date' => now()->subDays(10),
            'end_date' => now()->subDays(8),
            'duration_type' => '24_jam',
            'rental_fee' => 500000,
            'status' => 'completed',
            'notes' => 'Pengembalian tepat waktu, unit bersih.',
        ]);

        // 11. Sample Invoice
        Invoice::create([
            'invoice_number' => 'INV/2026/10/CG-0012',
            'borrower_id' => $borrowers[0]->id,
            'rental_id' => $r1->id,
            'items' => [
                ['name' => 'Sony Alpha A7 IV (Body Only)', 'duration' => '2 Hari (48 Jam)', 'price' => 350000, 'qty' => 1, 'subtotal' => 700000],
                ['name' => 'Asuransi & Sensor QC', 'duration' => '-', 'price' => 0, 'qty' => 1, 'subtotal' => 0],
            ],
            'subtotal' => 700000,
            'discount' => 50000,
            'total_amount' => 650000,
            'down_payment' => 300000,
            'balance_due' => 350000,
            'payment_status' => 'down_payment',
            'invoice_date' => now()->subDay()->toDateString(),
            'due_date' => now()->addDays(2)->toDateString(),
            'notes' => 'Pelunasan dilakukan saat serah-terima pengembalian unit di Hub Kemang.',
        ]);

        // Aktifkan kembali pengecekan foreign key setelah seeding selesai.
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Foto contoh tidak ikut di repo. Bila berkasnya tidak ada di komputer ini,
     * dipakai gambar pengganti dari public/images.
     */
    private function sampleImage(string $url, string $fallback = '/images/placeholder-camera.svg'): string
    {
        return Storage::disk('public')->exists(Str::after($url, '/storage/')) ? $url : $fallback;
    }
}
