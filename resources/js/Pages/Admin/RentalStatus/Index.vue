<template>
  <AdminLayout>
    <Head title="Status Penyewaan Alat" />
    <div class="flex flex-col gap-6 w-full max-w-7xl mx-auto pb-12">
      <div>
        <h1 class="font-headline-lg text-xl font-bold text-on-surface">Status Penyewaan Alat</h1>
        <p class="text-sm text-secondary mt-0.5">
          Seluruh alat beserta peminjam, tanggal mulai, dan tanggal selesainya.
        </p>
      </div>

      <!-- Filter & Pencarian -->
      <div class="p-4 bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
          <button
            v-for="option in filterOptions"
            :key="option.value"
            type="button"
            @click="filter = option.value"
            class="px-3 py-2 rounded-xl text-xs font-bold transition-all shadow-xs"
            :class="filter === option.value ? 'bg-on-surface text-surface-clean' : 'bg-surface-muted text-secondary hover:text-on-surface'"
          >
            {{ option.label }} ({{ option.count }})
          </button>
        </div>

        <div class="relative w-full sm:w-80">
          <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-secondary text-[18px]">search</span>
          <input aria-label="Cari nama alat atau peminjam"
            v-model="search"
            type="text"
            placeholder="Cari nama alat atau peminjam..."
            maxlength="50"
            class="w-full pl-10 pr-4 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle/60 focus:bg-surface-clean focus:outline-none"
          />
        </div>
      </div>

      <div class="bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-surface-muted/80 text-secondary uppercase font-semibold border-b border-border-subtle/60">
              <tr>
                <th class="py-3 px-4">Alat</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4">Peminjam & Tanggal</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle/40">
              <tr v-for="product in shownProducts" :key="product.id" class="hover:bg-surface-muted/40 transition-colors">
                <td class="py-3 px-4">
                  <Link prefetch :href="`/admin/booking/gear/${product.id}`" class="flex items-center gap-3">
                    <img v-if="product.image" :src="product.image" :alt="product.name" class="w-10 h-10 rounded-lg object-cover bg-surface-muted shrink-0" />
                    <span class="flex flex-col">
                      <span class="font-bold text-on-surface hover:text-primary transition-colors">{{ product.name }}</span>
                      <span class="text-[12px] text-secondary">{{ product.category }} • {{ product.model_code || 'SKU' }}</span>
                    </span>
                  </Link>
                </td>
                <td class="py-3 px-4">
                  <span
                    class="px-2.5 py-0.5 rounded-full text-[12px] font-bold"
                    :class="product.rented_units > 0 ? 'bg-primary-fixed text-primary' : 'bg-whatsapp-cta/15 text-whatsapp-cta'"
                  >
                    {{ product.rented_units > 0 ? 'Disewa' : 'Tidak Disewa' }}
                  </span>
                  <p class="text-[12px] text-secondary mt-1">{{ product.rented_units }} dari {{ product.total_stock }} unit disewa</p>
                </td>
                <td class="py-3 px-4">
                  <div v-if="product.rentals.length > 0" class="flex flex-col gap-2">
                    <div v-for="rental in product.rentals" :key="rental.id" class="flex flex-col gap-1">
                      <div class="flex items-center gap-2 flex-wrap">
                        <Link prefetch
                          :href="rental.booking_code ? `/admin/booking/batch/${rental.booking_code}` : `/admin/booking/gear/${product.id}`"
                          class="font-bold text-on-surface hover:text-primary transition-colors"
                        >
                          {{ rental.borrower_name }}
                        </Link>
                        <span class="text-[12px] text-secondary">{{ rental.quantity }} unit</span>
                        <span class="px-2 py-0.5 rounded-full text-[12px] font-bold" :class="states[rental.state].class">
                          {{ states[rental.state].label }}
                        </span>
                      </div>
                      <span class="text-[12px] text-secondary">{{ formatDateTime(rental.start_date) }} s/d {{ formatDateTime(rental.end_date) }}</span>
                    </div>
                  </div>
                  <span v-else class="text-secondary">-</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <p v-if="shownProducts.length === 0" class="text-sm text-secondary p-8 text-center">Data tidak ditemukan.</p>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

const props = defineProps({
  products: {
    type: Array,
    default: () => [],
  },
});

const search = ref('');
const filter = ref('all');

const isRented = (product) => product.rented_units > 0;

const filterOptions = computed(() => {
  const rented = props.products.filter(isRented).length;

  return [
    { value: 'all', label: 'Semua', count: props.products.length },
    { value: 'rented', label: 'Disewa', count: rented },
    { value: 'free', label: 'Tidak Disewa', count: props.products.length - rented },
  ];
});

const shownProducts = computed(() => {
  const keyword = search.value.trim().toLowerCase();

  return props.products.filter((product) => {
    if (filter.value !== 'all' && isRented(product) !== (filter.value === 'rented')) return false;

    const names = [product.name, ...product.rentals.map((rental) => rental.borrower_name)];
    return names.some((name) => name.toLowerCase().includes(keyword));
  });
});

const states = {
  rented: { label: 'Sedang Dipinjam', class: 'bg-whatsapp-cta/15 text-whatsapp-cta' },
  late: { label: 'Terlambat Kembali', class: 'bg-error-container text-error' },
  upcoming: { label: 'Akan Datang', class: 'bg-surface-muted text-secondary' },
  pending: { label: 'Menunggu ACC', class: 'bg-primary-fixed text-primary' },
};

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
