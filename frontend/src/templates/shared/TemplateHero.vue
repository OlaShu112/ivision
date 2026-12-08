<script setup>
import {
  computed,
  ref,
  watch,
  onMounted,
  onBeforeUnmount
} from 'vue'

import {
  ArrowRight,
  ChevronLeft,
  ChevronRight
} from 'lucide-vue-next'

const props = defineProps({
  slides: {
    type: Array,
    default: () => []
  }
})

const currentIndex = ref(0)

let rotationTimer = null
let heroElement = null

function stopRotation() {
  if (rotationTimer !== null) {
    clearInterval(rotationTimer)
    rotationTimer = null
  }
}

function startRotation() {
  stopRotation()

  if (slideCount.value < 2) return

  if (
    window.matchMedia(
      '(prefers-reduced-motion: reduce)'
    ).matches
  ) return

  rotationTimer = setInterval(() => {
    if (
      document.hidden ||
      heroElement?.matches(':hover') ||
      heroElement?.contains(document.activeElement)
    ) return

    goToSlide(currentIndex.value + 1)
  }, 6000)
}


const availableSlides = computed(() =>
  props.slides.filter(
    slide =>
      slide &&
      slide.enabled !== false &&
      slide.heading
  )
)

const activeSlide = computed(() =>
  availableSlides.value[currentIndex.value] || null
)

const slideCount = computed(() =>
  availableSlides.value.length
)

function goToSlide(index) {
  if (!slideCount.value) return

  currentIndex.value =
    (index + slideCount.value) % slideCount.value
}

watch(
  () => props.slides,
  () => {
    currentIndex.value = 0
  },
  { deep: true }
)
onMounted(() => {
  heroElement = heroRoot.value
  startRotation()
})

watch(slideCount, startRotation)

onBeforeUnmount(stopRotation)

const heroRoot = ref(null)

</script>

<template>
  <section ref="heroRoot"
    v-if="activeSlide"
    class="template-hero"
    aria-label="Featured collections"
    aria-roledescription="carousel"
  >
    <img
      v-if="activeSlide.image"
      :key="activeSlide.image"
      :src="activeSlide.image"
      :alt="activeSlide.imageAlt || ''"
      class="hero-background"
      fetchpriority="high"
    />

    <div
      class="hero-overlay"
      :class="{ 'has-image': activeSlide.image }"
    ></div>

    <div class="hero-container">
      <div class="hero-content">

        <p
          v-if="activeSlide.eyebrow"
          class="hero-eyebrow"
        >
          {{ activeSlide.eyebrow }}
        </p>

        <h1>{{ activeSlide.heading }}</h1>

        <p
          v-if="activeSlide.description"
          class="hero-copy"
        >
          {{ activeSlide.description }}
        </p>

        <div class="hero-buttons">

          <RouterLink
            v-if="activeSlide.primaryLabel && activeSlide.primaryTo"
            :to="activeSlide.primaryTo"
            class="hero-button primary"
          >
            {{ activeSlide.primaryLabel }}
            <ArrowRight :size="20" />
          </RouterLink>

          <RouterLink
            v-if="activeSlide.secondaryLabel && activeSlide.secondaryTo"
            :to="activeSlide.secondaryTo"
            class="hero-button secondary"
          >
            {{ activeSlide.secondaryLabel }}
          </RouterLink>

        </div>
      </div>
    </div>

    <template v-if="slideCount > 1">

      <button
        type="button"
        class="slider-arrow previous"
        aria-label="Previous slide"
        @click="goToSlide(currentIndex - 1)"
      >
        <ChevronLeft :size="24" />
      </button>

      <button
        type="button"
        class="slider-arrow next"
        aria-label="Next slide"
        @click="goToSlide(currentIndex + 1)"
      >
        <ChevronRight :size="24" />
      </button>

      <div class="slider-indicators">
        <button
          v-for="(_, index) in availableSlides"
          :key="index"
          type="button"
          :class="{ active: currentIndex === index }"
          :aria-label="`Go to slide ${index + 1}`"
          :aria-current="currentIndex === index ? 'true' : undefined"
          @click="goToSlide(index)"
        />
      </div>

    </template>
  </section>
</template>

<style scoped>
.template-hero {
  position: relative;
  isolation: isolate;
  display: flex;
  align-items: center;
  min-height: clamp(435px, 29vw, 580px);
  overflow: hidden;
  background: var(--store-secondary, #e9ded3);
  color: var(--store-secondary-text, #191d21);
}

.hero-background {
  position: absolute;
  inset: 0;
  z-index: -2;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center;
}

.hero-overlay {
  position: absolute;
  inset: 0;
  z-index: -1;
}

.hero-overlay.has-image {
  background: linear-gradient(
    90deg,
    var(--store-secondary, #e9ded3) 0%,
    color-mix(
      in srgb,
      var(--store-secondary, #e9ded3) 85%,
      transparent
    ) 32%,
    transparent 72%
  );
}

.hero-container {
  width: 100%;
  max-width: 1440px;
  margin-inline: auto;
  padding: 60px 5%;
  box-sizing: border-box;
}

.hero-content {
  max-width: 620px;
}

.hero-eyebrow {
  margin: 0 0 18px;
  font-size: 13px;
  font-weight: 500;
  letter-spacing: 4px;
  text-transform: uppercase;
}

.hero-content h1 {
  margin: 0 0 22px;
  font-family: var(
    --classic-heading-font,
    Georgia,
    serif
  );
  font-size: clamp(40px, 4.2vw, 72px);
  font-weight: 400;
  line-height: 1.04;
  letter-spacing: -1.5px;
  color: inherit;
  overflow-wrap: anywhere;
}

.hero-copy {
  max-width: 510px;
  margin: 0;
  font-size: clamp(16px, 1.4vw, 20px);
  line-height: 1.5;
  white-space: pre-wrap;
}

.hero-buttons {
  display: flex;
  flex-wrap: wrap;
  gap: 20px;
  margin-top: 28px;
}

.hero-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 14px;
  min-height: 48px;
  padding: 12px 28px;
  border: 1px solid transparent;
  border-radius: 5px;
  font-size: 15px;
  font-weight: 500;
  text-decoration: none;
  box-sizing: border-box;
}

.hero-button.primary {
  background: var(--store-primary, #191d21);
  color: var(--store-primary-text, #ffffff);
}

.hero-button.secondary {
  border-color: currentColor;
  color: inherit;
  background: transparent;
}

.slider-arrow {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  display: grid;
  place-items: center;
  width: 42px;
  height: 42px;
  padding: 0;
  border: 0;
  border-radius: 50%;
  background: #ffffff;
  color: #191d21;
  cursor: pointer;
}

.slider-arrow.previous {
  left: 20px;
}

.slider-arrow.next {
  right: 20px;
}

.slider-indicators {
  position: absolute;
  bottom: 14px;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
  gap: 2px;
}

.slider-indicators button {
  display: grid;
  place-items: center;
  width: 24px;
  height: 24px;
  padding: 0;
  border: 0;
  background: transparent;
  cursor: pointer;
}

.slider-indicators button::after {
  content: '';
  width: 9px;
  height: 9px;
  border-radius: 50%;
  background: rgba(25, 29, 33, 0.35);
}

.slider-indicators button.active::after {
  background: #191d21;
}

@media (max-width: 768px) {
  .template-hero {
    min-height: 500px;
  }

  .hero-background {
    object-position: 65% center;
  }

  .hero-overlay.has-image {
    background: color-mix(
      in srgb,
      var(--store-secondary, #e9ded3) 85%,
      transparent
    );
  }

  .hero-container {
    padding: 55px 40px;
  }

  .hero-content h1 {
    font-size: clamp(32px, 8vw, 48px);
  }

  .hero-buttons {
    gap: 12px;
  }

  .hero-button {
    padding-inline: 18px;
  }

  .slider-arrow {
    width: 30px;
    height: 30px;
  }

  .slider-arrow.previous {
    left: 5px;
  }

  .slider-arrow.next {
    right: 5px;
  }
}
</style>
