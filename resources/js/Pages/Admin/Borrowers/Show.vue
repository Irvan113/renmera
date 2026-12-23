<template>
  <AdminLayout>
    <Head :title="borrower.name" />
    <div class="flex flex-col gap-6 w-full max-w-6xl mx-auto pb-12">

      <!-- Top Bar -->
      <div class="flex items-center gap-3">
        <Link prefetch aria-label="Kembali" href="/admin/peminjam" class="p-2 rounded-xl bg-surface-clean hover:bg-surface-muted text-secondary hover:text-on-surface transition-colors shadow-xs">
          <span class="material-symbols-outlined text-[20px]">arrow_back</span>
        </Link>
        <div>
          <h1 class="font-headline-lg text-xl font-bold text-on-surface">{{ borrower.name }}</h1>
          <p class="text-sm text-secondary mt-0.5">Profil Peminjam • Peminjaman • Invoice • Riwayat</p>
        </div>
      </div>

      <!-- PROFIL & STATISTIK -->
      <section class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col sm:flex-row gap-5">
          <div class="flex flex-col gap-2 shrink-0">
            <img :src="borrower.selfie_preview_url || borrower.selfie_path || '/images/placeholder-avatar.svg'" :alt="borrower.name" class="w-24 h-24 rounded-2xl object-cover bg-surface-muted border border-border-subtle" />
            <span class="inline-flex items-center justify-center gap-1 px-2 py-1 rounded-full text-[12px] font-bold" :class="borrower.is_verified ? 'bg-whatsapp-cta/15 text-whatsapp-cta' : 'bg-surface-muted text-secondary'">
              <span class="material-symbols-outlined text-[13px]">{{ borrower.is_verified ? 'verified' : 'pending' }}</span>
              {{ borrower.is_verified ? 'ID Terverifikasi' : 'Belum Lengkap' }}
            </span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1 text-xs">
            <div class="flex flex-col gap-0.5">
              <span class="text-[12px] uppercase tracking-wider text-secondary font-bold">Nama</span>
              <span class="font-bold text-on-surface">{{ borrower.name }}</span>
            </div>
            <div class="flex flex-col gap-0.5">
              <span class="text-[12px] uppercase tracking-wider text-secondary font-bold">WhatsApp</span>
              <a :href="`https://wa.me/${cleanNumber(borrower.whatsapp_number)}`" target="_blank" class="font-semibold text-whatsapp-cta hover:underline">{{ borrower.whatsapp_number }}</a>
            </div>
            <div class="flex flex-col gap-0.5">
              <span class="text-[12px] uppercase tracking-wider text-secondary font-bold">Email</span>
              <span class="text-on-surface">{{ borrower.email }}</span>
            </div>
            <div class="flex flex-col gap-0.5">
              <span class="text-[12px] uppercase tracking-wider text-secondary font-bold">Alamat</span>
              <span class="text-on-surface">{{ borrower.address }}</span>
            </div>
            <div class="flex flex-col gap-0.5">
              <span class="text-[12px] uppercase tracking-wider text-secondary font-bold">Foto KTP</span>
              <a v-if="borrower.ktp_preview_url || borrower.ktp_path" :href="borrower.ktp_preview_url || borrower.ktp_path" target="_blank" class="text-accent-blue hover:underline font-semibold">Lihat KTP Asli</a>
              <span v-else class="text-secondary italic">Belum dilampirkan</span>
            </div>
          </div>
        </div>

        <div class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 grid grid-cols-2 gap-3">
          <div class="flex flex-col gap-0.5">
            <span class="font-display-lg text-2xl font-bold text-on-surface tabular-nums">{{ summary.total_rentals }}</span>
            <span class="text-[12px] text-secondary">Total Sewa</span>
          </div>
          <div class="flex flex-col gap-0.5">
            <span class="font-display-lg text-2xl font-bold text-primary tabular-nums">{{ summary.active_rentals }}</span>
            <span class="text-[12px] text-secondary">Sedang Berjalan</span>
          </div>
          <div class="flex flex-col gap-0.5">
            <span class="font-display-lg text-2xl font-bold text-on-surface tabular-nums">{{ summary.total_units }}</span>
            <span class="text-[12px] text-secondary">Total Unit</span>
          </div>
          <div class="flex flex-col gap-0.5">
            <span class="font-display-lg text-lg font-bold text-on-surface tabular-nums">{{ formatCurrency(summary.total_spent) }}</span>
            <span class="text-[12px] text-secondary">Nilai Invoice</span>
          </div>
        </div>
      </section>

      <!-- PEMINJAMAN AKTIF / MENUNGGU ACC -->
      <section class="bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden">
        <div class="p-4 border-b border-border-subtle/50 flex items-center justify-between">
          <h2 class="font-bold text-sm text-on-surface flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-primary">event_available</span>
            Peminjaman Aktif & Menunggu ACC
          </h2>
          <span class="text-xs text-secondary font-semibold">{{ active_rentals.length }} Data</span>
        </div>

        <div v-if="active_rentals.length > 0" class="divide-y divide-border-subtle/40">
          <div v-for="rental in active_rentals" :key="rental.id" class="p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-col gap-1">
              <span class="font-bold text-sm text-on-surface">{{ rental.product?.name }}</span>
              <span class="text-[12px] text-secondary font-mono">{{ rental.product?.model_code || 'SKU' }} • {{ rental.quantity }} unit</span>
              <span class="text-[12px] text-secondary flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px] text-tertiary">calendar_clock</span>
                {{ formatDateTime(rental.start_date) }} s/d {{ formatDateTime(rental.end_date) }}
              </span>
            </div>

            <div class="flex items-center gap-2">
              <span class="px-2.5 py-0.5 rounded-full text-[12px] font-bold" :class="statusClass(rental.status)">{{ rental.status_label }}</span>
              <span class="font-bold text-xs text-on-surface tabular-nums">{{ formatCurrency(rental.rental_fee) }}</span>
              <Link prefetch
                :href="rental.booking_code ? `/admin/booking/batch/${rental.booking_code}` : `/admin/booking/gear/${rental.product_id}`"
                class="px-3 py-1.5 rounded-lg bg-surface-muted hover:bg-surface-container text-on-surface text-[12px] font-bold transition-all"
              >
                Lihat Booking
              </Link>
            </div>
          </div>
        </div>

        <p v-else class="text-sm text-secondary p-6 text-center">Tidak ada peminjaman aktif saat ini.</p>
      </section>

      <!-- INVOICE -->
      <section class="bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden">
        <div class="p-4 border-b border-border-subtle/50 flex items-center justify-between">
          <h2 class="font-bold text-sm text-on-surface flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-primary">receipt_long</span>
            Invoice
          </h2>
          <span class="text-xs text-secondary font-semibold">{{ invoices.length }} Invoice</span>
        </div>

        <div v-if="invoices.length > 0" class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-surface-muted/80 text-secondary uppercase font-semibold border-b border-border-subtle/60">
              <tr>
                <th class="py-3 px-4">No. Invoice</th>
                <th class="py-3 px-4">Tanggal</th>
                <th class="py-3 px-4 text-right">Total</th>
                <th class="py-3 px-4 text-center">Status</th>
                <th class="py-3 px-4 text-right">Tindakan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle/40">
              <tr v-for="inv in invoices" :key="inv.id" class="hover:bg-surface-muted/40 transition-colors">
                <td class="py-3 px-4 font-mono font-bold text-primary">{{ inv.invoice_number }}</td>
                <td class="py-3 px-4 text-secondary">{{ formatDate(inv.invoice_date) }}</td>
                <td class="py-3 px-4 text-right font-bold tabular-nums">{{ formatCurrency(inv.total_amount) }}</td>
                <td class="py-3 px-4 text-center">
                  <span class="px-2.5 py-0.5 rounded-full text-[12px] font-bold uppercase" :class="paymentClass(inv.payment_status)">{{ paymentLabel(inv.payment_status) }}</span>
                </td>
                <td class="py-3 px-4 text-right">
                  <div class="flex items-center justify-end gap-1">
                    <Link prefetch :href="`/admin/invoice/${inv.id}`" class="p-1.5 rounded-lg text-secondary hover:text-primary transition-colors" title="Detail & Cetak" aria-label="Detail & Cetak">
                      <span class="material-symbols-outlined text-[18px]">visibility</span>
                    </Link>
                    <a :href="`/admin/invoice/${inv.id}/pdf`" class="p-1.5 rounded-lg text-secondary hover:text-primary transition-colors" title="Unduh PDF" aria-label="Unduh PDF">
                      <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
                    </a>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <p v-else class="text-sm text-secondary p-6 text-center">Belum ada invoice untuk peminjam ini.</p>
      </section>

      <!-- RIWAYAT -->
      <section class="bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden">
        <div class="p-4 border-b border-border-subtle/50 flex items-center justify-between">
          <h2 class="font-bold text-sm text-on-surface flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-primary">history</span>
            Riwayat Peminjaman
          </h2>
          <Link prefetch href="/admin/riwayat-peminjaman" class="text-xs text-primary font-bold hover:underline">Lihat Semua Riwayat</Link>
        </div>

        <div v-if="history_rentals.length > 0" class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-surface-muted/80 text-secondary uppercase font-semibold border-b border-border-subtle/60">
              <tr>
                <th class="py-3 px-4">Alat</th>
                <th class="py-3 px-4">Periode</th>
                <th class="py-3 px-4 text-center">Durasi</th>
                <th class="py-3 px-4 text-right">Biaya</th>
                <th class="py-3 px-4 text-center">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle/40">
              <tr v-for="rental in history_rentals" :key="rental.id" class="hover:bg-surface-muted/40 transition-colors">
                <td class="py-3 px-4">
                  <div class="flex flex-col">
                    <span class="font-bold text-on-surface">{{ rental.product?.name }}</span>
                    <span class="text-[12px] text-secondary font-mono">{{ rental.product?.model_code || 'SKU' }}</span>
                  </div>
                </td>
                <td class="py-3 px-4 text-secondary">{{ formatDate(rental.start_date) }} s/d {{ formatDate(rental.end_date) }}</td>
                <td class="py-3 px-4 text-center">{{ rental.duration_type === '12_jam' ? '12 Jam' : '24 Jam' }}</td>
                <td class="py-3 px-4 text-right tabular-nums">{{ formatCurrency(rental.rental_fee) }}</td>
                <td class="py-3 px-4 text-center">
                  <span class="px-2.5 py-0.5 rounded-full text-[12px] font-bold" :class="statusClass(rental.status)">{{ rental.status_label }}</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <p v-else class="text-sm text-secondary p-6 text-center">Belum ada riwayat peminjaman.</p>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useCart } from '@/Composables/useCart';

defineProps({
  borrower: Object,
  active_rentals: Array,
  history_rentals: Array,
  invoices: Array,
  summary: Object,
});

const { formatCurrency } = useCart();

const cleanNumber = (num) => (num || '').replace(/\D/g, '');

const statusClass = (status) => ({
  pending: 'bg-primary-fixed text-on-primary-fixed',
  active: 'bg-whatsapp-cta/15 text-whatsapp-cta',
  completed: 'bg-surface-muted text-secondary',
  cancelled: 'bg-error-container text-error',
}[status] || 'bg-surface-muted text-secondary');

const paymentLabel = (status) => ({
  paid: 'Lunas',
  down_payment: 'DP Terbayar',
  unpaid: 'Belum Lunas',
}[status] || status);

const paymentClass = (status) => ({
  paid: 'bg-whatsapp-cta/15 text-whatsapp-cta',
  down_payment: 'bg-primary-fixed text-primary',
  unpaid: 'bg-error-container text-error',
}[status] || 'bg-surface-muted text-secondary');

const formatDate = (value) => {
  if (!value) return '-';
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return value;
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

const formatDateTime = (value) => {
  if (!value) return '-';
  const d = new Date(value);
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) + ' WIB';
};
</script>
