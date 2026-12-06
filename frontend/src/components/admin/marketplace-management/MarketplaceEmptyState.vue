<script setup>
import { PackageOpen } from 'lucide-vue-next'

defineProps({
  title: {
    type: String,
    default: 'No records available',
  },

  description: {
    type: String,
    default: 'Records will appear here when they become available.',
  },

  actionLabel: {
    type: String,
    default: '',
  },
})

defineEmits(['action'])
</script>

<template>
  <div class="empty-state">

    <div class="empty-icon">
      <PackageOpen :size="30" />
    </div>

    <h3>{{ title }}</h3>

    <p>{{ description }}</p>

    <button
      v-if="actionLabel"
      type="button"
      @click="$emit('action')"
    >
      {{ actionLabel }}
    </button>

  </div>
</template>

<style scoped>
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: 45px 20px;
  text-align: center;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.empty-icon {
  display: grid;
  place-items: center;
  width: 65px;
  height: 65px;
  background: #f1f5f9;
  border-radius: 16px;
  color: #64748b;
}

.empty-state h3 {
  margin: 0;
  font-size: 16px;
  color: #172033;
}

.empty-state p {
  max-width: 420px;
  margin: 0;
  font-size: 13px;
  color: #64748b;
  line-height: 1.7;
}

.empty-state button {
  padding: 10px 18px;
  background: #172033;
  color: #ffffff;
  border: 0;
  border-radius: 7px;
  cursor: pointer;
  font-size: 13px;
}
</style>
