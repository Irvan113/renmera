<template>
  <div class="min-h-screen bg-surface flex flex-col font-sans text-on-surface">
    <!-- Sticky Top Header (Wajib Persistent di Halaman Utama, Detail, & Keranjang) -->
    <header class="sticky top-0 z-50 w-full bg-surface-clean/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
      <div class="max-w-[1280px] mx-auto px-4 md:px-8 py-3 md:py-0 md:h-20 flex flex-wrap md:flex-nowrap items-center justify-between gap-3 md:gap-5">
        
        <!-- Sisi Kiri: Logo & Nama Rental -->
        <Link prefetch href="/" class="flex flex-1 md:flex-none items-center gap-3 min-w-0 md:max-w-[45%] group">
          <img 
            v-if="shop.logo_url" 
            :src="shop.logo_url" 
            :alt="shop.name" 
            class="h-9 w-auto max-w-[96px] md:max-w-[110px] lg:max-w-none shrink-0 object-contain transition-transform group-hover:scale-105" 
          />
          <div class="flex flex-col min-w-0">
            <span class="font-headline-sm text-base md:text-[18px] font-bold text-on-surface tracking-tight leading-tight line-clamp-2 md:line-clamp-1">
              {{ shop.name }}
            </span>
            <span class="hidden sm:block font-label-sm text-[12px] text-secondary leading-tight mt-0.5 truncate">
              {{ shop.tagline }}
            </span>
          </div>
        </Link>

        <!-- Sisi Tengah: Search Bar Responsif -->
        <div class="order-last md:order-none basis-full md:basis-0 md:flex-1 min-w-0 md:max-w-2xl md:mx-auto md:px-2">
          <form @submit.prevent="handleSearch" class="relative flex items-center w-full">
            <span class="material-symbols-outlined absolute left-3.5 text-secondary pointer-events-none text-[20px]">
              search
            </span>
            <input 
              v-model="searchQuery"
              class="w-full h-11 pl-11 pr-4 rounded-xl bg-surface-muted text-on-surface text-[14px] placeholder:text-secondary focus:outline-none focus:bg-surface-clean shadow-[0_0_0_1px_rgba(226,232,240,1)] focus:shadow-[0_0_0_2px_#c2410c] transition-all"
              placeholder="Cari kamera, lensa, lighting..."
              aria-label="Cari alat"
              type="text"
            />
            <button 
              v-if="searchQuery" 
              type="button" 
              @click="searchQuery = ''; handleSearch()"
              class="absolute right-3 text-secondary hover:text-on-surface"
              aria-label="Hapus pencarian"
            >
              <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
          </form>
          <p v-if="page.props.errors?.search" role="alert" class="mt-1 text-xs text-error">{{ page.props.errors.search }}</p>
        </div>

        <!-- Sisi Kanan: Tombol Keranjang (Cart Icon + Badge Counter) -->
        <div class="flex items-center gap-3 shrink-0">
          <Link prefetch
            href="/keranjang" 
            class="relative flex items-center justify-center w-11 h-11 rounded-xl bg-surface-muted hover:bg-surface-container text-on-surface transition-all active:scale-95 shadow-xs"
            title="Lihat Keranjang Sewa"
          >
            <span class="material-symbols-outlined text-[22px]">shopping_bag</span>
            <span 
              v-if="cartCount > 0"
              class="absolute -top-1 -right-1 flex items-center justify-center min-w-[20px] h-5 px-1 rounded-full bg-primary-container text-on-primary font-bold text-[12px] leading-none animate-in zoom-in shadow-sm"
            >
              {{ cartCount }}
            </span>
          </Link>

          <!-- Shortcut Link Superadmin Login -->
          <Link prefetch
            href="/admin/login" 
            class="w-11 h-11 rounded-xl bg-surface-muted hover:bg-surface-container text-secondary hover:text-primary flex items-center justify-center transition-colors"
            title="Masuk Admin" aria-label="Masuk Admin"
          >
            <span class="material-symbols-outlined text-[19px]">lock</span>
          </Link>
        </div>
      </div>
    </header>

    <!-- Konten Halaman Utama -->
    <main class="flex-1 w-full">
      <slot />
    </main>

    <!-- Global Footer (Konsisten di Halaman Utama, Detail, & Keranjang) -->
    <footer class="w-full bg-surface-clean border-t border-border-subtle mt-16 pt-12 pb-8 shadow-[0_-1px_8px_rgba(0,0,0,0.02)]">
      <div class="max-w-[1280px] mx-auto px-4 md:px-8 flex flex-col gap-10">
        
        <!-- Tiga Kolom Footer -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 items-start">
          
          <!-- Kiri: Nama Tempat Rental & Alamat Fisik -->
          <div class="min-w-0 lg:col-span-4 flex flex-col gap-3">
            <div class="flex items-center gap-2.5">
              <img 
                v-if="shop.logo_url" 
                :src="shop.logo_url" 
                :alt="shop.name" 
                class="h-8 w-auto object-contain"
              />
              <span class="font-headline-sm text-lg font-bold text-on-surface">
                {{ shop.name }}
              </span>
            </div>
            <p class="text-body-sm text-sm text-secondary leading-relaxed max-w-sm">
              {{ shop.description || 'Pusat penyewaan kamera sinema, lensa bioskop, lighting profesional & grip gear terkalibrasi di Jakarta.' }}
            </p>
            <div class="flex items-start gap-2 text-secondary text-sm pt-1">
              <span class="material-symbols-outlined text-[18px] text-primary shrink-0 mt-0.5">location_on</span>
              <span>{{ shop.address }}</span>
            </div>
          </div>

          <!-- Tengah: Official Partnership (Responsive Adaptive Scaling) -->
          <div class="min-w-0 lg:col-span-5 flex flex-col gap-3">
            <span class="font-label-sm text-xs font-semibold uppercase tracking-wider text-secondary">
              Official Gear & Studio Partnership
            </span>
            <div 
              class="flex flex-wrap items-center gap-3 pt-1" 
              :class="partnerScaleClass"
            >
              <div 
                v-for="partner in partnerships" 
                :key="partner.id"
                class="p-2 rounded-lg bg-surface-muted hover:bg-surface-container transition-all flex items-center justify-center shadow-xs"
                :title="partner.name"
              >
                <a 
                  :href="partner.target_url || '#'" 
                  target="_blank" 
                  rel="noopener noreferrer"
                  class="flex items-center justify-center"
                >
                  <img 
                    :src="partner.logo_path" 
                    :alt="partner.name" 
                    loading="lazy"
                    decoding="async"
                    class="object-contain filter grayscale hover:grayscale-0 opacity-80 hover:opacity-100 transition-all"
                    :class="partnerImgClass"
                  />
                </a>
              </div>
            </div>
            <p class="text-[12px] text-secondary/70">
              Perangkat kami bergaransi resmi dan dikalibrasi rutin sesuai standar pabrikan.
            </p>
          </div>

          <!-- Kanan: Kontak WhatsApp & Akun Instagram Toko -->
          <div class="lg:col-span-3 min-w-0 flex flex-col gap-3">
            <span class="font-label-sm text-xs font-semibold uppercase tracking-wider text-secondary">
              Layanan & Hubungi Kami
            </span>
            <div class="flex flex-col gap-2">
              <a 
                :href="`https://wa.me/${cleanWaNumber}`" 
                target="_blank" 
                rel="noopener noreferrer"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-whatsapp-cta/10 hover:bg-whatsapp-cta text-whatsapp-cta hover:text-white transition-all text-sm font-semibold w-fit max-w-full break-words"
              >
                <span class="material-symbols-outlined text-[18px]">chat</span>
                <span class="min-w-0 [overflow-wrap:anywhere]">WhatsApp: {{ shop.phone_number }}</span>
              </a>
              <a 
                :href="`https://instagram.com/${cleanIgUsername}`" 
                target="_blank" 
                rel="noopener noreferrer"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-surface-muted hover:bg-surface-container text-on-surface transition-all text-sm font-semibold w-fit max-w-full break-words"
              >
                <span class="material-symbols-outlined text-[18px] text-primary">photo_camera</span>
                <span class="min-w-0 [overflow-wrap:anywhere]">Instagram: @{{ cleanIgUsername }}</span>
              </a>
            </div>
            <span class="text-[12px] text-secondary mt-1">
              Jam Operasional: {{ shop.operational_hours || 'Senin - Minggu (08:00 - 21:00 WIB)' }}
            </span>
            <span v-if="shop.contact_person" class="text-[12px] text-secondary">
              Kontak Person: {{ shop.contact_person }}
            </span>
          </div>
        </div>

        <!-- Copyright Bar -->
        <div class="border-t border-border-subtle pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-secondary gap-2">
          <span>&copy; {{ new Date().getFullYear() }} {{ shop.name }}. Hak Cipta Dilindungi.</span>
          <span class="flex items-center gap-1">
            <span class="w-2 h-2 rounded-full bg-whatsapp-cta"></span>
            Unit Siap Rental & Kalibrasi Pabrik
          </span>
        </div>
      </div>
    </footer>

    <ConfirmationModal
      :is-open="confirmState.isOpen"
      :title="confirmState.title"
      :message="confirmState.message"
      :confirm-label="confirmState.confirmLabel"
      @cancel="settleConfirm(false)"
      @confirm="settleConfirm(true)"
    />
  </div>
</template>

<script setup>
import { ref, computed, onUnmounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import { useCart } from '@/Composables/useCart';
import { useConfirm } from '@/Composables/useConfirm';

const props = defineProps({
  partnerships: {
    type: Array,
    default: () => [],
  },
});

const page = usePage();
const shop = computed(() => page.props.shop || {});

const { cartCount } = useCart();
const { confirmState, settleConfirm } = useConfirm();

onUnmounted(() => settleConfirm(false));

const searchQuery = ref(new URLSearchParams(window.location.search).get('search') || '');

const handleSearch = () => {
  const url = new URL(window.location.href);
  if (searchQuery.value) {
    url.searchParams.set('search', searchQuery.value);
  } else {
    url.searchParams.delete('search');
  }
  router.visit(url.pathname === '/' || url.pathname === '/katalog' ? url.toString() : `/katalog?search=${encodeURIComponent(searchQuery.value)}`, {
    preserveState: true,
    replace: true,
  });
};

const cleanWaNumber = computed(() => {
  let digits = String(shop.value.whatsapp_number || '').replace(/\D/g, '');

  // Awalan 0 diubah menjadi 62 (SRS 6.1-a-8).
  if (digits.startsWith('0')) {
    digits = '62' + digits.substring(1);
  } else if (digits.startsWith('8')) {
    digits = '62' + digits;
  }

  return digits;
});

const cleanIgUsername = computed(() => {
  return (shop.value.instagram_account || '').replace('@', '');
});

// Semakin banyak partnership yang ditambahkan, semakin kecil logo yang akan tertampil (Sesuai ketentuan user)
const partnerScaleClass = computed(() => {
  const count = props.partnerships?.length || 0;
  if (count > 12) return 'gap-1.5';
  if (count > 6) return 'gap-2';
  return 'gap-3';
});

const partnerImgClass = computed(() => {
  const count = props.partnerships?.length || 0;
  if (count > 12) return 'h-4 max-w-[50px]';
  if (count > 6) return 'h-6 max-w-[70px]';
  return 'h-8 max-w-[90px]';
});
</script>
