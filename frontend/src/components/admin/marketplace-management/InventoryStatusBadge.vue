<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: {
    type: String,
    default: 'unknown'
  }
})

const label = computed(() => ({
  in_stock: 'In Stock',
  low_stock: 'Low Stock',
  out_of_stock: 'Out of Stock'
}[props.status] || 'Unknown'))
</script>

<template>
  <span
    class="inventory-badge"
    :class="status"
  >
    {{ label }}
  </span>
</template>

<style scoped>
.inventory-badge {
  display: inline-flex;
  align-items: center;
  padding: 5px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 650;
  background: #f1f5f9;
  color: #475569;
}

.in_stock {
  background: #ecfdf5;
  color: #047857;
}

.low_stock {
  background: #fffbeb;
  color: #b45309;
}

.out_of_stock {
  background: #fef2f2;
  color: #b91c1c;
}
</style>
