<script setup>
import { computed } from 'vue'

import {
  Truck,
  Package,
  ShieldCheck,
  Headset,
  Gift,
  RefreshCw,
  Award,
  CheckCircle
} from 'lucide-vue-next'

const props = defineProps({
  items: {
    type: Array,
    default: () => []
  }
})

const icons = Object.freeze({
  truck: Truck,
  package: Package,
  shield: ShieldCheck,
  support: Headset,
  gift: Gift,
  returns: RefreshCw,
  award: Award
})

const visibleItems = computed(() =>
  props.items
    .filter(item =>
      item &&
      item.title &&
      item.enabled !== false
    )
    .slice(0, 4)
)

function resolveIcon(name) {
  return Object.hasOwn(icons, name)
    ? icons[name]
    : CheckCircle
}
</script>

<template>
  <section
    v-if="visibleItems.length"
    class="template-benefits"
    aria-label="Business benefits"
  >
    <div
      class="benefits-container"
      :style="{ '--benefit-count': visibleItems.length }"
    >
      <div
        v-for="(item, index) in visibleItems"
        :key="index"
        class="benefit-item"
      >
        <component
          :is="resolveIcon(item.icon)"
          :size="32"
          :stroke-width="1.5"
          class="benefit-icon"
          aria-hidden="true"
        />

        <div class="benefit-content">
          <h3>{{ item.title }}</h3>

          <p v-if="item.description">
            {{ item.description }}
          </p>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.template-benefits {
  background: color-mix(
    in srgb,
    var(--store-background, #ffffff) 96%,
    var(--store-text, #191d21)
  );

  color: var(--store-text, #191d21);
}

.benefits-container {
  display: grid;
  grid-template-columns:
    repeat(var(--benefit-count, 4), minmax(0, 1fr));
  max-width: 1440px;
  margin-inline: auto;
  padding: 18px 24px;
}

.benefit-item {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 20px;
  padding: 5px 22px;
  border-right: 1px solid rgba(128, 128, 128, 0.25);
}

.benefit-item:last-child {
  border-right: 0;
}

.benefit-icon {
  flex-shrink: 0;
}

.benefit-content {
  min-width: 0;
}

.benefit-content h3 {
  margin: 0 0 5px;
  font-size: 16px;
  font-weight: 600;
  color: inherit;
}

.benefit-content p {
  margin: 0;
  font-size: 13px;
  line-height: 1.5;
  opacity: 0.85;
  overflow-wrap: anywhere;
}

@media (max-width: 900px) {
  .benefits-container {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
  }

  .benefit-item {
    justify-content: flex-start;
    border: 0;
    padding: 8px;
    gap: 12px;
  }
}

@media (max-width: 480px) {
  .benefits-container {
    padding: 15px;
    gap: 12px;
  }

  .benefit-icon {
    width: 24px;
    height: 24px;
  }

  .benefit-content h3 {
    font-size: 13px;
  }

  .benefit-content p {
    font-size: 12px;
  }
}
</style>
