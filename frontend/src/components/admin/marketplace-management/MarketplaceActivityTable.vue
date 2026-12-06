<script setup>
import { computed } from 'vue'

import {
  Activity,
  Eye,
  ChevronLeft,
  ChevronRight,
  ShieldCheck,
  Store,
  Package,
  User,
  Settings,
} from 'lucide-vue-next'

const props = defineProps({
  activities: {
    type: Array,
    default: () => [],
  },

  pagination: {
    type: Object,
    default: () => ({}),
  },

  loading: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits([
  'view',
  'page-change',
])

const currentPage = computed(() =>
  Number(props.pagination.current_page || 1)
)

const lastPage = computed(() =>
  Number(props.pagination.last_page || 1)
)

const total = computed(() =>
  Number(props.pagination.total || 0)
)

function formatAction(action) {
  return String(action || 'Unknown activity')
    .replace(/^marketplace\./, '')
    .replace(/[._-]/g, ' ')
    .replace(/\b\w/g, letter =>
      letter.toUpperCase()
    )
}

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(
    String(value).replace(' ', 'T')
  )

  if (Number.isNaN(date.getTime())) {
    return value
  }

  return new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(date)
}

function activityIcon(action) {
  const value = String(action || '')

  if (value.includes('permission')) {
    return ShieldCheck
  }

  if (
    value.includes('store') ||
    value.includes('storefront')
  ) {
    return Store
  }

  if (
    value.includes('product') ||
    value.includes('inventory')
  ) {
    return Package
  }

  if (
    value.includes('merchant') ||
    value.includes('user')
  ) {
    return User
  }

  if (value.includes('settings')) {
    return Settings
  }

  return Activity
}

function activityTone(action) {
  const value = String(action || '')

  if (
    /(?:rejected|suspended|revoked|removed|deleted|failed)$/
      .test(value)
  ) {
    return 'danger'
  }

  if (
    /(?:approved|granted|created|activated|reactivated)$/
      .test(value)
  ) {
    return 'success'
  }

  if (
    /(?:pending|requested|submitted)$/
      .test(value)
  ) {
    return 'warning'
  }

  return 'neutral'
}

function actorName(activity) {
  if (activity.actor_name) {
    return activity.actor_name
  }

  return activity.user_id
    ? `User #${activity.user_id}`
    : 'System'
}

function changePage(page) {
  if (
    props.loading ||
    page < 1 ||
    page > lastPage.value ||
    page === currentPage.value
  ) {
    return
  }

  emit('page-change', page)
}
</script>

<template>
  <section
    class="activity-table-card"
    :aria-busy="loading"
  >

    <div class="table-heading">

      <div>
        <h3>Marketplace Activity Records</h3>

        <p>
          Review recorded marketplace operational events.
        </p>
      </div>

      <span class="record-count">
        {{ total.toLocaleString('en-GB') }} records
      </span>

    </div>

    <div
      v-if="loading"
      class="loading-message"
      role="status"
    >
      Loading activity records...
    </div>

    <div
      v-else-if="activities.length === 0"
      class="empty-state"
    >
      <Activity :size="38" />

      <h3>No marketplace activities found</h3>

      <p>
        No recorded activities match your current filters.
      </p>
    </div>

    <div
      v-else
      class="table-scroll"
    >

      <table>

        <thead>
          <tr>
            <th scope="col">Activity</th>
            <th scope="col">Performed by</th>
            <th scope="col">Storefront</th>
            <th scope="col">Entity</th>
            <th scope="col">Date and time</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>

        <tbody>

          <tr
            v-for="activity in activities"
            :key="activity.id"
          >

            <td>
              <div class="activity-cell">

                <div
                  class="activity-icon"
                  :class="activityTone(activity.action)"
                >
                  <component
                    :is="activityIcon(activity.action)"
                    :size="19"
                  />
                </div>

                <div>
                  <strong>
                    {{ formatAction(activity.action) }}
                  </strong>

                  <small>
                    {{ activity.action }}
                  </small>
                </div>

              </div>
            </td>

            <td>
              <strong>
                {{ actorName(activity) }}
              </strong>

              <small>
                {{ activity.actor_role || '—' }}
              </small>
            </td>

            <td>
              <strong>
                {{
                  activity.storefront_name ||
                  (
                    activity.store_id
                      ? `Store #${activity.store_id}`
                      : 'Platform'
                  )
                }}
              </strong>

              <small v-if="activity.store_id">
                ID: {{ activity.store_id }}
              </small>
            </td>

            <td>
              <span class="entity-label">
                {{ activity.entity_type || '—' }}
              </span>

              <small v-if="activity.entity_id">
                #{{ activity.entity_id }}
              </small>
            </td>

            <td class="date-cell">
              {{ formatDate(activity.created_at) }}
            </td>

            <td>
              <button
                type="button"
                class="view-button"
                :aria-label="`View activity ${activity.id}`"
                @click="emit('view', activity.id)"
              >
                <Eye :size="16" />
                View
              </button>
            </td>

          </tr>

        </tbody>

      </table>

    </div>

    <div class="pagination">

      <p>
        Showing
        {{ pagination.from || 0 }}
        to
        {{ pagination.to || 0 }}
        of
        {{ total.toLocaleString('en-GB') }}
        records
      </p>

      <div class="pagination-controls">

        <button
          type="button"
          :disabled="loading || currentPage <= 1"
          @click="changePage(currentPage - 1)"
        >
          <ChevronLeft :size="17" />
          Previous
        </button>

        <span class="page-number">
          {{ currentPage }} / {{ lastPage }}
        </span>

        <button
          type="button"
          :disabled="loading || currentPage >= lastPage"
          @click="changePage(currentPage + 1)"
        >
          Next
          <ChevronRight :size="17" />
        </button>

      </div>

    </div>

  </section>
</template>

<style scoped>
.activity-table-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  overflow: hidden;
}

.table-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  padding: 22px;
}

.table-heading h3 {
  margin: 0 0 6px;
  font-size: 16px;
  font-weight: 600;
  color: #172033;
}

.table-heading p {
  margin: 0;
  font-size: 13px;
  color: #64748b;
}

.record-count {
  padding: 7px 11px;
  background: #f1f5f9;
  border-radius: 6px;
  font-size: 12px;
  color: #475569;
  font-weight: 600;
}

.table-scroll {
  overflow-x: auto;
}

table {
  width: 100%;
  min-width: 900px;
  border-collapse: collapse;
  text-align: left;
}

thead {
  background: #f8fafc;
}

th {
  padding: 14px 18px;
  border-top: 1px solid #e2e8f0;
  border-bottom: 1px solid #e2e8f0;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  font-weight: 600;
  color: #64748b;
  white-space: nowrap;
}

td {
  padding: 17px 18px;
  border-bottom: 1px solid #f1f5f9;
  font-size: 13px;
  color: #334155;
  vertical-align: middle;
}

tbody tr:hover {
  background: #f8fafc;
}

strong {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: #172033;
}

small {
  display: block;
  margin-top: 5px;
  font-size: 11px;
  color: #64748b;
  overflow-wrap: anywhere;
}

.activity-cell {
  display: flex;
  align-items: center;
  gap: 12px;
}

.activity-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  width: 39px;
  height: 39px;
  border-radius: 9px;
}

.activity-icon.neutral {
  color: #475569;
  background: #f1f5f9;
}

.activity-icon.success {
  color: #047857;
  background: #ecfdf5;
}

.activity-icon.warning {
  color: #b45309;
  background: #fffbeb;
}

.activity-icon.danger {
  color: #b91c1c;
  background: #fef2f2;
}

.entity-label {
  text-transform: capitalize;
}

.date-cell {
  white-space: nowrap;
}

.view-button,
.pagination-controls button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  padding: 8px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #334155;
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.view-button:hover,
.pagination-controls button:hover:not(:disabled) {
  background: #f1f5f9;
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 15px;
  padding: 18px 22px;
}

.pagination p {
  margin: 0;
  font-size: 12px;
  color: #64748b;
}

.pagination-controls {
  display: flex;
  align-items: center;
  gap: 10px;
}

.page-number {
  font-size: 12px;
  color: #475569;
  font-weight: 600;
}

button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

button:focus-visible {
  outline: 2px solid #64748b;
  outline-offset: 2px;
}

.empty-state,
.loading-message {
  padding: 55px 20px;
  text-align: center;
  color: #64748b;
}

.empty-state h3 {
  margin: 15px 0 8px;
  color: #334155;
  font-size: 15px;
}

.empty-state p {
  margin: 0;
  font-size: 13px;
}

@media (max-width: 600px) {
  .table-heading,
  .pagination {
    padding: 16px;
  }

  .pagination-controls {
    width: 100%;
    justify-content: space-between;
  }
}
</style>
