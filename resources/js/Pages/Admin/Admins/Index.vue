<template>
  <AdminLayout>
    <Head title="Kelola Admin" />
    <div class="flex flex-col gap-8 w-full max-w-5xl mx-auto pb-12">
      
      <!-- Top Title -->
      <div>
        <h1 class="font-headline-lg text-xl font-bold text-on-surface">Kelola Akun Admin</h1>
        <p class="text-sm text-secondary mt-0.5">
          Manajemen kredensial username dan password staf operasional studio CinemaGear.
        </p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
        
        <!-- Sisi Kiri: Form Tambah Admin Baru (5 Cols) -->
        <div ref="formEl" class="md:col-span-5 bg-surface-clean rounded-2xl p-6 shadow-xs border border-border-subtle/50 flex flex-col gap-4">
          <h2 class="font-bold text-sm text-on-surface flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-primary">{{ editing ? 'edit' : 'person_add' }}</span>
            <span>{{ editing ? `Ubah Akun ${editing.username}` : 'Tambah Admin Baru' }}</span>
          </h2>

          <form @submit.prevent="submit" class="flex flex-col gap-3.5">
            <div class="flex flex-col gap-1">
              <label for="admins-1" class="text-xs font-semibold text-on-surface">Nama Lengkap *</label>
              <input id="admins-1" 
                v-model="form.name"
                type="text" 
                required
                placeholder="Nama staf admin"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.name" class="text-xs text-error">{{ form.errors.name }}</span>
            </div>

            <div class="flex flex-col gap-1">
              <label for="admins-2" class="text-xs font-semibold text-on-surface">Username *</label>
              <input id="admins-2" 
                v-model="form.username"
                type="text" 
                required
                placeholder="username unik"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.username" class="text-xs text-error">{{ form.errors.username }}</span>
            </div>

            <div class="flex flex-col gap-1">
              <label for="admins-3" class="text-xs font-semibold text-on-surface">Email Staf *</label>
              <input id="admins-3" 
                v-model="form.email"
                type="email" 
                required
                placeholder="email@cinemagear.id"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.email" class="text-xs text-error">{{ form.errors.email }}</span>
            </div>

            <div class="flex flex-col gap-1">
              <label for="admins-4" class="text-xs font-semibold text-on-surface">{{ editing ? 'Password Baru (kosongkan bila tidak diganti)' : 'Password *' }}</label>
              <input id="admins-4" 
                v-model="form.password"
                type="password" 
                :required="!editing"
                autocomplete="new-password"
                minlength="8"
                placeholder="Min. 8 karakter: huruf besar, kecil, angka, simbol"
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-on-surface border border-border-subtle focus:bg-surface-clean focus:outline-none"
              />
              <span v-if="form.errors.password" class="text-xs text-error">{{ form.errors.password }}</span>
            </div>

            <div v-if="!editing" class="flex flex-col gap-1">
              <label for="admins-5" class="text-xs font-semibold text-on-surface">Peran (Role)</label>
              <input id="admins-5" 
                :value="'Staf Admin Operasional (otomatis)'"
                type="text"
                readonly
                class="px-3.5 py-2.5 rounded-xl bg-surface-muted text-xs text-secondary border border-border-subtle cursor-not-allowed"
              />
              <span class="text-[12px] text-secondary">Akun baru selalu berrole admin dan tidak dapat dipilih manual.</span>
            </div>

            <p v-if="!editing && adminCount >= maxAdmins" class="text-xs text-error font-semibold">
              Jumlah akun admin sudah mencapai batas maksimal {{ maxAdmins }} akun.
            </p>

            <button 
              type="submit" 
              :disabled="form.processing"
              class="w-full py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary font-bold text-xs shadow-sm transition-all active:scale-95 disabled:opacity-60 mt-1"
            >
              {{ editing ? 'Simpan Perubahan' : '+ Buat Akun Admin' }}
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

        <!-- Sisi Kanan: Daftar Admin Terdaftar (7 Cols) -->
        <div class="md:col-span-7 bg-surface-clean rounded-2xl shadow-xs border border-border-subtle/50 overflow-hidden flex flex-col">
          <div class="p-4 border-b border-border-subtle/50 flex items-center justify-between">
            <h3 class="font-bold text-sm text-on-surface">Daftar Akun Admin</h3>
            <span class="text-xs text-secondary">{{ admins.length }} Pengguna</span>
          </div>

          <div class="divide-y divide-border-subtle/40">
            <div 
              v-for="u in admins" 
              :key="u.id"
              class="p-4 flex items-center justify-between gap-4 hover:bg-surface-muted/50 transition-colors"
            >
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary-fixed flex items-center justify-center text-primary font-bold text-xs shrink-0">
                  <span class="material-symbols-outlined text-[20px]">person</span>
                </div>
                <div class="flex flex-col">
                  <div class="flex items-center gap-2">
                    <span class="font-bold text-xs text-on-surface">{{ u.name }}</span>
                    <span 
                      class="px-2 py-0.5 rounded-full text-[12px] font-bold uppercase"
                      :class="u.role === 'superadmin' ? 'bg-primary-container text-on-primary' : 'bg-surface-muted text-secondary'"
                    >
                      {{ u.role }}
                    </span>
                  </div>
                  <span class="text-[12px] text-secondary font-mono">{{ u.username }} • {{ u.email }}</span>
                </div>
              </div>

              <!-- Ubah & Hapus (akun sendiri tidak bisa dihapus) -->
              <div class="flex items-center gap-1">
                <span v-if="isSelf(u)" class="text-[12px] text-secondary font-semibold italic">Akun Anda</span>
                <button 
                  v-if="u.role !== 'superadmin' || isSelf(u)"
                  type="button" 
                  @click="editAdmin(u)"
                  class="p-1.5 rounded-lg text-secondary hover:text-primary transition-colors"
                  title="Ubah Akun" aria-label="Ubah Akun"
                >
                  <span class="material-symbols-outlined text-[18px]">edit</span>
                </button>
                <button 
                  v-if="!isSelf(u)"
                  type="button" 
                  @click="deleteAdmin(u)"
                  class="p-1.5 rounded-lg text-secondary hover:text-error hover:bg-error-container/40 transition-colors"
                  title="Hapus Akun" aria-label="Hapus Akun"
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
import { computed, ref } from 'vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useConfirm } from '@/Composables/useConfirm';

const { confirmAction } = useConfirm();

const props = defineProps({
  admins: {
    type: Array,
    default: () => [],
  },
  max_admins: {
    type: Number,
    default: 3,
  },
});

const maxAdmins = computed(() => props.max_admins || 3);

// SRS 6.1-c-4: akun Superadmin tidak ikut dihitung.
const adminCount = computed(() => props.admins.filter((u) => u.role === 'admin').length);

const page = usePage();
const isSelf = (u) => u.id === page.props.auth?.user?.id;

const form = useForm({
  name: '',
  username: '',
  email: '',
  password: '',
});

const editing = ref(null);
const formEl = ref(null);

const resetForm = () => {
  editing.value = null;
  form.reset();
  form.clearErrors();
};

const editAdmin = (u) => {
  resetForm();
  editing.value = u;
  Object.assign(form, { name: u.name, username: u.username, email: u.email });
  formEl.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
};

const submit = () => {
  if (editing.value) {
    form.put(`/admin/kelola-admin/${editing.value.id}`, {
      preserveScroll: true,
      onSuccess: resetForm,
    });
    return;
  }

  form.post('/admin/kelola-admin', {
    onSuccess: resetForm,
  });
};

const deleteAdmin = async (u) => {
  if (await confirmAction(`Hapus akun admin '${u.username}'?`, { confirmLabel: 'Ya, Hapus' })) {
    router.delete(`/admin/kelola-admin/${u.id}`, {
      onSuccess: () => editing.value?.id === u.id && resetForm(),
    });
  }
};
</script>
