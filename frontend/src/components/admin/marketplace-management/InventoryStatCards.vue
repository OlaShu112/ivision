<script setup>
import {
  Boxes,
  Layers,
  PackageCheck,
  AlertTriangle,
  PackageX,
  History
} from 'lucide-vue-next'

defineProps({
  statistics: {
    type: Object,
    default: () => ({})
  },
  loading: Boolean
})

const cards = [
  {
    key: 'total_stock_units',
    title: 'Total Stock Units',
    description: 'Recorded inventory quantities',
    icon: Boxes
  },
  {
    key: 'total_variants',
    title: 'Total Variants',
    description: 'Registered product variants',
    icon: Layers
  },
  {
    key: 'in_stock_variants',
    title: 'In Stock',
    description: 'Above low-stock threshold',
    icon: PackageCheck
  },
  {
    key: 'low_stock_variants',
    title: 'Low Stock',
    description: 'Requires stock monitoring',
    icon: AlertTriangle
  },
  {
    key: 'out_of_stock_variants',
    title: 'Out of Stock',
    description: 'No remaining stock',
    icon: PackageX
  },
  {
    key: 'inventory_movements',
    title: 'Stock Movements',
    description: 'Recorded inventory transactions',
    icon: History
  }
]

function format(value) {
  if (value === null || value === undefined) {
    return '—'
  }

  return new Intl.NumberFormat('en-GB').format(value)
}
</script>

<template>
  <div class="im-stat-grid">
    <article
      v-for="card in cards"
      :key="card.key"
      class="im-card im-stat-card"
    >
      <div class="im-stat-heading">
        <span>{{ card.title }}</span>

        <component
          :is="card.icon"
          :size="19"
        />
      </div>

      <strong>
        {{ loading ? '—' : format(statistics[card.key]) }}
      </strong>

      <small>{{ card.description }}</small>
    </article>
  </div>
</template>
