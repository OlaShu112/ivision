<script setup>
import { computed } from 'vue'

import {
  CheckCircle,
  Clock,
  ShieldAlert,
  XCircle,
  HelpCircle,
  ShieldCheck,
} from 'lucide-vue-next'

const props = defineProps({
  status: {
    type: String,
    default: null,
  },

  type: {
    type: String,
    default: 'operational',
  },
})

const configuration = computed(() => {

  if (!props.status) {
    return {
      label: 'Not initialised',
      tone: 'neutral',
      icon: HelpCircle,
    }
  }

  const statuses = {
    active: {
      label: 'Active',
      tone: 'success',
      icon: CheckCircle,
    },

    suspended: {
      label: 'Suspended',
      tone: 'danger',
      icon: ShieldAlert,
    },

    pending: {
      label: props.type === 'verification'
        ? 'Pending review'
        : 'Pending',
      tone: 'warning',
      icon: Clock,
    },

    verified: {
      label: 'Verified',
      tone: 'success',
      icon: ShieldCheck,
    },

    unverified: {
      label: 'Unverified',
      tone: 'neutral',
      icon: HelpCircle,
    },

    rejected: {
      label: 'Rejected',
      tone: 'danger',
      icon: XCircle,
    },
  }

  return statuses[props.status] || {
    label: 'Unknown',
    tone: 'neutral',
    icon: HelpCircle,
  }
})
</script>

<template>
  <span
    class="merchant-status"
    :class="`merchant-status--${configuration.tone}`"
  >
    <component
      :is="configuration.icon"
      :size="13"
    />

    {{ configuration.label }}
  </span>
</template>

<style scoped>
.merchant-status {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 5px 9px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 600;
  line-height: 1.4;
  white-space: nowrap;
}

.merchant-status--success {
  color: #047857;
  background: #ecfdf5;
}

.merchant-status--warning {
  color: #b45309;
  background: #fffbeb;
}

.merchant-status--danger {
  color: #b91c1c;
  background: #fef2f2;
}

.merchant-status--neutral {
  color: #475569;
  background: #f1f5f9;
}
</style>
