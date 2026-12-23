<template>
  <AdminLayout>
    <Head title="Kelola Katalog" />
    <div class="flex flex-col gap-6 w-full max-w-7xl mx-auto">
      
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 class="font-headline-lg text-xl font-bold text-on-surface">Kelola Katalog Alat</h1>
          <p class="text-sm text-secondary mt-0.5">Kelola data unit kamera, lensa, lighting & galeri foto studio (Maksimal 20 gambar per alat).</p>
        </div>

        <Link prefetch
          href="/admin/katalog/create" 
          class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary font-bold text-xs shadow-sm transition-all active:scale-95"
        >
          <span class="material-symbols-outlined text-[18px]">add_photo_alternate</span>
          <span>+ Upload Alat Baru</span>
        </Link>
      </div>

      <!-- Filter & Search Bar -->
      <div class="p-4 bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="relative w-full sm:w-80">
          <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-secondary text-[18px]">search</span>
          <input aria-label="Cari nama atau model code SKU" 
            v-model="search"
            @keyup.enter="handleSearch"
            type="text" 
            placeholder="Cari nama atau model code SKU..." 
            class="w-full pl-10 pr-4 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle/60 focus:bg-surface-clean focus:outline-none"
          />
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto overflow-x-auto">
          <select aria-label="Filter kategori" 
            v-model="categoryFilter" 
            @change="handleSearch"
            class="px-3 py-2 rounded-xl bg-surface-muted text-xs font-semibold text-on-surface border border-border-subtle/60 focus:outline-none"
          >
            <option value="">Semua Kategori</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
          </select>
        </div>
      </div>

      <!-- Table / Grid List Alat -->
      <div class="bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden">
        <!-- Kartu di ponsel -->
        <div class="md:hidden divide-y divide-border-subtle/40">
          <div v-for="item in products.data" :key="item.id" class="p-4 flex flex-col gap-3 text-xs">
            <div class="flex items-center gap-3">
              <img 
                :src="item.primary_image?.image_path || item.images?.[0]?.image_path || 'https://via.placeholder.com/80'" 
                :alt="item.name" 
                class="w-14 h-14 rounded-xl object-contain bg-surface-muted p-1 border border-border-subtle/40 shrink-0"
              />
              <div class="flex flex-col min-w-0">
                <span class="font-bold text-on-surface text-sm">{{ item.name }}</span>
                <span class="text-secondary">{{ item.category?.name }} • {{ item.total_stock }} unit • {{ item.images?.length || 0 }} foto</span>
              </div>
            </div>
            <div class="flex items-center justify-between gap-3">
              <span class="text-secondary">24 jam <strong class="text-on-surface tabular-nums">{{ formatCurrency(item.price_full_day) }}</strong></span>
              <span class="text-secondary">12 jam <strong class="text-primary tabular-nums">{{ formatCurrency(item.price_half_day) }}</strong></span>
            </div>
            <div class="flex items-center gap-2">
              <Link prefetch :href="`/admin/katalog/${item.id}/edit`" class="flex-1 py-2.5 rounded-xl bg-surface-muted text-on-surface font-bold text-center">Edit</Link>
              <button type="button" @click="deleteProduct(item)" class="flex-1 py-2.5 rounded-xl bg-error-container text-error font-bold">Hapus</button>
            </div>
          </div>
        </div>

        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-surface-muted/80 text-secondary uppercase font-semibold border-b border-border-subtle/60">
              <tr>
                <th class="py-3.5 px-4">Alat & Foto</th>
                <th class="py-3.5 px-4">Kategori</th>
                <th class="py-3.5 px-4">Harga 1 Hari (24 Jam)</th>
                <th class="py-3.5 px-4">Harga 1/2 Hari (12 Jam)</th>
                <th class="py-3.5 px-4">Stok</th>
                <th class="py-3.5 px-4">Galeri</th>
                <th class="py-3.5 px-4 text-right">Tindakan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle/40">
              <tr v-for="item in products.data" :key="item.id" class="hover:bg-surface-muted/50 transition-colors">
                
                <!-- Alat & Thumbnail -->
                <td class="py-3 px-4">
                  <div class="flex items-center gap-3">
                    <img 
                      :src="item.primary_image?.image_path || item.images?.[0]?.image_path || 'https://via.placeholder.com/80'" 
                      :alt="item.name" 
                      class="w-12 h-12 rounded-xl object-contain bg-surface-muted p-1 border border-border-subtle/40 shrink-0"
                    />
                    <div class="flex flex-col">
                      <span class="font-bold text-on-surface text-sm line-clamp-1">{{ item.name }}</span>
                      <span class="text-[12px] text-secondary font-mono">{{ item.model_code || 'SKU-NONE' }}</span>
                    </div>
                  </div>
                </td>

                <td class="py-3 px-4 font-semibold text-secondary">
                  <span class="px-2.5 py-1 rounded-lg bg-surface-muted border border-border-subtle/40">
                    {{ item.category?.name }}
                  </span>
                </td>

                <td class="py-3 px-4 font-bold text-on-surface tabular-nums">
                  {{ formatCurrency(item.price_full_day) }}
                </td>

                <td class="py-3 px-4 font-bold text-primary tabular-nums">
                  {{ formatCurrency(item.price_half_day) }}
                </td>

                <td class="py-3 px-4">
                  <span class="font-bold text-on-surface whitespace-nowrap">{{ item.total_stock }} Unit</span>
                </td>

                <!-- Galeri Info (Maks 20) -->
                <td class="py-3 px-4">
                  <span class="px-2 py-0.5 rounded-full whitespace-nowrap bg-surface-container font-semibold text-[12px] text-primary">
                    {{ item.images?.length || 0 }} / 20 Foto
                  </span>
                </td>

                <!-- Actions -->
                <td class="py-3 px-4 text-right">
                  <div class="flex items-center justify-end gap-1.5">
                    <Link prefetch
                      :href="`/admin/katalog/${item.id}/edit`" 
                      class="p-2 rounded-lg text-secondary hover:text-on-surface hover:bg-surface-muted transition-colors"
                      title="Edit Alat & Galeri" aria-label="Edit Alat & Galeri"
                    >
                      <span class="material-symbols-outlined text-[18px]">edit</span>
                    </Link>
                    <button 
                      type="button" 
                      @click="deleteProduct(item)"
                      class="p-2 rounded-lg text-error hover:bg-error-container/40 transition-colors"
                      title="Hapus Alat" aria-label="Hapus Alat"
                    >
                      <span class="material-symbols-outlined text-[18px]">delete</span>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="products.links && products.links.length > 3" class="p-4 border-t border-border-subtle/50 flex items-center justify-between">
          <span class="text-xs text-secondary">Menampilkan halaman {{ products.current_page }} dari {{ products.last_page }}</span>
          <div class="flex items-center gap-1">
            <Link prefetch
              v-for="(link, i) in products.links" 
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
import { useCart } from '@/Composables/useCart';
import { useConfirm } from '@/Composables/useConfirm';

const { confirmAction } = useConfirm();

const props = defineProps({
  products: Object,
  categories: Array,
  filters: Object,
});

const { formatCurrency } = useCart();

const search = ref(props.filters.search || '');
const categoryFilter = ref(props.filters.kategori || '');

const handleSearch = () => {
  router.get('/admin/katalog', {
    search: search.value,
    kategori: categoryFilter.value,
  }, { preserveState: true, replace: true });
};

const deleteProduct = async (item) => {
  if (await confirmAction(`Hapus '${item.name}' dari katalog?`, { confirmLabel: 'Ya, Hapus' })) {
    router.delete(`/admin/katalog/${item.id}`);
  }
};
</script>
