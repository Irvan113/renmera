<template>
  <section v-if="slides && slides.length > 0" class="relative w-full overflow-hidden rounded-2xl bg-on-surface shadow-md">
    <!-- Carousel Track -->
    <div 
      class="flex transition-transform duration-500 ease-out w-full"
      :style="{ transform: `translateX(-${currentIndex * 100}%)` }"
    >
      <div 
        v-for="(slide, idx) in slides" 
        :key="slide.id"
        class="w-full shrink-0 relative min-h-[380px] md:min-h-[420px] flex items-center"
      >
        <!-- Background Image -->
        <div 
          class="absolute inset-0 z-0 bg-cover bg-center"
          :style="{ backgroundImage: `url('${slide.image_path}')` }"
        ></div>
        
        <!-- Gradient Overlay -->
        <div class="absolute inset-0 bg-gradient-to-r from-on-surface via-on-surface/80 to-transparent z-10"></div>

        <!-- Content -->
        <div class="relative z-20 max-w-2xl px-6 md:px-12 py-8 flex flex-col items-start gap-3">
          <span 
            v-if="slide.badge_text"
            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary-container text-on-primary font-bold text-xs uppercase tracking-wider"
          >
            <span class="material-symbols-outlined text-[14px]">local_fire_department</span>
            <span>{{ slide.badge_text }}</span>
          </span>

          <h1 class="font-headline-lg text-2xl md:text-3xl font-bold text-surface-clean tracking-tight leading-snug">
            {{ slide.title }}
          </h1>

          <p class="font-body-md text-sm md:text-base text-surface-container-high max-w-xl leading-relaxed">
            {{ slide.subtitle }}
          </p>

          <div class="flex flex-wrap items-center gap-4 pt-2">
            <Link 
              :href="slide.target_url || '/katalog'"
              class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-primary-container hover:bg-on-primary-container text-on-primary font-semibold text-sm shadow-sm transition-all hover:scale-[1.02] active:scale-95"
            >
              <span class="material-symbols-outlined text-[18px]">bolt</span>
              <span>{{ slide.button_text || 'Lihat Penawaran' }}</span>
            </Link>
            
            <div class="flex items-center gap-2 text-surface-container-highest text-xs font-semibold">
              <span class="material-symbols-outlined text-[18px] text-whatsapp-cta">verified</span>
              <span>Sensor Bersih • Unit Terkalibrasi Pabrik</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Carousel Nav Buttons -->
    <button 
      v-if="slides.length > 1"
      @click="prevSlide"
      class="absolute left-4 top-1/2 -translate-y-1/2 z-30 w-10 h-10 rounded-full bg-on-surface/50 hover:bg-on-surface/80 text-surface-clean flex items-center justify-center backdrop-blur-sm transition-all shadow-md active:scale-95"
      aria-label="Previous Slide"
    >
      <span class="material-symbols-outlined text-[20px]">arrow_back_ios_new</span>
    </button>
    <button 
      v-if="slides.length > 1"
      @click="nextSlide"
      class="absolute right-4 top-1/2 -translate-y-1/2 z-30 w-10 h-10 rounded-full bg-on-surface/50 hover:bg-on-surface/80 text-surface-clean flex items-center justify-center backdrop-blur-sm transition-all shadow-md active:scale-95"
      aria-label="Next Slide"
    >
      <span class="material-symbols-outlined text-[20px]">arrow_forward_ios</span>
    </button>

    <!-- Carousel Dots Indicator -->
    <div v-if="slides.length > 1" class="absolute bottom-4 left-1/2 -translate-x-1/2 z-30 flex items-center gap-1.5">
      <button 
        v-for="(slide, idx) in slides" 
        :key="slide.id"
        @click="currentIndex = idx"
        class="h-2 rounded-full transition-all"
        :class="currentIndex === idx ? 'w-7 bg-primary-container' : 'w-2 bg-surface-clean/50 hover:bg-surface-clean'"
        :aria-label="`Slide ${idx + 1}`"
      ></button>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
  slides: {
    type: Array,
    default: () => [],
  },
});

const currentIndex = ref(0);
let autoPlayTimer = null;

const nextSlide = () => {
  if (props.slides.length === 0) return;
  currentIndex.value = (currentIndex.value + 1) % props.slides.length;
};

const prevSlide = () => {
  if (props.slides.length === 0) return;
  currentIndex.value = (currentIndex.value - 1 + props.slides.length) % props.slides.length;
};

onMounted(() => {
  if (props.slides.length > 1) {
    autoPlayTimer = setInterval(nextSlide, 6000);
  }
});

onUnmounted(() => {
  if (autoPlayTimer) clearInterval(autoPlayTimer);
});
</script>
