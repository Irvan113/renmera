<template>
  <CatalogLayout :partnerships="partnerships">
    <Head title="Keranjang Sewa" />
    <div class="max-w-[1280px] mx-auto px-4 md:px-8 py-6 flex flex-col gap-8">
      
      <!-- Breadcrumb & Judul -->
      <div class="flex flex-col gap-1">
        <nav class="flex items-center gap-2 text-xs text-secondary">
          <Link prefetch href="/katalog" class="hover:text-on-surface">Katalog</Link>
          <span class="material-symbols-outlined text-[14px]">chevron_right</span>
          <span class="text-on-surface font-semibold">Keranjang Sewa</span>
        </nav>
        <h1 class="font-headline-lg text-2xl font-bold text-on-surface mt-1 flex items-center gap-2.5">
          <span>Keranjang Sewa Alat</span>
          <span v-if="cartCount > 0" class="px-2.5 py-0.5 rounded-full bg-primary-container text-on-primary text-xs font-bold">
            {{ cartCount }} Unit
          </span>
        </h1>
      </div>

      <!-- State Jika Keranjang Kosong -->
      <div 
        v-if="cartCount === 0" 
        class="flex flex-col items-center justify-center p-16 bg-surface-clean rounded-2xl border border-dashed border-border-subtle text-center gap-4 my-6"
      >
        <div class="w-20 h-20 rounded-full bg-surface-muted flex items-center justify-center text-secondary">
          <span class="material-symbols-outlined text-[40px]">production_quantity_limits</span>
        </div>
        <div class="flex flex-col gap-1">
          <h2 class="font-bold text-lg text-on-surface">Keranjang Sewa Anda Masih Kosong</h2>
          <p class="text-sm text-secondary max-w-sm">
            Jelajahi etalase kamera cinema, lensa, dan lighting kami, lalu pilih alat yang Anda butuhkan untuk produksi.
          </p>
        </div>
        <Link prefetch
          href="/katalog" 
          class="mt-2 inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary font-semibold text-xs shadow-xs transition-all active:scale-95"
        >
          <span class="material-symbols-outlined text-[18px]">photo_camera</span>
          <span>Buka Katalog Sekarang</span>
        </Link>
      </div>

      <!-- State Jika Ada Barang di Keranjang (2 Kolom: List Item & Ringkasan WA) -->
      <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Sisi Kiri: Daftar Alat yang Dimasukkan ke Keranjang (7 Cols) -->
        <section class="lg:col-span-7 flex flex-col gap-4">
          <article 
            v-for="item in items" 
            :key="item.id"
            class="bg-surface-clean rounded-2xl p-4 sm:p-5 shadow-xs border border-border-subtle/50 flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between"
          >
            <!-- Thumbnail Gambar Alat -->
            <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-xl bg-surface-muted p-2 flex items-center justify-center shrink-0 border border-border-subtle/40 overflow-hidden">
              <img 
                :src="item.image_path || 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32?auto=format&fit=crop&w=400&q=80'" 
                :alt="item.name" 
                class="w-full h-full object-contain"
              />
            </div>

            <!-- Detail Alat & Durasi -->
            <div class="flex-1 flex flex-col justify-between gap-2.5 w-full">
              <div class="flex items-start justify-between gap-2">
                <div class="flex flex-col">
                  <span class="text-[12px] font-semibold text-primary uppercase">{{ item.category_name }}</span>
                  <h3 class="font-headline-sm text-sm sm:text-base font-bold text-on-surface line-clamp-1">
                    {{ item.name }}
                  </h3>
                </div>

                <!-- Tombol Hapus Item -->
                <button 
                  type="button"
                  @click="removeItem(item.id)"
                  class="p-1.5 rounded-lg text-secondary hover:text-error hover:bg-error-container/40 transition-colors"
                  title="Hapus dari keranjang" aria-label="Hapus dari keranjang"
                >
                  <span class="material-symbols-outlined text-[20px]">delete</span>
                </button>
              </div>

              <!-- Durasi Selector Pill (24 Jam vs 12 Jam) -->
              <div class="flex items-center gap-1.5 p-1 rounded-xl bg-surface-muted w-fit border border-border-subtle/40">
                <button 
                  type="button"
                  @click="setDuration(item.id, '24_jam')"
                  class="px-3 py-1 rounded-lg text-xs font-semibold transition-all"
                  :class="item.duration === '24_jam' 
                    ? 'bg-on-surface text-surface-clean shadow-xs' 
                    : 'text-secondary hover:text-on-surface'"
                >
                  24 Jam ({{ formatCurrency(item.price_full_day) }})
                </button>
                <button 
                  type="button"
                  @click="setDuration(item.id, '12_jam')"
                  class="px-3 py-1 rounded-lg text-xs font-semibold transition-all"
                  :class="item.duration === '12_jam' 
                    ? 'bg-on-surface text-surface-clean shadow-xs' 
                    : 'text-secondary hover:text-on-surface'"
                >
                  12 Jam ({{ formatCurrency(item.price_half_day || item.price_full_day) }})
                </button>
              </div>

              <!-- Jumlah Unit (Qty 1-99) -->
              <div class="flex items-center gap-2">
                <span class="text-[12px] font-semibold text-secondary">Jumlah:</span>
                <div class="flex items-center gap-1 p-1 rounded-xl bg-surface-muted border border-border-subtle/40">
                  <button
                    type="button"
                    @click="setQty(item.id, (item.qty || 1) - 1)"
                    :disabled="(item.qty || 1) <= MIN_QTY"
                    :aria-label="`Kurangi jumlah ${item.name}`"
                    class="w-11 h-11 rounded-lg bg-surface-clean text-on-surface text-xs font-bold flex items-center justify-center disabled:opacity-40 hover:bg-surface-container transition-colors"
                  >
                    <span class="material-symbols-outlined text-[18px]">remove</span>
                  </button>
                  <input
                    :value="item.qty || 1"
                    @change="changeQty(item, $event.target)"
                    type="number"
                    min="1"
                    :max="maxQty(item)"
                    :aria-label="`Jumlah ${item.name}`"
                    class="w-12 h-11 text-center bg-transparent text-xs font-bold text-on-surface tabular-nums focus:outline-none"
                  />
                  <button
                    type="button"
                    @click="setQty(item.id, (item.qty || 1) + 1)"
                    :disabled="(item.qty || 1) >= maxQty(item)"
                    :aria-label="`Tambah jumlah ${item.name}`"
                    class="w-11 h-11 rounded-lg bg-surface-clean text-on-surface text-xs font-bold flex items-center justify-center disabled:opacity-40 hover:bg-surface-container transition-colors"
                  >
                    <span class="material-symbols-outlined text-[18px]">add</span>
                  </button>
                </div>
              </div>

              <p v-if="stockMessage(item)" role="status" class="text-[12px] font-semibold flex items-center gap-1" :class="isOverStock(item) ? 'text-error' : 'text-secondary'">
                <span class="material-symbols-outlined text-[14px]">{{ isOverStock(item) ? 'error' : 'info' }}</span>
                <span>{{ stockMessage(item) }}</span>
              </p>

              <!-- Subtotal Item -->
              <div class="flex items-center justify-between pt-1 border-t border-border-subtle/40 text-xs">
                <span class="text-secondary">
                  Subtotal Unit:
                  <span class="text-[12px]">({{ formatCurrency(unitPrice(item)) }} × {{ item.qty || 1 }} × {{ activeDays }} hari)</span>
                </span>
                <span class="font-bold text-on-surface tabular-nums">
                  {{ formatCurrency(itemSubtotal(item)) }}
                </span>
              </div>
            </div>
          </article>

          <!-- Quick Service Info Card -->
          <div class="rounded-xl p-4 bg-surface-container-low flex items-start gap-3 border border-border-subtle/40 text-xs text-on-surface">
            <div class="w-8 h-8 rounded-full bg-surface-clean flex items-center justify-center text-primary-container shrink-0 shadow-xs">
              <span class="material-symbols-outlined text-[18px]">verified_user</span>
            </div>
            <div class="flex flex-col gap-0.5">
              <span class="font-bold text-on-surface">Syarat Pengambilan Alat</span>
              <p class="text-secondary leading-relaxed text-[12px]">
                Tanpa deposit uang tunai untuk KTP/KTM asli yang telah diverifikasi melalui WhatsApp. Semua sensor kamera dan elemen lensa telah melalui QC studio sebelum serah terima.
              </p>
            </div>
          </div>
        </section>

        <!-- Sisi Kanan: Ringkasan Pesanan & Tombol Salin Format WA (5 Cols) -->
        <aside class="lg:col-span-5 lg:sticky lg:top-28 flex flex-col gap-4">
          <div class="bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/60 flex flex-col gap-5">
            
            <div class="flex items-center justify-between pb-2 border-b border-border-subtle/50">
              <h3 class="font-headline-sm text-base font-bold text-on-surface">Ringkasan Pesanan</h3>
              <span class="material-symbols-outlined text-secondary text-[20px]">receipt_long</span>
            </div>

            <!-- Periode Sewa (Tanggal Mulai & Selesai) -->
            <div ref="periodBox" class="flex flex-col gap-2 p-4 rounded-xl bg-surface-muted border border-border-subtle/40 scroll-mt-36">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-on-surface flex items-center gap-1.5">
                  <span class="material-symbols-outlined text-[16px] text-primary">calendar_month</span>
                  Periode Sewa
                </span>
                <span class="text-[12px] font-semibold text-primary">{{ activeDays }} hari</span>
              </div>

              <div class="grid grid-cols-2 gap-2">
                <div class="flex flex-col gap-1">
                  <label for="catalog-cart-1" class="text-[12px] font-semibold text-secondary">Tanggal Mulai *</label>
                  <input id="catalog-cart-1"
                    :value="rentalPeriod.start_date"
                    @change="applyRentalPeriod('start', $event.target.value)"
                    type="date"
                    :min="todayISO"
                    class="px-2.5 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none focus:border-primary-container"
                  />
                </div>
                <div class="flex flex-col gap-1">
                  <label for="catalog-cart-2" class="text-[12px] font-semibold text-secondary">Tanggal Selesai *</label>
                  <input id="catalog-cart-2"
                    :value="rentalPeriod.end_date"
                    @change="applyRentalPeriod('end', $event.target.value)"
                    type="date"
                    :min="rentalPeriod.start_date || todayISO"
                    class="px-2.5 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none focus:border-primary-container"
                  />
                </div>
              </div>

              <p v-if="periodError" role="alert" class="text-[12px] text-error font-semibold flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px]">error</span>
                <span>{{ periodError }}</span>
              </p>
              <p v-else-if="!rentalPeriod.start_date || !rentalPeriod.end_date" class="text-[12px] text-primary font-semibold flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px]">info</span>
                <span>Lengkapi tanggal mulai dan selesai sewa untuk menghitung total.</span>
              </p>
              <p v-else class="text-[12px] text-secondary leading-relaxed">
                Ketersediaan unit tetap dikonfirmasi admin via WhatsApp.
              </p>
            </div>

            <!-- Price Breakdown -->
            <div class="flex flex-col gap-2 p-4 rounded-xl bg-surface-muted border border-border-subtle/40">
              <div class="flex items-center justify-between text-xs text-secondary">
                <span>Total Sewa Alat ({{ totalQty }} Unit × {{ activeDays }} Hari)</span>
                <span class="font-semibold text-on-surface tabular-nums">{{ formatCurrency(subtotal) }}</span>
              </div>
              <div class="flex items-center justify-between text-xs text-secondary">
                <span>Biaya Layanan & Asuransi QC</span>
                <span class="font-bold text-whatsapp-cta">GRATIS (Rp 0)</span>
              </div>
              <div v-if="discount > 0" class="flex items-center justify-between text-xs text-secondary">
                <span>Potongan Promo (perkiraan)</span>
                <span class="font-semibold text-whatsapp-cta tabular-nums">-{{ formatCurrency(discount) }}</span>
              </div>
              <div class="flex items-center justify-between pt-2 mt-1 border-t border-border-subtle/40 font-bold text-sm text-on-surface">
                <span>Total Estimasi</span>
                <span class="text-base text-primary tabular-nums">{{ formatCurrency(subtotal - discount) }}</span>
              </div>
              <p v-if="discount > 0" class="text-xs text-secondary">Potongan pasti dihitung saat admin menyetujui booking.</p>
            </div>

            <!-- Input Nama Pemesan (Optional untuk format WA) -->
            <div class="flex flex-col gap-1.5">
              <label for="catalog-cart-3" class="text-xs font-semibold text-secondary">Nama Anda (Opsional untuk Format Chat):</label>
              <input id="catalog-cart-3" 
                v-model="customerName"
                type="text" 
                placeholder="Contoh: Muhammad Fikri" 
                class="w-full px-3.5 py-2 rounded-xl bg-surface-muted text-xs text-on-surface placeholder:text-secondary focus:bg-surface-clean focus:outline-none border border-border-subtle/60 focus:border-primary-container"
              />
            </div>

            <!-- Preview Format Teks WhatsApp -->
            <div class="flex flex-col gap-1.5">
              <div class="flex items-center justify-between text-xs text-secondary">
                <span class="flex items-center gap-1 font-semibold">
                  <span class="material-symbols-outlined text-[16px]">terminal</span>
                  Pratinjau Pesan WhatsApp
                </span>
                <span class="text-[12px]">Siap Ditempel</span>
              </div>
              <pre class="bg-surface-muted p-3.5 rounded-xl font-mono text-[12px] leading-relaxed text-on-surface whitespace-pre-wrap select-all max-h-44 overflow-y-auto border border-border-subtle/40">{{ formattedWaMessage }}</pre>
            </div>

            <!-- Stok kurang: salin, kirim, dan cetak ditahan -->
            <p v-if="stockError" ref="stockBox" role="alert" class="text-[12px] text-error font-semibold flex items-start gap-1 scroll-mt-36">
              <span class="material-symbols-outlined text-[14px] mt-0.5">error</span>
              <span>
                {{ stockError }}
                <button v-if="stockStatus === 'error'" type="button" @click="loadStock" class="underline">Coba lagi</button>
              </span>
            </p>

            <!-- Tombol Aksi: SALIN DAFTAR KERANJANG (Sesuai Alur Khusus User) -->
            <div class="flex flex-col gap-2.5 pt-1">
              <button 
                type="button"
                @click="handleCopyCartList"
                class="w-full h-12 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary font-bold text-sm flex items-center justify-center gap-2 shadow-sm transition-all active:scale-95"
              >
                <span class="material-symbols-outlined text-[20px]">content_copy</span>
                <span>Salin Daftar Keranjang</span>
              </button>

              <!-- Kirim langsung ke WhatsApp admin (nomor diatur di menu Info Toko) -->
              <button
                type="button"
                @click="sendToWhatsApp"
                class="w-full h-12 rounded-xl bg-whatsapp-cta hover:opacity-95 text-white font-bold text-sm flex items-center justify-center gap-2 shadow-sm transition-all active:scale-95"
              >
                <span class="material-symbols-outlined text-[20px]">chat</span>
                <span>Kirim via WhatsApp</span>
              </button>

              <button 
                type="button"
                @click="downloadRentalNote"
                class="w-full h-11 rounded-xl bg-surface-muted hover:bg-surface-container text-on-surface font-bold text-xs flex items-center justify-center gap-2 border border-border-subtle transition-all active:scale-95"
              >
                <span class="material-symbols-outlined text-[20px]">picture_as_pdf</span>
                <span>Cetak Catatan Sewa (PDF)</span>
              </button>

              <button 
                type="button"
                @click="askClearCart"
                class="text-xs text-secondary hover:text-error transition-colors py-3 text-center"
              >
                Kosongkan Keranjang
              </button>
            </div>

            <div class="text-[12px] text-secondary text-center">
              Respon admin rata-rata 3 - 5 menit pada jam kerja studio.
            </div>
          </div>
        </aside>
      </div>

      <!-- Pop-up WhatsApp Flow Modal & Toast Component -->
      <WhatsAppModal 
        ref="waModalRef" 
        :copied-text="formattedWaMessage" 
      />
    </div>
  </CatalogLayout>
</template>

<script setup>
import { nextTick, ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import CatalogLayout from '@/Layouts/CatalogLayout.vue';
import WhatsAppModal from '@/Components/WhatsAppModal.vue';
import { useCart } from '@/Composables/useCart';
import { useConfirm } from '@/Composables/useConfirm';

const props = defineProps({
  partnerships: {
    type: Array,
    default: () => [],
  },
  promotions: {
    type: Array,
    default: () => [],
  },
});

const page = usePage();
const shop = computed(() => page.props.shop || {});

const { items, cartCount, totalQty, activeDays, rentalPeriod, subtotal, removeItem, setDuration, setQty, stockStatus, refreshStock, stockLimit, isOverStock, hasOverStock, stockMessage, setRentalPeriod, validateRentalPeriod, clearCart, formatCurrency, generateWhatsAppText, unitPrice, itemSubtotal, promoDiscount, MIN_QTY, MAX_QTY, buildWhatsAppUrl, normalizeWhatsAppNumber } = useCart();

const { confirmAction } = useConfirm();

/** Tampilkan jumlah yang benar-benar dihitung, walau angka yang diketik di luar 1-99. */
const changeQty = (item, input) => {
  setQty(item.id, input.value);
  input.value = item.qty;
};

/** Batas tombol tambah; stok nol tetap menyisakan 1 agar baris bisa dihapus sendiri. */
const maxQty = (item) => Math.max(MIN_QTY, Math.min(MAX_QTY, stockLimit(item)?.max ?? MAX_QTY));

/** Stok mengikuti tanggal sewa hanya bila tanggalnya sah. */
const loadStock = () => {
  const { start_date: start, end_date: end } = rentalPeriod.value;
  return validateRentalPeriod(start, end) ? refreshStock() : refreshStock(start, end);
};

const refreshWhenVisible = () => {
  if (document.visibilityState === 'visible') loadStock();
};

const stockBox = ref(null);
const triedWhileLoading = ref(false);

const stockError = computed(() => {
  if (stockStatus.value === 'error') return 'Stok belum bisa diperiksa.';
  if (hasOverStock.value) return 'Ada barang yang melebihi stok. Kurangi jumlahnya atau hapus dari keranjang.';
  return stockStatus.value === 'loading' && triedWhileLoading.value ? 'Stok sedang diperiksa. Coba lagi sebentar.' : '';
});

/** Pesan dan catatan sewa hanya dibuat bila jumlahnya sudah dipastikan cukup. */
const ensureStock = () => {
  triedWhileLoading.value = stockStatus.value === 'loading';
  if (stockStatus.value === 'ready' && !hasOverStock.value) return true;

  nextTick(() => stockBox.value?.scrollIntoView({ behavior: 'smooth', block: 'center' }));
  return false;
};

watch(() => [items.value.length, rentalPeriod.value.start_date, rentalPeriod.value.end_date], loadStock);

onMounted(() => {
  loadStock();
  document.addEventListener('visibilitychange', refreshWhenVisible);
});

onUnmounted(() => document.removeEventListener('visibilitychange', refreshWhenVisible));

const discount = computed(() => promoDiscount(props.promotions));

const customerName = ref('');
const waModalRef = ref(null);
const csrfToken = computed(() => page.props.csrf_token || '');
const periodError = ref('');
const periodBox = ref(null);

/** Bawa pengunjung ke kotak Periode Sewa, tempat pesan kesalahan muncul. */
const showPeriodError = async (message, focusInput = true) => {
  periodError.value = message;
  await nextTick();
  periodBox.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
  if (!focusInput) return;

  const [start, end] = periodBox.value?.querySelectorAll('input') || [];
  (rentalPeriod.value.start_date && !rentalPeriod.value.end_date ? end : start)?.focus({ preventScroll: true });
};

const askClearCart = async () => {
  if (await confirmAction('Kosongkan keranjang?', { message: 'Semua alat di keranjang akan dihapus.', confirmLabel: 'Ya, Kosongkan' })) {
    clearCart();
  }
};

const todayISO = computed(() => {
  const now = new Date();
  const offset = now.getTimezoneOffset() * 60000;
  return new Date(now.getTime() - offset).toISOString().substring(0, 10);
});

/**
 * Simpan tanggal ke seluruh item keranjang lalu validasi.
 */
const applyRentalPeriod = (field, value) => {
  const start = field === 'start' ? value : rentalPeriod.value.start_date;
  const end = field === 'end' ? value : rentalPeriod.value.end_date;

  setRentalPeriod(start, end);

  // Jangan tampilkan error "wajib diisi" saat pengguna baru mengisi satu tanggal;
  // cukup tampilkan kesalahan bila urutan tanggalnya memang salah.
  if (!start || !end) {
    periodError.value = '';
    return;
  }

  periodError.value = validateRentalPeriod(start, end) || '';
};

/**
 * Pastikan periode sewa valid sebelum dokumen/pesan dibuat.
 */
const ensurePeriod = () => {
  const error = validateRentalPeriod(rentalPeriod.value.start_date, rentalPeriod.value.end_date);
  periodError.value = error || '';

  if (error) {
    showPeriodError(error);
    return false;
  }

  return true;
};

/**
 * Kirim isi keranjang ke server untuk dibuatkan catatan sewa PDF.
 * Menggunakan form POST biasa agar browser langsung mengunduh berkas.
 */
const downloadRentalNote = () => {
  if (cartCount.value === 0) return;
  if (!ensurePeriod() || !ensureStock()) return;

  const form = document.createElement('form');
  form.method = 'POST';
  form.action = '/keranjang/cetak';
  form.style.display = 'none';

  const addField = (name, value) => {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = value;
    form.appendChild(input);
  };

  addField('_token', csrfToken.value);
  addField('customer_name', customerName.value.trim());
  addField('start_date', rentalPeriod.value.start_date);
  addField('end_date', rentalPeriod.value.end_date);

  items.value.forEach((item, index) => {
    const isHalf = item.duration === '12_jam';
    addField(`items[${index}][id]`, item.id);
    addField(`items[${index}][name]`, item.name);
    addField(`items[${index}][duration]`, isHalf ? '12 Jam' : '24 Jam');
    addField(`items[${index}][qty]`, item.qty || 1);
  });

  document.body.appendChild(form);
  form.submit();
  setTimeout(() => form.remove(), 1000);
};

const formattedWaMessage = computed(() => {
  return generateWhatsAppText(shop.value.name, customerName.value.trim() || '[Nama Anda]', discount.value);
});

/** Nomor tujuan WA admin, diambil dari menu Info Toko. */
const adminWhatsAppNumber = computed(() => shop.value.whatsapp_number || '');

const hasWhatsAppNumber = computed(() => normalizeWhatsAppNumber(adminWhatsAppNumber.value).length >= 10);

/** Tautan wa.me langsung dengan isi keranjang. */
const whatsappUrl = computed(() => buildWhatsAppUrl(adminWhatsAppNumber.value, formattedWaMessage.value));

/**
 * Kirim daftar sewa langsung ke WhatsApp admin (tanpa perlu salin-tempel).
 */
const sendToWhatsApp = () => {
  if (!ensurePeriod() || !ensureStock()) return;

  if (!hasWhatsAppNumber.value) {
    showPeriodError('Nomor WhatsApp toko belum diatur. Hubungi admin untuk melengkapinya di menu Info Toko.', false);
    return;
  }

  window.open(whatsappUrl.value, '_blank', 'noopener');
};

/**
 * Alur khusus dari permintaan user:
 * 1. Customer memencet tombol "salin daftar keranjang"
 * 2. Muncul pop-up "Berhasil disalin!"
 * 3. Muncul pesan susulan "silakan hubungi admin untuk melakukan pemesanan"
 * 4. Di bawah ada tombol batal dan hubungi (ke WA admin)
 */
const handleCopyCartList = async () => {
  if (!ensurePeriod() || !ensureStock()) return;

  try {
    await navigator.clipboard.writeText(formattedWaMessage.value);
  } catch (err) {
    // Fallback copy
    const textarea = document.createElement('textarea');
    textarea.value = formattedWaMessage.value;
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand('copy');
    document.body.removeChild(textarea);
  }

  // Trigger pop-up toast dan pesan susulan modal
  if (waModalRef.value) {
    waModalRef.value.triggerFlow();
  }
};
</script>
