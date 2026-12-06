<script setup>
import {
  ref,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import {
  Activity,
  CalendarDays,
  ShieldCheck,
  Store,
  Server,
  CalendarRange,
  RefreshCw,
  AlertCircle,
  LockKeyhole,
} from 'lucide-vue-next'

import marketplaceApi from
  '@/services/marketplace-management/marketplaceApi'

import MarketplaceStatCard from
  '@/components/admin/marketplace-management/MarketplaceStatCard.vue'

import MarketplaceActivityFilters from
  '@/components/admin/marketplace-management/MarketplaceActivityFilters.vue'

import MarketplaceActivityTable from
  '@/components/admin/marketplace-management/MarketplaceActivityTable.vue'

import MarketplaceActivityDetails from
  '@/components/admin/marketplace-management/MarketplaceActivityDetails.vue'

/*
|--------------------------------------------------------------------------
| Marketplace Activity State
|--------------------------------------------------------------------------
*/

const statistics = ref(null)
const activities = ref([])
const activityTypes = ref([])

const loading = ref(false)
const error = ref('')

const detailOpen = ref(false)
const detailLoading = ref(false)
const detailError = ref('')
const selectedActivity = ref(null)
const selectedActivityId = ref(null)

let disposed = false
let listingRequest = 0
let detailRequest = 0

/*
|--------------------------------------------------------------------------
| Filters and Pagination
|--------------------------------------------------------------------------
*/

function defaultFilters() {
  return {
    search: '',
    action: '',
    store_id: '',
    user_id: '',
    date_from: '',
    date_to: '',
    sort_by: 'created_at',
    sort_direction: 'desc',
    per_page: 25,
    page: 1,
  }
}

function defaultPagination() {
  return {
    current_page: 1,
    last_page: 1,
    per_page: 25,
    total: 0,
    from: null,
    to: null,
  }
}

const filters = ref(defaultFilters())

const pagination = ref(
  defaultPagination()
)

/*
|--------------------------------------------------------------------------
| API Response Handling
|--------------------------------------------------------------------------
*/

function unwrapResponse(response) {
  const payload = response?.success === true
    ? response
    : response?.data

  if (
    payload?.success !== true ||
    payload.data === undefined ||
    payload.data === null
  ) {
    throw new Error(
      'An invalid Marketplace API response was received.'
    )
  }

  return payload.data
}

function errorMessage(exception, fallback) {
  return (
    exception?.response?.data?.message ||
    exception?.message ||
    fallback
  )
}

function queryParameters() {
  return Object.fromEntries(
    Object.entries(filters.value)
      .filter(([, value]) =>
        value !== '' &&
        value !== null &&
        value !== undefined
      )
  )
}

function clearActivityData() {
  statistics.value = null
  activities.value = []
  activityTypes.value = []
  pagination.value = defaultPagination()
}

/*
|--------------------------------------------------------------------------
| Dashboard Statistics
|--------------------------------------------------------------------------
*/

const statisticCards = computed(() => [
  {
    title: 'Total Activities',
    value: statistics.value?.total_activities ?? null,
    description: 'All recorded marketplace activities',
    icon: Activity,
    tone: 'neutral',
  },

  {
    title: "Today's Activities",
    value: statistics.value?.today_activities ?? null,
    description: 'Activities recorded today',
    icon: CalendarDays,
    tone: 'neutral',
  },

  {
    title: 'Administrative Activities',
    value:
      statistics.value?.administrative_activities ?? null,
    description: 'Events associated with current administrators',
    icon: ShieldCheck,
    tone: 'neutral',
  },

  {
    title: 'Storefront Activities',
    value:
      statistics.value?.storefront_activities ?? null,
    description: 'Events associated with storefronts',
    icon: Store,
    tone: 'neutral',
  },

  {
    title: 'System Activities',
    value: statistics.value?.system_activities ?? null,
    description: 'Events without an associated user',
    icon: Server,
    tone: 'neutral',
  },

  {
    title: 'This Month',
    value:
      statistics.value?.this_month_activities ?? null,
    description: 'Activities recorded this month',
    icon: CalendarRange,
    tone: 'neutral',
  },
])

const lastUpdated = computed(() => {
  const value = statistics.value?.generated_at

  if (!value) return null

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {
    return null
  }

  return new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'medium',
  }).format(date)
})

/*
|--------------------------------------------------------------------------
| Load Marketplace Activity
|--------------------------------------------------------------------------
*/

async function loadActivity({
  includeSummary = true,
} = {}) {
  if (disposed) return

  const requestId = ++listingRequest

  loading.value = true
  error.value = ''

  try {
    const requests = [
      marketplaceApi.activities(
        queryParameters()
      ),
    ]

    if (includeSummary) {
      requests.push(
        marketplaceApi.activityStatistics(),
        marketplaceApi.activityTypes()
      )
    }

    const responses = await Promise.all(
      requests
    )

    if (
      disposed ||
      requestId !== listingRequest
    ) {
      return
    }

    const listing = unwrapResponse(
      responses[0]
    )

    if (
      !Array.isArray(listing.activities) ||
      !listing.pagination
    ) {
      throw new Error(
        'Invalid marketplace activity listing.'
      )
    }

    if (includeSummary) {
      const summary = unwrapResponse(
        responses[1]
      )

      const types = unwrapResponse(
        responses[2]
      )

      if (
        typeof summary !== 'object' ||
        Array.isArray(summary) ||
        !Array.isArray(types)
      ) {
        throw new Error(
          'Invalid marketplace activity statistics.'
        )
      }

      statistics.value = summary
      activityTypes.value = types
    }

    activities.value = listing.activities
    pagination.value = listing.pagination

    if (
      Number(pagination.value.current_page) >
      Number(pagination.value.last_page)
    ) {
      filters.value = {
        ...filters.value,
        page: Math.max(
          1,
          Number(pagination.value.last_page)
        ),
      }

      await loadActivity({
        includeSummary: false,
      })
    }

  } catch (exception) {
    if (
      disposed ||
      requestId !== listingRequest
    ) {
      return
    }

    clearActivityData()

    closeDetails()

    error.value = errorMessage(
      exception,
      'Unable to retrieve marketplace activities.'
    )

  } finally {
    if (
      !disposed &&
      requestId === listingRequest
    ) {
      loading.value = false
    }
  }
}

/*
|--------------------------------------------------------------------------
| Filter Management
|--------------------------------------------------------------------------
*/

function applyFilters(value) {
  filters.value = {
    ...defaultFilters(),
    ...value,
    page: 1,
  }

  loadActivity({
    includeSummary: false,
  })
}

function resetFilters() {
  filters.value = defaultFilters()

  loadActivity({
    includeSummary: false,
  })
}

function changePage(page) {
  filters.value = {
    ...filters.value,
    page,
  }

  loadActivity({
    includeSummary: false,
  })
}

function refreshActivity() {
  loadActivity({
    includeSummary: true,
  })
}

/*
|--------------------------------------------------------------------------
| Individual Activity Details
|--------------------------------------------------------------------------
*/

async function openDetails(id) {
  if (disposed) return

  const requestId = ++detailRequest

  selectedActivityId.value = id
  selectedActivity.value = null
  detailError.value = ''
  detailLoading.value = true
  detailOpen.value = true

  try {
    const response = await marketplaceApi
      .activityDetails(id)

    if (
      disposed ||
      requestId !== detailRequest ||
      !detailOpen.value
    ) {
      return
    }

    const activity = unwrapResponse(response)

    if (
      typeof activity !== 'object' ||
      Array.isArray(activity) ||
      Number(activity.id) !== Number(id)
    ) {
      throw new Error(
        'Invalid marketplace activity details.'
      )
    }

    selectedActivity.value = activity

  } catch (exception) {
    if (
      disposed ||
      requestId !== detailRequest
    ) {
      return
    }

    selectedActivity.value = null

    detailError.value = errorMessage(
      exception,
      'Unable to retrieve activity details.'
    )

  } finally {
    if (
      !disposed &&
      requestId === detailRequest
    ) {
      detailLoading.value = false
    }
  }
}

function closeDetails() {
  detailRequest++

  detailOpen.value = false
  detailLoading.value = false
  detailError.value = ''
  selectedActivity.value = null
  selectedActivityId.value = null
}

function retryDetails() {
  if (selectedActivityId.value !== null) {
    openDetails(selectedActivityId.value)
  }
}

/*
|--------------------------------------------------------------------------
| Component Lifecycle
|--------------------------------------------------------------------------
*/

onMounted(() => {
  loadActivity()
})

onBeforeUnmount(() => {
  disposed = true

  listingRequest++
  detailRequest++
})
</script>

<template>
  <div class="marketplace-activity">

    <!-- Dashboard Heading -->

    <header class="page-heading">

      <div>
        <span class="eyebrow">
          IVISION MARKETPLACE OPERATIONS
        </span>

        <h2>Marketplace Activity</h2>

        <p>
          Monitor, investigate and review operational
          activity across the IVISION marketplace.
        </p>
      </div>

      <button
        type="button"
        class="refresh-button"
        :disabled="loading"
        @click="refreshActivity"
      >
        <RefreshCw
          :size="17"
          :class="{ spinning: loading }"
        />

        {{ loading ? 'Refreshing...' : 'Refresh' }}
      </button>

    </header>

    <!-- Last Updated -->

    <div
      v-if="lastUpdated"
      class="last-updated"
    >
      <span class="status-dot"></span>

      Statistics retrieved:
      {{ lastUpdated }}
    </div>

    <!-- API Error -->

    <section
      v-if="error"
      class="error-banner"
      role="alert"
    >
      <AlertCircle :size="22" />

      <div>
        <strong>
          Unable to load Marketplace Activity
        </strong>

        <p>{{ error }}</p>
      </div>

      <button
        type="button"
        :disabled="loading"
        @click="refreshActivity"
      >
        Retry
      </button>
    </section>

    <!-- Statistics -->

    <section
      class="statistics-grid"
      aria-label="Marketplace activity statistics"
    >

      <MarketplaceStatCard
        v-for="card in statisticCards"
        :key="card.title"
        :title="card.title"
        :value="card.value"
        :description="card.description"
        :icon="card.icon"
        :tone="card.tone"
        :loading="loading && !statistics"
      />

    </section>

    <p class="statistics-note">
      Statistics represent all recorded Marketplace
      activities and are independent of the table filters.
    </p>

    <!-- Activity Filters -->

    <MarketplaceActivityFilters
      :filters="filters"
      :activity-types="activityTypes"
      :loading="loading"
      @apply="applyFilters"
      @reset="resetFilters"
    />

    <!-- Activity Records -->

    <MarketplaceActivityTable
      v-if="!error"
      :activities="activities"
      :pagination="pagination"
      :loading="loading"
      @view="openDetails"
      @page-change="changePage"
    />

    <!-- Individual Activity Details -->

    <MarketplaceActivityDetails
      :open="detailOpen"
      :activity="selectedActivity"
      :loading="detailLoading"
      :error="detailError"
      @close="closeDetails"
      @retry="retryDetails"
    />

    <!-- Marketplace Security -->

    <section class="security-panel">

      <div class="security-icon">
        <LockKeyhole :size="22" />
      </div>

      <div>
        <h3>Marketplace Activity Governance</h3>

        <p>
          Activity records are retrieved from the
          Marketplace-specific audit history.
          Access requires authentication and explicit
          administrative permission.
        </p>

        <p>
          Records cannot be edited or deleted through
          this interface. Restricted internal audit
          metadata is not exposed.
        </p>
      </div>

    </section>

  </div>
</template>

<style scoped>
.marketplace-activity {
  display: flex;
  flex-direction: column;
  gap: 22px;
  min-width: 0;
  color: #172033;
}

.page-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 18px;
}

.eyebrow {
  display: block;
  margin-bottom: 9px;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.1em;
  color: #64748b;
}

.page-heading h2 {
  margin: 0 0 9px;
  font-size: 26px;
  line-height: 1.3;
  font-weight: 650;
  color: #172033;
}

.page-heading p {
  margin: 0;
  font-size: 14px;
  line-height: 1.6;
  color: #64748b;
}

.refresh-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 15px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #334155;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.refresh-button:hover:not(:disabled) {
  background: #f8fafc;
}

.refresh-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.last-updated {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: #64748b;
}

.status-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #059669;
}

.statistics-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.statistics-note {
  margin: -10px 0 0;
  font-size: 12px;
  color: #64748b;
  line-height: 1.6;
}

.error-banner {
  display: flex;
  align-items: flex-start;
  gap: 13px;
  padding: 18px;
  border: 1px solid #fecaca;
  border-radius: 9px;
  background: #fef2f2;
  color: #b91c1c;
}

.error-banner > svg {
  flex-shrink: 0;
}

.error-banner > div {
  flex: 1;
}

.error-banner strong {
  font-size: 14px;
}

.error-banner p {
  margin: 6px 0 0;
  font-size: 13px;
  line-height: 1.6;
}

.error-banner button {
  padding: 7px 12px;
  border: 1px solid #fecaca;
  border-radius: 6px;
  background: #ffffff;
  color: #b91c1c;
  font: inherit;
  font-size: 12px;
  cursor: pointer;
}

.security-panel {
  display: flex;
  align-items: flex-start;
  gap: 15px;
  padding: 22px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #ffffff;
}

.security-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 43px;
  height: 43px;
  flex-shrink: 0;
  border-radius: 9px;
  background: #f1f5f9;
  color: #475569;
}

.security-panel h3 {
  margin: 0 0 8px;
  font-size: 14px;
  font-weight: 600;
  color: #172033;
}

.security-panel p {
  margin: 6px 0 0;
  font-size: 13px;
  line-height: 1.7;
  color: #64748b;
}

.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .spinning {
    animation: none;
  }
}

@media (max-width: 1100px) {
  .statistics-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .statistics-grid {
    grid-template-columns: 1fr;
  }

  .page-heading h2 {
    font-size: 22px;
  }

  .refresh-button {
    width: 100%;
  }

  .security-panel {
    padding: 16px;
  }
}
</style>
