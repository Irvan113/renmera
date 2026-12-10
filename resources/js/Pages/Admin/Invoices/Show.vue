<template>
  <AdminLayout>
    <div class="flex flex-col gap-6 w-full max-w-3xl mx-auto pb-12">

      <!-- Action Bar (tidak ikut tercetak) -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
        <div class="flex items-center gap-3">
          <Link href="/admin/invoice" class="p-2 rounded-xl bg-surface-clean hover:bg-surface-muted text-secondary hover:text-on-surface transition-colors shadow-xs">
            <span class="material-symbols-outlined text-[20px]">arrow_back</span>
          </Link>
          <div>
            <h1 class="font-headline-lg text-xl font-bold text-on-surface">Detail Invoice</h1>
            <p class="text-xs text-secondary mt-0.5">Pratinjau resmi invoice siap cetak & kirim WhatsApp.</p>
          </div>
        </div>

        <div class="flex items-center gap-2">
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

      <!-- Dokumen Invoice -->
      <div id="invoice-print" class="relative bg-surface-clean rounded-2xl shadow-sm border border-border-subtle p-8 flex flex-col gap-6 overflow-hidden">

        <!-- Header Toko -->
        <div class="flex items-start justify-between border-b border-border-subtle pb-4 gap-4">
          <div class="flex items-center gap-3">
            <img v-if="shop.logo_url" :src="shop.logo_url" :alt="shop.name" class="h-10 w-auto object-contain" />
            <div class="flex flex-col">
              <span class="font-bold text-sm text-on-surface">{{ shop.name }}</span>
              <span class="text-[11px] text-secondary max-w-xs">{{ shop.address }}</span>
              <span class="text-[11px] text-secondary">{{ shop.phone_number }}</span>
            </div>
          </div>
          <div class="flex flex-col items-end text-right">
            <span class="font-mono text-sm font-bold text-primary">{{ invoice.invoice_number }}</span>
            <span class="text-[11px] text-secondary">Diterbitkan: {{ formatDate(invoice.invoice_date) }}</span>
            <span v-if="invoice.due_date" class="text-[11px] text-secondary">Jatuh Tempo: {{ formatDate(invoice.due_date) }}</span>
          </div>
        </div>

        <!-- Judul + Status -->
        <div class="flex items-center justify-between gap-3">
          <div class="flex items-center gap-2">
            <h2 class="font-headline-sm text-lg font-bold text-on-surface uppercase tracking-wide">Invoice Preview</h2>
            <span
              class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
              :class="statusClass"
            >
              {{ statusText }}
            </span>
          </div>
        </div>

        <!-- Customer -->
        <div class="p-4 rounded-xl bg-surface-muted flex flex-col gap-1 text-xs">
          <span class="text-[10px] font-bold uppercase tracking-wider text-secondary">Diterbitkan Kepada:</span>
          <span class="font-bold text-sm text-on-surface">{{ invoice.borrower?.name }}</span>
          <span class="text-secondary">{{ invoice.borrower?.whatsapp_number }} • {{ invoice.borrower?.email }}</span>
          <span class="text-secondary">{{ invoice.borrower?.address }}</span>
        </div>

        <!-- Tabel Item -->
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="border-b border-border-subtle text-secondary font-bold uppercase text-[10px]">
              <tr>
                <th class="py-2">Deskripsi Gear</th>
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
          <div v-if="invoice.balance_due > 0" class="flex items-center justify-between font-bold text-on-surface">
            <span>Sisa Pelunasan:</span>
            <span class="tabular-nums text-error">{{ formatCurrency(invoice.balance_due) }}</span>
          </div>
        </div>

        <!-- Syarat & Ketentuan Invoice -->
        <div class="pt-3 border-t border-border-subtle text-[11px] text-secondary flex flex-col gap-1">
          <span class="text-[10px] font-bold uppercase tracking-wider text-secondary">Syarat dan Ketentuan</span>
          <p class="leading-relaxed whitespace-pre-line">
            {{ shop.invoice_terms || 'Barang sewa wajib dikembalikan sesuai tanggal yang disepakati. Kerusakan atau kehilangan menjadi tanggung jawab penyewa.' }}
          </p>
        </div>

        <!-- Footer Ref -->
        <div class="flex items-center justify-between border-t border-border-subtle pt-3 text-[11px] text-secondary gap-3">
          <span class="flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-whatsapp-cta">verified</span>
            {{ invoice.notes || 'Pembayaran terverifikasi oleh admin studio.' }}
          </span>
          <span class="font-semibold text-primary">Terima Kasih</span>
        </div>

        <!-- Pembuat Invoice -->
        <div class="text-[11px] text-secondary">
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
import { Link, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useCart } from '@/Composables/useCart';

const props = defineProps({
  invoice: {
    type: Object,
    required: true,
  },
});

const page = usePage();
const shop = computed(() => page.props.shop || {});
const { formatCurrency } = useCart();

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
  const cleanNumber = (props.invoice.borrower?.whatsapp_number || '').replace(/\D/g, '');
  let text = `*Invoice ${shop.value.name || 'CinemaGear'}*\n`;
  text += `No: ${props.invoice.invoice_number}\n`;
  text += `Kepada: ${props.invoice.borrower?.name || '-'}\n`;
  text += `Tanggal: ${formatDate(props.invoice.invoice_date)}\n\n`;
  (props.invoice.items || []).forEach((item, i) => {
    text += `${i + 1}. ${item.name} (${item.duration || '-'}) x${item.qty || 1} = ${formatCurrency((item.price || 0) * (item.qty || 1))}\n`;
  });
  text += `\nTotal: ${formatCurrency(props.invoice.total_amount)}\n`;
  text += `Status: ${statusText.value}`;
  return `https://wa.me/${cleanNumber}?text=${encodeURIComponent(text)}`;
});

const printInvoice = () => {
  window.print();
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
