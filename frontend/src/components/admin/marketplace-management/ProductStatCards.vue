<script setup>
import {
  Package,
  CheckCircle,
  Clock,
  XCircle,
  Archive,
  Boxes,
  AlertTriangle,
  Ban,
} from 'lucide-vue-next'

defineProps({
  statistics: {
    type: Object,
    default: () => ({}),
  },
  loading: Boolean,
})

const cards = [
  {
    key: 'total_products',
    label: 'Total Products',
    icon: Package,
  },
  {
    key: 'active_products',
    label: 'Active Products',
    icon: CheckCircle,
  },
  {
    key: 'pending_products',
    label: 'Pending Approval',
    icon: Clock,
  },
  {
    key: 'approved_products',
    label: 'Approved Products',
    icon: CheckCircle,
  },
  {
    key: 'rejected_products',
    label: 'Rejected Products',
    icon: XCircle,
  },
  {
    key: 'archived_products',
    label: 'Archived Products',
    icon: Archive,
  },
  {
    key: 'low_stock_variants',
    label: 'Low-stock Variants',
    icon: AlertTriangle,
  },
  {
    key: 'out_of_stock_variants',
    label: 'Out-of-stock Variants',
    icon: Ban,
  },
]

function format(value) {
  return value == null
    ? '—'
    : new Intl.NumberFormat('en-GB').format(value)
}
</script>

<template>
  <div class="pm-stats">
    <article
      v-for="card in cards"
      :key="card.key"
      class="pm-card"
    >
      <div class="pm-section-header">
        <span class="pm-stat-label">
          {{ card.label }}
        </span>

        <component
          :is="card.icon"
          :size="18"
          color="#64748b"
        />
      </div>

      <div class="pm-stat-value">
        {{ loading ? '—' : format(statistics[card.key]) }}
      </div>
    </article>
  </div>
</template>
