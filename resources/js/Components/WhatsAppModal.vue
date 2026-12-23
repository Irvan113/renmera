<template>
  <!-- Toast Notification: "Berhasil disalin!" -->
  <div 
    v-if="showToast"
    class="fixed top-24 left-4 right-4 sm:left-auto sm:right-6 z-[60] flex items-center gap-3 bg-surface-clean px-4 py-3 rounded-2xl shadow-xl border border-border-subtle animate-in fade-in slide-in-from-top-4 duration-300"
  >
    <div class="w-8 h-8 rounded-full bg-whatsapp-cta/15 text-whatsapp-cta flex items-center justify-center shrink-0">
      <span class="material-symbols-outlined text-[20px]">check_circle</span>
    </div>
    <div class="flex flex-col">
      <span class="text-sm font-bold text-on-surface">Berhasil disalin!</span>
      <span class="text-xs text-secondary">Daftar sewa siap ditempel ke WhatsApp.</span>
    </div>
    <button 
      type="button" 
      @click="showToast = false"
      class="ml-auto text-secondary hover:text-on-surface"
      aria-label="Tutup notifikasi"
    >
      <span class="material-symbols-outlined text-[18px]">close</span>
    </button>
  </div>

  <!-- Modal Pop-Up Susulan: "silakan hubungi admin untuk melakukan pemesanan" -->
  <div 
    v-if="showModal"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-inverse-surface/40 backdrop-blur-sm animate-in fade-in duration-200"
  >
    <div class="bg-surface-clean w-full max-w-md max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-2xl p-6 shadow-2xl flex flex-col gap-5 border border-border-subtle animate-in zoom-in-95 duration-200">
      
      <!-- Icon Banner -->
      <div class="flex flex-col items-center text-center gap-3 pt-2">
        <div class="w-16 h-16 rounded-full bg-whatsapp-cta/15 flex items-center justify-center text-whatsapp-cta shadow-inner">
          <span class="material-symbols-outlined text-[36px]">chat</span>
        </div>
        
        <div class="flex flex-col gap-1.5">
          <h4 class="font-headline-sm text-lg font-bold text-on-surface leading-snug">
            Silakan hubungi admin untuk melakukan pemesanan
          </h4>
          <p class="font-body-sm text-sm text-secondary px-2 leading-relaxed">
            Daftar alat sewa di keranjang sudah tersalin. Anda tinggal menempelkannya (paste) ke WhatsApp admin kami untuk konfirmasi ketersediaan unit.
          </p>
        </div>
      </div>

      <!-- Preview Snippet yang Tersalin -->
      <div class="bg-surface-muted p-3.5 rounded-xl text-left border border-border-subtle/50">
        <span class="font-label-sm text-[12px] text-secondary font-semibold block mb-1">
          Pratinjau Pesan:
        </span>
        <p class="font-mono text-[12px] leading-relaxed text-on-surface line-clamp-4 select-none opacity-85 whitespace-pre-line">
          {{ copiedText }}
        </p>
      </div>

      <!-- Tombol Aksi: Batal & Hubungi (Ke WhatsApp Admin) -->
      <div class="flex items-center justify-end gap-3 pt-1">
        <button 
          type="button"
          @click="closeModal"
          class="flex-1 py-2.5 rounded-xl bg-surface-muted hover:bg-surface-container text-on-surface text-xs font-semibold transition-all"
        >
          Batal
        </button>

        <a 
          :href="whatsappUrl" 
          target="_blank" 
          rel="noopener noreferrer"
          @click="closeModal"
          class="flex-1 py-2.5 rounded-xl bg-whatsapp-cta hover:opacity-95 text-on-primary text-xs font-semibold flex items-center justify-center gap-1.5 shadow-sm transition-all active:scale-95"
        >
          <span class="material-symbols-outlined text-[16px]">chat</span>
          <span>Hubungi</span>
        </a>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useEscape } from '@/Composables/useEscape';

const props = defineProps({
  copiedText: {
    type: String,
    default: '',
  },
});

const page = usePage();
const shop = computed(() => page.props.shop || {});

const showToast = ref(false);
const showModal = ref(false);

const whatsappUrl = computed(() => {
  let cleanNumber = String(shop.value.whatsapp_number || '').replace(/\D/g, '');

  // Awalan 0 diubah menjadi 62 (SRS 6.1-a-8).
  if (cleanNumber.startsWith('0')) {
    cleanNumber = '62' + cleanNumber.substring(1);
  } else if (cleanNumber.startsWith('8')) {
    cleanNumber = '62' + cleanNumber;
  }

  const encodedText = encodeURIComponent(props.copiedText || 'Halo Admin CinemaGear, saya ingin sewa alat kamera.');
  return `https://wa.me/${cleanNumber}?text=${encodedText}`;
});

const triggerFlow = () => {
  // 1. Tampilkan pop-up "Berhasil disalin!"
  showToast.value = true;

  // 2. Tampilkan pesan susulan "silakan hubungi admin untuk melakukan pemesanan"
  setTimeout(() => {
    showModal.value = true;
  }, 400);

  // Auto-hide toast after 4s
  setTimeout(() => {
    showToast.value = false;
  }, 4000);
};

const closeModal = () => {
  showModal.value = false;
};

useEscape(closeModal);

defineExpose({
  triggerFlow,
});
</script>
