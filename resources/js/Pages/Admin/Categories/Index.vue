<template>
  <AdminLayout>
    <Head title="Kelola Kategori" />
    <div class="flex flex-col gap-8 w-full max-w-5xl mx-auto">
      
      <!-- Top Title -->
      <div>
        <h1 class="font-headline-lg text-xl font-bold text-on-surface">Kelola Kategori Alat</h1>
        <p class="text-sm text-secondary mt-0.5">
          Kategori ini berfungsi otomatis sebagai blok tombol filter di etalase katalog pelanggan.
        </p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
        
        <!-- Sisi Kiri: Form Tambah Kategori Baru (5 Cols) -->
        <div class="md:col-span-5 bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
          <h2 class="font-bold text-sm text-on-surface flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-primary">add_circle</span>
            <span>Tambah Kategori Baru</span>
          </h2>

          <form @submit.prevent="submit" class="flex flex-col gap-4">
            <div class="flex flex-col gap-1.5">
              <label for="categories-1" class="text-xs font-semibold text-on-surface">Nama Kategori *</label>
              <input id="categories-1" 
                v-model="form.name"
                type="text" 
                required
                placeholder="Contoh: Drone & Aerial, Drone, Audio"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.name" class="text-xs text-error">{{ form.errors.name }}</span>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="categories-2" class="text-xs font-semibold text-on-surface">Ikon Kategori</label>
              <div class="flex items-center gap-2">
                <select id="categories-2"
                  v-model="form.icon"
                  class="flex-1 px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
                >
                  <option v-for="opt in iconOptions" :key="opt.value" :value="opt.value">
                    {{ opt.label }}
                  </option>
                </select>
                <div class="w-10 h-10 rounded-xl bg-surface-container flex items-center justify-center text-primary shrink-0">
                  <span class="material-symbols-outlined text-[20px]">{{ form.icon || 'photo_camera' }}</span>
                </div>
              </div>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="categories-3" class="text-xs font-semibold text-on-surface">Keterangan Subtitle</label>
              <input id="categories-3" 
                v-model="form.description"
                type="text" 
                placeholder="Contoh: Cinema, Prime, Wireless, dll"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
            </div>

            <button 
              type="submit" 
              :disabled="form.processing"
              class="w-full py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary font-bold text-xs shadow-sm transition-all active:scale-95 disabled:opacity-60"
            >
              + Tambahkan Kategori
            </button>
          </form>
        </div>

        <!-- Sisi Kanan: Daftar Kategori Aktif (7 Cols) -->
        <div class="md:col-span-7 bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden flex flex-col">
          <div class="p-4 border-b border-border-subtle/50 flex items-center justify-between">
            <h3 class="font-bold text-sm text-on-surface">Daftar Kategori Katalog</h3>
            <span class="text-xs text-secondary font-semibold">{{ categories.length }} Kategori</span>
          </div>

          <div class="divide-y divide-border-subtle/40">
            <div 
              v-for="cat in categories" 
              :key="cat.id"
              class="p-4 flex items-center justify-between gap-4 hover:bg-surface-muted/50 transition-colors"
            >
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-surface-muted flex items-center justify-center text-primary shrink-0">
                  <span class="material-symbols-outlined text-[22px]">{{ cat.icon || 'photo_camera' }}</span>
                </div>
                <div class="flex flex-col">
                  <span class="font-bold text-sm text-on-surface">{{ cat.name }}</span>
                  <span class="text-xs text-secondary">{{ cat.description || cat.slug }}</span>
                </div>
              </div>

              <div class="flex items-center gap-3">
                <span class="px-2.5 py-1 rounded-full bg-surface-muted text-[12px] font-semibold text-secondary">
                  {{ cat.products_count || 0 }} Alat
                </span>
                <button 
                  type="button" 
                  @click="deleteCategory(cat)"
                  class="p-1.5 rounded-lg text-secondary hover:text-error hover:bg-error-container/40 transition-colors"
                  title="Hapus Kategori" aria-label="Hapus Kategori"
                >
                  <span class="material-symbols-outlined text-[18px]">delete</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useConfirm } from '@/Composables/useConfirm';

const { confirmAction } = useConfirm();

const props = defineProps({
  categories: {
    type: Array,
    default: () => [],
  },
});

const form = useForm({
  name: '',
  icon: 'photo_camera',
  description: '',
});

// Daftar ikon kurasi agar admin cukup memilih dari kata kunci sederhana.
const iconOptions = [
  { value: 'photo_camera', label: 'Kamera' },
  { value: 'camera', label: 'Lensa / Kamera' },
  { value: 'videocam', label: 'Video / Cinema' },
  { value: 'light_mode', label: 'Lighting' },
  { value: 'mic', label: 'Audio / Mikrofon' },
  { value: 'graphic_eq', label: 'Audio Studio' },
  { value: 'video_settings', label: 'Stabilizer / Gimbal' },
  { value: 'tune', label: 'Aksesoris' },
  { value: 'flight', label: 'Drone / Aerial' },
  { value: 'battery_charging_full', label: 'Power / Baterai' },
  { value: 'computer', label: 'Monitor / Editing' },
  { value: 'settings_input_hdmi', label: 'Kabel / Konektor' },
  { value: 'inventory_2', label: 'Penyimpanan / Case' },
  { value: 'category', label: 'Lainnya' },
];

const submit = () => {
  form.post('/admin/kategori', {
    onSuccess: () => form.reset(),
  });
};

const deleteCategory = async (cat) => {
  if (await confirmAction(`Hapus kategori '${cat.name}'?`, { confirmLabel: 'Ya, Hapus' })) {
    router.delete(`/admin/kategori/${cat.id}`);
  }
};
</script>
