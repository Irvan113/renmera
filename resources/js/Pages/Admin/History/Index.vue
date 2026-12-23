<template>
  <AdminLayout>
    <Head title="Riwayat Peminjaman" />
    <div class="flex flex-col gap-6 w-full max-w-6xl mx-auto pb-12">
      
      <!-- Top Title -->
      <div>
        <h1 class="font-headline-lg text-xl font-bold text-on-surface">Riwayat Peminjaman Alat</h1>
        <p class="text-sm text-secondary mt-0.5">
          Arsip peminjaman seluruh alat studio. Menampilkan nama peminjam dan nama alat yang dipinjam.
        </p>
      </div>

      <!-- Search Bar -->
      <div class="p-4 bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
          <div class="relative w-full sm:w-80">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-secondary text-[18px]">search</span>
            <input aria-label="Cari nama peminjam atau nama alat" 
              v-model="search"
              @keyup.enter="handleSearch"
              type="text" 
              placeholder="Cari nama peminjam atau nama alat..." 
              class="w-full pl-10 pr-4 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle/60 focus:bg-surface-clean focus:outline-none"
            />
          </div>

          <!-- Filter tanggal peminjaman (SRS 6.1-l-2) -->
          <input aria-label="Filter tanggal mulai peminjaman"
            v-model="dateFilter"
            @change="handleSearch"
            type="date"
            class="px-3 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle/60 focus:bg-surface-clean focus:outline-none"
            title="Filter tanggal mulai peminjaman"
          />

          <button
            v-if="dateFilter"
            type="button"
            @click="dateFilter = ''; handleSearch()"
            class="px-3 py-2 rounded-xl bg-surface-muted text-xs font-semibold text-secondary hover:text-on-surface transition-colors"
          >
            Reset Tanggal
          </button>
        </div>

        <span class="text-xs text-secondary font-semibold">
          Total Riwayat: {{ history.total || 0 }}
        </span>
      </div>

      <!-- TABEL RIWAYAT PEMINJAMAN:
           Menampilkan Nama Peminjam & Nama Alat yang Dipinjam Sesuai Ketentuan User -->
      <div class="bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden">
        <!-- Kartu di ponsel -->
        <div class="md:hidden divide-y divide-border-subtle/40">
          <div v-for="log in history.data" :key="log.id" class="p-4 flex flex-col gap-2 text-xs">
            <div class="flex items-start justify-between gap-3">
              <Link prefetch v-if="log.borrower?.id" :href="`/admin/peminjam/${log.borrower.id}`" class="font-bold text-sm text-on-surface">{{ log.borrower?.name }}</Link>
              <span v-else class="font-bold text-sm text-on-surface">{{ log.borrower?.name }}</span>
              <span class="px-2.5 py-0.5 rounded-full text-[12px] font-bold shrink-0" :class="log.status === 'completed' ? 'bg-whatsapp-cta/15 text-whatsapp-cta' : 'bg-error-container text-error'">
                {{ log.status_label || (log.status === 'completed' ? 'Selesai' : 'Dibatalkan') }}
              </span>
            </div>
            <span class="font-semibold text-on-surface">{{ log.product?.name }}</span>
            <span class="text-secondary">{{ formatDate(log.start_date) }} s/d {{ formatDate(log.end_date) }} • {{ log.duration_type === '12_jam' ? '12 Jam' : '24 Jam' }}</span>
            <Link prefetch :href="`/admin/riwayat-peminjaman/${log.id}`" class="py-2.5 rounded-xl bg-surface-muted text-primary font-bold text-center">Lihat Detail</Link>
          </div>
        </div>

        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-surface-muted/80 text-secondary uppercase font-semibold border-b border-border-subtle/60">
              <tr>
                <th class="py-3.5 px-6">Nama Peminjam</th>
                <th class="py-3.5 px-6">Nama Alat yang Dipinjam</th>
                <th class="py-3.5 px-6">Periode Sewa</th>
                <th class="py-3.5 px-6">Durasi</th>
                <th class="py-3.5 px-6 text-right">Status</th>
                <th class="py-3.5 px-6 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle/40">
              <tr v-for="log in history.data" :key="log.id" class="hover:bg-surface-muted/50 transition-colors">
                
                <!-- 1. Nama Peminjam -->
                <td class="py-3.5 px-6">
                  <div class="flex items-center gap-3">
                    <img 
                      :src="log.borrower?.selfie_preview_url || log.borrower?.selfie_path || 'https://via.placeholder.com/40'" 
                      :alt="log.borrower?.name" 
                      class="w-9 h-9 rounded-xl object-cover bg-surface-muted border border-border-subtle shrink-0" 
                    />
                    <div class="flex flex-col">
                      <Link prefetch v-if="log.borrower?.id" :href="`/admin/peminjam/${log.borrower.id}`" class="font-bold text-sm text-on-surface hover:text-primary transition-colors">
                        {{ log.borrower?.name }}
                      </Link>
                      <span v-else class="font-bold text-sm text-on-surface">{{ log.borrower?.name }}</span>
                      <span class="text-[12px] text-secondary">{{ log.borrower?.whatsapp_number }}</span>
                    </div>
                  </div>
                </td>

                <!-- 2. Nama Alat yang Dipinjam -->
                <td class="py-3.5 px-6">
                  <div class="flex flex-col">
                    <Link prefetch v-if="log.product?.id" :href="`/admin/booking/gear/${log.product.id}`" class="font-bold text-sm text-on-surface hover:text-primary transition-colors">
                      {{ log.product?.name }}
                    </Link>
                    <span v-else class="font-bold text-sm text-on-surface">{{ log.product?.name }}</span>
                    <span class="text-[12px] text-secondary font-mono">{{ log.product?.model_code || 'CG-ITEM' }}</span>
                  </div>
                </td>

                <!-- 3. Periode Sewa -->
                <td class="py-3.5 px-6 text-secondary">
                  <div class="flex items-center gap-1.5 font-medium">
                    <span>{{ formatDate(log.start_date) }}</span>
                    <span>s/d</span>
                    <span class="text-on-surface font-semibold">{{ formatDate(log.end_date) }}</span>
                  </div>
                </td>

                <!-- 4. Durasi -->
                <td class="py-3.5 px-6">
                  <span class="px-2.5 py-1 rounded-lg bg-surface-muted text-on-surface font-semibold text-[12px]">
                    {{ log.duration_type === '12_jam' ? '12 Jam' : '24 Jam' }}
                  </span>
                </td>

                <!-- 5. Status -->
                <td class="py-3.5 px-6 text-right">
                  <span 
                    class="px-2.5 py-1 rounded-full text-[12px] font-bold uppercase tracking-wider"
                    :class="log.status === 'completed' 
                      ? 'bg-whatsapp-cta/15 text-whatsapp-cta' 
                      : 'bg-error-container text-error'"
                  >
                    {{ log.status_label || (log.status === 'completed' ? 'Selesai' : 'Dibatalkan') }}
                  </span>
                </td>

                <!-- 6. Detail -->
                <td class="py-3.5 px-6 text-right">
                  <Link prefetch :href="`/admin/riwayat-peminjaman/${log.id}`" class="text-xs text-primary font-bold hover:underline whitespace-nowrap">
                    Lihat Detail
                  </Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <p v-if="history.data.length === 0" class="text-sm text-secondary p-8 text-center">
          {{ filters?.search || filters?.date ? 'Data tidak ditemukan.' : 'Belum ada riwayat peminjaman yang tercatat.' }}
        </p>

        <!-- Pagination -->
        <div v-if="history.links && history.links.length > 3" class="p-4 border-t border-border-subtle/50 flex items-center justify-between">
          <span class="text-xs text-secondary">Halaman {{ history.current_page }} dari {{ history.last_page }}</span>
          <div class="flex items-center gap-1">
            <Link prefetch
              v-for="(link, i) in history.links" 
              :key="i"
              :href="link.url || '#'" 
              class="px-3 py-1.5 rounded-lg text-xs font-semibold"
              :class="link.active ? 'bg-primary-container text-on-primary' : 'bg-surface-muted text-secondary hover:text-on-surface'"
              v-html="link.label"
            />
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
  history: Object,
  filters: Object,
});

const search = ref(props.filters?.search || '');
const dateFilter = ref(props.filters?.date || '');

const handleSearch = () => {
  router.get('/admin/riwayat-peminjaman', {
    search: search.value,
    date: dateFilter.value,
  }, { preserveState: true, replace: true });
};

const formatDate = (dateStr) => {
  if (!dateStr) return '-';
  const d = new Date(dateStr);
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};
</script>
