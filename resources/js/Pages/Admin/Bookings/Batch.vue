<template>
  <AdminLayout>
    <Head :title="`Booking ${booking_code}`" />
    <div class="flex flex-col gap-6 w-full max-w-4xl mx-auto pb-12">

      <!-- Top Bar -->
      <div class="flex items-center gap-3">
        <Link prefetch aria-label="Kembali" href="/admin/booking" class="p-2 rounded-xl bg-surface-clean hover:bg-surface-muted text-secondary hover:text-on-surface transition-colors shadow-xs">
          <span class="material-symbols-outlined text-[20px]">arrow_back</span>
        </Link>
        <div>
          <h1 class="font-headline-lg text-xl font-bold text-on-surface">Detail Booking</h1>
          <p class="text-sm text-secondary mt-0.5 font-mono">{{ booking_code }}</p>
        </div>
      </div>

      <!-- Status & Aksi -->
      <section class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <span
            class="px-3 py-1 rounded-full text-[12px] font-bold"
            :class="is_cancelled ? 'bg-error-container text-error' : (has_pending ? 'bg-primary-fixed text-on-primary-fixed' : 'bg-whatsapp-cta/15 text-whatsapp-cta')"
          >
            {{ is_cancelled ? 'Ditolak / Dibatalkan' : (has_pending ? 'Menunggu ACC' : 'Aktif / Disetujui') }}
          </span>
          <span class="text-xs text-secondary">{{ totals.total_units }} Unit • {{ rentals.length }} Jenis Alat</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <button
            v-if="has_pending"
            type="button"
            @click="approveBooking"
            class="px-4 py-2.5 rounded-xl bg-whatsapp-cta text-white text-xs font-bold flex items-center gap-1.5 shadow-sm hover:opacity-90 transition-all active:scale-95"
          >
            <span class="material-symbols-outlined text-[18px]">check_circle</span>
            <span>ACC Booking & Terbitkan Invoice</span>
          </button>

          <button
            v-if="has_pending"
            type="button"
            @click="rejectBooking"
            class="px-4 py-2.5 rounded-xl bg-error-container text-error text-xs font-bold flex items-center gap-1.5 hover:bg-error hover:text-white transition-all active:scale-95"
          >
            <span class="material-symbols-outlined text-[18px]">cancel</span>
            <span>Tolak</span>
          </button>

          <template v-if="invoice">
            <Link prefetch
              :href="`/admin/invoice/${invoice.id}`"
              class="px-4 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold flex items-center gap-1.5 shadow-sm transition-all active:scale-95"
            >
              <span class="material-symbols-outlined text-[18px]">print</span>
              <span>Cetak Invoice</span>
            </Link>
            <a
              :href="`/admin/invoice/${invoice.id}/pdf`"
              class="px-4 py-2.5 rounded-xl bg-surface-muted hover:bg-surface-container text-on-surface text-xs font-bold flex items-center gap-1.5 transition-all"
            >
              <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
              <span>PDF</span>
            </a>
          </template>
        </div>
      </section>

      <!-- Peminjam & Periode -->
      <section class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col gap-2">
          <div class="flex items-center justify-between">
            <span class="text-[12px] uppercase tracking-wider text-secondary font-bold">Peminjam</span>
            <Link prefetch v-if="borrower?.id" :href="`/admin/peminjam/${borrower.id}`" class="text-[12px] text-primary font-bold hover:underline">Profil Peminjam</Link>
          </div>
          <span class="font-bold text-sm text-on-surface">{{ borrower?.name }}</span>
          <span class="text-xs text-secondary">{{ borrower?.whatsapp_number }} • {{ borrower?.email }}</span>
          <span class="text-xs text-secondary">{{ borrower?.address }}</span>
        </div>

        <div class="bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col gap-2">
          <span class="text-[12px] uppercase tracking-wider text-secondary font-bold">Periode Sewa</span>
          <span class="text-xs text-on-surface flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-tertiary">calendar_clock</span>
            {{ formatDateTime(period.start_date) }} s/d {{ formatDateTime(period.end_date) }}
          </span>
          <span class="text-xs text-secondary">Durasi: {{ period.duration_type === '12_jam' ? '12 Jam' : '24 Jam' }}</span>
          <span v-if="invoice" class="text-xs text-secondary">Invoice: <strong class="text-primary font-mono">{{ invoice.invoice_number }}</strong></span>
        </div>
      </section>

      <!-- Daftar Alat -->
      <section class="bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden">
        <div class="p-4 border-b border-border-subtle/50 flex items-center justify-between">
          <h2 class="font-bold text-sm text-on-surface">Daftar Alat Dipinjam</h2>
          <span class="text-xs text-secondary font-semibold">{{ rentals.length }} Baris</span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-surface-muted/80 text-secondary uppercase font-semibold border-b border-border-subtle/60">
              <tr>
                <th class="py-3 px-4">Alat</th>
                <th class="py-3 px-4 text-center">Qty</th>
                <th class="py-3 px-4 text-right">Harga Satuan</th>
                <th class="py-3 px-4 text-right">Subtotal</th>
                <th class="py-3 px-4 text-center">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle/40">
              <tr v-for="rental in rentals" :key="rental.id" class="hover:bg-surface-muted/40 transition-colors">
                <td class="py-3 px-4">
                  <div class="flex flex-col">
                    <span class="font-bold text-on-surface">{{ rental.product?.name }}</span>
                    <span class="text-[12px] text-secondary font-mono">{{ rental.product?.model_code || 'SKU' }}</span>
                    <button
                      v-if="['pending', 'active'].includes(rental.status)"
                      type="button"
                      @click="openGearModal(rental)"
                      class="self-start text-[12px] text-primary font-bold hover:underline"
                    >
                      Ganti Alat
                    </button>
                  </div>
                </td>
                <td class="py-3 px-4 text-center font-bold">{{ rental.quantity }} unit</td>
                <td class="py-3 px-4 text-right tabular-nums">{{ formatCurrency(unitPrice(rental)) }}</td>
                <td class="py-3 px-4 text-right font-bold tabular-nums">{{ formatCurrency(rental.rental_fee) }}</td>
                <td class="py-3 px-4 text-center">
                  <span class="px-2.5 py-0.5 rounded-full text-[12px] font-bold" :class="statusClass(rental.status)">
                    {{ rental.status_label }}
                  </span>
                </td>
              </tr>
            </tbody>
            <tfoot>
              <tr class="border-t border-border-subtle/60 bg-surface-muted/50">
                <td colspan="3" class="py-3 px-4 text-right font-bold text-on-surface">Total Tagihan</td>
                <td class="py-3 px-4 text-right font-bold text-primary tabular-nums">{{ formatCurrency(totals.subtotal) }}</td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </section>

      <p class="text-[12px] text-secondary">
        Stok unit yang dipinjam langsung mengurangi ketersediaan alat pada rentang tanggal tersebut. Invoice hanya dapat dicetak setelah booking di-ACC.
      </p>

      <!-- MODAL GANTI ALAT (SRS 4.3.18) -->
      <div 
        v-if="gearRental"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-inverse-surface/50 backdrop-blur-sm"
      >
        <form @submit.prevent="submitGear" role="dialog" aria-modal="true" class="relative w-full max-w-lg max-h-[calc(100dvh-2rem)] overflow-y-auto bg-surface-clean rounded-2xl shadow-2xl p-6 flex flex-col gap-4 border border-border-subtle">
          <h3 class="font-bold text-sm text-on-surface">Ganti {{ gearRental.product?.name }} ({{ gearRental.quantity }} unit)</h3>

          <div class="flex flex-col gap-1.5">
            <label for="bookings-batch-1" class="text-xs font-semibold text-on-surface">Alat Pengganti *</label>
            <select id="bookings-batch-1" 
              v-model="gearForm.product_id" 
              required 
              class="w-full px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
            >
              <option value="" disabled>-- Pilih Alat --</option>
              <option v-for="p in gearOptions" :key="p.id" :value="p.id">
                {{ p.name }} ({{ formatCurrency(dailyPrice(p)) }} / hari)
              </option>
            </select>
            <span v-if="gearForm.errors.product_id" class="text-[12px] text-error">{{ gearForm.errors.product_id }}</span>
          </div>

          <div v-if="newGear" class="p-3 bg-surface-muted rounded-xl flex flex-col gap-1 text-xs text-secondary">
            <div class="flex items-center justify-between"><span>Biaya sekarang</span><span class="tabular-nums">{{ formatCurrency(gearRental.rental_fee) }}</span></div>
            <div class="flex items-center justify-between font-bold text-on-surface"><span>Biaya baru ({{ gearDays }} hari)</span><span class="tabular-nums">{{ formatCurrency(newGearFee) }}</span></div>
          </div>
          <p v-if="invoice && gearRental.status === 'active'" class="text-[12px] text-secondary">
            Selisihnya ditambahkan sebagai baris baru di invoice {{ invoice.invoice_number }}.
          </p>

          <div class="flex items-center justify-end gap-3 pt-3 border-t border-border-subtle/50">
            <button 
              type="button" 
              @click="gearRental = null"
              class="px-4 py-2.5 rounded-xl bg-surface-muted hover:bg-surface-container text-xs font-bold text-on-surface transition-all"
            >
              Batal
            </button>
            <button 
              type="submit" 
              :disabled="gearForm.processing"
              class="px-6 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-sm transition-all active:scale-95 disabled:opacity-60"
            >
              Simpan
            </button>
          </div>
        </form>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useCart } from '@/Composables/useCart';
import { useEscape } from '@/Composables/useEscape';
import { useConfirm } from '@/Composables/useConfirm';

const { confirmAction } = useConfirm();

const props = defineProps({
  booking_code: String,
  borrower: Object,
  rentals: Array,
  invoice: Object,
  has_pending: Boolean,
  is_cancelled: Boolean,
  totals: Object,
  period: Object,
  products_list: {
    type: Array,
    default: () => [],
  },
});

const { formatCurrency, rentalDays } = useCart();

// Ganti alat
const gearRental = ref(null);
const gearForm = useForm({ product_id: '' });

useEscape(() => {
  gearRental.value = null;
});

const gearOptions = computed(() => {
  const used = props.rentals.filter((r) => ['pending', 'active'].includes(r.status)).map((r) => r.product_id);
  return props.products_list.filter((p) => !used.includes(p.id));
});

const newGear = computed(() => props.products_list.find((p) => p.id === gearForm.product_id) || null);

const dailyPrice = (product) => Number(gearRental.value?.duration_type === '12_jam' ? product.price_half_day : product.price_full_day) || 0;

/** Tanggal WIB, sama dengan hitungan hari di server. */
const wibDate = (value) => new Date(value).toLocaleDateString('sv-SE', { timeZone: 'Asia/Jakarta' });

const gearDays = computed(() => rentalDays(wibDate(gearRental.value.start_date), wibDate(gearRental.value.end_date)));

const newGearFee = computed(() => dailyPrice(newGear.value) * gearRental.value.quantity * gearDays.value);

const openGearModal = (rental) => {
  gearForm.reset();
  gearForm.clearErrors();
  gearRental.value = rental;
};

const submitGear = () => {
  gearForm.put(`/admin/booking/rental/${gearRental.value.id}/gear`, {
    preserveScroll: true,
    onSuccess: () => {
      gearRental.value = null;
    },
  });
};

const unitPrice = (rental) => {
  const quantity = Math.max(1, Number(rental.quantity) || 1);
  return (Number(rental.rental_fee) || 0) / quantity;
};

const statusClass = (status) => ({
  pending: 'bg-primary-fixed text-on-primary-fixed',
  active: 'bg-whatsapp-cta/15 text-whatsapp-cta',
  completed: 'bg-surface-muted text-secondary',
  cancelled: 'bg-error-container text-error',
}[status] || 'bg-surface-muted text-secondary');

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

const approveBooking = async () => {
  if (await confirmAction('ACC seluruh unit booking ini?', { message: 'Invoice akan otomatis diterbitkan dan siap dicetak.', confirmLabel: 'Ya, ACC' })) {
    router.post(`/admin/booking/batch/${props.booking_code}/approve`);
  }
};

const rejectBooking = async () => {
  if (await confirmAction('Tolak seluruh unit booking ini?', { confirmLabel: 'Ya, Tolak' })) {
    router.post(`/admin/booking/batch/${props.booking_code}/reject`);
  }
};
</script>
