<template>
  <div 
    v-if="isOpen"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-inverse-surface/40 backdrop-blur-sm animate-in fade-in duration-200"
  >
    <div class="relative w-full max-w-md bg-surface-clean rounded-2xl shadow-2xl p-6 flex flex-col gap-5 border border-border-subtle animate-in zoom-in-95 duration-200">
      
      <!-- Icon Alert -->
      <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-error-container flex items-center justify-center text-error shrink-0">
          <span class="material-symbols-outlined text-[28px]">warning</span>
        </div>
        <div class="flex flex-col">
          <span class="font-label-sm text-[11px] text-error font-bold uppercase tracking-wider">
            Konfirmasi Penggantian
          </span>
          <h3 class="font-headline-sm text-base font-bold text-on-surface leading-tight mt-0.5">
            {{ title || 'apakah anda yakin untuk mengganti? Foto yang digantikan akan di hapus!' }}
          </h3>
        </div>
      </div>

      <!-- Description -->
      <div class="p-3.5 bg-surface-muted rounded-xl text-xs text-secondary leading-relaxed">
        {{ message || 'Foto aset lama akan langsung digantikan dan dihapus secara permanen. Perubahan ini akan seketika tampil di seluruh halaman website publik dan panel operasional.' }}
      </div>

      <!-- Buttons: Batal & Ya, Ganti -->
      <div class="flex items-center justify-end gap-3 pt-1">
        <button 
          type="button"
          @click="$emit('cancel')"
          class="px-4 py-2.5 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface font-semibold text-xs transition-all"
        >
          Batal
        </button>

        <button 
          type="button"
          @click="$emit('confirm')"
          class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary font-semibold text-xs shadow-sm transition-all"
        >
          <span class="material-symbols-outlined text-[16px]">check_circle</span>
          <span>Ya, Ganti</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  isOpen: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    default: 'apakah anda yakin untuk mengganti? Foto yang digantikan akan di hapus!',
  },
  message: {
    type: String,
    default: '',
  },
});

defineEmits(['cancel', 'confirm']);
</script>
