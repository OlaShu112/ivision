<script setup>
import { computed } from 'vue'

import {
  CheckCircle,
  Clock,
  ShieldAlert,
  XCircle,
  HelpCircle,
} from 'lucide-vue-next'

const props = defineProps({
  status: {
    type: String,
    default: '',
  },
})

const statuses = {
  active: {
    label: 'Active',
    icon: CheckCircle,
    tone: 'success',
  },

  pending: {
    label: 'Pending approval',
    icon: Clock,
    tone: 'warning',
  },

  suspended: {
    label: 'Suspended',
    icon: ShieldAlert,
    tone: 'danger',
  },

  rejected: {
    label: 'Rejected',
    icon: XCircle,
    tone: 'danger',
  },
}

const configuration = computed(() => {
  const status = String(props.status)
    .trim()
    .toLowerCase()

  return statuses[status] || {
    label: 'Unknown',
    icon: HelpCircle,
    tone: 'neutral',
  }
})
</script>

<template>
  <span
    class="status-badge"
    :class="`status-badge--${configuration.tone}`"
  >
    <component
      :is="configuration.icon"
      :size="13"
      aria-hidden="true"
    />

    {{ configuration.label }}
  </span>
</template>

<style scoped>
.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 5px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
  line-height: 1.4;
  white-space: nowrap;
}

.status-badge--success {
  background: #ecfdf5;
  color: #047857;
  border: 1px solid #a7f3d0;
}

.status-badge--warning {
  background: #fffbeb;
  color: #b45309;
  border: 1px solid #fde68a;
}

.status-badge--danger {
  background: #fef2f2;
  color: #b91c1c;
  border: 1px solid #fecaca;
}

.status-badge--neutral {
  background: #f1f5f9;
  color: #64748b;
  border: 1px solid #e2e8f0;
}
</style>
