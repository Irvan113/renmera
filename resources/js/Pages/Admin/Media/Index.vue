<template>
  <AdminLayout>
    <Head title="Carousel, Banner & Logo" />
    <div class="flex flex-col gap-8 w-full max-w-6xl mx-auto pb-12">
      
      <!-- Top Title -->
      <div>
        <h1 class="font-headline-lg text-xl font-bold text-on-surface">Kelola Carousel, Banner & Logo Toko</h1>
        <p class="text-sm text-secondary mt-0.5">
          Atur media visual etalase publik dan identitas brand toko secara terpusat.
        </p>
      </div>

      <!-- PANEL 1: CAROUSEL HERO (MAKSIMAL 10 FOTO) -->
      <section class="bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 shrink-0 rounded-xl bg-primary-fixed flex items-center justify-center text-primary">
              <span class="material-symbols-outlined text-[22px]">view_carousel</span>
            </div>
            <div>
              <h2 class="font-bold text-base text-on-surface">1. Carousel Hero Publik (Slider Teratas)</h2>
              <p class="text-sm text-secondary">Maksimal 10 foto. Anda dapat menarik foto dari tayangan beranda secara spesifik.</p>
            </div>
          </div>

          <!-- Kuota Counter -->
          <div class="flex flex-col sm:items-end gap-1">
            <span class="text-xs font-bold text-primary">{{ carousels.length }} / 10 Item Slide</span>
            <div class="w-36 h-2 rounded-full bg-surface-muted overflow-hidden">
              <div 
                class="h-full bg-primary-container transition-all" 
                :style="{ width: `${(carousels.length / 10) * 100}%` }"
              ></div>
            </div>
          </div>
        </div>

        <!-- Form Tambah Slide Carousel Baru (Jika kuota < 10) / Ubah Slide -->
        <div v-if="carousels.length < 10 || editingSlide" ref="carouselFormEl" class="p-4 rounded-xl bg-surface-muted border border-border-subtle/60 flex flex-col gap-4">
          <h3 class="text-xs font-bold text-on-surface uppercase tracking-wider">{{ editingSlide ? 'Ubah Slide Carousel' : 'Tambah Slide Carousel Baru' }}</h3>
          
          <form @submit.prevent="submitCarousel" class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="flex flex-col gap-1 md:col-span-2">
              <label for="media-1" class="text-[12px] font-semibold text-secondary">Judul Slide Promo *</label>
              <input id="media-1" 
                v-model="carouselForm.title" 
                type="text" 
                required 
                placeholder="Contoh: Promo Spesial Weekend: Sony FX3 Cinema Line" 
                class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
              />
              <span v-if="carouselForm.errors.title" class="text-[12px] text-error">{{ carouselForm.errors.title }}</span>
            </div>

            <div class="flex flex-col gap-1">
              <label for="media-2" class="text-[12px] font-semibold text-secondary">Badge Promo</label>
              <input id="media-2" 
                v-model="carouselForm.badge_text" 
                type="text" 
                placeholder="Contoh: Promo Spesial Weekend, New Arrival" 
                class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
              />
              <span v-if="carouselForm.errors.badge_text" class="text-[12px] text-error">{{ carouselForm.errors.badge_text }}</span>
            </div>

            <div class="flex flex-col gap-1">
              <label for="media-3" class="text-[12px] font-semibold text-secondary">Link Tujuan (URL)</label>
              <input id="media-3" 
                v-model="carouselForm.target_url" 
                type="text" 
                placeholder="/katalog?kategori=kamera" 
                class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
              />
              <span v-if="carouselForm.errors.target_url" class="text-[12px] text-error">{{ carouselForm.errors.target_url }}</span>
            </div>

            <div class="flex flex-col gap-1 md:col-span-2">
              <label for="media-4" class="text-[12px] font-semibold text-secondary">Subtitle / Keterangan Penawaran</label>
              <input id="media-4" 
                v-model="carouselForm.subtitle" 
                type="text" 
                placeholder="Diskon sewa 25% akhir pekan termasuk top handle XLR..." 
                class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
              />
              <span v-if="carouselForm.errors.subtitle" class="text-[12px] text-error">{{ carouselForm.errors.subtitle }}</span>
            </div>

            <div v-if="editingSlide" class="flex flex-col gap-1 md:col-span-2">
              <label for="media-5" class="text-[12px] font-semibold text-secondary">Urutan Tampil *</label>
              <input id="media-5" 
                v-model.number="carouselForm.sort_order" 
                type="number" 
                min="1"
                max="999"
                step="1"
                required 
                class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
              />
              <span v-if="carouselForm.errors.sort_order" class="text-[12px] text-error">{{ carouselForm.errors.sort_order }}</span>
            </div>

            <div class="flex flex-col gap-1.5 md:col-span-2">
              <label for="media-6" class="text-[12px] font-semibold text-secondary">{{ editingSlide ? 'Ganti Foto Slide (kosongkan bila tidak diganti)' : 'Foto Slide Carousel (File / Storage) *' }}</label>
              <input id="media-6" 
                :key="carouselFileKey"
                type="file" 
                accept="image/*"
                @change="e => carouselForm.image = e.target.files[0]"
                class="block w-full text-xs text-secondary file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-surface-clean file:text-primary hover:file:bg-surface-container cursor-pointer p-1 rounded-xl bg-surface-muted border border-border-subtle"
              />
              <input aria-label="Atau path/URL gambar (misal: /storage/carousels/slide.jpg)" 
                v-model="carouselForm.image_url" 
                type="text" 
                placeholder="Atau path/URL gambar (misal: /storage/carousels/slide.jpg)" 
                class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
              />
              <span v-if="carouselForm.errors.image" class="text-[12px] text-error">{{ carouselForm.errors.image }}</span>
              <span v-if="carouselForm.errors.image_url" class="text-[12px] text-error">{{ carouselForm.errors.image_url }}</span>
            </div>

            <div class="md:col-span-2 flex justify-end gap-2 pt-1">
              <button 
              v-if="editingSlide"
              type="button" 
              @click="cancelEditCarousel"
              class="px-5 py-2 rounded-xl bg-surface-container text-on-surface text-xs font-bold transition-all"
            >
              Batal
            </button>
              <button 
                type="submit"
                :disabled="carouselForm.processing"
                class="px-5 py-2 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold transition-all shadow-xs"
              >
                {{ editingSlide ? 'Simpan Perubahan' : '+ Simpan Slide Carousel' }}
              </button>
            </div>
          </form>
        </div>

        <!-- Daftar Slide Carousel (Fitur Tarik Foto Secara Spesifik) -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <div 
            v-for="slide in carousels" 
            :key="slide.id"
            class="rounded-xl bg-surface-clean border border-border-subtle/60 overflow-hidden shadow-xs flex flex-col justify-between"
          >
            <div class="relative w-full h-36 bg-surface-muted overflow-hidden">
              <img :src="slide.image_path" :alt="slide.title" class="w-full h-full object-cover" />
              <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full bg-on-surface/80 text-surface-clean text-[12px] font-bold">
                Slide #{{ slide.sort_order }}
              </span>
              <span 
                v-if="!slide.is_active" 
                class="absolute bottom-2 left-2 px-2 py-0.5 rounded-md bg-error text-on-error text-[12px] font-bold"
              >
                Ditarik dari Beranda
              </span>
            </div>

            <div class="p-3.5 flex flex-col gap-2">
              <h4 class="font-bold text-xs text-on-surface line-clamp-1">{{ slide.title }}</h4>
              <p class="text-[12px] text-secondary line-clamp-1">{{ slide.subtitle }}</p>

              <!-- Tombol Tarik dari Carousel / Tampilkan Kembali -->
              <div class="flex items-center justify-between pt-2 border-t border-border-subtle/50 mt-1">
                <button 
                  type="button" 
                  @click="toggleCarousel(slide)"
                  class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all flex items-center gap-1"
                  :class="slide.is_active 
                    ? 'bg-surface-container text-secondary hover:text-error hover:bg-error-container/40' 
                    : 'bg-whatsapp-cta/15 text-whatsapp-cta hover:bg-whatsapp-cta hover:text-white'"
                >
                  <span class="material-symbols-outlined text-[16px]">{{ slide.is_active ? 'eject' : 'visibility' }}</span>
                  <span>{{ slide.is_active ? 'Tarik dari Carousel' : 'Tampilkan Kembali' }}</span>
                </button>

                <div class="flex items-center gap-1">
                  <button 
                    type="button"
                    @click="editCarousel(slide)"
                    class="p-1.5 rounded-lg text-secondary hover:text-primary transition-colors"
                    title="Ubah Slide" aria-label="Ubah Slide"
                  >
                    <span class="material-symbols-outlined text-[18px]">edit</span>
                  </button>
                  <button 
                    type="button"
                    @click="deleteCarousel(slide)"
                    class="p-1.5 rounded-lg text-secondary hover:text-error transition-colors"
                    title="Hapus Slide" aria-label="Hapus Slide"
                  >
                    <span class="material-symbols-outlined text-[18px]">delete</span>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- DUAL GRID: PANEL 2 (BANNER) & PANEL 3 (LOGO TOKO) -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- PANEL 2: BANNER HORIZONTAL UTAMA (7 Cols - Slot Tunggal) -->
        <section class="lg:col-span-7 bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-5">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 shrink-0 rounded-xl bg-surface-container flex items-center justify-center text-primary">
                <span class="material-symbols-outlined text-[22px]">ad_units</span>
              </div>
              <div>
                <h2 class="font-bold text-base text-on-surface">2. Banner Horizontal Utama Publik</h2>
                <p class="text-sm text-secondary">Maksimal 1 foto (slot tunggal). Untuk upload foto lain, gunakan tombol Ganti.</p>
              </div>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-surface-muted text-secondary text-[12px] font-bold">
              Slot Tunggal
            </span>
          </div>

          <!-- Preview Banner Saat Ini -->
          <div class="relative w-full h-44 rounded-xl bg-surface-muted overflow-hidden border border-border-subtle/50 flex items-center justify-center">
            <template v-if="banner">
              <img :src="banner.image_path" alt="Banner Utama" class="w-full h-full object-cover" />
              <button
                type="button"
                @click="deleteBanner"
                class="absolute top-2 right-2 px-2.5 py-1.5 rounded-lg bg-error text-on-error text-xs font-semibold flex items-center gap-1 shadow-xs"
              >
                <span class="material-symbols-outlined text-[16px]">delete</span>
                <span>Hapus Banner</span>
              </button>
            </template>
            <p v-else class="text-sm text-secondary">Belum ada banner. Bagian ini tidak tampil di katalog.</p>
          </div>

          <!-- Form Ganti Banner (Pencet tombol ganti bukan hapus foto) -->
          <form @submit.prevent="openBannerModal" class="flex flex-col gap-3 p-4 rounded-xl bg-surface-muted border border-border-subtle/60">
            <span class="text-xs font-bold text-on-surface">{{ banner ? 'Ganti Banner' : 'Tambah Banner' }}</span>
            
            <div class="flex flex-col gap-1.5">
              <label for="media-7" class="text-[12px] font-semibold text-secondary">Upload File Banner Baru *</label>
              <input id="media-7" 
                :key="bannerFileKey"
                type="file" 
                accept="image/*"
                @change="e => bannerForm.image = e.target.files[0]"
                class="block w-full text-xs text-secondary file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-surface-clean file:text-primary hover:file:bg-surface-container cursor-pointer p-1 rounded-xl bg-surface-muted border border-border-subtle"
              />
              <input aria-label="Atau path/URL banner (misal: /storage/banners/banner.jpg)" 
                v-model="bannerForm.image_url" 
                type="text" 
                placeholder="Atau path/URL banner (misal: /storage/banners/banner.jpg)" 
                class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
              />
              <span v-if="bannerForm.errors.image" class="text-[12px] text-error">{{ bannerForm.errors.image }}</span>
              <span v-if="bannerForm.errors.image_url" class="text-[12px] text-error">{{ bannerForm.errors.image_url }}</span>
            </div>

            <div class="flex justify-end pt-1">
              <button 
                type="submit"
                :disabled="bannerForm.processing"
                class="px-4 py-2 rounded-xl bg-primary text-on-primary text-xs font-bold hover:bg-on-primary-container transition-all"
              >
                {{ banner ? 'Ganti Banner' : 'Simpan Banner' }}
              </button>
            </div>
          </form>
        </section>

        <!-- PANEL 3: LOGO TOKO (5 Cols - 1 Foto Berlaku untuk Semua Bagian) -->
        <section class="lg:col-span-5 bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-5">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 shrink-0 rounded-xl bg-surface-container flex items-center justify-center text-primary">
              <span class="material-symbols-outlined text-[22px]">verified</span>
            </div>
            <div>
              <h2 class="font-bold text-base text-on-surface">3. Logo Toko Global</h2>
              <p class="text-sm text-secondary">Satu logo berlaku untuk seluruh bagian website.</p>
            </div>
          </div>

          <!-- Preview Logo (Light & Dark Mode) -->
          <div class="grid grid-cols-2 gap-3">
            <div class="p-4 rounded-xl bg-surface-clean border border-border-subtle flex flex-col items-center justify-center gap-2">
              <img :src="logo_url" alt="Logo Terang" class="h-8 w-auto object-contain" />
              <span class="text-[12px] text-secondary font-semibold">Tampilan Header</span>
            </div>
            <div class="p-4 rounded-xl bg-inverse-surface border border-border-subtle flex flex-col items-center justify-center gap-2">
              <img :src="logo_url" alt="Logo Gelap" class="h-8 w-auto object-contain" />
              <span class="text-[12px] text-inverse-on-surface font-semibold">Tampilan Dark</span>
            </div>
          </div>

          <!-- Form Ganti Logo Toko (Memicu Peringatan Konfirmasi) -->
          <div class="flex flex-col gap-3 p-4 rounded-xl bg-surface-muted border border-border-subtle/60">
            <span class="text-xs font-bold text-on-surface">Ganti Foto Logo Toko</span>
            
            <div class="flex flex-col gap-1.5">
              <label for="media-8" class="text-[12px] font-semibold text-secondary">Pilih File Logo Baru (PNG/SVG) *</label>
              <input id="media-8" 
                type="file" 
                accept="image/*"
                @change="handleLogoFileSelect"
                class="block w-full text-xs text-secondary file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-surface-clean file:text-primary hover:file:bg-surface-container cursor-pointer p-1 rounded-xl bg-surface-muted border border-border-subtle"
              />
              <input aria-label="Atau path/URL logo (misal: /storage/brand/logo.svg)" 
                v-model="newLogoUrl" 
                type="text" 
                placeholder="Atau path/URL logo (misal: /storage/brand/logo.svg)" 
                class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
              />
              <span v-if="logoError" class="text-[12px] text-error">{{ logoError }}</span>
            </div>

            <button 
              type="button" 
              @click="openLogoConfirmation"
              class="w-full py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-xs transition-all active:scale-95"
            >
              Ganti Logo
            </button>
          </div>
        </section>
      </div>

      <!-- Modal Konfirmasi Ganti Logo Sesuai Pesan Khusus User:
           “apakah anda yakin untuk mengganti? Foto yang digantikan akan di hapus!” -->
      <ConfirmationModal 
        :is-open="showLogoModal"
        title="Apakah Anda yakin untuk mengganti? Foto yang digantikan akan dihapus!"
        confirm-label="Ya, Ganti"
        message="Logo lama akan dihapus dan digantikan secara permanen dengan file yang baru Anda pilih. Perubahan logo akan langsung diterapkan ke Header, Footer, Admin, dan Invoice."
        @cancel="showLogoModal = false"
        @confirm="confirmLogoChange"
      />
    </div>
  </AdminLayout>
</template>

<script setup>
import { nextTick, ref } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useNotify } from '@/Composables/useNotify';

const { confirmAction } = useConfirm();
const { notify } = useNotify();

const props = defineProps({
  carousels: {
    type: Array,
    default: () => [],
  },
  banner: {
    type: Object,
    default: null,
  },
  logo_url: {
    type: String,
    default: '',
  },
});

// Carousel Form
const carouselForm = useForm({
  title: '',
  subtitle: '',
  badge_text: 'Promo Spesial Weekend',
  target_url: '/katalog',
  sort_order: null,
  image: null,
  image_url: '',
});

const editingSlide = ref(null);
const carouselFormEl = ref(null);
// Input file dibuat ulang agar nama berkas lama tidak tertinggal.
const carouselFileKey = ref(0);

const resetCarouselForm = () => {
  editingSlide.value = null;
  carouselFileKey.value++;
  carouselForm.reset();
  carouselForm.clearErrors();
};

const cancelEditCarousel = resetCarouselForm;

const editCarousel = async (slide) => {
  resetCarouselForm();
  editingSlide.value = slide;
  Object.assign(carouselForm, {
    title: slide.title,
    subtitle: slide.subtitle || '',
    badge_text: slide.badge_text || '',
    target_url: slide.target_url || '',
    sort_order: slide.sort_order,
  });
  await nextTick();
  carouselFormEl.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
};

const submitCarousel = () => {
  if (editingSlide.value) {
    // PHP tidak membaca berkas dari request PUT, jadi kirim POST + _method.
    carouselForm
      .transform((data) => ({ ...data, _method: 'put' }))
      .post(`/admin/media/carousel/${editingSlide.value.id}`, {
        preserveScroll: true,
        onSuccess: resetCarouselForm,
      });
    return;
  }

  carouselForm.transform((data) => data).post('/admin/media/carousel', {
    onSuccess: resetCarouselForm,
  });
};

const toggleCarousel = (slide) => {
  router.post(`/admin/media/carousel/${slide.id}/toggle`);
};

const deleteCarousel = async (slide) => {
  if (await confirmAction(`Hapus slide carousel '${slide.title}'?`, { confirmLabel: 'Ya, Hapus' })) {
    router.delete(`/admin/media/carousel/${slide.id}`, {
      onSuccess: () => editingSlide.value?.id === slide.id && cancelEditCarousel(),
    });
  }
};

// Banner Form
const bannerForm = useForm({
  image: null,
  image_url: '',
});
const bannerFileKey = ref(0);

const openBannerModal = async () => {
  if (props.banner && !(await confirmAction('Ganti banner?', { message: 'Gambar lama akan dihapus.', confirmLabel: 'Ya, Ganti' }))) return;

  bannerForm.post('/admin/media/banner', {
    preserveScroll: true,
    onSuccess: () => {
      bannerForm.reset();
      bannerFileKey.value++;
    },
  });
};

const deleteBanner = async () => {
  if (await confirmAction('Hapus banner dari katalog?', { confirmLabel: 'Ya, Hapus' })) {
    router.delete('/admin/media/banner', { preserveScroll: true });
  }
};

// Logo Form & Modal Konfirmasi
const newLogoUrl = ref('');
const newLogoFile = ref(null);
const showLogoModal = ref(false);
const logoError = ref('');

const handleLogoFileSelect = (e) => {
  if (e.target.files && e.target.files[0]) {
    newLogoFile.value = e.target.files[0];
  }
};

const openLogoConfirmation = () => {
  if (!newLogoUrl.value && !newLogoFile.value) {
    notify('error', 'Silakan pilih file logo atau masukkan URL terlebih dahulu.');
    return;
  }
  showLogoModal.value = true;
};

const confirmLogoChange = () => {
  showLogoModal.value = false;
  logoError.value = '';
  const payload = new FormData();
  if (newLogoFile.value) {
    payload.append('logo', newLogoFile.value);
  }
  if (newLogoUrl.value) {
    payload.append('logo_url', newLogoUrl.value);
  }

  router.post('/admin/media/logo', payload, {
    onSuccess: () => {
      newLogoUrl.value = '';
      newLogoFile.value = null;
    },
    onError: (errors) => {
      logoError.value = errors.logo || errors.logo_url || '';
    },
  });
};
</script>
