<script setup>
import { computed } from 'vue'

const props = defineProps({
  title: {
    type: String,
    required: true,
  },

  value: {
    type: [Number, String],
    default: null,
  },

  description: {
    type: String,
    default: '',
  },

  icon: {
    type: [Object, Function],
    default: null,
  },

  loading: {
    type: Boolean,
    default: false,
  },

  tone: {
    type: String,
    default: 'neutral',
    validator: value =>
      ['neutral', 'success', 'warning', 'danger'].includes(value),
  },
})

const formattedValue = computed(() => {
  if (props.value === null || props.value === undefined) {
    return '—'
  }

  if (typeof props.value === 'number') {
    return new Intl.NumberFormat('en-GB').format(props.value)
  }

  return props.value
})
</script>

<template>
  <article
    class="stat-card"
    :class="`tone-${tone}`"
    :aria-busy="loading"
  >
    <div class="stat-header">

      <span class="stat-title">
        {{ title }}
      </span>

      <div v-if="icon" class="stat-icon">
        <component :is="icon" :size="20" />
      </div>

    </div>

    <div
      v-if="loading"
      class="stat-skeleton"
    />

    <div v-else class="stat-value">
      {{ formattedValue }}
    </div>

    <p class="stat-description">
      {{ description }}
    </p>

  </article>
</template>

<style scoped>
.stat-card {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
  padding: 20px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  transition: box-shadow 0.2s;
}

.stat-card:hover {
  box-shadow: 0 4px 15px rgba(15, 23, 42, 0.05);
}

.stat-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.stat-title {
  font-size: 13px;
  font-weight: 550;
  color: #475569;
}

.stat-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  flex-shrink: 0;
  border-radius: 9px;
  background: #f1f5f9;
  color: #475569;
}

.stat-value {
  font-size: 30px;
  font-weight: 700;
  letter-spacing: -0.8px;
  color: #172033;
  font-variant-numeric: tabular-nums;
}

.stat-description {
  margin: 0;
  color: #64748b;
  font-size: 12px;
  line-height: 1.6;
}

.tone-success .stat-icon {
  background: #ecfdf5;
  color: #059669;
}

.tone-warning .stat-icon {
  background: #fffbeb;
  color: #b45309;
}

.tone-danger .stat-icon {
  background: #fef2f2;
  color: #dc2626;
}

.stat-skeleton {
  height: 35px;
  width: 85px;
  border-radius: 5px;
  background: #e2e8f0;
  animation: pulse 1.5s infinite;
}

@keyframes pulse {
  50% {
    opacity: 0.45;
  }
}

@media (prefers-reduced-motion: reduce) {
  .stat-skeleton {
    animation: none;
  }
}
</style>
