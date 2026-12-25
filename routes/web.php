<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingConflictController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\BorrowerController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExtensionController;
use App\Http\Controllers\Admin\GearCatalogController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\MediaCmsController;
use App\Http\Controllers\Admin\PartnershipController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\RentalHistoryController;
use App\Http\Controllers\Admin\RentalStatusController;
use App\Http\Controllers\Admin\ShopInfoController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ALUR CUSTOMER DAN KATALOG (Publik - Tanpa Login/Sign Up)
|--------------------------------------------------------------------------
*/
Route::get('/', [CatalogController::class, 'index'])->name('catalog.home');
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/katalog/{slug}', [CatalogController::class, 'show'])->name('catalog.show');
Route::get('/keranjang', [CatalogController::class, 'cart'])->name('catalog.cart');
Route::get('/keranjang/stok', [CartController::class, 'stock'])->name('catalog.cart.stock');
Route::post('/keranjang/cetak', [CartController::class, 'print'])->name('catalog.cart.pdf');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

/*
|--------------------------------------------------------------------------
| ALUR SUPER ADMIN (Back-Office & Operasional - Wajib Login)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    // Auth routes
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    /*
    |----------------------------------------------------------------------
    | Halaman operasional harian (Admin & Superadmin)
    | SRS 4.1.2: katalog, peminjam, booking, invoice, riwayat.
    |----------------------------------------------------------------------
    */
    Route::middleware(['auth', 'private-page'])->group(function () {
        // 1. Dashboard Utama
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // 2. Kelola Katalog (Upload Gambar maks 20, Deskripsi, Harga)
        Route::resource('katalog', GearCatalogController::class)
            ->parameters(['katalog' => 'product'])
            ->names('catalog');
        Route::delete('katalog/images/{image}', [GearCatalogController::class, 'deleteImage'])->name('catalog.image.delete');

        // 3. Kelola Kategori (Tambah & Hapus Kategori Filter)
        Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
        Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // 7. Kelola Data Peminjam (Wajib Selfie, KTP, Card Horizontal, A-Z, Pagination 10)
        Route::get('peminjam/{borrower}/foto/{type}', [BorrowerController::class, 'photo'])
            ->whereIn('type', ['selfie', 'ktp'])
            ->name('borrowers.photo');
        Route::resource('peminjam', BorrowerController::class)
            ->parameters(['peminjam' => 'borrower'])
            ->except(['create', 'edit'])
            ->names('borrowers');

        // 8. Kelola Booking, Status Peminjaman Alat dan Perpanjangan Peminjaman
        Route::get('/status-alat', [RentalStatusController::class, 'index'])->name('rentalStatus.index');
        Route::get('/booking', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/booking/create', [BookingController::class, 'create'])->name('bookings.create');
        Route::get('/booking/availability', [BookingController::class, 'availability'])->name('bookings.availability');
        Route::post('/booking/batch', [BookingController::class, 'storeBatch'])->name('bookings.batch.store');
        Route::get('/booking/batch/{code}', [BookingController::class, 'showBatch'])->name('bookings.batch');
        Route::post('/booking/batch/{code}/approve', [BookingController::class, 'approveBatch'])->name('bookings.batch.approve');
        Route::post('/booking/batch/{code}/reject', [BookingController::class, 'rejectBatch'])->name('bookings.batch.reject');
        Route::get('/booking/gear/{product}', [BookingController::class, 'showGear'])->name('bookings.showGear');
        Route::post('/booking/gear/{product}/borrower', [BookingController::class, 'storeBorrowerToGear'])->name('bookings.storeBorrower');
        Route::put('/booking/rental/{rental}/gear', [BookingController::class, 'changeGear'])->name('bookings.changeGear');
        Route::put('/booking/rental/{rental}', [BookingController::class, 'updateBooking'])->name('bookings.updateBooking');
        Route::post('/booking/rental/{rental}/approve', [BookingController::class, 'approve'])->name('bookings.approve');
        Route::post('/booking/rental/{rental}/reject', [BookingController::class, 'reject'])->name('bookings.reject');
        Route::delete('/booking/rental/{rental}', [BookingController::class, 'destroyBooking'])->name('bookings.destroyBooking');

        // 8b. Perpanjangan Peminjaman (SRS RNM-009)
        Route::post('/booking/rental/{rental}/extension', [ExtensionController::class, 'store'])->name('bookings.extension.store');
        Route::post('/booking/extension/{extension}/approve', [ExtensionController::class, 'approve'])->name('bookings.extension.approve');
        Route::post('/booking/extension/{extension}/reject', [ExtensionController::class, 'reject'])->name('bookings.extension.reject');

        // 9. Invoice (Live Preview)
        Route::get('/invoice', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::post('/invoice', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::get('/invoice/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/invoice/{invoice}/pdf', [InvoiceController::class, 'download'])->name('invoices.pdf');
        Route::put('/invoice/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
        Route::delete('/invoice/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');

        // 10. Riwayat Peminjaman (Arsip)
        Route::get('/riwayat-peminjaman', [RentalHistoryController::class, 'index'])->name('history.index');
        Route::get('/riwayat-peminjaman/{rental}', [RentalHistoryController::class, 'show'])->name('history.show');
    });

    /*
    |----------------------------------------------------------------------
    | Halaman khusus Superadmin
    | SRS 4.1.3 & 6.1-f-6: konten toko dan kelola akun admin hanya Superadmin.
    |----------------------------------------------------------------------
    */
    Route::middleware(['auth', 'superadmin', 'private-page'])->group(function () {
        // 4. Kelola Carousel, Banner dan Logo Toko
        Route::get('/media', [MediaCmsController::class, 'index'])->name('media.index');
        Route::post('/media/carousel', [MediaCmsController::class, 'storeCarousel'])->name('media.carousel.store');
        Route::put('/media/carousel/{carousel}', [MediaCmsController::class, 'updateCarousel'])->name('media.carousel.update');
        Route::post('/media/carousel/{carousel}/toggle', [MediaCmsController::class, 'toggleCarousel'])->name('media.carousel.toggle');
        Route::delete('/media/carousel/{carousel}', [MediaCmsController::class, 'destroyCarousel'])->name('media.carousel.destroy');
        Route::post('/media/banner', [MediaCmsController::class, 'updateBanner'])->name('media.banner.update');
        Route::delete('/media/banner', [MediaCmsController::class, 'destroyBanner'])->name('media.banner.destroy');
        Route::post('/media/logo', [MediaCmsController::class, 'updateLogo'])->name('media.logo.update');

        // 4b. Laporan booking bentrok (SRS 6.1-i-6)
        Route::get('/laporan-bentrok', [BookingConflictController::class, 'index'])->name('conflicts.index');
        Route::post('/laporan-bentrok/{conflict}/selesai', [BookingConflictController::class, 'resolve'])->name('conflicts.resolve');

        // 5. Kelola Diskon Promosi & Paket Kombo
        Route::get('/diskon-promosi', [PromotionController::class, 'index'])->name('promotions.index');
        Route::post('/diskon-promosi/discount', [PromotionController::class, 'storeDiscount'])->name('promotions.discount.store');
        Route::put('/diskon-promosi/discount/{promotion}', [PromotionController::class, 'updateDiscount'])->name('promotions.discount.update');
        Route::post('/diskon-promosi/discount/{promotion}/toggle', [PromotionController::class, 'toggleDiscount'])->name('promotions.discount.toggle');
        Route::delete('/diskon-promosi/discount/{promotion}', [PromotionController::class, 'destroyDiscount'])->name('promotions.discount.destroy');
        Route::post('/diskon-promosi/combo', [PromotionController::class, 'storeCombo'])->name('promotions.combo.store');
        Route::post('/diskon-promosi/combo/{combo}/toggle', [PromotionController::class, 'toggleCombo'])->name('promotions.combo.toggle');
        Route::delete('/diskon-promosi/combo/{combo}', [PromotionController::class, 'destroyCombo'])->name('promotions.combo.destroy');

        // 6. Kelola Partnership (Maks 20 logo + link)
        Route::get('/partnership', [PartnershipController::class, 'index'])->name('partnerships.index');
        Route::post('/partnership', [PartnershipController::class, 'store'])->name('partnerships.store');
        Route::put('/partnership/{partnership}', [PartnershipController::class, 'update'])->name('partnerships.update');
        Route::delete('/partnership/{partnership}', [PartnershipController::class, 'destroy'])->name('partnerships.destroy');

        // 10b. Kelola Info Toko (Kontak, Instagram, Alamat, Jam Operasional)
        Route::get('/info-toko', [ShopInfoController::class, 'index'])->name('shopinfo.index');
        Route::post('/info-toko', [ShopInfoController::class, 'update'])->name('shopinfo.update');

        // 11. Kelola Admin
        Route::get('/kelola-admin', [AdminUserController::class, 'index'])->name('admins.index');
        Route::post('/kelola-admin', [AdminUserController::class, 'store'])->name('admins.store');
        Route::put('/kelola-admin/{user}', [AdminUserController::class, 'update'])->name('admins.update');
        Route::delete('/kelola-admin/{user}', [AdminUserController::class, 'destroy'])->name('admins.destroy');
    });
});
