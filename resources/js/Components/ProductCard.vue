<template>
  <article class="group relative flex flex-col bg-surface-clean rounded-2xl overflow-hidden shadow-xs hover:shadow-md transition-all duration-300 border border-border-subtle/50">
    
    <!-- Seluruh kartu membuka detail: area klik tautan "Detail" dibentangkan ke seluruh kartu -->
    <!-- Bagian Atas: Gambar Alat (Bisa Diklik ke Detail) -->
    <Link prefetch
      :href="`/katalog/${product.slug}`" 
      class="relative aspect-[4/3] w-full bg-surface-muted overflow-hidden flex items-center justify-center p-3"
    >
      <img 
        :src="productImage" 
        :alt="product.name" 
        loading="lazy"
        decoding="async"
        class="w-full h-full object-contain transition-transform duration-300 group-hover:scale-105"
      />
      
      <!-- Category Badge -->
      <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-surface-clean/90 backdrop-blur-xs text-on-surface font-semibold text-[12px] shadow-xs">
        {{ product.category?.name || 'Alat' }}
      </span>
    </Link>

    <!-- Konten Informasi Barang -->
    <div class="p-4 flex flex-col flex-1 justify-between gap-3">
      <div class="flex flex-col">
        <span class="text-[12px] text-secondary font-medium tracking-wide">
          {{ product.brand || product.model_code || 'Cinema Series' }}
        </span>
        <Link prefetch
          :href="`/katalog/${product.slug}`"
          class="font-headline-sm text-sm font-bold text-on-surface group-hover:text-primary transition-colors line-clamp-2 mt-0.5"
          :title="product.name"
        >
          {{ product.name }}
        </Link>
      </div>

      <!-- Price Box (1 Hari / 24 Jam vs Setengah Hari / 12 Jam) -->
      <div class="p-2.5 rounded-xl bg-surface-muted flex items-center justify-between gap-2 border border-border-subtle/30">
        <div class="flex flex-col">
          <span class="text-[12px] text-secondary uppercase font-semibold">1 Hari (24 Jam)</span>
          <span class="font-price-card text-xs font-bold text-on-surface tabular-nums">
            {{ formatCurrency(product.price_full_day) }}
          </span>
        </div>
        <div class="h-6 w-px bg-border-subtle"></div>
        <div class="flex flex-col text-right">
          <span class="text-[12px] text-secondary uppercase font-semibold">1/2 Hari (12 Jam)</span>
          <span class="font-price-card text-xs font-bold text-primary tabular-nums">
            {{ formatCurrency(product.price_half_day) }}
          </span>
        </div>
      </div>

      <!-- Action Footer: Tambah ke Keranjang -->
      <div class="flex items-center justify-between pt-1">
        <Link prefetch
          :href="`/katalog/${product.slug}`"
          class="text-xs text-secondary group-hover:text-on-surface font-medium flex items-center gap-0.5 after:absolute after:inset-0"
        >
          <span>Detail</span>
          <span class="material-symbols-outlined text-[16px]">chevron_right</span>
        </Link>

        <button 
          type="button"
          @click.stop="handleAddToCart"
          :disabled="isOutOfStock"
          class="relative z-10 disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary text-xs font-semibold shadow-xs transition-all active:scale-95"
        >
          <span class="material-symbols-outlined text-[16px]">add_shopping_cart</span>
          <span>{{ isOutOfStock ? 'Stok Habis' : '+ Keranjang' }}</span>
        </button>
      </div>
    </div>
  </article>
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useCart } from '@/Composables/useCart';

const props = defineProps({
  product: {
    type: Object,
    required: true,
  },
});

const emit = defineEmits(['added']);

const { addItem, formatCurrency } = useCart();

const productImage = computed(() => {
  return props.product.primary_image?.thumb_path || 
         props.product.images?.[0]?.thumb_path || 
         '/images/placeholder-camera.svg';
});

const isOutOfStock = computed(() => Number(props.product.total_stock) < 1);

const handleAddToCart = () => {
  addItem(props.product, '24_jam');
  emit('added', props.product);
};
</script>
