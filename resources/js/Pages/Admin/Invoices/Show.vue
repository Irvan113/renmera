<template>
  <AdminLayout>
    <Head :title="invoice.invoice_number" />
    <div class="flex flex-col gap-6 w-full max-w-3xl mx-auto pb-12">

      <!-- Action Bar (tidak ikut tercetak) -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
        <div class="flex items-center gap-3">
          <Link prefetch aria-label="Kembali" href="/admin/invoice" class="p-2 rounded-xl bg-surface-clean hover:bg-surface-muted text-secondary hover:text-on-surface transition-colors shadow-xs">
            <span class="material-symbols-outlined text-[20px]">arrow_back</span>
          </Link>
          <div>
            <h1 class="font-headline-lg text-xl font-bold text-on-surface">Detail Invoice</h1>
            <p class="text-sm text-secondary mt-0.5">Pratinjau resmi invoice siap cetak & kirim WhatsApp.</p>
          </div>
        </div>

        <div class="flex flex-wrap sm:flex-nowrap sm:shrink-0 items-center gap-2">
          <button
            type="button"
            @click="printInvoice"
            class="px-4 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold flex items-center gap-1.5 transition-all"
          >
            <span class="material-symbols-outlined text-[18px]">print</span>
            <span>Cetak Invoice</span>
          </button>
          <button
            type="button"
            @click="downloadInvoice"
            class="px-4 py-2.5 rounded-xl bg-surface-muted hover:bg-surface-container text-on-surface text-xs font-bold flex items-center gap-1.5 transition-all"
          >
            <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
            <span>Unduh PDF</span>
          </button>
          <a
            :href="waUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="px-4 py-2.5 rounded-xl bg-whatsapp-cta hover:opacity-95 text-white text-xs font-bold flex items-center gap-1.5 transition-all"
          >
            <span class="material-symbols-outlined text-[18px]">send</span>
            <span>Kirim WA</span>
          </a>
        </div>
      </div>

      <!-- Diskon & Status Pembayaran (tidak ikut tercetak) -->
      <form @submit.prevent="submitPayment" class="no-print bg-surface-clean rounded-2xl p-5 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
        <div class="flex items-center justify-between gap-3">
          <h2 class="font-bold text-sm text-on-surface">Ubah Penerima, Diskon & Status Bayar</h2>
          <button
            v-if="invoice.payment_status !== 'paid'"
            type="button"
            @click="markPaid"
            :disabled="paymentForm.processing"
            class="px-4 py-2 rounded-xl bg-whatsapp-cta text-white text-xs font-bold flex items-center gap-1.5 shadow-sm hover:opacity-90 transition-all active:scale-95 disabled:opacity-60"
          >
            <span class="material-symbols-outlined text-[18px]">check_circle</span>
            <span>Tandai Lunas</span>
          </button>
        </div>

        <div class="flex flex-col gap-1">
          <label for="invoices-show-1" class="text-xs font-semibold text-secondary">Nama Penerima</label>
          <input id="invoices-show-1" v-model="paymentForm.recipient_name" type="text" required maxlength="50" class="w-full min-w-0 px-3 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:outline-none" />
          <span v-if="paymentForm.errors.recipient_name" class="text-[12px] text-error">{{ paymentForm.errors.recipient_name }}</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="flex flex-col gap-1">
            <label for="invoices-show-2" class="text-xs font-semibold text-secondary">Diskon</label>
            <div class="flex gap-2">
              <select id="invoices-show-2" v-model="paymentForm.discount_type" class="px-2 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:outline-none">
                <option value="nominal">Rp</option>
                <option value="percent">%</option>
              </select>
              <input aria-label="Nilai diskon" v-model.number="paymentForm.discount_value" type="number" min="0" :max="paymentForm.discount_type === 'percent' ? 100 : Number(invoice.subtotal)" step="any" class="w-full min-w-0 px-3 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:outline-none" />
            </div>
            <span v-if="paymentForm.errors.discount_value" class="text-[12px] text-error">{{ paymentForm.errors.discount_value }}</span>
          </div>

          <div class="flex flex-col gap-1">
            <label for="invoices-show-3" class="text-xs font-semibold text-secondary">Status Pembayaran</label>
            <select id="invoices-show-3" v-model="paymentForm.payment_status" @change="onStatusChange" class="w-full min-w-0 px-3 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:outline-none">
              <option value="unpaid" :disabled="invoice.payment_status === 'paid'">Belum Lunas</option>
              <option value="down_payment" :disabled="invoice.payment_status === 'paid'">Uang Muka (DP Terbayar)</option>
              <option value="paid">Lunas</option>
            </select>
            <span v-if="paymentForm.errors.payment_status" class="text-[12px] text-error">{{ paymentForm.errors.payment_status }}</span>
          </div>

          <div class="flex flex-col gap-1">
            <label for="invoices-show-4" class="text-xs font-semibold text-secondary">Uang Muka / DP (Rp)</label>
            <input id="invoices-show-4" v-model.number="paymentForm.down_payment" type="number" min="0" step="any" :disabled="paymentForm.payment_status === 'unpaid'" class="w-full min-w-0 px-3 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:outline-none disabled:opacity-60" />
            <span v-if="paymentForm.errors.down_payment" class="text-[12px] text-error">{{ paymentForm.errors.down_payment }}</span>
          </div>
        </div>

        <div class="flex items-center justify-between gap-3">
          <span class="text-xs text-secondary">Total setelah diskon: <strong class="text-on-surface tabular-nums">{{ formatCurrency(newTotal) }}</strong></span>
          <button type="submit" :disabled="paymentForm.processing" class="px-6 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-sm transition-all active:scale-95 disabled:opacity-60">
            Simpan
          </button>
        </div>
      </form>

      <!-- Dokumen Invoice -->
      <div id="invoice-print" class="relative bg-surface-clean rounded-2xl shadow-sm border border-border-subtle p-5 sm:p-8 flex flex-col gap-6 overflow-hidden">

        <!-- Header Toko -->
        <div class="flex flex-col sm:flex-row print:flex-row items-start justify-between border-b border-border-subtle pb-4 gap-4">
          <div class="flex items-center gap-3">
            <img v-if="shop.logo_url" :src="shop.logo_url" :alt="shop.name" class="h-10 w-auto object-contain" />
            <div class="flex flex-col">
              <span class="font-bold text-sm text-on-surface">{{ shop.name }}</span>
              <span class="text-[12px] text-secondary max-w-xs">{{ shop.address }}</span>
              <span class="text-[12px] text-secondary">{{ shop.phone_number }}</span>
            </div>
          </div>
          <div class="flex flex-col sm:items-end sm:text-right print:items-end print:text-right">
            <span class="font-mono text-sm font-bold text-primary">{{ invoice.invoice_number }}</span>
            <Link prefetch v-if="invoice.booking_code" :href="`/admin/booking/batch/${invoice.booking_code}`" class="text-[12px] text-primary font-bold hover:underline">
              Booking: {{ invoice.booking_code }}
            </Link>
            <span class="text-[12px] text-secondary">Diterbitkan: {{ formatDate(invoice.invoice_date) }}</span>
            <span v-if="invoice.due_date" class="text-[12px] text-secondary">Jatuh Tempo: {{ formatDate(invoice.due_date) }}</span>
          </div>
        </div>

        <!-- Judul + Status -->
        <div class="flex items-center justify-between gap-3">
          <div class="flex items-center gap-2">
            <h2 class="font-headline-sm text-lg font-bold text-on-surface uppercase tracking-wide">Invoice Preview</h2>
            <span
              class="px-2.5 py-0.5 rounded-full text-[12px] font-bold uppercase tracking-wider"
              :class="statusClass"
            >
              {{ statusText }}
            </span>
          </div>
        </div>

        <!-- Customer -->
        <div class="p-4 rounded-xl bg-surface-muted flex flex-col gap-1 text-xs">
          <span class="text-[12px] font-bold uppercase tracking-wider text-secondary">Diterbitkan Kepada:</span>
          <Link prefetch v-if="invoice.borrower?.id" :href="`/admin/peminjam/${invoice.borrower.id}`" class="font-bold text-sm text-on-surface hover:text-primary transition-colors">{{ recipientName }}</Link>
          <span v-else class="font-bold text-sm text-on-surface">{{ recipientName }}</span>
          <span class="text-secondary">{{ invoice.borrower?.whatsapp_number }} • {{ invoice.borrower?.email }}</span>
          <span class="text-secondary">{{ invoice.borrower?.address }}</span>
        </div>

        <!-- Tabel Item -->
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="border-b border-border-subtle text-secondary font-bold uppercase text-[12px]">
              <tr>
                <th class="py-2">Nama Alat</th>
                <th class="py-2">Durasi</th>
                <th class="py-2 text-right">Harga Satuan</th>
                <th class="py-2 text-center">Qty</th>
                <th class="py-2 text-right">Subtotal</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle/50">
              <tr v-for="(item, i) in invoice.items" :key="i">
                <td class="py-2.5 font-bold text-on-surface">{{ item.name }}</td>
                <td class="py-2.5 text-secondary">{{ item.duration || '-' }}</td>
                <td class="py-2.5 text-right tabular-nums">{{ formatCurrency(item.price || 0) }}</td>
                <td class="py-2.5 text-center">{{ item.qty || 1 }}</td>
                <td class="py-2.5 text-right font-bold tabular-nums">{{ formatCurrency((item.price || 0) * (item.qty || 1)) }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Ringkasan -->
        <div class="flex flex-col gap-1.5 pt-3 border-t border-border-subtle text-xs">
          <div class="flex items-center justify-between text-secondary">
            <span>Subtotal:</span>
            <span class="tabular-nums font-semibold">{{ formatCurrency(invoice.subtotal) }}</span>
          </div>
          <div v-if="invoice.discount > 0" class="flex items-center justify-between text-error font-medium">
            <span>Diskon:</span>
            <span class="tabular-nums">- {{ formatCurrency(invoice.discount) }}</span>
          </div>
          <div class="flex items-center justify-between p-3 mt-1 rounded-xl bg-primary-fixed/40 border border-primary-fixed/60">
            <span class="font-bold text-sm text-on-surface">TOTAL DIBAYAR:</span>
            <span class="font-display-lg text-lg font-bold text-primary tabular-nums">{{ formatCurrency(invoice.total_amount) }}</span>
          </div>
          <div v-if="invoice.down_payment > 0" class="flex items-center justify-between text-whatsapp-cta font-semibold pt-1">
            <span>Uang Muka (DP):</span>
            <span class="tabular-nums">{{ formatCurrency(invoice.down_payment) }}</span>
          </div>
          <div v-if="invoice.payment_status !== 'paid' && invoice.balance_due > 0" class="flex items-center justify-between font-bold text-on-surface">
            <span>Sisa Pelunasan:</span>
            <span class="tabular-nums text-error">{{ formatCurrency(invoice.balance_due) }}</span>
          </div>
        </div>

        <!-- Syarat & Ketentuan Invoice -->
        <div class="pt-3 border-t border-border-subtle text-[12px] text-secondary flex flex-col gap-1">
          <span class="text-[12px] font-bold uppercase tracking-wider text-secondary">Syarat dan Ketentuan</span>
          <p class="leading-relaxed whitespace-pre-line">
            {{ shop.invoice_terms || 'Barang sewa wajib dikembalikan sesuai tanggal yang disepakati. Kerusakan atau kehilangan menjadi tanggung jawab penyewa.' }}
          </p>
        </div>

        <!-- Footer Ref -->
        <div class="flex items-center justify-between border-t border-border-subtle pt-3 text-[12px] text-secondary gap-3">
          <span class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-whatsapp-cta">verified</span>
            {{ invoice.notes || 'Pembayaran terverifikasi oleh admin studio.' }}
          </span>
          <span class="font-semibold text-primary">Terima Kasih</span>
        </div>

        <!-- Pembuat Invoice -->
        <div class="text-[12px] text-secondary">
          Dibuat oleh: <strong class="text-on-surface">{{ invoice.creator?.name || 'Admin' }}</strong>
          <span v-if="invoice.recipient_name"> &bull; Penerima: <strong class="text-on-surface">{{ invoice.recipient_name }}</strong></span>
        </div>

        <!-- Stempel LUNAS -->
        <div v-if="invoice.payment_status === 'paid'" class="absolute top-24 right-6 rotate-[-12deg] pointer-events-none">
          <div class="w-28 h-28 rounded-full border-4 border-whatsapp-cta/40 text-whatsapp-cta/50 flex items-center justify-center font-bold text-lg uppercase tracking-widest">
            LUNAS
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useCart } from '@/Composables/useCart';
import { useConfirm } from '@/Composables/useConfirm';

const { confirmAction } = useConfirm();

const props = defineProps({
  invoice: {
    type: Object,
    required: true,
  },
});

const page = usePage();
const shop = computed(() => page.props.shop || {});
const { formatCurrency, normalizeWhatsAppNumber } = useCart();

/** Invoice lama bisa belum punya nama penerima. */
const recipientName = computed(() => props.invoice.recipient_name || props.invoice.borrower?.name || '-');

const paymentValues = () => ({
  recipient_name: recipientName.value,
  discount_type: 'nominal',
  discount_value: Number(props.invoice.discount) || 0,
  payment_status: props.invoice.payment_status,
  down_payment: Number(props.invoice.down_payment) || 0,
});

const paymentForm = useForm(paymentValues());

/** Perkiraan untuk tampilan; server menghitung ulang saat disimpan. */
const newTotal = computed(() => {
  const subtotal = Number(props.invoice.subtotal) || 0;
  const value = Number(paymentForm.discount_value) || 0;
  const discount = paymentForm.discount_type === 'percent' ? Math.round((subtotal * value) / 100) : value;
  return Math.max(0, subtotal - discount);
});

const onStatusChange = () => {
  if (paymentForm.payment_status === 'unpaid') paymentForm.down_payment = 0;
};

const submitPayment = () => {
  paymentForm.put(`/admin/invoice/${props.invoice.id}`, {
    preserveScroll: true,
    onSuccess: () => Object.assign(paymentForm, paymentValues()),
  });
};

const markPaid = async () => {
  if (!(await confirmAction(`Tandai invoice ${props.invoice.invoice_number} sebagai Lunas?`, { confirmLabel: 'Ya, Tandai Lunas' }))) return;
  // Hanya status yang berubah; isian lain yang belum disimpan tidak ikut terkirim.
  Object.assign(paymentForm, paymentValues(), { payment_status: 'paid' });
  submitPayment();
};

const statusText = computed(() => {
  return {
    paid: 'Lunas',
    down_payment: 'DP Terbayar',
    unpaid: 'Belum Lunas',
  }[props.invoice.payment_status] || props.invoice.payment_status;
});

const statusClass = computed(() => {
  return {
    paid: 'bg-whatsapp-cta/15 text-whatsapp-cta',
    down_payment: 'bg-primary-fixed text-primary',
    unpaid: 'bg-error-container text-error',
  }[props.invoice.payment_status] || 'bg-surface-muted text-secondary';
});

const formatDate = (d) => {
  if (!d) return '-';
  const date = new Date(d);
  if (Number.isNaN(date.getTime())) return d;
  const day = String(date.getDate()).padStart(2, '0');
  const month = String(date.getMonth() + 1).padStart(2, '0');
  return `${day}-${month}-${date.getFullYear()}`;
};

const waUrl = computed(() => {
  const cleanNumber = normalizeWhatsAppNumber(props.invoice.borrower?.whatsapp_number);
  let text = `*Invoice ${shop.value.name || 'CinemaGear'}*\n`;
  text += `No: ${props.invoice.invoice_number}\n`;
  text += `Kepada: ${recipientName.value}\n`;
  text += `Tanggal: ${formatDate(props.invoice.invoice_date)}\n\n`;
  (props.invoice.items || []).forEach((item, i) => {
    text += `${i + 1}. ${item.name} (${item.duration || '-'}) x${item.qty || 1} = ${formatCurrency((item.price || 0) * (item.qty || 1))}\n`;
  });
  text += `\nTotal: ${formatCurrency(props.invoice.total_amount)}\n`;
  text += `Status: ${statusText.value}`;
  return `https://wa.me/${cleanNumber}?text=${encodeURIComponent(text)}`;
});

/** Berkasnya sama dengan "Unduh PDF", dibuka di tab baru untuk dicetak. */
const printInvoice = () => {
  window.open(`/admin/invoice/${props.invoice.id}/pdf?cetak=1`, '_blank');
};

const downloadInvoice = () => {
  window.location.href = `/admin/invoice/${props.invoice.id}/pdf`;
};
</script>

<style>
@media print {
  aside,
  header {
    display: none !important;
  }
  .pl-72 {
    padding-left: 0 !important;
  }
  .pt-16 {
    padding-top: 0 !important;
  }
  main {
    padding: 0 !important;
  }
  .no-print {
    display: none !important;
  }
  body {
    background: #ffffff !important;
  }
}
</style>
