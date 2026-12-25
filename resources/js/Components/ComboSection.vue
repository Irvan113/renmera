<template>
  <section class="w-full bg-gradient-to-r from-surface-container to-surface-container-high rounded-2xl p-6 shadow-xs border border-border-subtle/50">
    <div class="flex items-center justify-between mb-4">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-lg bg-primary-container text-on-primary flex items-center justify-center shadow-xs">
          <span class="material-symbols-outlined text-[18px]">local_mall</span>
        </div>
        <div>
          <h3 class="font-headline-sm text-base font-bold text-on-surface">Paket Kombo Produksi Hemat</h3>
          <p class="text-sm text-secondary">Solusi paket alat terintegrasi dengan harga sewa lebih hemat</p>
        </div>
      </div>
      <span class="px-3 py-1 rounded-full bg-primary-container text-on-primary text-xs font-bold uppercase tracking-wider">
        Bundling Spesial
      </span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <div 
        v-for="combo in combos" 
        :key="combo.id"
        class="bg-surface-clean rounded-xl p-4 shadow-xs flex flex-col justify-between gap-3 border border-border-subtle/50"
      >
        <div class="flex items-start gap-3">
          <img 
            v-if="combo.image_path" 
            :src="combo.thumb_path" 
            :alt="combo.name" 
            loading="lazy"
            decoding="async"
            class="w-20 h-20 rounded-lg object-cover bg-surface-muted shrink-0" 
          />
          <div class="flex flex-col">
            <span class="text-[12px] text-primary font-bold">{{ combo.badge || 'Paket Hemat' }}</span>
            <h4 class="font-bold text-sm text-on-surface line-clamp-2 mt-0.5">{{ combo.name }}</h4>
            <p class="text-sm text-secondary line-clamp-2 mt-1">{{ combo.description }}</p>
          </div>
        </div>

        <div class="flex items-center justify-between pt-2 border-t border-border-subtle/50">
          <div class="flex flex-col">
            <span class="text-[12px] text-secondary">Harga Paket (24 Jam)</span>
            <span class="font-price-card text-sm font-bold text-primary tabular-nums">
              {{ formatCurrency(combo.price) }}
            </span>
          </div>
          <button 
            type="button" 
            @click="$emit('add', combo)"
            :disabled="combo.total_stock < 1"
            class="disabled:opacity-50 disabled:pointer-events-none px-3 py-1.5 rounded-lg bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-semibold shadow-xs transition-all active:scale-95"
          >
            {{ combo.total_stock < 1 ? 'Stok Habis' : '+ Sewa Paket' }}
          </button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { useCart } from '@/Composables/useCart';

defineProps({
  combos: {
    type: Array,
    default: () => [],
  },
});

defineEmits(['add']);

const { formatCurrency } = useCart();
</script>
