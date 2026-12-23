<template>
  <AdminLayout>
    <Head :title="isEdit ? 'Edit Alat' : 'Upload Alat Baru'" />
    <div class="flex flex-col gap-8 w-full max-w-5xl mx-auto pb-12">
      
      <!-- Top Header -->
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
          <Link prefetch aria-label="Kembali" href="/admin/katalog" class="p-2 rounded-xl bg-surface-clean hover:bg-surface-muted text-secondary hover:text-on-surface transition-colors">
            <span class="material-symbols-outlined text-[20px]">arrow_back</span>
          </Link>
          <div>
            <h1 class="font-headline-lg text-xl font-bold text-on-surface">
              {{ isEdit ? 'Edit Alat & Galeri Foto' : 'Upload Alat Baru' }}
            </h1>
            <p class="text-sm text-secondary">
              Lengkapi kategori terlebih dahulu, lalu upload hingga maksimal 20 gambar beresolusi tinggi.
            </p>
          </div>
        </div>
      </div>

      <form @submit.prevent="submit" class="flex flex-col gap-8">
        
        <!-- LANGKAH 1: PILIH KATEGORI (SEBELUM UPLOAD) -->
        <section class="bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
          <div class="flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-primary-container text-on-primary flex items-center justify-center text-xs font-bold">1</span>
            <h2 class="font-bold text-base text-on-surface">Pilih Kategori Alat (Wajib Dipilih Terlebih Dahulu)</h2>
          </div>

          <p class="text-sm text-secondary">
            Kategori ini menentukan kelompok perangkat dan filter tampilan pelanggan di etalase booking.
          </p>

          <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3 pt-2">
            <label 
              v-for="cat in categories" 
              :key="cat.id"
              class="cursor-pointer relative flex flex-col items-center justify-center p-4 rounded-xl border-2 transition-all text-center group"
              :class="form.category_id === cat.id 
                ? 'border-primary-container bg-primary-fixed/20 text-on-surface shadow-xs' 
                : 'border-border-subtle/60 bg-surface-muted hover:bg-surface-container-low text-secondary'"
            >
              <input 
                type="radio" 
                name="category_id" 
                :value="cat.id" 
                v-model="form.category_id"
                class="sr-only"
              />
              <span class="material-symbols-outlined text-[24px] mb-2 text-primary">{{ cat.icon || 'photo_camera' }}</span>
              <span class="font-bold text-xs text-on-surface">{{ cat.name }}</span>
              <span class="text-[12px] text-secondary mt-0.5 line-clamp-1">{{ cat.description }}</span>
              <span v-if="form.category_id === cat.id" class="absolute top-2 right-2 text-primary">
                <span class="material-symbols-outlined text-[16px]">check_circle</span>
              </span>
            </label>
          </div>
          <span v-if="form.errors.category_id" class="text-xs text-error font-semibold">{{ form.errors.category_id }}</span>
        </section>

        <!-- LANGKAH 2: MULTI-IMAGE UPLOADER (MAKSIMAL 20 GAMBAR) -->
        <section class="bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2">
              <span class="w-6 h-6 rounded-full bg-primary-container text-on-primary flex items-center justify-center text-xs font-bold">2</span>
              <div>
                <h2 class="font-bold text-base text-on-surface">Multi-Image Uploader Galeri Alat</h2>
                <p class="text-sm text-secondary">Maksimal 20 gambar per alat. Foto slot #1 akan otomatis menjadi thumbnail utama.</p>
              </div>
            </div>

            <!-- Quota Counter Bar -->
            <div class="flex flex-col items-end gap-1">
              <span class="text-xs font-bold text-primary">{{ totalImagesCount }} / 20 Foto</span>
              <div class="w-36 h-2 rounded-full bg-surface-muted overflow-hidden">
                <div 
                  class="h-full bg-primary-container transition-all" 
                  :style="{ width: `${(totalImagesCount / 20) * 100}%` }"
                ></div>
              </div>
            </div>
          </div>

          <!-- Drag and Drop Upload Input Zone -->
          <div 
            v-if="totalImagesCount < 20"
            class="relative rounded-2xl border-2 border-dashed border-border-subtle bg-surface-muted p-8 flex flex-col items-center justify-center text-center cursor-pointer hover:bg-surface-container-low transition-colors"
          >
            <input aria-label="Pilih foto alat" 
              type="file" 
              multiple 
              accept=".jpg,.jpeg,.png"
              @change="handleFileUpload"
              class="absolute inset-0 opacity-0 cursor-pointer w-full h-full z-10"
            />
            <div class="w-12 h-12 rounded-full bg-surface-clean shadow-xs flex items-center justify-center text-primary-container mb-2">
              <span class="material-symbols-outlined text-[28px]">cloud_upload</span>
            </div>
            <p class="text-sm font-bold text-on-surface">Klik atau seret foto ke sini untuk upload</p>
            <p class="text-sm text-secondary mt-1">Mendukung JPG dan PNG hingga 5MB per file</p>
          </div>

          <!-- Tambah via Link URL (Alternatif Cepat / Demo Asset) -->
          <div class="flex items-center gap-2 pt-1">
            <input aria-label="URL foto alat" 
              v-model="newImageUrl"
              type="url" 
              placeholder="Atau tempelkan URL gambar web langsung (https://...)" 
              class="flex-1 px-3.5 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
            />
            <button 
              type="button" 
              @click="addImageUrl"
              class="px-4 py-2 rounded-xl bg-surface-container hover:bg-surface-container-high text-xs font-bold text-on-surface transition-all"
            >
              + Tambah URL
            </button>
          </div>

          <span v-if="imageError" class="text-xs text-error font-semibold">{{ imageError }}</span>

          <!-- Daftar Preview Foto Galeri (Existing + Newly Added) -->
          <div v-if="allGalleryPreviews.length > 0" class="flex flex-col gap-3 pt-3">
            <span class="text-xs font-bold text-on-surface">Daftar Foto Terunggah ({{ allGalleryPreviews.length }} Foto)</span>
            
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4">
              <div 
                v-for="(img, idx) in allGalleryPreviews" 
                :key="idx"
                class="group relative rounded-xl bg-surface-clean border border-border-subtle/60 overflow-hidden flex flex-col shadow-xs"
              >
                <div class="relative aspect-square w-full bg-surface-muted overflow-hidden flex items-center justify-center p-2">
                  <img :src="img.preview" class="w-full h-full object-contain" />
                  
                  <!-- Primary Badge -->
                  <span 
                    v-if="form.primary_image_id ? form.primary_image_id === img.id : idx === 0"
                    class="absolute top-2 left-2 px-2 py-0.5 rounded-full bg-primary-container text-on-primary font-bold text-[12px] shadow-xs flex items-center gap-1"
                  >
                    <span class="material-symbols-outlined text-[12px]">star</span>
                    <span>Utama</span>
                  </span>

                  <!-- Overlay Actions -->
                  <div class="absolute inset-0 bg-on-surface/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2">
                    <button 
                      v-if="img.id"
                      type="button" 
                      @click="setAsPrimary(img.id)"
                      class="px-2 py-1 rounded-lg bg-surface-clean text-[12px] font-bold text-on-surface hover:text-primary transition-colors"
                      title="Jadikan Foto Utama"
                    >
                      Set Utama
                    </button>
                    <button 
                      type="button" 
                      @click="removeImage(idx, img)"
                      class="w-7 h-7 rounded-lg bg-surface-clean text-error hover:bg-error-container flex items-center justify-center transition-colors"
                      title="Hapus Foto" aria-label="Hapus Foto"
                    >
                      <span class="material-symbols-outlined text-[16px]">delete</span>
                    </button>
                  </div>
                </div>

                <div class="p-2 text-center text-[12px] text-secondary truncate">
                  Foto #{{ idx + 1 }}
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- LANGKAH 3: DETAIL INFORMASI, SPESIFIKASI & HARGA -->
        <section class="bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-5">
          <div class="flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-primary-container text-on-primary flex items-center justify-center text-xs font-bold">3</span>
            <h2 class="font-bold text-base text-on-surface">Informasi Produk, Spesifikasi & Tarif Sewa</h2>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            
            <!-- Nama Barang -->
            <div class="flex flex-col gap-1.5 md:col-span-2">
              <label for="catalog-form-1" class="text-xs font-semibold text-on-surface">Nama Lengkap Barang *</label>
              <input id="catalog-form-1" 
                v-model="form.name"
                type="text" 
                required
                placeholder="Contoh: Sony Alpha A7 IV (Body Only)"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.name" class="text-xs text-error">{{ form.errors.name }}</span>
            </div>

            <!-- Brand -->
            <div class="flex flex-col gap-1.5">
              <label for="catalog-form-2" class="text-xs font-semibold text-on-surface">Brand / Produsen</label>
              <input id="catalog-form-2" 
                v-model="form.brand"
                type="text" 
                placeholder="Contoh: Sony, Canon, Aputure, DJI"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.brand" class="text-xs text-error">{{ form.errors.brand }}</span>
            </div>

            <!-- Model SKU Code -->
            <div class="flex flex-col gap-1.5">
              <label for="catalog-form-3" class="text-xs font-semibold text-on-surface">Kode Unit / SKU</label>
              <input id="catalog-form-3" 
                v-model="form.model_code"
                type="text" 
                placeholder="Contoh: CG-CAM-A7M4"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none font-mono"
              />
              <span v-if="form.errors.model_code" class="text-xs text-error">{{ form.errors.model_code }}</span>
            </div>

            <!-- Harga 1 Hari (24 Jam) -->
            <div class="flex flex-col gap-1.5">
              <label for="catalog-form-4" class="text-xs font-semibold text-on-surface">Harga Sewa 1 Hari (24 Jam) *</label>
              <div class="relative flex items-center">
                <span class="absolute left-3.5 text-secondary text-xs font-bold">Rp</span>
                <input id="catalog-form-4" 
                  v-model="form.price_full_day"
                  type="number" 
                  required
                  placeholder="350000"
                  class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none font-bold"
                />
              </div>
              <span v-if="form.errors.price_full_day" class="text-xs text-error">{{ form.errors.price_full_day }}</span>
            </div>

            <!-- Harga Setengah Hari (12 Jam) -->
            <div class="flex flex-col gap-1.5">
              <label for="catalog-form-5" class="text-xs font-semibold text-on-surface">Harga Sewa Setengah Hari (12 Jam) *</label>
              <div class="relative flex items-center">
                <span class="absolute left-3.5 text-secondary text-xs font-bold">Rp</span>
                <input id="catalog-form-5" 
                  v-model="form.price_half_day"
                  type="number" 
                  required
                  placeholder="220000"
                  class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none font-bold"
                />
              </div>
              <span v-if="form.errors.price_half_day" class="text-xs text-error">{{ form.errors.price_half_day }}</span>
            </div>

            <!-- Total Stok Unit -->
            <div class="flex flex-col gap-1.5">
              <label for="catalog-form-6" class="text-xs font-semibold text-on-surface">Jumlah Total Unit Stok *</label>
              <input id="catalog-form-6" 
                v-model="form.total_stock"
                type="number" 
                min="1"
                required
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none font-bold"
              />
              <span v-if="form.errors.total_stock" class="text-xs text-error">{{ form.errors.total_stock }}</span>
            </div>

            <!-- Deskripsi Barang -->
            <div class="flex flex-col gap-1.5 md:col-span-2">
              <label for="catalog-form-7" class="text-xs font-semibold text-on-surface">Deskripsi Barang</label>
              <textarea id="catalog-form-7" 
                v-model="form.description"
                rows="3"
                placeholder="Jelaskan kondisi unit, keunggulan fitur, dan perlengkapan bawaan..."
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none leading-relaxed"
              ></textarea>
              <span v-if="form.errors.description" class="text-xs text-error">{{ form.errors.description }}</span>
            </div>

            <!-- Spesifikasi Barang Lengkap -->
            <div class="flex flex-col gap-1.5 md:col-span-2">
              <label for="catalog-form-8" class="text-xs font-semibold text-on-surface">Spesifikasi Teknis Lengkap</label>
              <textarea id="catalog-form-8" 
                v-model="form.specifications"
                rows="4"
                placeholder="Sensor: 33MP Full-Frame&#10;Video: 4K 60p 10-Bit 4:2:2&#10;Mount: Sony E-Mount"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none font-mono leading-relaxed"
              ></textarea>
              <span v-if="form.errors.specifications" class="text-xs text-error">{{ form.errors.specifications }}</span>
            </div>
          </div>
        </section>

        <!-- Submit & Batal Buttons -->
        <div class="flex items-center justify-end gap-3 pt-2">
          <Link prefetch
            href="/admin/katalog" 
            class="px-6 py-2.5 rounded-xl bg-surface-clean hover:bg-surface-muted text-xs font-bold text-on-surface border border-border-subtle transition-all"
          >
            Batal
          </Link>

          <button 
            type="submit" 
            :disabled="form.processing"
            class="px-8 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-md transition-all active:scale-95 disabled:opacity-60"
          >
            <span v-if="form.processing">Menyimpan Data...</span>
            <span v-else>{{ isEdit ? 'Simpan Perubahan' : 'Upload Alat ke Katalog' }}</span>
          </button>
        </div>
      </form>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useNotify } from '@/Composables/useNotify';

const { confirmAction } = useConfirm();
const { notify } = useNotify();

const props = defineProps({
  categories: {
    type: Array,
    default: () => [],
  },
  product: {
    type: Object,
    default: null,
  },
});

const isEdit = computed(() => !!props.product);

const form = useForm({
  category_id: props.product?.category_id || (props.categories[0]?.id || ''),
  name: props.product?.name || '',
  brand: props.product?.brand || '',
  model_code: props.product?.model_code || '',
  specifications: props.product?.specifications || '',
  description: props.product?.description || '',
  price_full_day: props.product?.price_full_day || '',
  price_half_day: props.product?.price_half_day || '',
  total_stock: props.product?.total_stock || 1,
  images: [],
  image_urls: [],
  primary_image_id: props.product?.images?.find(i => i.is_primary)?.id || null,
});

// Kesalahan foto bisa berada di "images" atau per berkas ("images.0").
const imageError = computed(() => {
  const key = Object.keys(form.errors).find((k) => k.startsWith('images') || k.startsWith('image_urls'));
  return key ? form.errors[key] : '';
});

const newImageUrl = ref('');
const localPreviews = ref([]);

const totalImagesCount = computed(() => {
  const existing = props.product?.images?.length || 0;
  return existing + localPreviews.value.length;
});

const allGalleryPreviews = computed(() => {
  const list = [];
  if (props.product?.images) {
    props.product.images.forEach(img => {
      list.push({
        id: img.id,
        preview: img.image_path,
        isExisting: true,
      });
    });
  }
  localPreviews.value.forEach((p, idx) => {
    list.push({
      preview: p.preview,
      isExisting: false,
      localIdx: idx,
    });
  });
  return list;
});

const handleFileUpload = (e) => {
  const files = Array.from(e.target.files);
  for (const file of files) {
    if (totalImagesCount.value >= 20) break;
    localPreviews.value.push({
      file,
      preview: URL.createObjectURL(file),
    });
  }
  // Agar foto yang sama bisa dipilih lagi setelah dihapus dari pratinjau.
  e.target.value = '';
};

const addImageUrl = () => {
  if (!newImageUrl.value) return;
  if (totalImagesCount.value >= 20) {
    notify('error', 'Maksimal kuota 20 gambar telah tercapai.');
    return;
  }
  localPreviews.value.push({
    url: newImageUrl.value,
    preview: newImageUrl.value,
  });
  newImageUrl.value = '';
};

const setAsPrimary = (imageId) => {
  form.primary_image_id = imageId;
};

const removeImage = async (idx, img) => {
  if (img.isExisting) {
    if (await confirmAction('Hapus foto ini dari galeri?', { confirmLabel: 'Ya, Hapus' })) {
      router.delete(`/admin/katalog/images/${img.id}`, { preserveScroll: true });
    }
  } else {
    // remove from local preview
    localPreviews.value.splice(img.localIdx, 1);
  }
};

const submit = () => {
  // Kirim hanya foto yang masih ada di pratinjau.
  form.images = localPreviews.value.filter((p) => p.file).map((p) => p.file);
  form.image_urls = localPreviews.value.filter((p) => p.url).map((p) => p.url);

  if (isEdit.value) {
    // PHP tidak membaca berkas dari request PUT, jadi kirim POST + _method.
    form
      .transform((data) => ({ ...data, _method: 'put' }))
      .post(`/admin/katalog/${props.product.id}`);
  } else {
    form.post('/admin/katalog');
  }
};
</script>
