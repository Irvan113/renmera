<template>
  <AdminLayout>
    <div class="flex flex-col gap-6 w-full max-w-7xl mx-auto pb-12">
      
      <!-- Top Title -->
      <div>
        <h1 class="font-headline-lg text-xl font-bold text-on-surface">Kelola Booking & Status Peminjaman Alat</h1>
        <p class="text-xs text-secondary mt-0.5">
          Pilih salah satu alat di bawah untuk membuka halaman jadwal tanggal peminjaman, perpanjangan sewa, dan daftar customer peminjam.
        </p>
      </div>

      <!-- Search Bar -->
      <div class="p-4 bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="relative w-full sm:w-80">
          <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-secondary text-[18px]">search</span>
          <input 
            v-model="search"
            @keyup.enter="handleSearch"
            type="text" 
            placeholder="Cari nama atau model SKU alat..." 
            maxlength="50"
            class="w-full pl-10 pr-4 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle/60 focus:bg-surface-clean focus:outline-none"
          />
        </div>

        <div class="flex items-center gap-3">
          <span class="hidden md:inline text-xs text-secondary font-semibold">
            Klik pada kartu alat untuk mengelola daftar peminjam
          </span>
          <Link
            href="/admin/booking/create"
            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-sm transition-all active:scale-95 shrink-0"
          >
            <span class="material-symbols-outlined text-[18px]">add_box</span>
            <span>Buat Booking Baru</span>
          </Link>
        </div>
      </div>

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
                <span class="font-mono text-[11px] font-bold text-primary">{{ group.booking_code }}</span>
                <span class="font-bold text-sm text-on-surface">{{ group.borrower_name }}</span>
                <span class="text-[11px] text-secondary">{{ group.whatsapp_number }}</span>
              </div>
              <span class="text-[11px] text-secondary">
                {{ group.products.map(p => `${p.name} x${p.quantity}`).join(' • ') }}
              </span>
              <span class="text-[11px] text-secondary flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px] text-tertiary">calendar_clock</span>
                {{ formatDateTime(group.start_date) }} s/d {{ formatDateTime(group.end_date) }}
              </span>
            </div>

            <div class="flex items-center justify-between lg:justify-end gap-4 shrink-0">
              <div class="flex flex-col text-right">
                <span class="text-[10px] uppercase tracking-wider text-secondary font-bold">{{ group.total_units }} Unit</span>
                <span class="font-bold text-sm text-on-surface tabular-nums">{{ formatCurrency(group.total_amount) }}</span>
              </div>
              <Link
                :href="`/admin/booking/batch/${group.booking_code}`"
                class="px-3 py-2 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold transition-all active:scale-95"
              >
                Kelola & ACC
              </Link>
            </div>
          </div>
        </div>
      </section>

      <!-- Grid Peralatan yang Dikelola Jadwalnya -->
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
            <span class="absolute top-2 left-2 px-2 py-0.5 rounded-lg bg-surface-clean/90 text-on-surface text-[10px] font-bold">
              {{ item.category?.name }}
            </span>
            <span 
              class="absolute top-2 right-2 px-2 py-0.5 rounded-full text-[10px] font-bold"
              :class="item.pending_borrowers_count > 0 ? 'bg-primary-fixed text-on-primary-fixed' : (item.active_borrowers_count > 0 ? 'bg-primary-fixed text-primary' : 'bg-whatsapp-cta/15 text-whatsapp-cta')"
            >
              <template v-if="item.pending_borrowers_count > 0">{{ item.pending_borrowers_count }} Menunggu ACC</template>
              <template v-else-if="item.active_borrowers_count > 0">{{ item.active_borrowers_count }} Peminjam Aktif</template>
              <template v-else>Ready di Rak</template>
            </span>
          </div>

          <!-- Title & Action -->
          <div class="flex flex-col gap-1">
            <span class="text-[11px] text-secondary font-mono">{{ item.model_code || 'SKU' }}</span>
            <h3 class="font-bold text-sm text-on-surface line-clamp-2 group-hover:text-primary transition-colors">
              {{ item.name }}
            </h3>
          </div>

          <!-- Bottom Button -->
          <div class="pt-2 border-t border-border-subtle/50 flex items-center justify-between text-xs">
            <span class="text-secondary">Stok: <strong>{{ item.total_stock }} Unit</strong></span>
            <span class="text-primary font-bold flex items-center gap-0.5">
              <span>Kelola Peminjam</span>
              <span class="material-symbols-outlined text-[16px]">chevron_right</span>
            </span>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useCart } from '@/Composables/useCart';

const { formatCurrency } = useCart();

const props = defineProps({
  products: Object,
  pending_groups: {
    type: Array,
    default: () => [],
  },
  filters: Object,
});

const search = ref(props.filters?.search || '');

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
  router.get('/admin/booking', { search: search.value }, { preserveState: true, replace: true });
};

const openGearSchedule = (item) => {
  router.visit(`/admin/booking/gear/${item.id}`);
};
</script>
