<script setup>
defineProps({
  title: {
    type: String,
    required: true,
  },

  value: {
    type: [String, Number],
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
})
</script>

<template>
  <article class="international-stat-card">
    <div class="stat-header">
      <span class="stat-title">
        {{ title }}
      </span>

      <div v-if="icon" class="stat-icon">
        <component
          :is="icon"
          :size="20"
        />
      </div>
    </div>

    <div
      class="stat-value"
      :aria-busy="loading"
    >
      {{
        loading
          ? '…'
          : value ?? '—'
      }}
    </div>

    <div
      v-if="description"
      class="stat-description"
    >
      {{ description }}
    </div>
  </article>
</template>

<style scoped>
.international-stat-card {
  padding: 22px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  min-width: 0;
}

.stat-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.stat-title {
  color: #64748b;
  font-size: 13px;
  font-weight: 500;
}

.stat-icon {
  width: 42px;
  height: 42px;
  border-radius: 9px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f1f5f9;
  color: #172033;
}

.stat-value {
  margin-top: 18px;
  font-size: 30px;
  font-weight: 650;
  color: #172033;
  letter-spacing: -1px;
}

.stat-description {
  margin-top: 8px;
  color: #64748b;
  font-size: 12px;
  line-height: 1.5;
}
</style>