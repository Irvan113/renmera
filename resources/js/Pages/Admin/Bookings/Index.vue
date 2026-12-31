<template>
  <AdminLayout>
    <Head title="Booking & Rental" />
    <div class="flex flex-col gap-6 w-full max-w-7xl mx-auto pb-12">
      
      <!-- Top Title -->
      <div>
        <h1 class="font-headline-lg text-xl font-bold text-on-surface">Kelola Booking & Status Peminjaman Alat</h1>
        <p class="text-sm text-secondary mt-0.5">
          Pilih salah satu alat di bawah untuk membuka halaman jadwal tanggal peminjaman, perpanjangan sewa, dan daftar peminjam.
        </p>
      </div>

      <!-- Search Bar -->
      <div class="p-4 bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="relative w-full sm:w-80">
          <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-secondary text-[18px]">search</span>
          <input aria-label="Cari nama atau model SKU alat" 
            v-model="search"
            @keyup.enter="handleSearch"
            type="text" 
            placeholder="Cari nama atau model SKU alat..." 
            class="w-full pl-10 pr-4 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle/60 focus:bg-surface-clean focus:outline-none"
          />
        </div>

        <div class="flex items-center gap-3">
          <span class="hidden md:inline text-xs text-secondary font-semibold">
            Klik pada kartu alat untuk mengelola daftar peminjam
          </span>
          <Link prefetch
            href="/admin/booking/create"
            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-sm transition-all active:scale-95 shrink-0"
          >
            <span class="material-symbols-outlined text-[18px]">add_box</span>
            <span>Buat Booking Baru</span>
          </Link>
        </div>
      </div>

      <!-- CARI BOOKING: ID, nama peminjam, atau tanggal (SRS 4.1.2) -->
      <section class="bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden">
        <form @submit.prevent="runSearch" class="p-4 flex flex-wrap items-center gap-2">
          <div class="relative w-full sm:w-80">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-secondary text-[18px]">search</span>
            <input aria-label="Cari booking: ID atau nama peminjam" 
              v-model="bookingSearch"
              type="text" 
              placeholder="Cari booking: ID atau nama peminjam..." 
              class="w-full pl-10 pr-4 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle/60 focus:bg-surface-clean focus:outline-none"
            />
          </div>
          <input aria-label="Booking yang sedang berjalan pada tanggal ini"
            v-model="bookingDate"
            type="date"
            class="px-3 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle/60 focus:bg-surface-clean focus:outline-none"
            title="Booking yang sedang berjalan pada tanggal ini"
          />
          <button
            type="submit"
            class="px-4 py-2 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-sm transition-all active:scale-95"
          >
            Cari
          </button>
          <button
            v-if="booking_results"
            type="button"
            @click="resetBookingSearch"
            class="px-3 py-2 rounded-xl bg-surface-muted text-xs font-semibold text-secondary hover:text-on-surface transition-colors"
          >
            Reset
          </button>
          <span v-if="searchError" class="text-xs text-error">{{ searchError }}</span>
        </form>

        <template v-if="booking_results">
          <div v-if="booking_results.data.length > 0" class="divide-y divide-border-subtle/40 border-t border-border-subtle/50">
            <div
              v-for="booking in booking_results.data"
              :key="booking.id"
              class="p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3"
            >
              <div class="flex flex-col gap-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                  <span class="font-mono text-[12px] font-bold text-primary">{{ booking.id }}</span>
                  <span class="font-bold text-sm text-on-surface">{{ booking.borrower_name }}</span>
                  <span class="text-[12px] text-secondary">{{ booking.whatsapp_number }}</span>
                  <span
                    v-for="status in booking.statuses"
                    :key="status"
                    class="px-2 py-0.5 rounded-full bg-surface-muted text-secondary text-[12px] font-bold"
                  >
                    {{ status }}
                  </span>
                </div>
                <span class="text-[12px] text-secondary">
                  {{ booking.products.map(p => `${p.name} x${p.quantity}`).join(' • ') }}
                </span>
                <span class="text-[12px] text-secondary flex items-center gap-1">
                  <span class="material-symbols-outlined text-[14px] text-tertiary">calendar_clock</span>
                  {{ formatDateTime(booking.start_date) }} s/d {{ formatDateTime(booking.end_date) }}
                </span>
              </div>
              <Link prefetch
                :href="bookingUrl(booking)"
                class="px-3 py-2 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold transition-all active:scale-95 shrink-0"
              >
                Buka Booking
              </Link>
            </div>
          </div>
          <p v-else class="p-4 border-t border-border-subtle/50 text-sm text-secondary text-center">Data tidak ditemukan.</p>

          <div v-if="booking_results.last_page > 1" class="p-4 border-t border-border-subtle/50 flex items-center justify-between">
            <span class="text-xs text-secondary">Halaman {{ booking_results.current_page }} dari {{ booking_results.last_page }} ({{ booking_results.total }} booking)</span>
            <div class="flex items-center gap-1">
              <Link prefetch
                v-for="(link, i) in booking_results.links"
                :key="i"
                :href="link.url || '#'"
                preserve-scroll
                class="px-3 py-1.5 rounded-lg text-xs font-semibold"
                :class="link.active ? 'bg-primary-container text-on-primary' : 'bg-surface-muted text-secondary hover:text-on-surface'"
                v-html="link.label"
              />
            </div>
          </div>
        </template>
      </section>

      <!-- BOOKING BATCH YANG MENUNGGU ACC -->
      <section v-if="pending_groups && pending_groups.length > 0" class="bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden">
        <div class="p-4 border-b border-border-subtle/50 flex items-center justify-between">
          <h2 class="font-bold text-sm text-on-surface flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-primary">pending_actions</span>
            Booking Menunggu ACC
          </h2>
          <span class="text-xs text-secondary font-semibold">{{ pending_groups.length }} Booking Batch</span>
        </div>

        <div class="divide-y divide-border-subtle/40">
          <div
            v-for="group in pending_groups"
            :key="group.booking_code"
            class="p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3"
          >
            <div class="flex flex-col gap-1 min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <span class="font-mono text-[12px] font-bold text-primary">{{ group.booking_code }}</span>
                <span class="font-bold text-sm text-on-surface">{{ group.borrower_name }}</span>
                <span class="text-[12px] text-secondary">{{ group.whatsapp_number }}</span>
              </div>
              <span class="text-[12px] text-secondary">
                {{ group.products.map(p => `${p.name} x${p.quantity}`).join(' • ') }}
              </span>
              <span class="text-[12px] text-secondary flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px] text-tertiary">calendar_clock</span>
                {{ formatDateTime(group.start_date) }} s/d {{ formatDateTime(group.end_date) }}
              </span>
            </div>

            <div class="flex items-center justify-between lg:justify-end gap-4 shrink-0">
              <div class="flex flex-col text-right">
                <span class="text-[12px] uppercase tracking-wider text-secondary font-bold">{{ group.total_units }} Unit</span>
                <span class="font-bold text-sm text-on-surface tabular-nums">{{ formatCurrency(group.total_amount) }}</span>
              </div>
              <Link prefetch
                :href="`/admin/booking/batch/${group.booking_code}`"
                class="px-3 py-2 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold transition-all active:scale-95"
              >
                Kelola & ACC
              </Link>
            </div>
          </div>
        </div>
      </section>

      <!-- Grid Alat yang Dikelola Jadwalnya -->
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
        <div 
          v-for="item in products.data" 
          :key="item.id"
          class="bg-surface-clean rounded-2xl p-4 shadow-xs border border-border-subtle/60 hover:shadow-md transition-all flex flex-col justify-between gap-4 group cursor-pointer"
          @click="openGearSchedule(item)"
        >
          <!-- Thumbnail & Badges -->
          <div class="relative aspect-[4/3] w-full rounded-xl bg-surface-muted p-2 flex items-center justify-center overflow-hidden">
            <img 
              :src="item.primary_image?.image_path || 'https://via.placeholder.com/300x200'" 
              :alt="item.name" 
              class="w-full h-full object-contain group-hover:scale-105 transition-transform" 
            />
            <span class="absolute top-2 left-2 px-2 py-0.5 rounded-lg bg-surface-clean/90 text-on-surface text-[12px] font-bold">
              {{ item.category?.name }}
            </span>
            <span 
              class="absolute top-2 right-2 px-2 py-0.5 rounded-full text-[12px] font-bold"
              :class="item.pending_borrowers_count > 0 ? 'bg-primary-fixed text-on-primary-fixed' : (item.active_borrowers_count > 0 ? 'bg-primary-fixed text-primary' : 'bg-whatsapp-cta/15 text-whatsapp-cta')"
            >
              <template v-if="item.pending_borrowers_count > 0">{{ item.pending_borrowers_count }} Menunggu ACC</template>
              <template v-else-if="item.active_borrowers_count > 0">{{ item.active_borrowers_count }} Peminjam Aktif</template>
              <template v-else>Tersedia di Rak</template>
            </span>
          </div>

          <!-- Title & Action -->
          <div class="flex flex-col gap-1">
            <span class="text-[12px] text-secondary font-mono">{{ item.model_code || 'SKU' }}</span>
            <h3 class="font-bold text-sm text-on-surface line-clamp-2 group-hover:text-primary transition-colors">
              {{ item.name }}
            </h3>
          </div>

          <!-- Bottom Button -->
          <div class="pt-2 border-t border-border-subtle/50 flex items-center justify-between text-xs">
            <span class="text-secondary">Stok: <strong>{{ item.available_stock }} dari {{ item.total_stock }} Unit</strong></span>
            <Link prefetch :href="`/admin/booking/gear/${item.id}`" @click.stop class="text-primary font-bold flex items-center gap-0.5 hover:underline">
              <span>Kelola Peminjam</span>
              <span class="material-symbols-outlined text-[16px]">chevron_right</span>
            </Link>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div v-if="products.links && products.links.length > 3" class="p-4 border-t border-border-subtle/50 flex items-center justify-between">
        <span class="text-xs text-secondary">Halaman {{ products.current_page }} dari {{ products.last_page }}</span>
        <div class="flex items-center gap-1">
          <Link prefetch
            v-for="(link, i) in products.links" 
            :key="i"
            :href="link.url || '#'" 
            preserve-scroll
            class="px-3 py-1.5 rounded-lg text-xs font-semibold"
            :class="link.active ? 'bg-primary-container text-on-primary' : 'bg-surface-muted text-secondary hover:text-on-surface'"
            v-html="link.label"
          />
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useCart } from '@/Composables/useCart';

const { formatCurrency } = useCart();

const props = defineProps({
  products: Object,
  pending_groups: {
    type: Array,
    default: () => [],
  },
  booking_results: {
    type: Object,
    default: null,
  },
  filters: Object,
});

const search = ref(props.filters?.search || '');
const bookingSearch = ref(props.filters?.booking || '');
const bookingDate = ref(props.filters?.date || '');

const page = usePage();
const searchError = computed(() => page.props.errors?.booking || page.props.errors?.date || '');

const formatDateTime = (dtStr) => {
  if (!dtStr) return '-';
  const d = new Date(dtStr);
  return d.toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }) + ' WIB';
};

const handleSearch = () => {
  runSearch();
};

/** Pencarian alat dan pencarian booking berjalan bersama; yang kosong tidak dikirim. */
const runSearch = () => {
  const filters = { search: search.value, booking: bookingSearch.value, date: bookingDate.value };
  const filled = Object.fromEntries(Object.entries(filters).filter(([, value]) => value));
  router.get('/admin/booking', filled, { preserveState: true, preserveScroll: true, replace: true });
};

const resetBookingSearch = () => {
  bookingSearch.value = '';
  bookingDate.value = '';
  runSearch();
};

/** Peminjaman tanpa kode booking dibuka dari jadwal alatnya. */
const bookingUrl = (booking) => booking.booking_code
  ? `/admin/booking/batch/${booking.booking_code}`
  : `/admin/booking/gear/${booking.product_id}?status=all&search=${encodeURIComponent(booking.borrower_name)}`;

const openGearSchedule = (item) => {
  router.visit(`/admin/booking/gear/${item.id}`);
};
</script>
