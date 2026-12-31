<template>
  <AdminLayout>
    <Head title="Dashboard" />
    <div class="flex flex-col gap-8 w-full max-w-7xl mx-auto">
      
      <!-- Command Control Header -->
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-surface-clean p-6 rounded-2xl shadow-xs border border-border-subtle/50">
        <div class="flex flex-col">
          <div class="flex items-center gap-1.5 text-primary mb-1">
            <span class="material-symbols-outlined text-[18px]">verified_user</span>
            <span class="font-label-sm text-[12px] font-bold uppercase tracking-wider">Panel Admin</span>
          </div>
          <h1 class="font-headline-lg text-xl font-bold text-on-surface tracking-tight">
            Selamat Datang di {{ shop.name || 'CinemaGear' }}
          </h1>
          <p class="text-sm text-secondary mt-1">{{ shop.address || shop.tagline }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <Link prefetch
            href="/admin/booking" 
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-surface-muted hover:bg-surface-container text-on-surface font-semibold text-xs transition-all shadow-xs"
          >
            <span class="material-symbols-outlined text-[18px] text-tertiary">calendar_clock</span>
            <span>Lihat Status Booking</span>
          </Link>
          <Link prefetch
            href="/admin/katalog/create" 
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary font-bold text-xs transition-all shadow-sm active:scale-95"
          >
            <span class="material-symbols-outlined text-[18px]">add_circle</span>
            <span>+ Tambah Alat Baru</span>
          </Link>
        </div>
      </div>

      <!-- Dua Kartu Metrik Utama Sesuai Alur:
           1. Jumlah Barang Sedang Dipinjam
           2. Jumlah Barang Tersedia untuk Dipinjam -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- KARTU 1: Jumlah Barang Sedang Dipinjam -->
        <div class="relative overflow-hidden rounded-2xl bg-surface-clean p-6 shadow-xs border border-border-subtle/60 flex flex-col justify-between group">
          <div class="absolute -right-6 -top-6 w-36 h-36 rounded-full bg-primary-fixed/20 blur-2xl pointer-events-none"></div>
          
          <div>
            <div class="flex items-start justify-between gap-3 mb-4">
              <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-primary-fixed flex items-center justify-center text-primary shadow-xs shrink-0">
                  <span class="material-symbols-outlined text-[26px]">outbox</span>
                </div>
                <div>
                  <span class="font-label-sm text-[12px] uppercase tracking-wider text-secondary font-bold">
                    Sedang Disewa
                  </span>
                  <h2 class="font-headline-sm text-base font-bold text-on-surface">
                    Jumlah Barang Sedang Dipinjam
                  </h2>
                </div>
              </div>
              <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-primary-fixed text-on-primary-fixed text-xs font-bold whitespace-nowrap">
                {{ metrics.pending_count || 0 }} Menunggu ACC
              </span>
            </div>

            <div class="flex items-baseline gap-3 my-4">
              <span class="font-display-lg text-4xl text-primary font-bold tracking-tight">
                {{ metrics.borrowed_count }}
              </span>
              <span class="font-headline-md text-base text-secondary font-semibold">Unit Rental</span>
            </div>

            <p class="text-sm text-secondary leading-relaxed">
              Unit yang sedang disewa saat ini.
            </p>
          </div>

          <div class="mt-6 pt-4 border-t border-border-subtle/50">
            <Link prefetch
              href="/admin/booking" 
              class="text-xs text-primary font-bold hover:underline flex items-center gap-1"
            >
              <span>Kelola Jadwal & Peminjam Alat</span>
              <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </Link>
          </div>
        </div>

        <!-- KARTU 2: Jumlah Barang Tersedia untuk Dipinjam -->
        <div class="relative overflow-hidden rounded-2xl bg-surface-clean p-6 shadow-xs border border-border-subtle/60 flex flex-col justify-between group">
          <div class="absolute -right-6 -top-6 w-36 h-36 rounded-full bg-whatsapp-cta/15 blur-2xl pointer-events-none"></div>
          
          <div>
            <div class="flex items-start justify-between gap-3 mb-4">
              <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-surface-container-high flex items-center justify-center text-whatsapp-cta shadow-xs shrink-0">
                  <span class="material-symbols-outlined text-[26px]">verified</span>
                </div>
                <div>
                  <span class="font-label-sm text-[12px] uppercase tracking-wider text-secondary font-bold">
                    Siap Disewa
                  </span>
                  <h2 class="font-headline-sm text-base font-bold text-on-surface">
                    Jumlah Barang Tersedia untuk Dipinjam
                  </h2>
                </div>
              </div>
              <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-surface-container text-whatsapp-cta text-xs font-bold">
                Tersedia
              </span>
            </div>

            <div class="flex items-baseline gap-3 my-4">
              <span class="font-display-lg text-4xl text-whatsapp-cta font-bold tracking-tight">
                {{ metrics.available_count }}
              </span>
              <span class="font-headline-md text-base text-secondary font-semibold">Unit Gudang</span>
            </div>

            <p class="text-sm text-secondary leading-relaxed">
              Unit yang belum dipinjam dan siap disewakan.
            </p>
          </div>

          <div class="mt-6 pt-4 border-t border-border-subtle/50">
            <Link prefetch
              href="/admin/katalog" 
              class="text-xs text-whatsapp-cta font-bold hover:underline flex items-center gap-1"
            >
              <span>Buka Inventaris Katalog Alat</span>
              <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </Link>
          </div>
        </div>
      </div>

      <!-- Laporan Booking Bentrok (khusus Superadmin) -->
      <section v-if="conflicts" class="bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
        <div class="flex items-center justify-between gap-3">
          <h3 class="font-headline-sm text-base font-bold text-on-surface flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-error">warning</span>
            <span>Laporan Booking Bentrok</span>
          </h3>
          <span v-if="conflicts.total > 0" class="px-2.5 py-1 rounded-full bg-error text-on-error text-[12px] font-bold whitespace-nowrap">
            {{ conflicts.total }} perlu ditangani
          </span>
        </div>

        <article
          v-for="conflict in conflicts.items"
          :key="conflict.id"
          class="rounded-xl p-4 border border-border-subtle/60 flex flex-col gap-4"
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

          <form @submit.prevent="resolve(conflict)" class="flex flex-col sm:flex-row gap-2">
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
        </article>

        <p v-if="conflicts.total > conflicts.items.length" class="text-xs text-secondary">
          Menampilkan {{ conflicts.items.length }} dari {{ conflicts.total }} laporan. Sisanya muncul setelah laporan di atas ditandai selesai.
        </p>
        <p v-if="conflicts.total === 0" class="text-sm text-secondary py-4 text-center">
          Tidak ada bentrok yang perlu ditangani.
        </p>
      </section>

      <!-- Rincian Distribusi Kategori Gear -->
      <section class="bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
        <h3 class="font-headline-sm text-base font-bold text-on-surface flex items-center gap-2">
          <span class="material-symbols-outlined text-[20px] text-primary">category</span>
          <span>Distribusi Kategori Alat</span>
        </h3>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
          <div 
            v-for="cat in category_breakdowns" 
            :key="cat.id"
            class="p-4 rounded-xl bg-surface-muted flex flex-col gap-1 border border-border-subtle/40"
          >
            <span class="text-xs font-bold text-on-surface truncate">{{ cat.name }}</span>
            <span class="text-xs text-secondary">{{ cat.active_rentals_count || 0 }} unit disewa</span>
          </div>
        </div>
      </section>

      <!-- Aktivitas Rental Terkini -->
      <section class="bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
        <div class="flex items-center justify-between">
          <h3 class="font-headline-sm text-base font-bold text-on-surface flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-tertiary">history</span>
            <span>Aktivitas Peminjaman Terkini</span>
          </h3>
          <Link prefetch href="/admin/booking" class="text-xs text-primary font-bold hover:underline">
            Kelola Booking &rarr;
          </Link>
        </div>

        <div v-if="recent_bookings && recent_bookings.length > 0" class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead>
              <tr class="border-b border-border-subtle text-secondary uppercase font-semibold">
                <th class="py-3 px-4">Peminjam</th>
                <th class="py-3 px-4">Alat</th>
                <th class="py-3 px-4">Jadwal Pinjam</th>
                <th class="py-3 px-4">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle/40">
              <tr v-for="b in recent_bookings" :key="b.id" class="hover:bg-surface-muted/60 transition-colors">
                <td class="py-3 px-4 font-bold text-on-surface">{{ b.borrower?.name }}</td>
                <td class="py-3 px-4 font-semibold text-secondary">{{ b.product?.name }}</td>
                <td class="py-3 px-4 text-secondary">
                  {{ formatDate(b.start_date) }} - {{ formatDate(b.end_date) }}
                </td>
                <td class="py-3 px-4">
                  <span 
                    class="px-2.5 py-1 rounded-full font-bold text-[12px]"
                    :class="b.status === 'pending' ? 'bg-primary-fixed text-on-primary-fixed' : 'bg-whatsapp-cta/15 text-whatsapp-cta'"
                  >
                    {{ b.status_label || (b.status === 'pending' ? 'Menunggu ACC' : 'Aktif') }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-else class="text-sm text-secondary py-4 text-center">
          Belum ada jadwal peminjaman baru hari ini.
        </p>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, reactive } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const page = usePage();
const shop = computed(() => page.props.shop || {});

const props = defineProps({
  metrics: {
    type: Object,
    default: () => ({
      borrowed_count: 0,
      available_count: 0,
      total_stock: 0,
    }),
  },
  category_breakdowns: {
    type: Array,
    default: () => [],
  },
  recent_bookings: {
    type: Array,
    default: () => [],
  },
  conflicts: {
    type: Object,
    default: null,
  },
});

const formatDate = (dateStr) => {
  if (!dateStr) return '-';
  const d = new Date(dateStr);
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
};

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
