<script setup>
import {
  ref,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import { useRouter } from 'vue-router'

import {
  Store,
  Plus,
  RefreshCw,
  AlertCircle,
  ShieldCheck,
  Clock,
} from 'lucide-vue-next'

import marketplaceApi from '@/services/marketplace-management/marketplaceApi'

import StorefrontStatCards from '@/components/admin/marketplace-management/StorefrontStatCards.vue'

import StorefrontFilters from '@/components/admin/marketplace-management/StorefrontFilters.vue'

import StorefrontTable from '@/components/admin/marketplace-management/StorefrontTable.vue'

const router = useRouter()

/*
|--------------------------------------------------------------------------
| Storefront Management State
|--------------------------------------------------------------------------
*/

const statistics = ref(null)

const storefronts = ref([])

const categories = ref([])

const loading = ref(false)

const error = ref('')

let disposed = false

let requestVersion = 0

/*
|--------------------------------------------------------------------------
| Default Filters
|--------------------------------------------------------------------------
*/

function defaultFilters() {
  return {
    search: '',
    status: '',
    business_category_id: '',
    payment_status: '',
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

const pagination = ref(defaultPagination())

/*
|--------------------------------------------------------------------------
| API Response Handling
|--------------------------------------------------------------------------
*/

function unwrapResponse(response) {
  const payload =
    response?.success === true
      ? response
      : response?.data

  if (
    payload?.success !== true ||
    payload.data === null ||
    payload.data === undefined
  ) {
    throw new Error(
      payload?.message ||
      'Invalid storefront API response.'
    )
  }

  return payload.data
}

function getErrorMessage(exception) {
  return (
    exception?.response?.data?.message ||
    exception?.message ||
    'Unable to retrieve storefront information.'
  )
}

function clearStorefrontData() {
  statistics.value = null

  storefronts.value = []

  categories.value = []

  pagination.value = defaultPagination()
}

/*
|--------------------------------------------------------------------------
| Last Updated
|--------------------------------------------------------------------------
*/

const lastUpdated = computed(() => {
  const value = statistics.value?.generated_at

  if (!value) return ''

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {
    return ''
  }

  return new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(date)
})

/*
|--------------------------------------------------------------------------
| Load Storefront Information
|--------------------------------------------------------------------------
*/

async function loadStorefronts({
  includeSummary = true,
} = {}) {

  if (disposed) return

  const currentRequest = ++requestVersion

  loading.value = true

  error.value = ''

  const needsSummary =
    includeSummary || statistics.value === null

  try {

    const requests = [
      marketplaceApi.storefronts(filters.value),
    ]

    if (needsSummary) {
      requests.push(
        marketplaceApi.storefrontStatistics(),
        marketplaceApi.storefrontCategories()
      )
    }

    const responses = await Promise.all(requests)

    if (
      disposed ||
      currentRequest !== requestVersion
    ) {
      return
    }

    const directory = unwrapResponse(responses[0])

    if (
      !Array.isArray(directory.storefronts) ||
      !directory.pagination
    ) {
      throw new Error(
        'Invalid storefront directory response.'
      )
    }

    if (needsSummary) {

      const summary = unwrapResponse(responses[1])

      const categoryOptions =
        unwrapResponse(responses[2])

      if (
        !summary ||
        typeof summary !== 'object' ||
        Array.isArray(summary) ||
        !Array.isArray(categoryOptions)
      ) {
        throw new Error(
          'Invalid storefront summary response.'
        )
      }

      statistics.value = summary

      categories.value = categoryOptions
    }

    storefronts.value = directory.storefronts

    pagination.value = directory.pagination

    /*
    |--------------------------------------------------------------------------
    | Correct Out-of-Range Pagination
    |--------------------------------------------------------------------------
    */

    const currentPage =
      Number(pagination.value.current_page || 1)

    const lastPage =
      Number(pagination.value.last_page || 1)

    if (currentPage > lastPage) {

      filters.value = {
        ...filters.value,
        page: lastPage,
      }

      await loadStorefronts({
        includeSummary: false,
      })
    }

  } catch (exception) {

    if (
      disposed ||
      currentRequest !== requestVersion
    ) {
      return
    }

    clearStorefrontData()

    error.value = getErrorMessage(exception)

  } finally {

    if (
      !disposed &&
      currentRequest === requestVersion
    ) {
      loading.value = false
    }
  }
}

/*
|--------------------------------------------------------------------------
| Filtering and Pagination
|--------------------------------------------------------------------------
*/

function applyFilters(values) {

  filters.value = {
    ...defaultFilters(),
    ...values,
    page: 1,
  }

  loadStorefronts({
    includeSummary: false,
  })
}

function resetFilters() {

  filters.value = defaultFilters()

  loadStorefronts({
    includeSummary: false,
  })
}

function changePage(page) {

  filters.value = {
    ...filters.value,
    page,
  }

  loadStorefronts({
    includeSummary: false,
  })
}

function refresh() {
  loadStorefronts({
    includeSummary: true,
  })
}

/*
|--------------------------------------------------------------------------
| Storefront Navigation
|--------------------------------------------------------------------------
*/

function createStorefront() {
  router.push({
    name: 'admin.marketplace.storefronts.create',
  })
}

function viewStorefront(id) {
  router.push({
    name: 'admin.marketplace.storefronts.show',
    params: { id },
  })
}

function editStorefront(id) {
  router.push({
    name: 'admin.marketplace.storefronts.edit',
    params: { id },
  })
}

/*
|--------------------------------------------------------------------------
| Component Lifecycle
|--------------------------------------------------------------------------
*/

onMounted(() => {
  loadStorefronts()
})

onBeforeUnmount(() => {
  disposed = true

  requestVersion++
})
</script>

<template>
  <main class="storefront-management">

    <!-- Page Header -->

    <header class="page-header">

      <div class="page-heading">

        <div class="section-label">
          <Store :size="15" />
          IVISION MARKETPLACE
        </div>

        <h1>Storefront Management</h1>

        <p>
          Manage, monitor and govern independent
          business storefronts across the
          IVISION marketplace.
        </p>

      </div>

      <div class="header-actions">

        <button
          type="button"
          class="button button-secondary"
          :disabled="loading"
          @click="refresh"
        >
          <RefreshCw
            :size="16"
            :class="{ spinning: loading }"
          />

          Refresh
        </button>

        <button
          v-if="!error && !loading"
          type="button"
          class="button button-primary"
          @click="createStorefront"
        >
          <Plus :size="17" />

          Create Storefront
        </button>

      </div>

    </header>

    <!-- Last Updated -->

    <div
      v-if="lastUpdated"
      class="last-updated"
    >
      <Clock :size="13" />

      Last updated: {{ lastUpdated }}
    </div>

    <!-- Error Handling -->

    <section
      v-if="error"
      class="error-panel"
      role="alert"
    >

      <AlertCircle :size="20" />

      <div class="error-content">

        <strong>
          Storefront information unavailable
        </strong>

        <p>{{ error }}</p>

      </div>

      <button
        type="button"
        class="retry-button"
        :disabled="loading"
        @click="refresh"
      >
        Try again
      </button>

    </section>

    <!-- Storefront Statistics -->

    <StorefrontStatCards
      :statistics="statistics"
      :loading="loading && statistics === null"
    />

    <div class="statistics-note">
      Statistics represent all registered
      storefronts and are independent of
      the directory filters.
    </div>

    <!-- Search and Filters -->

    <StorefrontFilters
      :filters="filters"
      :categories="categories"
      :loading="loading"
      @apply="applyFilters"
      @reset="resetFilters"
    />

    <!-- Storefront Directory -->

    <StorefrontTable
      v-if="!error"
      :storefronts="storefronts"
      :pagination="pagination"
      :loading="loading"
      @view="viewStorefront"
      @edit="editStorefront"
      @page-change="changePage"
    />

    <!-- Governance Notice -->

    <section class="governance-notice">

      <div class="governance-icon">
        <ShieldCheck :size="21" />
      </div>

      <div>

        <h3>Storefront Governance</h3>

        <p>
          Storefront creation, editing and lifecycle
          operations require administrative permissions.
          Successful administrative changes are recorded
          in Marketplace Activity.
        </p>

        <p>
          The main IVISION storefront is protected
          against suspension and rejection.
          Historical storefront records are retained.
        </p>

      </div>

    </section>

  </main>
</template>

<style scoped>
.storefront-management {
  display: flex;
  flex-direction: column;
  gap: 22px;
  min-width: 0;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 20px;
}

.page-heading {
  min-width: 0;
}

.section-label {
  display: flex;
  align-items: center;
  gap: 7px;
  margin-bottom: 9px;
  color: #64748b;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.2px;
}

.page-heading h1 {
  margin: 0 0 8px;
  color: #172033;
  font-size: 25px;
  font-weight: 650;
  letter-spacing: -0.6px;
}

.page-heading p {
  margin: 0;
  max-width: 650px;
  color: #64748b;
  font-size: 13px;
  line-height: 1.7;
}

.header-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
}

.button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 40px;
  padding: 10px 15px;
  border-radius: 7px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  white-space: nowrap;
}

.button-primary {
  border: 1px solid #172033;
  background: #172033;
  color: #ffffff;
}

.button-primary:hover {
  background: #334155;
}

.button-secondary {
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #334155;
}

.button-secondary:hover {
  background: #f8fafc;
}

.button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.last-updated {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: -10px;
  color: #64748b;
  font-size: 11px;
}

.statistics-note {
  margin-top: -10px;
  color: #64748b;
  font-size: 11px;
}

.error-panel {
  display: flex;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 12px;
  padding: 17px;
  border: 1px solid #fecaca;
  border-radius: 8px;
  background: #fef2f2;
  color: #b91c1c;
}

.error-content {
  flex: 1;
  min-width: 180px;
}

.error-content strong {
  font-size: 13px;
}

.error-content p {
  margin: 6px 0 0;
  font-size: 12px;
  line-height: 1.6;
}

.retry-button {
  padding: 7px 12px;
  border: 1px solid #fecaca;
  border-radius: 6px;
  background: #ffffff;
  color: #b91c1c;
  font-size: 12px;
  cursor: pointer;
}

.retry-button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.governance-notice {
  display: flex;
  align-items: flex-start;
  gap: 15px;
  padding: 20px;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  background: #ffffff;
}

.governance-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  width: 42px;
  height: 42px;
  border-radius: 8px;
  background: #f1f5f9;
  color: #475569;
}

.governance-notice h3 {
  margin: 0 0 7px;
  color: #334155;
  font-size: 13px;
  font-weight: 600;
}

.governance-notice p {
  margin: 0 0 6px;
  color: #64748b;
  font-size: 12px;
  line-height: 1.7;
}

.governance-notice p:last-child {
  margin-bottom: 0;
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

@media (max-width: 600px) {
  .page-heading h1 {
    font-size: 21px;
  }

  .header-actions {
    width: 100%;
  }

  .header-actions .button {
    flex: 1;
  }

  .storefront-management {
    gap: 16px;
  }
}
</style>
