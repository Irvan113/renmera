<template>
  <AdminLayout>
    <Head title="Diskon Promosi" />
    <div class="flex flex-col gap-8 w-full max-w-6xl mx-auto pb-12">
      
      <!-- Top Title -->
      <div>
        <h1 class="font-headline-lg text-xl font-bold text-on-surface">Kelola Diskon Promosi & Paket Kombo</h1>
        <p class="text-sm text-secondary mt-0.5">
          Diskon promosi akan tampil di detail barang. Paket kombo akan otomatis muncul di katalog jika ada alat yang dipaketkan.
        </p>
      </div>

      <!-- SEKSI 1: DISKON PROMOSI (Tampil di Detail Barang) -->
      <section class="bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-5">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 shrink-0 rounded-xl bg-primary-fixed flex items-center justify-center text-primary">
            <span class="material-symbols-outlined text-[22px]">loyalty</span>
          </div>
          <div>
            <h2 class="font-bold text-base text-on-surface">1. Diskon Promosi (Detail Barang)</h2>
            <p class="text-sm text-secondary">Diskon ini otomatis tertampil pada kartu penawaran di halaman detail barang katalog.</p>
          </div>
        </div>

        <!-- Form Tambah Diskon -->
        <form ref="discountFormEl" @submit.prevent="submitDiscount" class="p-4 rounded-xl bg-surface-muted border border-border-subtle/60 grid grid-cols-1 md:grid-cols-3 gap-3">
          <span v-if="editingDiscount" class="md:col-span-3 text-xs font-bold text-on-surface">Ubah Diskon: {{ editingDiscount.title }}</span>

          <div class="flex flex-col gap-1 md:col-span-2">
            <label for="promotions-1" class="text-[12px] font-semibold text-secondary">Judul Promosi *</label>
            <input id="promotions-1" 
              v-model="discountForm.title" 
              type="text" 
              required 
              placeholder="Contoh: Diskon Weekend Creator 20%" 
              class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
            />
            <span v-if="discountForm.errors.title" class="text-[12px] text-error">{{ discountForm.errors.title }}</span>
          </div>

          <div class="flex flex-col gap-1">
            <label for="promotions-2" class="text-[12px] font-semibold text-secondary">Persentase Diskon (%) *</label>
            <input id="promotions-2" 
              v-model="discountForm.discount_percentage" 
              type="number" 
              min="0.01" 
              max="100" 
              step="0.01"
              required 
              placeholder="20" 
              class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none font-bold"
            />
            <span v-if="discountForm.errors.discount_percentage" class="text-[12px] text-error">{{ discountForm.errors.discount_percentage }}</span>
          </div>

          <div class="flex flex-col gap-1 md:col-span-2">
            <label for="promotions-3" class="text-[12px] font-semibold text-secondary">Keterangan Syarat Diskon</label>
            <input id="promotions-3" 
              v-model="discountForm.description" 
              type="text" 
              placeholder="Berlaku untuk rental kamera Sony dan lensa G-Master hari Sabtu-Minggu" 
              class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
            />
            <span v-if="discountForm.errors.description" class="text-[12px] text-error">{{ discountForm.errors.description }}</span>
          </div>

          <div class="flex flex-col gap-1">
            <label for="promotions-4" class="text-[12px] font-semibold text-secondary">Berlaku Mulai *</label>
            <input id="promotions-4" 
              v-model="discountForm.valid_from" 
              type="date" 
              required 
              class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
            />
            <span v-if="discountForm.errors.valid_from" class="text-[12px] text-error">{{ discountForm.errors.valid_from }}</span>
          </div>

          <div class="flex flex-col gap-1">
            <label for="promotions-5" class="text-[12px] font-semibold text-secondary">Berlaku Hingga *</label>
            <input id="promotions-5" 
              v-model="discountForm.valid_until" 
              type="date" 
              required 
              class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
            />
            <span v-if="discountForm.errors.valid_until" class="text-[12px] text-error">{{ discountForm.errors.valid_until }}</span>
          </div>

          <div class="flex flex-col gap-1 md:col-span-3">
            <span class="text-[12px] font-semibold text-secondary">
              Alat yang Mendapat Diskon
              <span class="font-normal">(kosongkan bila berlaku untuk semua alat)</span>
            </span>
            <div class="max-h-32 overflow-y-auto p-2 rounded-lg bg-surface-clean border border-border-subtle grid grid-cols-1 sm:grid-cols-2 gap-1.5">
              <label 
                v-for="p in discountProducts" 
                :key="p.id"
                class="flex items-center gap-2 text-[12px] text-on-surface cursor-pointer"
              >
                <input 
                  type="checkbox" 
                  :value="p.id" 
                  v-model="discountForm.applicable_product_ids"
                  class="rounded border-border-subtle text-primary focus:ring-0"
                />
                <span class="line-clamp-1">{{ p.name }}</span>
              </label>
            </div>
            <span class="text-[12px] text-secondary">Satu alat hanya dapat memiliki satu diskon yang sedang berlaku.</span>
            <span v-if="deletedProductCount > 0" class="text-[12px] text-error">
              {{ deletedProductCount }} alat pada promo ini sudah dihapus dari katalog. Pilih minimal satu alat, karena bila dikosongkan promo berlaku untuk semua alat.
            </span>
            <span v-if="productError" class="text-[12px] text-error">{{ productError }}</span>
          </div>

          <div class="md:col-span-3 flex justify-end gap-2 pt-1">
            <button 
              v-if="editingDiscount"
              type="button" 
              @click="cancelEditDiscount"
              class="px-5 py-2 rounded-xl bg-surface-container text-on-surface text-xs font-bold transition-all"
            >
              Batal
            </button>
            <button 
              type="submit"
              :disabled="discountForm.processing"
              class="px-5 py-2 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold transition-all shadow-xs"
            >
              {{ editingDiscount ? 'Simpan Perubahan' : '+ Simpan Diskon' }}
            </button>
          </div>
        </form>

        <!-- Daftar Diskon Aktif -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div 
            v-for="d in promotions" 
            :key="d.id"
            class="p-4 rounded-xl bg-surface-clean border border-border-subtle/60 flex items-center justify-between gap-4 shadow-xs"
          >
            <div class="flex items-center gap-3">
              <div class="w-12 h-12 rounded-xl bg-primary-container text-on-primary font-bold text-xs flex items-center justify-center shrink-0">
                {{ formatPercent(d.discount_percentage) }}%
              </div>
              <div class="flex flex-col">
                <span class="font-bold text-xs text-on-surface">{{ d.title }}</span>
                <span class="text-[12px] text-secondary line-clamp-1">{{ d.description }}</span>
                <span v-if="d.valid_from && d.valid_until" class="text-[12px] text-secondary">{{ formatDate(d.valid_from) }} s.d. {{ formatDate(d.valid_until) }}</span>
                <span v-else class="text-[12px] text-error">Tanggal belum lengkap, isi lewat tombol ubah.</span>
                <span v-if="promo_conflicts[d.id]" class="text-[12px] text-error">Bentrok dengan '{{ promo_conflicts[d.id] }}'.</span>
              </div>
            </div>

            <div class="flex items-center gap-2">
              <button 
                type="button" 
                @click="toggleDiscount(d)"
                class="px-2.5 py-1 rounded-lg text-xs font-semibold"
                :class="d.is_active ? 'bg-whatsapp-cta/15 text-whatsapp-cta' : 'bg-surface-muted text-secondary'"
              >
                {{ d.is_active ? 'Aktif' : 'Nonaktif' }}
              </button>
              <button 
                type="button" 
                @click="editDiscount(d)"
                class="p-1 rounded text-secondary hover:text-primary transition-colors"
                title="Ubah" aria-label="Ubah"
              >
                <span class="material-symbols-outlined text-[18px]">edit</span>
              </button>
              <button 
                type="button" 
                @click="deleteDiscount(d)" aria-label="Hapus"
                class="p-1 rounded text-secondary hover:text-error"
              >
                <span class="material-symbols-outlined text-[18px]">delete</span>
              </button>
            </div>
          </div>
        </div>
      </section>

      <!-- SEKSI 2: PAKET KOMBO (GABUNGAN BEBERAPA ALAT) -->
      <section class="bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-5">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 shrink-0 rounded-xl bg-surface-container flex items-center justify-center text-primary">
            <span class="material-symbols-outlined text-[22px]">local_mall</span>
          </div>
          <div>
            <h2 class="font-bold text-base text-on-surface">2. Paket Kombo Produksi (Bundling Multi-Alat)</h2>
            <p class="text-sm text-secondary">
              Gabungkan beberapa alat menjadi satu paket sewa. Paket ini hanya muncul di katalog jika ada paket aktif.
            </p>
          </div>
        </div>

        <!-- Form Buat Paket Kombo -->
        <form @submit.prevent="submitCombo" class="p-4 rounded-xl bg-surface-muted border border-border-subtle/60 flex flex-col gap-4">
          <span class="text-xs font-bold text-on-surface uppercase tracking-wider">Buat Paket Kombo Baru</span>
          
          <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="flex flex-col gap-1 md:col-span-2">
              <label for="promotions-7" class="text-[12px] font-semibold text-secondary">Nama Paket Kombo *</label>
              <input id="promotions-7" 
                v-model="comboForm.name" 
                type="text" 
                required 
                placeholder="Contoh: Paket Indie Film Pro (FX3 + 24-70 GM II + RS3 Pro)" 
                class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
              />
              <span v-if="comboForm.errors.name" class="text-[12px] text-error">{{ comboForm.errors.name }}</span>
            </div>

            <div class="flex flex-col gap-1">
              <label for="promotions-8" class="text-[12px] font-semibold text-secondary">Badge Promo</label>
              <input id="promotions-8" 
                v-model="comboForm.badge" 
                type="text" 
                placeholder="Hemat Rp 280.000" 
                class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
              />
              <span v-if="comboForm.errors.badge" class="text-[12px] text-error">{{ comboForm.errors.badge }}</span>
            </div>

            <div class="flex flex-col gap-1 md:col-span-2">
              <label for="promotions-9" class="text-[12px] font-semibold text-secondary">Deskripsi & Kelengkapan Paket</label>
              <textarea id="promotions-9" 
                v-model="comboForm.description" 
                rows="2"
                placeholder="Sudah termasuk top handle XLR, cage Tilta, baterai cadangan..." 
                class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none leading-relaxed"
              ></textarea>
              <span v-if="comboForm.errors.description" class="text-[12px] text-error">{{ comboForm.errors.description }}</span>
            </div>

            <div class="flex flex-col gap-1">
              <label for="promotions-10" class="text-[12px] font-semibold text-secondary">Harga Paket Sewa (24 Jam) *</label>
              <div class="relative flex items-center">
                <span class="absolute left-3 text-secondary text-xs font-bold">Rp</span>
                <input id="promotions-10" 
                  v-model="comboForm.price" 
                  type="number" 
                  required 
                  placeholder="900000" 
                  class="w-full pl-9 pr-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none font-bold"
                />
              </div>
              <span v-if="comboForm.errors.price" class="text-[12px] text-error">{{ comboForm.errors.price }}</span>
            </div>

            <div class="flex flex-col gap-1 md:col-span-3">
              <label for="promotions-11" class="text-[12px] font-semibold text-secondary">URL Gambar Banner Paket</label>
              <input id="promotions-11" 
                v-model="comboForm.image_url" 
                type="url" 
                placeholder="https://..." 
                class="px-3 py-2 rounded-lg bg-surface-clean text-xs text-on-surface border border-border-subtle focus:outline-none"
              />
              <span v-if="comboForm.errors.image_url" class="text-[12px] text-error">{{ comboForm.errors.image_url }}</span>
            </div>

            <!-- Pilih Alat yang Digabungkan -->
            <div class="flex flex-col gap-1.5 md:col-span-3">
              <span class="text-[12px] font-semibold text-secondary">Pilih Alat yang Dimasukkan ke Paket Kombo ini *</span>
              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 max-h-48 overflow-y-auto p-2 bg-surface-clean rounded-lg border border-border-subtle">
                <label 
                  v-for="p in products" 
                  :key="p.id"
                  class="flex items-center gap-2 p-1.5 rounded hover:bg-surface-muted text-xs cursor-pointer"
                >
                  <input 
                    type="checkbox" 
                    :value="p.id" 
                    v-model="comboForm.product_ids"
                    class="rounded border-border-subtle text-primary focus:ring-0" 
                  />
                  <span class="truncate font-medium text-on-surface">{{ p.name }}</span>
                </label>
              </div>
            </div>
          </div>

          <div class="flex justify-end pt-1">
            <button 
              type="submit"
              class="px-6 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold transition-all shadow-xs"
            >
              + Simpan Paket Kombo
            </button>
          </div>
        </form>

        <!-- Daftar Paket Kombo yang Ada -->
        <div v-if="combos.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div 
            v-for="c in combos" 
            :key="c.id"
            class="p-4 rounded-xl bg-surface-clean border border-border-subtle/60 flex flex-col justify-between gap-3 shadow-xs"
          >
            <div class="flex items-start gap-3">
              <img 
                v-if="c.image_path" 
                :src="c.image_path" 
                class="w-16 h-16 rounded-lg object-cover bg-surface-muted shrink-0" 
              />
              <div class="flex flex-col">
                <span class="text-[12px] text-primary font-bold">{{ c.badge || 'Kombo' }}</span>
                <h4 class="font-bold text-xs text-on-surface line-clamp-1">{{ c.name }}</h4>
                <p class="text-[12px] text-secondary line-clamp-2 mt-0.5">{{ c.description }}</p>
                <span class="font-bold text-xs text-on-surface mt-1">
                  {{ formatCurrency(c.price) }} / 24 Jam
                </span>
              </div>
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-border-subtle/50">
              <span class="text-[12px] text-secondary">
                {{ c.product_ids?.length || 0 }} Alat Digabungkan
              </span>
              <div class="flex items-center gap-2">
                <button 
                  type="button" 
                  @click="toggleCombo(c)"
                  class="px-2.5 py-1 rounded-lg text-xs font-semibold"
                  :class="c.is_active ? 'bg-whatsapp-cta/15 text-whatsapp-cta' : 'bg-surface-muted text-secondary'"
                >
                  {{ c.is_active ? 'Aktif' : 'Nonaktif' }}
                </button>
                <button 
                  type="button" 
                  @click="deleteCombo(c)" aria-label="Hapus"
                  class="p-1 rounded text-secondary hover:text-error"
                >
                  <span class="material-symbols-outlined text-[18px]">delete</span>
                </button>
              </div>
            </div>
          </div>
        </div>

        <p v-else class="text-sm text-secondary py-3 text-center">
          Belum ada paket kombo. Karena belum ada paket kombo, seksi paket kombo otomatis disembunyikan di katalog publik.
        </p>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useCart } from '@/Composables/useCart';
import { useConfirm } from '@/Composables/useConfirm';
import { useNotify } from '@/Composables/useNotify';

const { confirmAction } = useConfirm();
const { notify } = useNotify();

const props = defineProps({
  promotions: Array,
  combos: Array,
  products: Array,
  promo_products: {
    type: Array,
    default: () => [],
  },
  promo_conflicts: {
    type: Object,
    default: () => ({}),
  },
});

const { formatCurrency, formatPercent } = useCart();

// Discount Form
const discountForm = useForm({
  title: '',
  description: '',
  discount_percentage: 20,
  valid_from: '',
  valid_until: '',
  applicable_product_ids: [],
});

const editingDiscount = ref(null);
const discountFormEl = ref(null);
const deletedProductCount = ref(0);

const discountProducts = computed(() => [...props.products, ...props.promo_products]);

const productError = computed(() => {
  const key = Object.keys(discountForm.errors).find((k) => k.startsWith('applicable_product_ids'));
  return key ? discountForm.errors[key] : '';
});

/** Tanggal lokal untuk input date; potongan string UTC bisa mundur sehari. */
const inputDate = (value) => (value ? new Date(value).toLocaleDateString('sv-SE') : '');

/** SRS 6.1-a-3: tanggal ditampilkan dengan format DD-MM-YYYY. */
const formatDate = (value) => inputDate(value).split('-').reverse().join('-');

const editDiscount = (d) => {
  const ids = (d.applicable_product_ids || []).map(Number);
  const known = ids.filter((id) => discountProducts.value.some((p) => p.id === id));

  editingDiscount.value = d;
  deletedProductCount.value = ids.length - known.length;
  discountForm.clearErrors();
  Object.assign(discountForm, {
    title: d.title,
    description: d.description || '',
    discount_percentage: Number(d.discount_percentage),
    valid_from: inputDate(d.valid_from),
    valid_until: inputDate(d.valid_until),
    applicable_product_ids: known,
  });
  discountFormEl.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
};

const cancelEditDiscount = () => {
  editingDiscount.value = null;
  deletedProductCount.value = 0;
  discountForm.reset();
  discountForm.clearErrors();
};

const submitDiscount = () => {
  if (editingDiscount.value) {
    discountForm.put(`/admin/diskon-promosi/discount/${editingDiscount.value.id}`, {
      preserveScroll: true,
      onSuccess: cancelEditDiscount,
    });
    return;
  }

  discountForm.post('/admin/diskon-promosi/discount', {
    onSuccess: () => discountForm.reset(),
  });
};

const toggleDiscount = (d) => {
  router.post(`/admin/diskon-promosi/discount/${d.id}/toggle`);
};

const deleteDiscount = async (d) => {
  if (await confirmAction(`Hapus diskon '${d.title}'?`, { confirmLabel: 'Ya, Hapus' })) {
    router.delete(`/admin/diskon-promosi/discount/${d.id}`, {
      onSuccess: () => editingDiscount.value?.id === d.id && cancelEditDiscount(),
    });
  }
};

// Combo Form
const comboForm = useForm({
  name: '',
  badge: 'Hemat Rp 250.000',
  description: '',
  price: '',
  image_url: '',
  product_ids: [],
});

const submitCombo = () => {
  if (comboForm.product_ids.length === 0) {
    notify('error', 'Pilih minimal 1 alat untuk dipaketkan.');
    return;
  }
  comboForm.post('/admin/diskon-promosi/combo', {
    onSuccess: () => comboForm.reset(),
  });
};

const toggleCombo = (c) => {
  router.post(`/admin/diskon-promosi/combo/${c.id}/toggle`);
};

const deleteCombo = async (c) => {
  if (await confirmAction(`Hapus paket kombo '${c.name}'?`, { confirmLabel: 'Ya, Hapus' })) {
    router.delete(`/admin/diskon-promosi/combo/${c.id}`);
  }
};
</script>
