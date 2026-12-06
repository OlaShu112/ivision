<script setup>
import {
  ref,
  watch,
  onBeforeUnmount,
} from 'vue'

import {
  History,
  RefreshCw,
  CheckCircle,
  XCircle,
  ShieldAlert,
  Pencil,
  Store,
  Activity,
  AlertCircle,
  LoaderCircle,
} from 'lucide-vue-next'

import marketplaceApi from '@/services/marketplace-management/marketplaceApi'

const props = defineProps({
  storefrontId: {
    type: [Number, String],
    required: true,
  },

  refreshKey: {
    type: Number,
    default: 0,
  },
})

const activities = ref([])
const pagination = ref(null)
const loading = ref(false)
const error = ref('')

let requestVersion = 0
let disposed = false

const activityTypes = {
  'marketplace.storefront.created': {
    label: 'Storefront created',
    icon: Store,
    tone: 'neutral',
  },

  'marketplace.storefront.updated': {
    label: 'Storefront updated',
    icon: Pencil,
    tone: 'neutral',
  },

  'marketplace.storefront.approved': {
    label: 'Storefront approved',
    icon: CheckCircle,
    tone: 'success',
  },

  'marketplace.storefront.rejected': {
    label: 'Application rejected',
    icon: XCircle,
    tone: 'danger',
  },

  'marketplace.storefront.suspended': {
    label: 'Storefront suspended',
    icon: ShieldAlert,
    tone: 'danger',
  },

  'marketplace.storefront.reactivated': {
    label: 'Storefront reactivated',
    icon: RefreshCw,
    tone: 'success',
  },
}

function activityConfiguration(action) {
  return activityTypes[action] || {
    label: String(action || 'Marketplace activity')
      .replace(/^marketplace\./, '')
      .replace(/[._]/g, ' '),
    icon: Activity,
    tone: 'neutral',
  }
}

function formatDate(value) {
  if (!value) return '—'

  const raw = String(value)

  const date = new Date(
    /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(raw)
      ? raw.replace(' ', 'T') + 'Z'
      : raw
  )

  if (Number.isNaN(date.getTime())) {
    return '—'
  }

  return new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(date)
}

async function loadActivity(page = 1) {
  if (disposed) return

  const request = ++requestVersion

  loading.value = true
  error.value = ''

  try {
    const response =
      await marketplaceApi.storefrontActivity(
        props.storefrontId,
        {
          page,
          per_page: 10,
          sort_by: 'created_at',
          sort_direction: 'desc',
        }
      )

    if (
      disposed ||
      request !== requestVersion
    ) {
      return
    }

    const payload =
      response?.success === true
        ? response
        : response?.data

    if (
      payload?.success !== true ||
      !Array.isArray(payload.data?.activities)
    ) {
      throw new Error(
        'Invalid storefront activity response.'
      )
    }

    activities.value = payload.data.activities
    pagination.value = payload.data.pagination

  } catch (exception) {

    if (
      disposed ||
      request !== requestVersion
    ) {
      return
    }

    activities.value = []
    pagination.value = null

    error.value =
      exception?.response?.data?.message ||
      exception?.message ||
      'Unable to retrieve storefront activity.'

  } finally {

    if (
      !disposed &&
      request === requestVersion
    ) {
      loading.value = false
    }
  }
}

watch(
  () => [
    props.storefrontId,
    props.refreshKey,
  ],
  () => {
    activities.value = []
    pagination.value = null
    loadActivity()
  },
  { immediate: true }
)

onBeforeUnmount(() => {
  disposed = true
  requestVersion++
})
</script>

<template>
  <section class="activity-panel">

    <header class="panel-header">

      <div class="panel-heading">
        <History :size="21" />

        <div>
          <h3>Storefront Activity</h3>

          <p>
            Recorded administrative actions
            associated with this storefront.
          </p>
        </div>
      </div>

      <button
        type="button"
        class="refresh-button"
        :disabled="loading"
        @click="loadActivity()"
      >
        <RefreshCw :size="15" />
        Refresh
      </button>

    </header>

    <div
      v-if="loading"
      class="empty-state"
      role="status"
    >
      <LoaderCircle
        :size="26"
        class="spinner"
      />

      <p>Loading activity history...</p>
    </div>

    <div
      v-else-if="error"
      class="empty-state error-state"
      role="alert"
    >
      <AlertCircle :size="28" />

      <strong>Activity unavailable</strong>

      <p>{{ error }}</p>
    </div>

    <div
      v-else-if="activities.length === 0"
      class="empty-state"
    >
      <History :size="32" />

      <strong>No recorded activity</strong>

      <p>
        Marketplace administrative actions will
        appear here when recorded.
      </p>
    </div>

    <template v-else>

      <ol class="timeline">

        <li
          v-for="activity in activities"
          :key="activity.id"
          class="timeline-item"
        >

          <div
            class="timeline-icon"
            :class="
              activityConfiguration(activity.action).tone
            "
          >
            <component
              :is="
                activityConfiguration(activity.action).icon
              "
              :size="17"
            />
          </div>

          <div class="timeline-content">

            <div class="activity-heading">

              <strong>
                {{
                  activityConfiguration(activity.action)
                    .label
                }}
              </strong>

              <time>
                {{ formatDate(activity.created_at) }}
              </time>

            </div>

            <p>
              Performed by:
              {{
                activity.actor_name ||
                (activity.user_id
                  ? `User #${activity.user_id}`
                  : 'System')
              }}
            </p>

            <span class="audit-reference">
              Audit reference #{{ activity.id }}
            </span>

          </div>

        </li>

      </ol>

      <footer
        v-if="pagination"
        class="pagination"
      >

        <button
          type="button"
          :disabled="pagination.current_page <= 1"
          @click="
            loadActivity(pagination.current_page - 1)
          "
        >
          Previous
        </button>

        <span>
          Page {{ pagination.current_page }}
          of {{ pagination.last_page }}
        </span>

        <button
          type="button"
          :disabled="
            pagination.current_page >= pagination.last_page
          "
          @click="
            loadActivity(pagination.current_page + 1)
          "
        >
          Next
        </button>

      </footer>

    </template>

  </section>
</template>

<style scoped>
.activity-panel {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  overflow: hidden;
}

.panel-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 15px;
  padding: 22px;
  border-bottom: 1px solid #e2e8f0;
}

.panel-heading {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  color: #475569;
}

.panel-heading h3 {
  margin: 0 0 6px;
  font-size: 15px;
  color: #172033;
}

.panel-heading p {
  margin: 0;
  font-size: 12px;
  color: #64748b;
}

.refresh-button,
.pagination button {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 8px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  background: #ffffff;
  color: #334155;
  font-size: 12px;
  cursor: pointer;
}

button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.timeline {
  list-style: none;
  padding: 24px;
  margin: 0;
}

.timeline-item {
  position: relative;
  display: flex;
  align-items: flex-start;
  gap: 15px;
  padding-bottom: 28px;
}

.timeline-item:not(:last-child)::before {
  position: absolute;
  content: '';
  top: 35px;
  bottom: 0;
  left: 17px;
  width: 1px;
  background: #e2e8f0;
}

.timeline-item:last-child {
  padding-bottom: 0;
}

.timeline-icon {
  position: relative;
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  flex-shrink: 0;
  border-radius: 50%;
  background: #f1f5f9;
  color: #475569;
}

.timeline-icon.success {
  background: #ecfdf5;
  color: #047857;
}

.timeline-icon.danger {
  background: #fef2f2;
  color: #b91c1c;
}

.timeline-content {
  flex: 1;
  min-width: 0;
}

.activity-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 8px;
}

.activity-heading strong {
  color: #334155;
  font-size: 13px;
}

.activity-heading time,
.timeline-content p,
.audit-reference {
  color: #64748b;
  font-size: 11px;
}

.timeline-content p {
  margin: 7px 0;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  padding: 45px 20px;
  text-align: center;
  color: #64748b;
  font-size: 12px;
}

.empty-state p {
  margin: 0;
}

.error-state {
  color: #b91c1c;
}

.pagination {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  padding: 16px 22px;
  border-top: 1px solid #e2e8f0;
  color: #64748b;
  font-size: 12px;
}

.spinner {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .spinner {
    animation: none;
  }
}
</style>
