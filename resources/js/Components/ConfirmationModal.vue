<template>
  <div 
    v-if="isOpen"
    class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-inverse-surface/40 backdrop-blur-sm animate-in fade-in"
  >
    <div
      role="alertdialog"
      aria-modal="true"
      :aria-label="title"
      class="relative w-full max-w-md max-h-[calc(100dvh-2rem)] overflow-y-auto bg-surface-clean rounded-2xl shadow-2xl p-6 flex flex-col gap-5 border border-border-subtle animate-in zoom-in-95"
    >
      
      <!-- Icon Alert -->
      <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-error-container flex items-center justify-center text-error shrink-0">
          <span class="material-symbols-outlined text-[28px]">warning</span>
        </div>
        <div class="flex flex-col min-w-0">
          <span class="font-label-sm text-[12px] text-error font-bold uppercase tracking-wider">
            Konfirmasi
          </span>
          <h3 class="font-headline-sm text-base font-bold text-on-surface leading-tight mt-0.5 break-words">
            {{ title }}
          </h3>
        </div>
      </div>

      <!-- Description -->
      <div v-if="message" class="p-3.5 bg-surface-muted rounded-xl text-sm text-secondary leading-relaxed">
        {{ message }}
      </div>

      <!-- Buttons: Batal & Lanjutkan -->
      <div class="flex items-center justify-end gap-3 pt-1">
        <button 
          ref="cancelButton"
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
          <span>{{ confirmLabel }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    default: '',
  },
  message: {
    type: String,
    default: '',
  },
  confirmLabel: {
    type: String,
    default: 'Ya, Lanjutkan',
  },
});

const emit = defineEmits(['cancel', 'confirm']);
const cancelButton = ref(null);

watch(() => props.isOpen, async (open) => {
  if (!open) return;
  await nextTick();
  cancelButton.value?.focus();
});

// Fase capture: Esc menutup konfirmasi saja, bukan jendela di belakangnya.
const onKeydown = (event) => {
  if (!props.isOpen || event.key !== 'Escape') return;
  event.stopPropagation();
  emit('cancel');
};

onMounted(() => window.addEventListener('keydown', onKeydown, true));
onUnmounted(() => window.removeEventListener('keydown', onKeydown, true));
</script>
