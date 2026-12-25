<template>
  <AdminLayout>
    <Head title="Data Peminjam" />
    <div class="flex flex-col gap-6 w-full max-w-7xl mx-auto pb-12">
      
      <!-- Top Title & Quick Stats -->
      <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
          <div class="flex items-center gap-2 mb-1">
            <span class="font-label-sm text-[12px] uppercase tracking-wider text-primary font-bold">
              Database Pelanggan & Verifikasi Identitas
            </span>
            <span class="w-1.5 h-1.5 rounded-full bg-border-subtle"></span>
            <span class="text-xs text-secondary">A-Z Terkunci • Maksimal 10 Data / Halaman</span>
          </div>
          <h1 class="font-headline-lg text-xl font-bold text-on-surface">Kelola Data Peminjam</h1>
          <p class="text-sm text-secondary mt-0.5">
            Manajemen identitas terverifikasi peminjam, kartu identitas KTP/KTM asli, dan kontak WhatsApp darurat.
          </p>
        </div>

        <div class="flex items-center gap-2">
          <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-surface-clean border border-border-subtle text-xs font-semibold">
            <span class="material-symbols-outlined text-[18px] text-tertiary">groups</span>
            <span>Total: <strong class="text-on-surface">{{ total_borrowers }} Peminjam</strong></span>
          </div>
        </div>
      </div>

      <!-- Action & Search Bar -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 p-4 rounded-2xl bg-surface-clean border border-border-subtle/50 shadow-xs">
        
        <!-- Search Input -->
        <div class="flex flex-wrap sm:flex-nowrap flex-1 items-center gap-3 max-w-xl">
          <div class="relative basis-full sm:basis-0 sm:flex-1">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-secondary text-[18px]">search</span>
            <input aria-label="Cari ID (contoh #12), nama, nomor WA" 
              v-model="searchQuery"
              @keyup.enter="handleSearch"
              type="text" 
              placeholder="Cari ID (contoh #12), nama, nomor WA..." 
              class="w-full h-11 pl-10 pr-4 rounded-xl bg-surface-muted text-xs text-on-surface placeholder:text-secondary focus:bg-surface-clean focus:outline-none border border-border-subtle/60"
            />
          </div>
          <input aria-label="Tanggal pinjam"
            v-model="dateFilter"
            @change="handleSearch"
            type="date"
            title="Tanggal pinjam"
            class="h-11 px-3 rounded-xl bg-surface-muted text-xs text-on-surface focus:bg-surface-clean focus:outline-none border border-border-subtle/60 shrink-0"
          />
          <button
            v-if="searchQuery || dateFilter"
            type="button"
            @click="resetSearch"
            class="h-11 px-3 rounded-xl bg-surface-muted text-xs font-semibold text-secondary hover:text-on-surface transition-colors shrink-0"
          >
            Reset
          </button>
          <div class="hidden md:flex items-center h-11 gap-1.5 px-3 rounded-xl bg-surface-muted text-secondary shrink-0 border border-border-subtle/40">
            <span class="material-symbols-outlined text-[18px] text-primary">sort_by_alpha</span>
            <span class="text-xs font-bold text-on-surface">Nama: A &rarr; Z</span>
          </div>
        </div>

        <!-- Tombol Tambahkan Data Peminjam Baru -->
        <button 
          type="button" 
          @click="openModalCreate"
          class="flex items-center justify-center h-11 gap-2 px-5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary font-bold text-xs shadow-sm transition-all active:scale-95 shrink-0"
        >
          <span class="material-symbols-outlined text-[18px]">person_add</span>
          <span>+ Tambahkan Data Peminjam Baru</span>
        </button>
      </div>

      <!-- DAFTAR DATA PEMINJAM: CARD MEMANJANG KE SAMPING & MENURUN KE BAWAH (HORIZONTAL CARD STACK) -->
      <div class="flex flex-col gap-3">
        <!-- Header Row (Desktop) -->
        <div class="hidden xl:grid grid-cols-12 gap-4 px-6 py-1 text-secondary font-label-sm text-[12px] uppercase tracking-wider font-bold">
          <div class="col-span-3">Peminjam & Identitas</div>
          <div class="col-span-2">Foto KTP</div>
          <div class="col-span-2">Kontak WhatsApp</div>
          <div class="col-span-3">Alamat Domisili</div>
          <div class="col-span-1 text-center">Rental Log</div>
          <div class="col-span-1 text-right">Tindakan</div>
        </div>

        <!-- Card Items (Memanjang ke samping & menurun ke bawah) -->
        <div 
          v-for="b in borrowers.data" 
          :key="b.id"
          class="bg-surface-clean rounded-2xl p-4 sm:p-5 shadow-xs border border-border-subtle/60 hover:shadow-md transition-all group"
        >
          <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-center">
            
            <!-- Col 1: Peminjam & Foto Selfie (3 Cols) -->
            <div class="xl:col-span-3 flex items-center gap-3 min-w-0">
              <div class="relative shrink-0">
                <img 
                  :src="b.selfie_preview_url || b.selfie_path || '/images/placeholder-avatar.svg'" 
                  :alt="b.name" 
                  class="w-12 h-12 rounded-xl object-cover bg-surface-muted border border-border-subtle shadow-xs" 
                />
              </div>
              <div class="flex flex-col min-w-0">
                <Link prefetch :href="`/admin/peminjam/${b.id}`" class="font-bold text-sm text-on-surface truncate hover:text-primary transition-colors">
                  {{ b.name }}
                </Link>
                <span class="text-xs text-secondary truncate">ID #{{ b.id }} • {{ b.email }}</span>
              </div>
            </div>

            <!-- Col 2: Verifikasi KTP (2 Cols) -->
            <div class="xl:col-span-2 flex items-center gap-2">
              <a 
                :href="b.ktp_preview_url || b.ktp_path" 
                target="_blank" 
                class="relative rounded-lg overflow-hidden bg-surface-muted w-16 h-10 flex items-center justify-center shrink-0 border border-border-subtle hover:opacity-80 transition-opacity"
                title="Klik untuk perbesar KTP"
              >
                <img :src="b.ktp_preview_url || b.ktp_path" :alt="`KTP ${b.name}`" class="w-full h-full object-cover" />
              </a>
              <div class="flex flex-col">
                <span class="font-bold text-xs text-on-surface">KTP</span>
                <a :href="b.ktp_preview_url || b.ktp_path" target="_blank" class="text-[12px] text-accent-blue hover:underline">
                  Perbesar Foto
                </a>
              </div>
            </div>

            <!-- Col 3: Kontak WhatsApp (2 Cols) -->
            <div class="xl:col-span-2 flex items-center gap-2">
              <a 
                :href="`https://wa.me/${normalizeWhatsAppNumber(b.whatsapp_number)}`" 
                target="_blank" 
                :aria-label="`Chat WhatsApp ${b.name}`"
                class="w-8 h-8 rounded-full bg-whatsapp-cta/15 text-whatsapp-cta flex items-center justify-center hover:bg-whatsapp-cta hover:text-white transition-colors shrink-0"
              >
                <span class="material-symbols-outlined text-[18px]">chat</span>
              </a>
              <div class="flex flex-col">
                <span class="font-bold text-xs text-on-surface">{{ b.whatsapp_number }}</span>
              </div>
            </div>

            <!-- Col 4: Alamat Lengkap Domisili (3 Cols) -->
            <div class="xl:col-span-3 flex items-start gap-1.5 text-xs text-secondary">
              <span class="material-symbols-outlined text-[16px] text-primary shrink-0 mt-0.5">location_on</span>
              <span class="line-clamp-2 leading-relaxed">{{ b.address }}</span>
            </div>

            <!-- Col 5: Rental Log (1 Col) -->
            <div class="xl:col-span-1 flex xl:justify-center">
              <span class="px-2.5 py-1 rounded-full whitespace-nowrap bg-surface-muted text-on-surface font-semibold text-[12px]" title="Total transaksi sewa">
                {{ b.total_rentals_count || 0 }}x Sewa
              </span>
            </div>

            <!-- Col 6: Tindakan Edit & Hapus (1 Col) -->
            <div class="xl:col-span-1 flex items-center justify-end gap-1">
              <Link prefetch
                :href="`/admin/peminjam/${b.id}`"
                class="w-8 h-8 rounded-lg text-secondary hover:text-primary hover:bg-surface-muted flex items-center justify-center transition-colors"
                title="Lihat Detail Peminjam" aria-label="Lihat Detail Peminjam"
              >
                <span class="material-symbols-outlined text-[18px]">visibility</span>
              </Link>
              <button 
                type="button" 
                @click="openModalEdit(b)"
                class="w-8 h-8 rounded-lg text-secondary hover:text-on-surface hover:bg-surface-muted flex items-center justify-center transition-colors" 
                title="Edit Data Peminjam" aria-label="Edit Data Peminjam"
              >
                <span class="material-symbols-outlined text-[18px]">edit</span>
              </button>
              <button 
                type="button" 
                @click="deleteBorrower(b)"
                class="w-8 h-8 rounded-lg text-error hover:bg-error-container/40 flex items-center justify-center transition-colors" 
                title="Hapus Data Peminjam" aria-label="Hapus Data Peminjam"
              >
                <span class="material-symbols-outlined text-[18px]">delete</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <div v-if="borrowers.data.length === 0" class="p-12 text-center bg-surface-clean rounded-2xl border border-dashed border-border-subtle">
          <p class="text-sm text-secondary">Data tidak ditemukan.</p>
        </div>
      </div>

      <!-- Paginasi Maksimal 10 Data Per Halaman -->
      <div v-if="borrowers.links && borrowers.links.length > 3" class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-2 text-xs text-secondary">
        <span>Menampilkan {{ borrowers.from || 0 }} - {{ borrowers.to || 0 }} dari {{ borrowers.total }} peminjam</span>
        <div class="flex items-center gap-1">
          <Link prefetch
            v-for="(link, i) in borrowers.links" 
            :key="i"
            :href="link.url || '#'" 
            class="px-3 py-1.5 rounded-lg font-semibold"
            :class="link.active ? 'bg-primary-container text-on-primary' : 'bg-surface-clean text-secondary hover:text-on-surface border border-border-subtle'"
            v-html="link.label"
          />
        </div>
      </div>

      <!-- MODAL FORM TAMBAH / EDIT DATA PEMINJAM
           SELURUH BAGIAN DI FORM INI WAJIB DI ISI (*)
           Tombol Batal dan Simpan -->
      <div 
        v-if="showModal"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-inverse-surface/50 backdrop-blur-sm overflow-y-auto"
      >
        <div class="relative w-full max-w-2xl my-8 bg-surface-clean rounded-2xl shadow-2xl flex flex-col overflow-hidden border border-border-subtle animate-in zoom-in-95 duration-200">
          
          <!-- Modal Header -->
          <div class="flex items-center justify-between px-6 py-4 bg-surface-muted border-b border-border-subtle">
            <div class="flex items-center gap-2.5">
              <div class="w-8 h-8 rounded-xl bg-primary-container text-on-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">{{ isEditing ? 'edit' : 'person_add' }}</span>
              </div>
              <div>
                <h3 class="font-bold text-sm text-on-surface">
                  {{ isEditing ? 'Edit Data Peminjam' : 'Tambahkan Data Peminjam Baru' }}
                </h3>
                <p class="text-[12px] text-secondary">Seluruh bagian form wajib diisi (*) untuk protokol verifikasi studio.</p>
              </div>
            </div>
            <button aria-label="Tutup" type="button" @click="closeModal" class="text-secondary hover:text-on-surface">
              <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
          </div>

          <!-- Modal Body Form -->
          <form @submit.prevent="submitBorrowerForm" class="p-6 flex flex-col gap-4 max-h-[calc(100vh-200px)] overflow-y-auto">
            
            <div class="p-3 bg-primary-fixed/40 rounded-xl text-xs text-on-primary-fixed flex items-center gap-2 border border-primary-fixed">
              <span class="material-symbols-outlined text-[18px] text-primary">warning</span>
              <span>Seluruh bagian di form ini <strong>WAJIB DIISI (*)</strong>.</span>
            </div>

            <!-- Nama Lengkap Sesuai KTP -->
            <div class="flex flex-col gap-1">
              <label for="borrowers-1" class="text-xs font-semibold text-on-surface flex items-center gap-1">
                <span>Nama Lengkap Sesuai KTP</span>
                <span class="text-error font-bold">*</span>
              </label>
              <input id="borrowers-1" 
                v-model="borrowerForm.name" 
                type="text" 
                required 
                placeholder="Contoh: Aditya Pratama" 
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="borrowerForm.errors.name" class="text-xs text-error">{{ borrowerForm.errors.name }}</span>
            </div>

            <!-- Nomor WhatsApp Aktif -->
            <div class="flex flex-col gap-1">
              <label for="borrowers-2" class="text-xs font-semibold text-on-surface flex items-center gap-1">
                <span>Nomor WhatsApp Aktif</span>
                <span class="text-error font-bold">*</span>
              </label>
              <input id="borrowers-2" 
                v-model="borrowerForm.whatsapp_number" 
                type="tel" 
                required 
                placeholder="Contoh: 081299887711" 
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="borrowerForm.errors.whatsapp_number" class="text-xs text-error">{{ borrowerForm.errors.whatsapp_number }}</span>
            </div>

            <!-- Email Peminjam -->
            <div class="flex flex-col gap-1">
              <label for="borrowers-3" class="text-xs font-semibold text-on-surface flex items-center gap-1">
                <span>Email Peminjam</span>
                <span class="text-error font-bold">*</span>
              </label>
              <input id="borrowers-3" 
                v-model="borrowerForm.email" 
                type="email" 
                required 
                placeholder="Contoh: aditya.pratama@filmcrew.id" 
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="borrowerForm.errors.email" class="text-xs text-error">{{ borrowerForm.errors.email }}</span>
            </div>

            <!-- Alamat Lengkap Domisili Peminjam -->
            <div class="flex flex-col gap-1">
              <label for="borrowers-4" class="text-xs font-semibold text-on-surface flex items-center gap-1">
                <span>Alamat Lengkap Domisili Peminjam</span>
                <span class="text-error font-bold">*</span>
              </label>
              <textarea id="borrowers-4" 
                v-model="borrowerForm.address" 
                rows="2"
                required 
                placeholder="Alamat domisili lengkap beserta RT/RW, Kecamatan, Kota/Kabupaten..." 
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none leading-relaxed"
              ></textarea>
              <span v-if="borrowerForm.errors.address" class="text-xs text-error">{{ borrowerForm.errors.address }}</span>
            </div>

            <!-- Foto Selfie Peminjam -->
            <div class="flex flex-col gap-1.5">
              <label for="borrowers-5" class="text-xs font-semibold text-on-surface flex items-center justify-between">
                <span>Foto Selfie Peminjam (Upload File / Storage)</span>
                <span class="text-error font-bold">*</span>
              </label>
              <div class="flex flex-col sm:flex-row gap-2">
                <input id="borrowers-5" 
                  type="file" 
                  accept="image/*"
                  @change="e => borrowerForm.selfie = e.target.files[0]"
                  class="block w-full text-xs text-secondary file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-surface-clean file:text-primary hover:file:bg-surface-container cursor-pointer p-1 rounded-xl bg-surface-muted border border-border-subtle"
                />
              </div>
              <input aria-label="Atau path/URL storage (misal: /storage/borrowers/selfie.jpg)" 
                v-model="borrowerForm.selfie_url" 
                type="text" 
                placeholder="Atau path/URL storage (misal: /storage/borrowers/selfie.jpg)" 
                class="px-3.5 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="borrowerForm.errors.selfie" class="text-xs text-error">{{ borrowerForm.errors.selfie }}</span>
              <span v-if="borrowerForm.errors.selfie_url" class="text-xs text-error">{{ borrowerForm.errors.selfie_url }}</span>
            </div>

            <!-- Foto KTP Peminjam -->
            <div class="flex flex-col gap-1.5">
              <label for="borrowers-6" class="text-xs font-semibold text-on-surface flex items-center justify-between">
                <span>Foto KTP Asli Peminjam (Upload File / Storage)</span>
                <span class="text-error font-bold">*</span>
              </label>
              <div class="flex flex-col sm:flex-row gap-2">
                <input id="borrowers-6" 
                  type="file" 
                  accept="image/*"
                  @change="e => borrowerForm.ktp = e.target.files[0]"
                  class="block w-full text-xs text-secondary file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-surface-clean file:text-primary hover:file:bg-surface-container cursor-pointer p-1 rounded-xl bg-surface-muted border border-border-subtle"
                />
              </div>
              <input aria-label="Atau path/URL storage (misal: /storage/borrowers/ktp.jpg)" 
                v-model="borrowerForm.ktp_url" 
                type="text" 
                placeholder="Atau path/URL storage (misal: /storage/borrowers/ktp.jpg)" 
                class="px-3.5 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="borrowerForm.errors.ktp" class="text-xs text-error">{{ borrowerForm.errors.ktp }}</span>
              <span v-if="borrowerForm.errors.ktp_url" class="text-xs text-error">{{ borrowerForm.errors.ktp_url }}</span>
            </div>

            <!-- Tombol Batal dan Simpan -->
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-border-subtle/50">
              <button 
                type="button" 
                @click="closeModal"
                class="px-5 py-2.5 rounded-xl bg-surface-muted hover:bg-surface-container text-xs font-bold text-on-surface transition-all"
              >
                Batal
              </button>

              <button 
                type="submit" 
                :disabled="borrowerForm.processing"
                class="px-6 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-bold shadow-sm transition-all active:scale-95 disabled:opacity-60"
              >
                Simpan
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Head, useForm, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useCart } from '@/Composables/useCart';
import { useEscape } from '@/Composables/useEscape';
import { useConfirm } from '@/Composables/useConfirm';

const { confirmAction } = useConfirm();

const props = defineProps({
  borrowers: Object,
  total_borrowers: Number,
  filters: Object,
});

const searchQuery = ref(props.filters?.search || '');
const dateFilter = ref(props.filters?.date || '');
const showModal = ref(false);
const isEditing = ref(false);
const editingId = ref(null);

const borrowerForm = useForm({
  name: '',
  whatsapp_number: '',
  email: '',
  address: '',
  selfie: null,
  selfie_url: '',
  ktp: null,
  ktp_url: '',
});

const handleSearch = () => {
  router.get('/admin/peminjam', {
    search: searchQuery.value || undefined,
    date: dateFilter.value || undefined,
  }, { preserveState: true, replace: true });
};

const resetSearch = () => {
  searchQuery.value = '';
  dateFilter.value = '';
  handleSearch();
};

const { normalizeWhatsAppNumber } = useCart();

const openModalCreate = () => {
  isEditing.value = false;
  editingId.value = null;
  borrowerForm.reset();
  borrowerForm.clearErrors();
  showModal.value = true;
};

const openModalEdit = (borrower) => {
  isEditing.value = true;
  editingId.value = borrower.id;
  borrowerForm.reset();
  borrowerForm.clearErrors();
  borrowerForm.name = borrower.name;
  borrowerForm.whatsapp_number = borrower.whatsapp_number;
  borrowerForm.email = borrower.email;
  borrowerForm.address = borrower.address;
  borrowerForm.selfie_url = borrower.selfie_path;
  borrowerForm.ktp_url = borrower.ktp_path;
  showModal.value = true;
};

const closeModal = () => {
  showModal.value = false;
};

const submitBorrowerForm = () => {
  if (isEditing.value) {
    // PHP tidak membaca berkas dari request PUT, jadi kirim POST + _method.
    borrowerForm
      .transform((data) => ({ ...data, _method: 'put' }))
      .post(`/admin/peminjam/${editingId.value}`, {
        onSuccess: () => closeModal(),
      });
  } else {
    borrowerForm.transform((data) => data).post('/admin/peminjam', {
      onSuccess: () => closeModal(),
    });
  }
};

useEscape(closeModal);

const deleteBorrower = async (b) => {
  if (await confirmAction(`Hapus data peminjam '${b.name}'?`, { confirmLabel: 'Ya, Hapus' })) {
    router.delete(`/admin/peminjam/${b.id}`);
  }
};
</script>
