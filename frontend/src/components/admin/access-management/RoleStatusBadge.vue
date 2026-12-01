<script setup>
import { computed } from 'vue'

import {
  CheckCircle2,
  Clock3,
  Ban,
  Archive,
  ShieldCheck,
  CircleHelp,
} from 'lucide-vue-next'

const props = defineProps({
  status: {
    type: String,
    required: true,
  },

  isSystem: {
    type: Boolean,
    default: false,
  },

  isProtected: {
    type: Boolean,
    default: false,
  },
})

const statuses = {
  active: {
    label: 'Active',
    icon: CheckCircle2,
  },

  draft: {
    label: 'Draft',
    icon: Clock3,
  },

  inactive: {
    label: 'Inactive',
    icon: Ban,
  },

  archived: {
    label: 'Archived',
    icon: Archive,
  },
}

const currentStatus = computed(() => {
  return statuses[props.status] ?? {
    label: 'Unknown',
    icon: CircleHelp,
  }
})
</script>

<template>
  <div class="role-badges">

    <span
      class="role-status"
      :class="`role-status--${status}`"
    >
      <component
        :is="currentStatus.icon"
        :size="13"
        aria-hidden="true"
      />

      {{ currentStatus.label }}
    </span>

    <span
      v-if="isSystem || isProtected"
      class="role-status role-status--protected"
    >
      <ShieldCheck
        :size="13"
        aria-hidden="true"
      />

      Protected
    </span>

  </div>
</template>

<style scoped>
.role-badges {
  display: inline-flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 6px;
}

.role-status {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 5px 9px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
  line-height: 1.4;
  white-space: nowrap;
  background: #f3f4f6;
  color: #475569;
}

.role-status--active {
  background: #ecfdf3;
  color: #166534;
}

.role-status--draft {
  background: #fffbeb;
  color: #92400e;
}

.role-status--inactive {
  background: #f1f5f9;
  color: #475569;
}

.role-status--archived {
  background: #f3f4f6;
  color: #6b7280;
}

.role-status--protected {
  background: #eff6ff;
  color: #1e40af;
}
</style>