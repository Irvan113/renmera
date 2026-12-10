<template>
  <div class="min-h-screen bg-surface flex items-center justify-center p-4 font-sans text-on-surface">
    <div class="w-full max-w-md bg-surface-clean rounded-2xl shadow-xl border border-border-subtle p-8 flex flex-col gap-6">
      
      <!-- Brand Header -->
      <div class="flex flex-col items-center text-center gap-2">
        <div class="w-12 h-12 rounded-2xl bg-primary-container text-on-primary flex items-center justify-center shadow-md">
          <span class="material-symbols-outlined text-[28px]">videocam</span>
        </div>
        <h1 class="font-headline-sm text-xl font-bold text-on-surface mt-1">
          CinemaGear Central
        </h1>
        <p class="text-xs text-secondary">
          Silakan masuk dengan akun Superadmin Anda untuk mengakses dashboard operasional studio.
        </p>
      </div>

      <!-- Error Alert -->
      <div 
        v-if="form.errors.username || form.errors.password"
        class="p-3.5 rounded-xl bg-error-container text-error text-xs font-semibold flex items-center gap-2 border border-error/30"
      >
        <span class="material-symbols-outlined text-[18px]">error</span>
        <span>{{ form.errors.username || form.errors.password }}</span>
      </div>

      <!-- Form Login -->
      <form @submit.prevent="submit" class="flex flex-col gap-4">
        
        <!-- Username -->
        <div class="flex flex-col gap-1.5">
          <label class="text-xs font-semibold text-on-surface">Username Superadmin</label>
          <div class="relative flex items-center">
            <span class="material-symbols-outlined absolute left-3.5 text-secondary text-[18px]">person</span>
            <input 
              v-model="form.username"
              type="text" 
              required
              autofocus
              placeholder="Masukkan username"
              class="w-full h-11 pl-10 pr-4 rounded-xl bg-surface-muted text-xs text-on-surface focus:bg-surface-clean focus:outline-none border border-border-subtle/70 focus:border-primary-container transition-all"
            />
          </div>
        </div>

        <!-- Password -->
        <div class="flex flex-col gap-1.5">
          <label class="text-xs font-semibold text-on-surface">Password</label>
          <div class="relative flex items-center">
            <span class="material-symbols-outlined absolute left-3.5 text-secondary text-[18px]">lock</span>
            <input 
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'" 
              required
              placeholder="••••••••"
              class="w-full h-11 pl-10 pr-10 rounded-xl bg-surface-muted text-xs text-on-surface focus:bg-surface-clean focus:outline-none border border-border-subtle/70 focus:border-primary-container transition-all"
            />
            <button 
              type="button" 
              @click="showPassword = !showPassword"
              class="absolute right-3 text-secondary hover:text-on-surface"
            >
              <span class="material-symbols-outlined text-[18px]">
                {{ showPassword ? 'visibility_off' : 'visibility' }}
              </span>
            </button>
          </div>
        </div>

        <!-- Remember Me Checkbox -->
        <div class="flex items-center justify-between text-xs pt-1">
          <label class="flex items-center gap-2 cursor-pointer text-secondary">
            <input v-model="form.remember" type="checkbox" class="rounded border-border-subtle text-primary focus:ring-0" />
            <span>Ingat sesi masuk</span>
          </label>
        </div>

        <!-- Tombol Masuk -->
        <button 
          type="submit" 
          :disabled="form.processing"
          class="w-full h-11 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary font-bold text-xs flex items-center justify-center gap-2 shadow-sm transition-all active:scale-95 disabled:opacity-60 mt-2"
        >
          <span v-if="form.processing" class="material-symbols-outlined text-[18px] animate-spin">refresh</span>
          <span v-else class="material-symbols-outlined text-[18px]">login</span>
          <span>Masuk ke Dashboard</span>
        </button>
      </form>

      <!-- Hint Info Demo -->
      <div class="p-3 bg-surface-muted rounded-xl text-[11px] text-secondary text-center border border-border-subtle/40">
        Default Superadmin: <strong class="text-on-surface">superadmin</strong> • Password: <strong class="text-on-surface">password123</strong>
      </div>

      <div class="text-center">
        <Link href="/" class="text-xs text-secondary hover:text-on-surface font-semibold inline-flex items-center gap-1">
          <span class="material-symbols-outlined text-[14px]">arrow_back</span>
          <span>Kembali ke Katalog Publik</span>
        </Link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';

const showPassword = ref(false);

const form = useForm({
  username: 'superadmin',
  password: 'password123',
  remember: true,
});

const submit = () => {
  form.post('/admin/login');
};
</script>
