<template>
  <AdminLayout>
    <Head title="Detail Riwayat" />
    <div class="flex flex-col gap-6 w-full max-w-5xl mx-auto pb-12">
      <div class="flex flex-col gap-2">
        <Link prefetch href="/admin/riwayat-peminjaman" class="text-xs text-secondary hover:text-on-surface font-semibold inline-flex items-center gap-1 w-fit">
          <span class="material-symbols-outlined text-[16px]">arrow_back</span>
          <span>Kembali ke Riwayat</span>
        </Link>
        <div class="flex flex-wrap items-center gap-3">
          <h1 class="font-headline-lg text-xl font-bold text-on-surface">Detail Peminjaman {{ rental.booking_code || `#${rental.id}` }}</h1>
          <span
            class="px-2.5 py-1 rounded-full text-[12px] font-bold uppercase tracking-wider"
            :class="rental.status === 'completed' ? 'bg-whatsapp-cta/15 text-whatsapp-cta' : 'bg-error-container text-error'"
          >
            {{ rental.status_label }}
          </span>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <section class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col gap-3 text-xs">
          <h2 class="font-bold text-sm text-on-surface border-b border-border-subtle/50 pb-3">Peminjam</h2>
          <Link prefetch v-if="rental.borrower" :href="`/admin/peminjam/${rental.borrower.id}`" class="font-bold text-sm text-on-surface hover:text-primary transition-colors w-fit">
            {{ rental.borrower.name }}
          </Link>
          <span class="text-secondary">ID #{{ rental.borrower?.id }} • {{ rental.borrower?.whatsapp_number }}</span>
          <span class="text-secondary">{{ rental.borrower?.email }}</span>
          <span class="text-secondary">{{ rental.borrower?.address }}</span>
        </section>

        <section class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col gap-3 text-xs">
          <h2 class="font-bold text-sm text-on-surface border-b border-border-subtle/50 pb-3">Alat</h2>
          <div class="flex items-center gap-3">
            <img v-if="rental.product?.primary_image" :src="rental.product.primary_image.image_path" :alt="rental.product.name" class="w-14 h-14 rounded-xl object-cover bg-surface-muted shrink-0" />
            <div class="flex flex-col gap-1">
              <span class="font-bold text-sm text-on-surface">{{ rental.product?.name || '-' }}</span>
              <span class="text-secondary">{{ rental.product?.category?.name || '-' }} • {{ rental.product?.model_code || 'SKU' }}</span>
              <span class="text-secondary">{{ rental.quantity }} unit</span>
            </div>
          </div>
        </section>
      </div>

      <section class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col gap-3 text-xs">
        <h2 class="font-bold text-sm text-on-surface border-b border-border-subtle/50 pb-3">Rincian Sewa</h2>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div v-for="row in details" :key="row.label" class="flex flex-col gap-0.5">
            <dt class="text-secondary">{{ row.label }}</dt>
            <dd class="font-semibold text-on-surface">{{ row.value }}</dd>
          </div>
          <div class="flex flex-col gap-0.5">
            <dt class="text-secondary">Invoice</dt>
            <dd class="font-semibold text-on-surface">
              <Link prefetch v-if="invoice" :href="`/admin/invoice/${invoice.id}`" class="text-primary hover:underline">{{ invoice.invoice_number }}</Link>
              <span v-else>-</span>
            </dd>
          </div>
        </dl>
      </section>

      <section v-if="rental.extensions?.length" class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col gap-3 text-xs">
        <h2 class="font-bold text-sm text-on-surface border-b border-border-subtle/50 pb-3">Perpanjangan</h2>
        <div v-for="ext in rental.extensions" :key="ext.id" class="flex flex-wrap items-center justify-between gap-2">
          <span class="text-on-surface">{{ formatDateTime(ext.old_end_date) }} menjadi {{ formatDateTime(ext.new_end_date) }}</span>
          <span class="text-secondary">{{ formatCurrency(ext.extension_fee) }} • {{ ext.status_label }}<span v-if="ext.approver"> oleh {{ ext.approver.name }}</span></span>
        </div>
      </section>

      <section class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col gap-3 text-xs">
        <h2 class="font-bold text-sm text-on-surface border-b border-border-subtle/50 pb-3">Riwayat Status</h2>
        <div v-for="log in rental.status_logs" :key="log.id" class="flex flex-wrap items-center justify-between gap-2">
          <span class="text-on-surface">
            <strong>{{ log.status_label }}</strong> • {{ log.product?.name || '-' }}<span v-if="log.note" class="text-secondary"> • {{ log.note }}</span>
          </span>
          <span class="text-secondary">{{ log.user?.name || 'Sistem' }}, {{ formatDateTime(log.created_at) }}</span>
        </div>
        <p v-if="!rental.status_logs?.length" class="text-secondary">Belum ada perubahan status yang tercatat.</p>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useCart } from '@/Composables/useCart';

const props = defineProps({
  rental: Object,
  rental_days: Number,
  invoice: Object,
});

const { formatCurrency } = useCart();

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

const details = computed(() => [
  { label: 'Mulai', value: formatDateTime(props.rental.start_date) },
  { label: 'Selesai', value: formatDateTime(props.rental.end_date) },
  { label: 'Durasi', value: `${props.rental_days} hari, paket ${props.rental.duration_type === '12_jam' ? '12 jam' : '24 jam'}` },
  { label: 'Biaya sewa', value: formatCurrency(props.rental.rental_fee) },
  { label: 'Dibuat oleh', value: props.rental.creator?.name || '-' },
  { label: 'Catatan', value: props.rental.notes || '-' },
]);
</script>
