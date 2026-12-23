<template>
  <AdminLayout>
    <Head title="Partnership" />
    <div class="flex flex-col gap-8 w-full max-w-5xl mx-auto pb-12">
      
      <!-- Top Title -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h1 class="font-headline-lg text-xl font-bold text-on-surface">Kelola Partnership & Brand Studio</h1>
          <p class="text-sm text-secondary mt-0.5">
            Maksimal 20 partnership. Semakin banyak logo yang ditambahkan, ukuran logo di footer etalase publik akan otomatis mengecil secara proporsional.
          </p>
        </div>

        <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-surface-clean border border-border-subtle shadow-xs">
          <span class="text-xs text-secondary font-medium">Slot Terpakai:</span>
          <span class="text-xs font-bold text-primary">{{ partnerships.length }} / 20</span>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
        
        <!-- Sisi Kiri: Form Upload Logo Partner & Follow-up Link (5 Cols) -->
        <div ref="formEl" class="md:col-span-5 bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
          <h2 class="font-bold text-sm text-on-surface flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-primary">{{ editing ? 'edit' : 'add_link' }}</span>
            <span>{{ editing ? 'Ubah Partner' : 'Tambah Partner Baru' }}</span>
          </h2>

          <form @submit.prevent="submit" class="flex flex-col gap-4">
            <div class="flex flex-col gap-1.5">
              <label for="partnerships-1" class="text-xs font-semibold text-on-surface">Nama Brand / Partner *</label>
              <input id="partnerships-1" 
                v-model="form.name"
                type="text" 
                required
                placeholder="Contoh: Sony Cinema Line, Canon EOS"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.name" class="text-xs text-error">{{ form.errors.name }}</span>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="partnerships-2" class="text-xs font-semibold text-on-surface">{{ editing ? 'Ganti Logo (kosongkan bila tidak diganti)' : 'Logo Partner (File / Storage) *' }}</label>
              <input id="partnerships-2" 
                :key="fileKey"
                type="file" 
                accept="image/*"
                @change="e => form.logo = e.target.files[0]"
                class="block w-full text-xs text-secondary file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-surface-clean file:text-primary hover:file:bg-surface-container cursor-pointer p-1 rounded-xl bg-surface-muted border border-border-subtle"
              />
              <input aria-label="Atau path/URL storage (misal: /storage/partnerships/sony.svg)" 
                v-model="form.logo_url"
                type="text" 
                placeholder="Atau path/URL storage (misal: /storage/partnerships/sony.svg)"
                class="px-3.5 py-2 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.logo" class="text-xs text-error">{{ form.errors.logo }}</span>
              <span v-if="form.errors.logo_url" class="text-xs text-error">{{ form.errors.logo_url }}</span>
            </div>

            <div class="flex flex-col gap-1.5">
              <label for="partnerships-3" class="text-xs font-semibold text-on-surface">Follow-up Link (Website / Medsos)</label>
              <input id="partnerships-3" 
                v-model="form.target_url"
                type="url" 
                placeholder="https://sony.com atau https://instagram.com/..."
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.target_url" class="text-xs text-error">{{ form.errors.target_url }}</span>
            </div>

            <button 
              type="submit" 
              :disabled="form.processing || (!editing && partnerships.length >= 20)"
              class="w-full py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary font-bold text-xs shadow-sm transition-all active:scale-95 disabled:opacity-50"
            >
              {{ editing ? 'Simpan Perubahan' : '+ Tambahkan Partnership' }}
            </button>
            <button 
              v-if="editing"
              type="button" 
              @click="resetForm"
              class="w-full py-2.5 rounded-xl bg-surface-container text-on-surface text-xs font-bold transition-all"
            >
              Batal
            </button>
          </form>
        </div>

        <!-- Sisi Kanan: Daftar Partner Terdaftar (7 Cols) -->
        <div class="md:col-span-7 bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden flex flex-col">
          <div class="p-4 border-b border-border-subtle/50 flex items-center justify-between">
            <h3 class="font-bold text-sm text-on-surface">Daftar Logo Terpasang</h3>
            <span class="text-xs text-secondary">{{ partnerships.length }} Partner</span>
          </div>

          <div v-if="partnerships.length > 0" class="divide-y divide-border-subtle/40">
            <div 
              v-for="p in partnerships" 
              :key="p.id"
              class="p-4 flex items-center justify-between gap-4 hover:bg-surface-muted/50 transition-colors"
            >
              <div class="flex items-center gap-3">
                <div class="w-12 h-10 rounded-xl bg-surface-muted flex items-center justify-center p-1.5 border border-border-subtle/50 shrink-0">
                  <img :src="p.logo_path" :alt="p.name" class="max-h-full max-w-full object-contain" />
                </div>
                <div class="flex flex-col">
                  <span class="font-bold text-xs text-on-surface">{{ p.name }}</span>
                  <a 
                    :href="p.target_url || '#'" 
                    target="_blank" 
                    class="text-[12px] text-accent-blue hover:underline truncate max-w-xs"
                  >
                    {{ p.target_url || 'Tidak ada link' }}
                  </a>
                </div>
              </div>

              <div class="flex items-center gap-1">
                <button 
                  type="button" 
                  @click="editPartner(p)"
                  class="p-1.5 rounded-lg text-secondary hover:text-primary transition-colors"
                  title="Ubah Partner" aria-label="Ubah Partner"
                >
                  <span class="material-symbols-outlined text-[18px]">edit</span>
                </button>
                <button 
                  type="button" 
                  @click="deletePartner(p)"
                  class="p-1.5 rounded-lg text-secondary hover:text-error transition-colors"
                  title="Hapus Logo" aria-label="Hapus Logo"
                >
                  <span class="material-symbols-outlined text-[18px]">delete</span>
                </button>
              </div>
            </div>
          </div>

          <p v-else class="text-sm text-secondary p-6 text-center">
            Belum ada logo partnership yang diunggah.
          </p>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useConfirm } from '@/Composables/useConfirm';

const { confirmAction } = useConfirm();

const props = defineProps({
  partnerships: {
    type: Array,
    default: () => [],
  },
});

const form = useForm({
  name: '',
  logo: null,
  logo_url: '',
  target_url: '',
});

const editing = ref(null);
const formEl = ref(null);
// Input file dibuat ulang agar nama berkas lama tidak tertinggal.
const fileKey = ref(0);

const resetForm = () => {
  editing.value = null;
  fileKey.value++;
  form.reset();
  form.clearErrors();
};

const editPartner = (p) => {
  resetForm();
  editing.value = p;
  form.name = p.name;
  form.target_url = p.target_url === '#' ? '' : p.target_url || '';
  formEl.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
};

const submit = () => {
  if (editing.value) {
    // PHP tidak membaca berkas dari request PUT, jadi kirim POST + _method.
    form
      .transform((data) => ({ ...data, _method: 'put' }))
      .post(`/admin/partnership/${editing.value.id}`, {
        preserveScroll: true,
        onSuccess: resetForm,
      });
    return;
  }

  form.transform((data) => data).post('/admin/partnership', {
    onSuccess: resetForm,
  });
};

const deletePartner = async (p) => {
  if (await confirmAction(`Hapus partner '${p.name}'?`, { confirmLabel: 'Ya, Hapus' })) {
    router.delete(`/admin/partnership/${p.id}`, {
      onSuccess: () => editing.value?.id === p.id && resetForm(),
    });
  }
};
</script>
