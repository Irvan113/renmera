<template>
  <AdminLayout>
    <Head title="Laporan Bentrok" />
    <div class="flex flex-col gap-6 w-full max-w-6xl mx-auto pb-12">
      <div>
        <h1 class="font-headline-lg text-xl font-bold text-on-surface">Laporan Booking Bentrok</h1>
        <p class="text-sm text-secondary mt-0.5">
          Booking yang ditolak karena alat dan waktunya sudah dipakai booking lain. Hubungi peminjamnya, ubah booking bila perlu, lalu tandai selesai.
        </p>
      </div>

      <div class="flex items-center gap-2">
        <Link prefetch
          v-for="tab in tabs"
          :key="tab.value"
          :href="`/admin/laporan-bentrok?status=${tab.value}`"
          class="px-3 py-2 rounded-xl text-xs font-bold transition-all shadow-xs"
          :class="status === tab.value ? 'bg-on-surface text-surface-clean' : 'bg-surface-clean text-secondary hover:text-on-surface'"
        >
          {{ tab.label }}
        </Link>
      </div>

      <article
        v-for="conflict in conflicts.data"
        :key="conflict.id"
        class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col gap-4"
      >
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
          <div class="flex flex-col gap-1">
            <div class="flex flex-wrap items-center gap-2">
              <Link prefetch v-if="conflict.borrower_id" :href="`/admin/peminjam/${conflict.borrower_id}`" class="font-bold text-sm text-on-surface hover:text-primary transition-colors">
                {{ conflict.borrower_name }}
              </Link>
              <span v-else class="font-bold text-sm text-on-surface">{{ conflict.borrower_name }}</span>
              <span class="px-2 py-0.5 rounded-full bg-primary-fixed text-primary text-[12px] font-bold">{{ conflict.source_label }}</span>
            </div>
            <span class="text-xs text-secondary">{{ formatDateTime(conflict.start_date) }} s/d {{ formatDateTime(conflict.end_date) }}</span>
            <span class="text-[12px] text-secondary">
              Dilaporkan oleh {{ conflict.reporter?.name || '-' }}, {{ formatDateTime(conflict.updated_at) }}
            </span>
          </div>

          <div class="flex items-center gap-2 shrink-0">
            <a
              v-if="conflict.borrower_whatsapp"
              :href="`https://wa.me/${waNumber(conflict.borrower_whatsapp)}`"
              target="_blank"
              rel="noopener noreferrer"
              class="px-3 py-2 rounded-xl bg-whatsapp-cta/15 text-whatsapp-cta text-xs font-bold"
            >
              WhatsApp
            </a>
            <Link prefetch
              v-if="conflict.rental"
              :href="conflict.rental.booking_code ? `/admin/booking/batch/${conflict.rental.booking_code}` : `/admin/booking/gear/${conflict.rental.product_id}`"
              class="px-3 py-2 rounded-xl bg-surface-muted text-on-surface text-xs font-bold hover:bg-surface-container"
            >
              Buka Booking
            </Link>
          </div>
        </div>

        <div v-for="item in conflict.items" :key="item.product_id" class="p-3 bg-surface-muted rounded-xl flex flex-col gap-2 text-xs">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <Link prefetch :href="`/admin/booking/gear/${item.product_id}`" class="font-bold text-on-surface hover:text-primary transition-colors">{{ item.product_name }}</Link>
            <span class="text-error font-bold">Diminta {{ item.requested }} unit, tersisa {{ item.available }}</span>
          </div>
          <div v-for="clash in item.clashes" :key="clash.rental_id" class="text-secondary">
            Bentrok dengan
            <Link prefetch :href="clash.booking_code ? `/admin/booking/batch/${clash.booking_code}` : `/admin/booking/gear/${item.product_id}`" class="font-bold text-on-surface hover:text-primary transition-colors">{{ clash.borrower_name }}</Link>
            ({{ clash.quantity }} unit), {{ formatDateTime(clash.start_date) }} s/d {{ formatDateTime(clash.end_date) }}
          </div>
        </div>

        <form v-if="conflict.status === 'baru'" @submit.prevent="resolve(conflict)" class="flex flex-col sm:flex-row gap-2">
          <input aria-label="Catatan penyelesaian (opsional)"
            v-model="notes[conflict.id]"
            type="text"
            maxlength="500"
            placeholder="Catatan penyelesaian (opsional)"
            class="flex-1 px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
          />
          <button type="submit" class="px-6 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-sm transition-all active:scale-95">
            Tandai Selesai
          </button>
        </form>
        <p v-else class="text-sm text-secondary">
          Selesai oleh {{ conflict.resolver?.name || '-' }}, {{ formatDateTime(conflict.resolved_at) }}<span v-if="conflict.resolution_note">. Catatan: {{ conflict.resolution_note }}</span>
        </p>
      </article>

      <p v-if="conflicts.data.length === 0" class="text-sm text-secondary p-8 text-center bg-surface-clean rounded-2xl border border-border-subtle/50">
        {{ status === 'baru' ? 'Tidak ada bentrok yang perlu ditangani.' : 'Belum ada laporan yang diselesaikan.' }}
      </p>

      <!-- Pagination -->
      <div v-if="conflicts.links && conflicts.links.length > 3" class="flex items-center justify-between">
        <span class="text-xs text-secondary">Halaman {{ conflicts.current_page }} dari {{ conflicts.last_page }}</span>
        <div class="flex items-center gap-1">
          <Link prefetch
            v-for="(link, i) in conflicts.links" 
            :key="i"
            :href="link.url || '#'" 
            class="px-3 py-1.5 rounded-lg text-xs font-semibold"
            :class="link.active ? 'bg-primary-container text-on-primary' : 'bg-surface-clean text-secondary hover:text-on-surface'"
            v-html="link.label"
          />
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({
  conflicts: Object,
  status: String,
});

const tabs = [
  { value: 'baru', label: 'Perlu Ditangani' },
  { value: 'selesai', label: 'Selesai' },
];

const notes = reactive({});

const resolve = (conflict) => {
  router.post(`/admin/laporan-bentrok/${conflict.id}/selesai`, {
    resolution_note: notes[conflict.id] || '',
  }, { preserveScroll: true });
};

const waNumber = (number) => String(number).replace(/\D/g, '').replace(/^0/, '62');

const formatDateTime = (value) => {
  if (!value) return '-';
  return new Date(value).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    timeZone: 'Asia/Jakarta',
  }) + ' WIB';
};
</script>
