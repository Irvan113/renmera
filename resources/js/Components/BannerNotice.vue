<template>
  <div v-if="banner?.image_path" class="w-full rounded-xl overflow-hidden shadow-xs border border-border-subtle/40 bg-surface-container-low">
    <img :src="banner.image_path" alt="Banner toko" class="w-full h-auto max-h-72 object-cover" />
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
