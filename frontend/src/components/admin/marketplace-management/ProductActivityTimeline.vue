<script setup>
import { computed } from 'vue'

import {
  Clock,
  ShieldCheck,
  CircleX,
  ShieldAlert,
  Archive,
  Send,
} from 'lucide-vue-next'

import ProductStatusBadge from './ProductStatusBadge.vue'

const props = defineProps({
  history: {
    type: Array,
    default: () => [],
  },
  loading: Boolean,
})

const icons = {
  pending: Send,
  approved: ShieldCheck,
  rejected: CircleX,
  suspended: ShieldAlert,
  archived: Archive,
}

const records = computed(() =>
  [...props.history].sort(
    (a, b) =>
      Number(b.approval_version) -
      Number(a.approval_version)
  )
)

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? '—'
    : date.toLocaleString('en-GB')
}
</script>

<template>
  <section class="activity-timeline">

    <header>
      <h3>Product Approval History</h3>

      <p>
        Recorded administrative decisions and status changes.
      </p>
    </header>

    <div v-if="loading" class="empty">
      Loading approval history...
    </div>

    <div v-else-if="!records.length" class="empty">
      No approval decisions recorded.
    </div>

    <div
      v-for="record in records"
      :key="record.id ?? record.approval_version"
      class="timeline-record"
    >
      <div class="timeline-icon">
        <component
          :is="icons[record.new_status] || Clock"
          :size="18"
        />
      </div>

      <div class="record-content">

        <div class="record-heading">
          <ProductStatusBadge
            :status="record.previous_status"
          />

          <span>→</span>

          <ProductStatusBadge
            :status="record.new_status"
          />
        </div>

        <p>{{ record.reason || 'No reason recorded.' }}</p>

        <div class="metadata">
          <span>
            {{
              record.administrator?.name
              || record.performed_by_name
              || `Administrator #${record.performed_by ?? '—'}`
            }}
          </span>

          <span>{{ formatDate(record.created_at) }}</span>

          <span>
            Version {{ record.approval_version }}
          </span>
        </div>

      </div>
    </div>

  </section>
</template>

<style scoped>
.activity-timeline {
  padding: 22px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: white;
}

h3 {
  margin: 0;
  font-size: 17px;
  color: #172033;
}

p {
  color: #64748b;
  font-size: 13px;
  line-height: 1.6;
}

.timeline-record {
  position: relative;
  display: flex;
  gap: 16px;
  padding: 20px 0;
  border-bottom: 1px solid #f1f5f9;
}

.timeline-record:last-child {
  border-bottom: 0;
}

.timeline-icon {
  flex-shrink: 0;
  width: 36px;
  height: 36px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  background: #f1f5f9;
  color: #475569;
}

.record-content {
  flex: 1;
  min-width: 0;
}

.record-heading,
.metadata {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
}

.metadata {
  color: #64748b;
  font-size: 11px;
}

.empty {
  padding: 30px 0;
  text-align: center;
  color: #64748b;
  font-size: 13px;
}
</style>
