<template>
  <section ref="barEl" class="w-full flex flex-col gap-3 scroll-mt-36 md:scroll-mt-24">
    <div class="flex items-center md:items-start justify-between gap-3">
      
      <!-- Filter Chips & Urutkan -->
      <div class="flex items-center md:items-start gap-2 py-1 flex-1 min-w-0">
        
        <!-- Tombol Urutkan Dropdown -->
        <div class="relative flex-1 md:flex-none min-w-0">
          <select 
            :value="currentSort" 
            aria-label="Urutkan alat"
            @change="handleSortChange($event.target.value)"
            class="appearance-none w-full md:w-auto inline-flex items-center gap-2 pl-4 pr-9 py-2 rounded-xl bg-surface-clean text-on-surface font-semibold text-xs shadow-xs hover:bg-surface-container-low transition-colors border border-border-subtle/50 cursor-pointer focus:outline-none"
          >
            <option value="latest">Terbaru</option>
            <option value="price_low">Harga Terendah</option>
            <option value="price_high">Harga Tertinggi</option>
            <option value="name_asc">Nama (A - Z)</option>
          </select>
          <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-secondary pointer-events-none text-[18px]">
            expand_more
          </span>
        </div>

        <!-- Kategori di ponsel: dropdown supaya daftar alat tidak terdorong ke bawah -->
        <div class="relative flex-1 min-w-0 md:hidden">
          <select 
            :value="currentCategory || 'all'" 
            aria-label="Pilih kategori"
            @change="selectCategory($event.target.value)"
            class="appearance-none w-full truncate pl-4 pr-9 py-2 rounded-xl bg-surface-clean text-on-surface font-semibold text-xs shadow-xs border border-border-subtle/50 cursor-pointer focus:outline-none"
          >
            <option value="all">Semua Alat</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.slug">{{ cat.name }}</option>
          </select>
          <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-secondary pointer-events-none text-[18px]">
            expand_more
          </span>
        </div>

        <div class="hidden md:block h-6 w-px bg-border-subtle shrink-0 mx-1 mt-1"></div>

        <!-- Kategori di layar lebar: turun ke baris baru bila tidak muat -->
        <div class="hidden md:flex flex-wrap items-center gap-2 flex-1 min-w-0">
          <!-- Tombol Semua Kategori -->
          <button 
            type="button"
            @click="selectCategory('all')"
            @mouseenter="prefetchCategory('all')"
            @mouseleave="cancelPrefetch"
            class="shrink-0 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold transition-all shadow-xs"
            :class="!currentCategory || currentCategory === 'all' 
              ? 'bg-on-surface text-surface-clean shadow-sm' 
              : 'bg-surface-clean text-on-surface hover:bg-surface-container-low border border-border-subtle/50'"
          >
            <span class="material-symbols-outlined text-[16px]">grid_view</span>
            <span>Semua Alat</span>
          </button>

          <!-- Kategori Dinamis (Kamera, Lensa, Lighting, Audio, Stabilizer, dll) -->
          <button 
            v-for="cat in categories" 
            :key="cat.id"
            type="button"
            @click="selectCategory(cat.slug)"
            @mouseenter="prefetchCategory(cat.slug)"
            @mouseleave="cancelPrefetch"
            class="shrink-0 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold transition-all shadow-xs"
            :class="currentCategory === cat.slug 
              ? 'bg-primary-container text-on-primary shadow-sm' 
              : 'bg-surface-clean text-on-surface hover:bg-surface-container-low border border-border-subtle/50'"
          >
            <span class="material-symbols-outlined text-[16px]">{{ cat.icon || 'photo_camera' }}</span>
            <span>{{ cat.name }}</span>
          </button>
        </div>
      </div>

      <!-- Quick Counter -->
      <div class="hidden sm:flex shrink-0 items-center gap-1.5 md:py-3 text-xs text-secondary font-medium">
        <span>Menampilkan</span>
        <strong class="text-on-surface font-bold">{{ totalItems }} unit</strong>
        <span>alat</span>
      </div>
    </div>
  </section>
</template>

<script setup>
import { nextTick, onUnmounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { HOVER_DELAY } from '@/instantNav';

const props = defineProps({
  categories: {
    type: Array,
    default: () => [],
  },
  currentCategory: {
    type: String,
    default: '',
  },
  currentSort: {
    type: String,
    default: 'latest',
  },
  totalItems: {
    type: Number,
    default: 0,
  },
});

const barEl = ref(null);

const visitOptions = { preserveState: true, preserveScroll: true, replace: true };

/** Muat hasil tanpa melempar pengunjung ke atas; baris filter tetap di layar. */
const visit = (url) => {
  router.visit(url.toString(), {
    ...visitOptions,
    onSuccess: async () => {
      await nextTick();
      barEl.value?.scrollIntoView({ block: 'start' });
    },
  });
};

const categoryUrl = (slug) => {
  const url = new URL(window.location.href);
  if (slug === 'all') {
    url.searchParams.delete('kategori');
  } else {
    url.searchParams.set('kategori', slug);
  }
  return url;
};

const selectCategory = (slug) => visit(categoryUrl(slug));

let hoverTimer;
const cancelPrefetch = () => clearTimeout(hoverTimer);
const prefetchCategory = (slug) => {
  cancelPrefetch();
  hoverTimer = setTimeout(() => router.prefetch(categoryUrl(slug).toString(), visitOptions), HOVER_DELAY);
};
onUnmounted(cancelPrefetch);

const handleSortChange = (sortValue) => {
  const url = new URL(window.location.href);
  url.searchParams.set('sort', sortValue);
  visit(url);
};
</script>
