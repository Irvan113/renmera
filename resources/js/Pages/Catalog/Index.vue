<template>
  <CatalogLayout :partnerships="partnerships">
    <Head title="Katalog" />
    <div class="max-w-[1280px] mx-auto px-4 md:px-8 py-6 flex flex-col gap-8">
      
      <!-- 1. Carousel Hero Slider (bagian 1 s.d. 3 diciutkan saat pengunjung memfilter atau mencari) -->
      <CarouselSlider v-if="!isFiltering" :slides="carousels" />

      <!-- 2. Horizontal Information Notice Banner -->
      <BannerNotice v-if="!isFiltering" :banner="banner" />

      <!-- 2b. Diskon Promosi Toko (hanya tampil jika ada promo yang berlaku) -->
      <section v-if="!isFiltering && promotions && promotions.length > 0" class="w-full bg-gradient-to-r from-primary-fixed/40 to-surface-container rounded-2xl p-5 shadow-xs border border-primary-fixed/60">
        <div class="flex items-center gap-2.5 mb-3">
          <div class="w-8 h-8 rounded-lg bg-primary-container text-on-primary flex items-center justify-center shadow-xs">
            <span class="material-symbols-outlined text-[18px]">loyalty</span>
          </div>
          <div>
            <h3 class="font-headline-sm text-base font-bold text-on-surface">Diskon Promosi Toko</h3>
            <p class="text-sm text-secondary">Penawaran aktif yang dapat dinikmati penyewa</p>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
          <div
            v-for="promo in promotions"
            :key="promo.id"
            class="bg-surface-clean rounded-xl p-3.5 border border-border-subtle/60 flex items-start gap-3 shadow-xs"
          >
            <div class="w-11 h-11 rounded-xl bg-primary-container text-on-primary font-bold text-xs flex items-center justify-center shrink-0">
              {{ formatPercent(promo.discount_percentage) }}%
            </div>
            <div class="flex flex-col min-w-0">
              <span class="font-bold text-xs text-on-surface line-clamp-1">{{ promo.title }}</span>
              <span class="text-[12px] text-secondary line-clamp-2">{{ promo.description }}</span>
              <span v-if="promo.valid_until" class="text-[12px] text-primary font-semibold mt-0.5">
                s.d. {{ formatPromoDate(promo.valid_until) }}
              </span>
            </div>
          </div>
        </div>
      </section>

      <!-- 3. Paket Kombo Spesial (Hanya muncul jika admin memberikan alat yang dipaketkan) -->
      <section v-if="!isFiltering && combos && combos.length > 0" class="w-full bg-gradient-to-r from-surface-container to-surface-container-high rounded-2xl p-6 shadow-xs border border-border-subtle/50">
        <div class="flex items-center justify-between mb-4">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-primary-container text-on-primary flex items-center justify-center shadow-xs">
              <span class="material-symbols-outlined text-[18px]">local_mall</span>
            </div>
            <div>
              <h3 class="font-headline-sm text-base font-bold text-on-surface">Paket Kombo Produksi Hemat</h3>
              <p class="text-sm text-secondary">Solusi paket alat terintegrasi dengan harga sewa lebih hemat</p>
            </div>
          </div>
          <span class="px-3 py-1 rounded-full bg-primary-container text-on-primary text-xs font-bold uppercase tracking-wider">
            Bundling Spesial
          </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <div 
            v-for="combo in combos" 
            :key="combo.id"
            class="bg-surface-clean rounded-xl p-4 shadow-xs flex flex-col justify-between gap-3 border border-border-subtle/50"
          >
            <div class="flex items-start gap-3">
              <img 
                v-if="combo.image_path" 
                :src="combo.image_path" 
                :alt="combo.name" 
                class="w-20 h-20 rounded-lg object-cover bg-surface-muted shrink-0" 
              />
              <div class="flex flex-col">
                <span class="text-[12px] text-primary font-bold">{{ combo.badge || 'Paket Hemat' }}</span>
                <h4 class="font-bold text-sm text-on-surface line-clamp-2 mt-0.5">{{ combo.name }}</h4>
                <p class="text-sm text-secondary line-clamp-2 mt-1">{{ combo.description }}</p>
              </div>
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-border-subtle/50">
              <div class="flex flex-col">
                <span class="text-[12px] text-secondary">Harga Paket (24 Jam)</span>
                <span class="font-price-card text-sm font-bold text-primary tabular-nums">
                  {{ formatCurrency(combo.price) }}
                </span>
              </div>
              <button 
                type="button" 
                @click="handleAddComboToCart(combo)"
                class="px-3 py-1.5 rounded-lg bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-semibold shadow-xs transition-all active:scale-95"
              >
                + Sewa Paket
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- 4. Blok Filter Kategori & Urutkan -->
      <FilterBar 
        :categories="categories"
        :current-category="filters.kategori"
        :current-sort="filters.sort"
        :total-items="products.length"
      />

      <!-- 5. Grid Katalog Barang -->
      <section class="w-full">
        <div v-if="products.length > 0" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
          <ProductCard 
            v-for="product in products" 
            :key="product.id"
            :product="product"
            @added="onProductAdded"
          />
        </div>

        <!-- Empty State Jika Tidak Ada Hasil Filter -->
        <div 
          v-else 
          class="flex flex-col items-center justify-center p-12 bg-surface-clean rounded-2xl border border-dashed border-border-subtle text-center gap-3 my-4"
        >
          <div class="w-16 h-16 rounded-full bg-surface-muted flex items-center justify-center text-secondary">
            <span class="material-symbols-outlined text-[32px]">search_off</span>
          </div>
          <div class="flex flex-col gap-1">
            <h3 class="font-bold text-base text-on-surface">{{ filters.search ? 'Alat Tidak Ditemukan' : 'Belum Ada Peralatan' }}</h3>
            <p class="text-sm text-secondary max-w-sm">
              {{ filters.search
                ? 'Tidak ada alat yang sesuai dengan filter atau kata kunci pencarian Anda. Silakan coba kategori lain.'
                : 'Kategori ini belum ada peralatan. Silakan coba kategori lain.' }}
            </p>
          </div>
          <Link prefetch
            href="/katalog" 
            class="mt-2 px-4 py-2 rounded-xl bg-surface-container hover:bg-surface-container-high text-xs font-semibold text-on-surface transition-all"
          >
            Reset Semua Filter
          </Link>
        </div>
      </section>

      <!-- Toast Feedback Cepat Saat Tambah ke Keranjang -->
      <div 
        v-if="toastMsg"
        role="status"
        class="fixed bottom-6 left-4 right-4 sm:left-auto sm:right-6 z-50 flex items-center gap-2 bg-on-surface text-surface-clean px-4 py-2.5 rounded-xl shadow-lg text-xs font-semibold animate-in slide-in-from-bottom-3"
      >
        <span class="material-symbols-outlined text-[18px] text-[#4ade80]">check_circle</span>
        <span>{{ toastMsg }}</span>
      </div>
    </div>
  </CatalogLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import CatalogLayout from '@/Layouts/CatalogLayout.vue';
import CarouselSlider from '@/Components/CarouselSlider.vue';
import BannerNotice from '@/Components/BannerNotice.vue';
import FilterBar from '@/Components/FilterBar.vue';
import ProductCard from '@/Components/ProductCard.vue';
import { useCart } from '@/Composables/useCart';

const props = defineProps({
  products: {
    type: Array,
    default: () => [],
  },
  categories: {
    type: Array,
    default: () => [],
  },
  carousels: {
    type: Array,
    default: () => [],
  },
  banner: {
    type: Object,
    default: null,
  },
  partnerships: {
    type: Array,
    default: () => [],
  },
  combos: {
    type: Array,
    default: () => [],
  },
  promotions: {
    type: Array,
    default: () => [],
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
});

const { addItem, formatCurrency, formatPercent } = useCart();

const isFiltering = computed(() => Boolean(props.filters.search || (props.filters.kategori && props.filters.kategori !== 'all')));
const toastMsg = ref('');

const formatPromoDate = (value) => {
  if (!value) return '-';
  return new Date(value).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const onProductAdded = (product) => {
  toastMsg.value = `${product.name} berhasil ditambahkan ke keranjang!`;
  setTimeout(() => {
    toastMsg.value = '';
  }, 2500);
};

const handleAddComboToCart = (combo) => {
  addItem({
    id: 'combo-' + combo.id,
    name: combo.name,
    model_code: 'COMBO-PKG',
    brand: 'CinemaGear Bundle',
    price_full_day: combo.price,
    price_half_day: combo.price,
    category: { name: 'Paket Kombo' },
    primary_image: { image_path: combo.image_path },
    specifications: combo.description,
  }, '24_jam');

  toastMsg.value = `${combo.name} berhasil ditambahkan ke keranjang!`;
  setTimeout(() => {
    toastMsg.value = '';
  }, 2500);
};
</script>
