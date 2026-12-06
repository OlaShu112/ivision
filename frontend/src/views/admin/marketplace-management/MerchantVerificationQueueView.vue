<script setup>
import {
  ref,
  reactive,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import { useRouter } from 'vue-router'

import {
  ClipboardList,
  Clock,
  ShieldCheck,
  ShieldX,
  Ban,
  CalendarDays,
  RefreshCw,
  Search,
  RotateCcw,
  Eye,
  ChevronLeft,
  ChevronRight,
} from 'lucide-vue-next'

import queueApi from
  '@/services/marketplace-management/merchantVerificationQueueApi'

import MarketplaceStatCard from
  '@/components/admin/marketplace-management/MarketplaceStatCard.vue'

import
  '@/components/admin/marketplace-management/merchant-management.css'

const router = useRouter()

const statistics = ref(null)
const applications = ref([])
const pagination = ref({})
const loading = ref(false)
const error = ref('')
const lastUpdated = ref(null)

let generation = 0
let disposed = false

function defaults() {
  return {
    search: '',
    status: 'pending',
    date_from: '',
    date_to: '',
    sort_direction: 'asc',
    per_page: 25,
    page: 1,
  }
}

const filters = reactive(defaults())
const appliedFilters = ref(defaults())

const cards = computed(() => [
  {
    title: 'Total Applications',
    value: statistics.value?.total_applications,
    description: 'All recorded verification applications',
    icon: ClipboardList,
  },
  {
    title: 'Pending Reviews',
    value: statistics.value?.pending_applications,
    description: 'Awaiting administrative review',
    icon: Clock,
  },
  {
    title: 'Approved Applications',
    value: statistics.value?.approved_applications,
    description: 'Successful verification decisions',
    icon: ShieldCheck,
  },
  {
    title: 'Rejected Applications',
    value: statistics.value?.rejected_applications,
    description: 'Unsuccessful verification decisions',
    icon: ShieldX,
  },
  {
    title: 'Cancelled Applications',
    value: statistics.value?.cancelled_applications,
    description: 'Recorded cancelled applications',
    icon: Ban,
  },
  {
    title: 'Submitted Today',
    value: statistics.value?.submitted_today,
    description: 'New applications received today',
    icon: CalendarDays,
  },
])

function unwrap(response) {
  const payload = response?.success === true
    ? response
    : response?.data

  if (payload?.success !== true || payload.data == null) {
    throw new Error('Invalid verification queue response.')
  }

  return payload.data
}

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? '—'
    : date.toLocaleString('en-GB')
}

function label(value) {
  return String(value || 'Unknown')
    .replace(/_/g, ' ')
    .replace(/^./, character => character.toUpperCase())
}

async function load() {
  const current = ++generation

  loading.value = true
  error.value = ''

  try {
    const responses = await Promise.all([
      queueApi.statistics(),
      queueApi.index(appliedFilters.value),
    ])

    const [stats, queue] = responses.map(unwrap)

    if (disposed || current !== generation) return

    if (
      !Array.isArray(queue.applications) ||
      !queue.pagination
    ) {
      throw new Error('Unexpected verification queue structure.')
    }

    statistics.value = stats
    applications.value = queue.applications
    pagination.value = queue.pagination

    lastUpdated.value = new Date()

  } catch (exception) {
    if (disposed || current !== generation) return

    statistics.value = null
    applications.value = []
    pagination.value = {}
    lastUpdated.value = null

    error.value =
      exception?.response?.data?.message ||
      exception?.message ||
      'Unable to retrieve the verification queue.'

  } finally {
    if (!disposed && current === generation) {
      loading.value = false
    }
  }
}

function applyFilters() {
  appliedFilters.value = {
    ...filters,
    search: filters.search.trim(),
    page: 1,
  }

  load()
}

function resetFilters() {
  Object.assign(filters, defaults())

  applyFilters()
}

function changePage(page) {
  appliedFilters.value = {
    ...appliedFilters.value,
    page,
  }

  load()
}

function reviewApplication(application) {
  router.push({
    name: 'admin.marketplace.merchants.verification',

    params: {
      id: application.merchant_id,
    },

    query: {
      application: application.id,
    },
  })
}

onMounted(load)

onBeforeUnmount(() => {
  disposed = true
  generation++
})
</script>

<template>
  <main class="merchant-page">

    <header class="mm-header">
      <div>
        <div class="mm-eyebrow">
          IVISION MARKETPLACE COMPLIANCE
        </div>

        <h1>Merchant Verification Queue</h1>

        <p>
          Monitor, investigate and review merchant
          verification applications across the platform.
        </p>
      </div>

      <button
        class="mm-button"
        :disabled="loading"
        @click="load"
      >
        <RefreshCw :size="15" />

        {{ loading ? 'Refreshing...' : 'Refresh' }}
      </button>
    </header>

    <div v-if="error" class="mm-error">
      <strong>Verification queue unavailable</strong>
      <div>{{ error }}</div>
    </div>

    <div class="queue-statistics">
      <MarketplaceStatCard
        v-for="card in cards"
        :key="card.title"
        v-bind="card"
        :loading="loading"
      />
    </div>

    <section class="mm-card">
      <h2>Search and Filter Applications</h2>

      <p>
        Pending applications are displayed oldest
        first by default.
      </p>

      <form @submit.prevent="applyFilters">

        <fieldset
          class="mm-filters"
          :disabled="loading"
        >

          <div class="mm-field">
            <label for="queue-search">Search</label>

            <input
              id="queue-search"
              v-model="filters.search"
              maxlength="150"
              placeholder="Merchant, business or reference"
            />
          </div>

          <div class="mm-field">
            <label for="queue-status">
              Application Status
            </label>

            <select
              id="queue-status"
              v-model="filters.status"
            >
              <option value="">All applications</option>
              <option value="pending">Pending review</option>
              <option value="approved">Approved</option>
              <option value="rejected">Rejected</option>
              <option value="cancelled">Cancelled</option>
            </select>
          </div>

          <div class="mm-field">
            <label for="queue-from">
              Submitted From
            </label>

            <input
              id="queue-from"
              v-model="filters.date_from"
              type="date"
              :max="filters.date_to || undefined"
            />
          </div>

          <div class="mm-field">
            <label for="queue-to">
              Submitted To
            </label>

            <input
              id="queue-to"
              v-model="filters.date_to"
              type="date"
              :min="filters.date_from || undefined"
            />
          </div>

          <div class="mm-field">
            <label for="queue-order">Sort Order</label>

            <select
              id="queue-order"
              v-model="filters.sort_direction"
            >
              <option value="asc">Oldest first</option>
              <option value="desc">Newest first</option>
            </select>
          </div>

          <div class="mm-field">
            <label for="queue-size">Results per Page</label>

            <select
              id="queue-size"
              v-model.number="filters.per_page"
            >
              <option :value="10">10 results</option>
              <option :value="25">25 results</option>
              <option :value="50">50 results</option>
              <option :value="100">100 results</option>
            </select>
          </div>

        </fieldset>

        <div class="mm-actions">
          <button
            class="mm-button mm-button--primary"
            type="submit"
            :disabled="loading"
          >
            <Search :size="15" />
            Apply Filters
          </button>

          <button
            class="mm-button"
            type="button"
            :disabled="loading"
            @click="resetFilters"
          >
            <RotateCcw :size="15" />
            Reset Filters
          </button>
        </div>

      </form>
    </section>

    <section v-if="!error" class="mm-card">

      <header class="mm-header">
        <div>
          <h2>Verification Applications</h2>

          <p>
            Review independent merchant applications
            and administrative decisions.
          </p>
        </div>

        <strong>
          {{ pagination.total ?? 0 }} applications
        </strong>
      </header>

      <div v-if="loading" class="mm-empty">
        Loading verification applications...
      </div>

      <div
        v-else-if="!applications.length"
        class="mm-empty"
      >
        <ClipboardList :size="40" />

        <h2>No matching applications</h2>

        <p>
          There are no verification applications
          matching the selected filters.
        </p>
      </div>

      <div v-else class="mm-table-wrap">

        <table class="mm-table">
          <thead>
            <tr>
              <th>Application</th>
              <th>Merchant</th>
              <th>Business</th>
              <th>Status</th>
              <th>Submitted</th>
              <th>Submitted By</th>
              <th>Reviewed By</th>
              <th>Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="application in applications"
              :key="application.id"
            >
              <td>
                <strong>{{ application.reference }}</strong>

                <span class="mm-secondary">
                  #{{ application.id }}
                </span>
              </td>

              <td>
                <strong>{{ application.merchant_name }}</strong>

                <span class="mm-secondary">
                  {{ application.merchant_reference }}
                </span>
              </td>

              <td>
                {{ application.business_name }}

                <span class="mm-secondary">
                  {{ label(application.storefront_status) }}
                </span>
              </td>

              <td>
                <span
                  class="queue-status"
                  :class="`queue-status--${application.status}`"
                >
                  {{ label(application.status) }}
                </span>
              </td>

              <td>
                {{ formatDate(application.submitted_at) }}
              </td>

              <td>
                {{ application.submitted_by_name || '—' }}
              </td>

              <td>
                {{ application.reviewed_by_name || '—' }}
              </td>

              <td>
                <button
                  class="mm-button"
                  @click="reviewApplication(application)"
                >
                  <Eye :size="14" />
                  Review
                </button>
              </td>
            </tr>
          </tbody>
        </table>

      </div>

      <div
        v-if="pagination.total > 0"
        class="mm-pagination"
      >
        <p>
          Showing {{ pagination.from ?? 0 }}
          to {{ pagination.to ?? 0 }}
          of {{ pagination.total }} applications
        </p>

        <div class="mm-actions">
          <button
            class="mm-button"
            :disabled="loading || pagination.current_page <= 1"
            @click="changePage(pagination.current_page - 1)"
          >
            <ChevronLeft :size="14" />
            Previous
          </button>

          <p>
            Page {{ pagination.current_page }}
            of {{ pagination.last_page }}
          </p>

          <button
            class="mm-button"
            :disabled="
              loading ||
              pagination.current_page >= pagination.last_page
            "
            @click="changePage(pagination.current_page + 1)"
          >
            Next
            <ChevronRight :size="14" />
          </button>
        </div>
      </div>

    </section>

    <div class="mm-notice">
      Verification decisions must be made through the
      individual merchant verification workspace.
      Administrative permissions and separation of
      duties remain enforced by Laravel.
    </div>

    <p v-if="lastUpdated">
      Last successful refresh:
      {{ lastUpdated.toLocaleString('en-GB') }}
    </p>

  </main>
</template>

<style scoped>
.queue-statistics {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18px;
}

.queue-status {
  display: inline-flex;
  padding: 6px 11px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 650;
  background: #f1f5f9;
  color: #475569;
}

.queue-status--pending {
  background: #fffbeb;
  color: #92400e;
}

.queue-status--approved {
  background: #ecfdf5;
  color: #047857;
}

.queue-status--rejected {
  background: #fef2f2;
  color: #b91c1c;
}

@media (max-width: 1000px) {
  .queue-statistics {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .queue-statistics {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
