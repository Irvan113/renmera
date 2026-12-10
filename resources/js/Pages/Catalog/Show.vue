<template>
  <CatalogLayout :partnerships="partnerships">
    <div class="max-w-[1280px] mx-auto px-4 md:px-8 py-6 flex flex-col gap-10">
      
      <!-- Breadcrumb Navigation -->
      <nav class="flex items-center gap-2 text-xs text-secondary">
        <Link href="/katalog" class="hover:text-on-surface transition-colors">Katalog</Link>
        <span class="material-symbols-outlined text-[14px]">chevron_right</span>
        <Link 
          :href="`/katalog?kategori=${product.category?.slug}`" 
          class="hover:text-on-surface transition-colors"
        >
          {{ product.category?.name || 'Kategori' }}
        </Link>
        <span class="material-symbols-outlined text-[14px]">chevron_right</span>
        <span class="text-on-surface font-semibold truncate">{{ product.name }}</span>
      </nav>

      <!-- Main Product Detail Grid (Carousel & Banner Menghilang Digantikan Bagian Ini) -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Sisi Kiri: Galeri Foto Barang (Thumbnail & Multi-Image hingga 20 foto) (7 Cols) -->
        <div class="lg:col-span-7 flex flex-col gap-4">
          <!-- Main Selected Image Preview -->
          <div class="relative w-full aspect-[4/3] rounded-2xl bg-surface-clean border border-border-subtle/60 flex items-center justify-center p-6 overflow-hidden shadow-xs">
            <img 
              :src="activeImage" 
              :alt="product.name" 
              class="w-full h-full object-contain transition-all duration-300"
            />
            
            <div class="absolute top-4 left-4 flex items-center gap-2">
              <span class="px-2.5 py-1 rounded-lg bg-surface-clean/90 text-on-surface font-bold text-xs shadow-xs border border-border-subtle/50">
                {{ product.category?.name || 'Alat' }}
              </span>
              <span class="px-2.5 py-1 rounded-lg bg-surface-muted text-secondary font-mono text-[11px] shadow-xs">
                {{ product.model_code || 'CG-ITEM' }}
              </span>
            </div>

            <!-- Ready Unit Badge -->
            <span class="absolute bottom-4 right-4 px-3 py-1 rounded-full bg-whatsapp-cta/15 text-whatsapp-cta font-bold text-xs flex items-center gap-1.5 shadow-xs">
              <span class="w-2 h-2 rounded-full bg-whatsapp-cta"></span>
              Siap Sewa di Studio
            </span>
          </div>

          <!-- Thumbnail Strip (Jika ada lebih dari 1 gambar) -->
          <div v-if="product.images && product.images.length > 1" class="flex items-center gap-3 overflow-x-auto pb-2 no-scrollbar">
            <button 
              v-for="(img, idx) in product.images" 
              :key="img.id"
              type="button"
              @click="activeImage = img.image_path"
              class="relative w-20 h-20 rounded-xl bg-surface-clean border-2 overflow-hidden shrink-0 transition-all p-1"
              :class="activeImage === img.image_path ? 'border-primary-container shadow-sm scale-105' : 'border-border-subtle/60 opacity-70 hover:opacity-100'"
            >
              <img :src="img.image_path" :alt="img.caption || `Thumbnail ${idx+1}`" class="w-full h-full object-contain" />
            </button>
          </div>

          <!-- Deskripsi Produk & Catatan Unit -->
          <div class="bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-3">
            <h3 class="font-headline-sm text-base font-bold text-on-surface flex items-center gap-2">
              <span class="material-symbols-outlined text-[20px] text-primary">description</span>
              <span>Deskripsi Peralatan</span>
            </h3>
            <p class="font-body-md text-sm text-secondary leading-relaxed whitespace-pre-line">
              {{ product.description || 'Peralatan produksi standar sinema dalam kondisi prima dan terkalibrasi.' }}
            </p>
          </div>

          <!-- Spesifikasi Barang Lengkap -->
          <div class="bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
            <h3 class="font-headline-sm text-base font-bold text-on-surface flex items-center gap-2">
              <span class="material-symbols-outlined text-[20px] text-tertiary">tune</span>
              <span>Spesifikasi Teknis</span>
            </h3>
            
            <div class="bg-surface-muted rounded-xl p-4 font-mono text-xs text-on-surface leading-relaxed whitespace-pre-line border border-border-subtle/40">
              {{ product.specifications || 'Spesifikasi detail perangkat terkalibrasi langsung dari pabrikan.' }}
            </div>
          </div>
        </div>

        <!-- Sisi Kanan: Nama Barang, Harga 1 Hari & 1/2 Hari, Tombol Tambah ke Keranjang (5 Cols) -->
        <aside class="lg:col-span-5 sticky top-28 flex flex-col gap-5">
          <div class="bg-surface-clean rounded-2xl p-6 shadow-sm border border-border-subtle/60 flex flex-col gap-5">
            
            <div class="flex flex-col gap-1">
              <span class="text-xs font-semibold uppercase tracking-wider text-secondary">
                {{ product.brand || 'Cinema Series' }} • {{ product.category?.name }}
              </span>
              <h1 class="font-headline-lg text-2xl font-bold text-on-surface leading-tight">
                {{ product.name }}
              </h1>
            </div>

            <!-- Price Selector Box (1 Hari vs Setengah Hari) -->
            <div class="flex flex-col gap-3">
              <label class="text-xs font-semibold text-secondary uppercase tracking-wider">
                Pilih Durasi Sewa
              </label>

              <div class="grid grid-cols-2 gap-3">
                <!-- 1 Hari (24 Jam) -->
                <button 
                  type="button"
                  @click="selectedDuration = '24_jam'"
                  class="p-4 rounded-xl border-2 flex flex-col items-start transition-all text-left"
                  :class="selectedDuration === '24_jam' 
                    ? 'border-primary-container bg-primary-fixed/20 shadow-xs' 
                    : 'border-border-subtle/60 hover:bg-surface-container-low'"
                >
                  <span class="text-[11px] font-semibold text-secondary">1 Hari (24 Jam)</span>
                  <span class="font-price-card text-base font-bold text-on-surface tabular-nums mt-1">
                    {{ formatCurrency(product.price_full_day) }}
                  </span>
                  <span class="text-[10px] text-secondary mt-1">Paling Populer</span>
                </button>

                <!-- Setengah Hari (12 Jam) -->
                <button 
                  type="button"
                  @click="selectedDuration = '12_jam'"
                  class="p-4 rounded-xl border-2 flex flex-col items-start transition-all text-left"
                  :class="selectedDuration === '12_jam' 
                    ? 'border-primary-container bg-primary-fixed/20 shadow-xs' 
                    : 'border-border-subtle/60 hover:bg-surface-container-low'"
                >
                  <span class="text-[11px] font-semibold text-secondary">Setengah Hari (12 Jam)</span>
                  <span class="font-price-card text-base font-bold text-primary tabular-nums mt-1">
                    {{ formatCurrency(product.price_half_day) }}
                  </span>
                  <span class="text-[10px] text-secondary mt-1">Hemat Short Session</span>
                </button>
              </div>
            </div>

            <!-- Promosi Aktif -->
            <div v-if="promotions && promotions.length > 0" class="p-3.5 rounded-xl bg-primary-fixed/30 flex flex-col gap-1.5 border border-primary-fixed/60">
              <div class="flex items-center gap-2 text-on-primary-fixed font-semibold text-xs">
                <span class="material-symbols-outlined text-[18px] text-primary">local_offer</span>
                <span>Promosi Aktif</span>
              </div>
              <div v-for="promo in promotions" :key="promo.id" class="flex items-start gap-2 text-[11px] text-secondary">
                <span class="font-bold text-primary shrink-0">{{ promo.discount_percentage }}%</span>
                <span>{{ promo.title }}</span>
              </div>
            </div>

            <!-- Inclusions & Service Tag -->
            <div class="p-3.5 rounded-xl bg-surface-muted flex flex-col gap-2 text-xs text-secondary border border-border-subtle/40">
              <div class="flex items-center gap-2 text-on-surface font-semibold">
                <span class="material-symbols-outlined text-[18px] text-whatsapp-cta">verified</span>
                <span>Termasuk Quality Control & Pembersihan Sensor</span>
              </div>
              <p class="text-[11px] leading-relaxed">
                Unit telah dites bebas kendala, firmware terbaru, baterai terisi penuh siap pakai.
              </p>
            </div>

            <!-- Tombol Tambah ke Keranjang (Hanya menambah alat tersebut) -->
            <div class="flex flex-col gap-2 pt-2">
              <button 
                type="button"
                @click="handleAddToCart"
                class="w-full h-12 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary font-bold text-sm flex items-center justify-center gap-2 shadow-sm transition-all active:scale-95"
              >
                <span class="material-symbols-outlined text-[20px]">add_shopping_cart</span>
                <span>Tambah ke Keranjang</span>
              </button>

              <Link 
                href="/keranjang"
                class="w-full h-11 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface font-semibold text-xs flex items-center justify-center gap-2 transition-colors"
              >
                <span class="material-symbols-outlined text-[18px]">shopping_bag</span>
                <span>Lihat Keranjang Saya</span>
              </Link>
            </div>

            <!-- Syarat Sewa Singkat -->
            <div class="flex items-start gap-2.5 pt-2 text-xs text-secondary border-t border-border-subtle/50">
              <span class="material-symbols-outlined text-[18px] text-primary shrink-0 mt-0.5">info</span>
              <span>Cukup KTP/KTM Asli & verifikasi WhatsApp 5 menit untuk pengambilan unit.</span>
            </div>
          </div>
        </aside>
      </div>

      <!-- Rekomendasi Peralatan Lainnya di Bagian Bawah (Sesuai Alur) -->
      <section v-if="recommendations && recommendations.length > 0" class="w-full pt-8 border-t border-border-subtle flex flex-col gap-6">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-primary">
              <span class="material-symbols-outlined text-[20px]">recommend</span>
            </div>
            <div>
              <h2 class="font-headline-sm text-lg font-bold text-on-surface">Rekomendasi Peralatan Lainnya</h2>
              <p class="text-xs text-secondary">Peralatan pendukung yang sering disewa bersamaan</p>
            </div>
          </div>
          <Link href="/katalog" class="text-xs text-primary font-semibold hover:underline">
            Lihat Semua Alat &rarr;
          </Link>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-5">
          <ProductCard 
            v-for="item in recommendations" 
            :key="item.id"
            :product="item"
            @added="onAdded"
          />
        </div>
      </section>

      <!-- Toast Feedback -->
      <div 
        v-if="toastMsg"
        class="fixed bottom-6 right-6 z-50 flex items-center gap-2 bg-on-surface text-surface-clean px-4 py-2.5 rounded-xl shadow-lg text-xs font-semibold animate-in slide-in-from-bottom-3"
      >
        <span class="material-symbols-outlined text-[18px] text-whatsapp-cta">check_circle</span>
        <span>{{ toastMsg }}</span>
      </div>
    </div>
  </CatalogLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import CatalogLayout from '@/Layouts/CatalogLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import { useCart } from '@/Composables/useCart';

const props = defineProps({
  product: {
    type: Object,
    required: true,
  },
  recommendations: {
    type: Array,
    default: () => [],
  },
  promotions: {
    type: Array,
    default: () => [],
  },
  partnerships: {
    type: Array,
    default: () => [],
  },
});

const { addItem, formatCurrency } = useCart();

const selectedDuration = ref('24_jam');
const toastMsg = ref('');

// Gambar aktif galeri
const activeImage = ref(
  props.product.primary_image?.image_path || 
  props.product.images?.[0]?.image_path || 
  '/images/placeholder-camera.svg'
);

const handleAddToCart = () => {
  // Saat memencet tambahkan ke keranjang, yang bertambah di keranjang hanyalah alat tersebut
  addItem(props.product, selectedDuration.value);
  toastMsg.value = `${props.product.name} (${selectedDuration.value === '12_jam' ? '12 Jam' : '24 Jam'}) berhasil ditambahkan ke keranjang!`;
  setTimeout(() => {
    toastMsg.value = '';
  }, 2500);
};

const onAdded = (item) => {
  toastMsg.value = `${item.name} berhasil ditambahkan ke keranjang!`;
  setTimeout(() => {
    toastMsg.value = '';
  }, 2500);
};
</script>
