<template>
  <div v-if="banner" class="w-full bg-surface-container-low rounded-xl px-5 py-3.5 flex flex-col md:flex-row items-center justify-between gap-3 shadow-xs border border-border-subtle/40">
    <div class="flex items-center gap-3.5">
      <div class="w-9 h-9 rounded-xl bg-primary-fixed flex items-center justify-center text-primary shrink-0">
        <span class="material-symbols-outlined text-[20px]">verified_user</span>
      </div>
      <div class="flex flex-col">
        <span class="font-headline-sm text-sm font-bold text-on-surface leading-tight">
          {{ banner.title }}
        </span>
        <span class="font-body-sm text-xs text-secondary mt-0.5">
          {{ banner.subtitle }}
        </span>
      </div>
    </div>
    
    <a 
      :href="banner.button_url || '#'" 
      target="_blank" 
      rel="noopener noreferrer"
      class="shrink-0 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-surface-clean text-primary hover:bg-surface-container font-semibold text-xs shadow-xs transition-colors"
    >
      <span class="material-symbols-outlined text-[16px] text-whatsapp-cta">chat</span>
      <span>{{ banner.button_text || 'Verifikasi via WA' }}</span>
    </a>
  </div>
</template>

<script setup>
defineProps({
  banner: {
    type: Object,
    default: null,
  },
});
</script>
