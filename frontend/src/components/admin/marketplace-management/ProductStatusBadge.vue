<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: {
    type: [String, Boolean],
    default: 'unreviewed',
  },
})

const statusValue = computed(() => {
  if (props.status === true) return 'active'
  if (props.status === false) return 'inactive'
  return props.status || 'unreviewed'
})

const label = computed(() =>
  statusValue.value.replaceAll('_', ' ')
)
</script>

<template>
  <span class="product-badge" :class="statusValue">
    <span class="status-dot"></span>
    {{ label }}
  </span>
</template>

<style scoped>
.product-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 5px 10px;
  border-radius: 20px;
  background: #f1f5f9;
  color: #475569;
  font-size: 11px;
  font-weight: 600;
  text-transform: capitalize;
  white-space: nowrap;
}

.status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}

.approved,
.active {
  background: #ecfdf5;
  color: #047857;
}

.pending,
.suspended {
  background: #fffbeb;
  color: #b45309;
}

.rejected,
.out_of_stock {
  background: #fef2f2;
  color: #b91c1c;
}

.archived,
.inactive,
.unreviewed {
  background: #f1f5f9;
  color: #64748b;
}
</style>
