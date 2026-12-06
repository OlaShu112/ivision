<script setup>
import {
  ref,
  computed,
  watch,
  onBeforeUnmount
} from 'vue'

import {
  RefreshCw,
  Search,
  Eye,
  X,
  ChevronLeft,
  ChevronRight,
  Database,
  AlertCircle
} from 'lucide-vue-next'

import { financeApi } from '@/services/financeApi'

import FinanceCrudActions from '@/components/admin/finance/FinanceCrudActions.vue'

import {
  formatMoney,
  formatDate,
  humanise,
  financeError,
  currentMonthStart,
  localDate
} from '@/utils/finance'

const props = defineProps({
  resource: {
    type: String,
    required: true
  }
})

const resources = {
  transactions: {
    title: 'Transaction Management',
    description: 'Monitor platform financial transactions and cash movements.',
    method: 'transactions',
    detail: 'transaction',
    columns: [
      'reference',
      'type',
      'direction',
      'amount_minor',
      'currency',
      'status',
      'occurred_at'
    ]
  },

  invoices: {
    title: 'Invoice Management',
    description: 'Monitor platform invoices and outstanding balances.',
    method: 'invoices',
    detail: 'invoice',
    columns: [
      'id',
      'invoice_number',
      'store_id',
      'currency',
      'total_minor',
      'amount_due_minor',
      'status',
      'created_at'
    ]
  },

  payments: {
    title: 'Payment Management',
    description: 'Monitor subscription payments and payment processing.',
    method: 'payments',
    detail: 'payment',
    columns: [
      'reference',
      'provider',
      'amount_minor',
      'currency',
      'status',
      'created_at'
    ]
  },

  expenses: {
    title: 'Expense Management',
    description: 'Monitor platform expenditure and operating costs.',
    method: 'expenses',
    columns: [
      'reference',
      'title',
      'supplier',
      'total_minor',
      'currency',
      'status',
      'created_at'
    ]
  },

  'credit-notes': {
    title: 'Credit Note Management',
    description: 'Monitor financial credits and invoice adjustments.',
    method: 'creditNotes',
    detail: 'creditNote',
    columns: [
      'id',
      'credit_note_number',
      'platform_invoice_id',
      'amount_minor',
      'status',
      'created_at'
    ]
  },

  'tax-rates': {
    title: 'Tax Management',
    description: 'Review configured tax rates and taxation rules.',
    method: 'taxRates',
    unfiltered: true,
    columns: [
      'name',
      'country',
      'percentage',
      'is_active'
    ]
  },

  reconciliation: {
    title: 'Financial Reconciliation',
    description: 'Review financial records and reconciliation exceptions.',
    method: 'reconciliation',
    summary: true
  },

  reports: {
    title: 'Financial Reports',
    description: 'Analyse platform financial performance.',
    method: 'reports',
    summary: true
  }
}

const configuration = computed(
  () => resources[props.resource]
)

const loading = ref(false)
const error = ref('')
const records = ref([])
const summary = ref(null)
const selectedRecord = ref(null)
const detailLoading = ref(false)
const detailError = ref('')
const detailsOpen = ref(false)

const filters = ref({
  currency: 'gbp',
  q: '',
  status: '',
  from: '',
  to: '',
  per_page: 25
})

const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0
})

let requestVersion = 0
let detailVersion = 0

const columns = computed(() => {
  const configured = configuration.value?.columns ?? []

  if (!records.value.length) {
    return configured
  }

  return configured.filter(
    field => records.value.some(
      record => Object.hasOwn(record, field)
    )
  )
})

const statusOptions = [
  'draft',
  'pending',
  'issued',
  'paid',
  'approved',
  'rejected',
  'completed',
  'succeeded',
  'failed',
  'cancelled',
  'void'
]

function formatValue(field, value, record = {}) {
  if (value === null || value === undefined) {
    return '—'
  }

  if (field.endsWith('_minor')) {
    return formatMoney(
      value,
      record.currency || filters.value.currency
    )
  }

  if (field === 'currency') {
    return String(value).toUpperCase()
  }

  if (
    field.endsWith('_at') ||
    field.endsWith('_date') ||
    field === 'date'
  ) {
    return formatDate(value)
  }

  if (typeof value === 'boolean') {
    return value ? 'Yes' : 'No'
  }

  if (typeof value === 'object') {
    return JSON.stringify(value, null, 2)
  }

  if (
    ['status', 'type', 'direction'].includes(field)
  ) {
    return humanise(value)
  }

  return String(value)
}

function fieldLabel(field) {
  return humanise(
    field.replace(/_minor$/, '')
  )
}

async function load(page = 1) {
  const version = ++requestVersion
  const config = configuration.value

  loading.value = true
  error.value = ''
  records.value = []
  summary.value = null

  pagination.value = {
    current_page: 1,
    last_page: 1,
    total: 0
  }

  try {
    if (!config) {
      throw new Error('Unknown Finance resource.')
    }

    let params = {
      currency: filters.value.currency,
      livemode: 1
    }

    if (!config.summary && !config.unfiltered) {
      params = {
        ...params,
        q: filters.value.q || undefined,
        status: filters.value.status || undefined,
        from: filters.value.from || undefined,
        to: filters.value.to || undefined,
        per_page: filters.value.per_page,
        page
      }
    }

    if (props.resource === 'reports') {
      params.from = filters.value.from
      params.to = filters.value.to
    }

    const response = await financeApi[config.method](
      params
    )

    if (version !== requestVersion) return

    if (config.summary) {
      summary.value = response?.data ?? response
      return
    }

    const data = response?.data ?? response

    if (Array.isArray(data)) {
      records.value = data

      pagination.value = {
        current_page: response.current_page ?? 1,
        last_page: response.last_page ?? 1,
        total: response.total ?? data.length
      }

    } else if (Array.isArray(data?.data)) {
      records.value = data.data

      pagination.value = {
        current_page: data.current_page ?? 1,
        last_page: data.last_page ?? 1,
        total: data.total ?? data.data.length
      }

    } else {
      throw new Error(
        'Unexpected financial API response.'
      )
    }

  } catch (exception) {
    if (version !== requestVersion) return

    error.value = financeError(exception)

  } finally {
    if (version === requestVersion) {
      loading.value = false
    }
  }
}

async function openDetails(record) {
  const version = ++detailVersion

  selectedRecord.value = null
  detailsOpen.value = true
  detailLoading.value = true
  detailError.value = ''

  try {
    const method = configuration.value.detail

    const response = method
      ? await financeApi[method](record.id)
      : record

    if (version !== detailVersion) return

    selectedRecord.value = response?.data ?? response

  } catch (exception) {
    if (version === detailVersion) {
      detailError.value = financeError(exception)
    }
  } finally {
    if (version === detailVersion) {
      detailLoading.value = false
    }
  }
}

async function handleFinancialChange() {
  closeDetails()
  await load(pagination.value.current_page)
}

function closeDetails() {
  detailVersion++
  detailsOpen.value = false
  selectedRecord.value = null
  detailLoading.value = false
  detailError.value = ''
}

function resetFilters() {
  filters.value = {
    currency: 'gbp',
    q: '',
    status: '',
    from: props.resource === 'reports'
      ? currentMonthStart()
      : '',
    to: props.resource === 'reports'
      ? localDate()
      : '',
    per_page: 25
  }

  load()
}

const visibleDetails = computed(() => {
  const allowed = new Set([
    ...(configuration.value?.columns ?? []),
    'id',
    'reference',
    'subtotal_minor',
    'tax_minor',
    'total_minor',
    'paid_amount_minor',
    'due_date',
    'issued_at',
    'paid_at',
    'updated_at',
    'description',
    'currency',
    'livemode'
  ])

  return Object.entries(selectedRecord.value ?? {})
    .filter(([field]) => allowed.has(field))
})

watch(
  () => props.resource,
  () => {
    closeDetails()
    resetFilters()
  },
  { immediate: true }
)

onBeforeUnmount(() => {
  requestVersion++
  detailVersion++
})
</script>

<template>
  <div
    v-if="configuration"
    class="finance-resource"
  >

    <div class="finance-page-heading">
      <div>
        <h2>{{ configuration.title }}</h2>
        <p>{{ configuration.description }}</p>
      </div>

      <button
        class="finance-button"
        :disabled="loading"
        @click="load(pagination.current_page)"
      >
        <RefreshCw
          :size="17"
          :class="{ 'finance-spin': loading }"
        />
        Refresh
      </button>
    </div>

    <FinanceCrudActions
      :resource="resource"
      :currency="filters.currency"
      @changed="load(1)"
    />

    <form
      v-if="!configuration.unfiltered"
      class="finance-filter-panel"
      @submit.prevent="load()"
    >

      <label v-if="!configuration.summary">
        Search
        <input
          v-model="filters.q"
          placeholder="Search records"
        />
      </label>

      <label v-if="!configuration.summary">
        Status
        <select v-model="filters.status">
          <option value="">All statuses</option>
          <option
            v-for="status in statusOptions"
            :key="status"
            :value="status"
          >
            {{ humanise(status) }}
          </option>
        </select>
      </label>

      <label>
        Currency
        <select v-model="filters.currency">
          <option value="gbp">GBP</option>
          <option value="usd">USD</option>
          <option value="eur">EUR</option>
          <option value="ngn">NGN</option>
        </select>
      </label>

      <template v-if="resource !== 'reconciliation'">
        <label>
          From date
          <input
            v-model="filters.from"
            type="date"
          />
        </label>

        <label>
          To date
          <input
            v-model="filters.to"
            type="date"
            :min="filters.from || undefined"
          />
        </label>
      </template>

      <button
        class="finance-button finance-button-primary"
        :disabled="loading"
      >
        <Search :size="16" />
        Apply filters
      </button>

      <button
        type="button"
        class="finance-button"
        :disabled="loading"
        @click="resetFilters"
      >
        Reset
      </button>

    </form>

    <div v-if="error" class="finance-error">
      <AlertCircle :size="20" />
      {{ error }}
    </div>

    <div
      v-else-if="loading"
      class="finance-loading"
    >
      <RefreshCw
        :size="24"
        class="finance-spin"
      />
      Loading financial records...
    </div>

    <template v-else-if="configuration.summary">

      <section
        v-for="(value, field) in summary"
        :key="field"
        class="finance-panel finance-resource-summary"
      >
        <h3>{{ fieldLabel(field) }}</h3>

        <div
          v-if="value && typeof value === 'object' && !Array.isArray(value)"
          class="finance-summary-list"
        >
          <div
            v-for="(item, key) in value"
            :key="key"
          >
            <span>{{ fieldLabel(key) }}</span>
            <strong>
              {{ formatValue(key, item, value) }}
            </strong>
          </div>
        </div>

        <div
          v-else-if="Array.isArray(value)"
          class="finance-table-wrapper"
        >
          <table
            v-if="value.length && typeof value[0] === 'object'"
            class="finance-table"
          >
            <thead>
              <tr>
                <th
                  v-for="key in Object.keys(value[0])"
                  :key="key"
                >
                  {{ fieldLabel(key) }}
                </th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="(item, index) in value"
                :key="index"
              >
                <td
                  v-for="key in Object.keys(value[0])"
                  :key="key"
                >
                  {{ formatValue(key, item[key], item) }}
                </td>
              </tr>
            </tbody>
          </table>

          <p v-else>No records available.</p>
        </div>

        <p v-else>
          {{ formatValue(field, value) }}
        </p>
      </section>

    </template>

    <section v-else class="finance-panel">

      <div class="finance-panel-heading">
        <div>
          <h3>Financial records</h3>
          <p>{{ pagination.total }} records</p>
        </div>
      </div>

      <div
        v-if="!records.length"
        class="finance-empty-state"
      >
        <Database :size="36" />
        <strong>No financial records found</strong>
        <p>No records match the selected filters.</p>
      </div>

      <div v-else class="finance-table-wrapper">
        <table class="finance-table">

          <thead>
            <tr>
              <th
                v-for="field in columns"
                :key="field"
              >
                {{ fieldLabel(field) }}
              </th>
              <th>Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="(record, index) in records"
              :key="record.id ?? index"
            >
              <td
                v-for="field in columns"
                :key="field"
              >
                <span
                  :class="{
                    'finance-status-badge':
                      field === 'status'
                  }"
                >
                  {{ formatValue(
                    field,
                    record[field],
                    record
                  ) }}
                </span>
              </td>

              <td>
                <button
                  class="finance-button"
                  @click="openDetails(record)"
                >
                  <Eye :size="16" />
                  View
                </button>
              </td>
            </tr>
          </tbody>

        </table>
      </div>

      <div class="finance-resource-pagination">

        <button
          class="finance-button"
          :disabled="pagination.current_page <= 1"
          @click="load(pagination.current_page - 1)"
        >
          <ChevronLeft :size="17" />
          Previous
        </button>

        <span>
          Page {{ pagination.current_page }}
          of {{ pagination.last_page }}
        </span>

        <button
          class="finance-button"
          :disabled="pagination.current_page >= pagination.last_page"
          @click="load(pagination.current_page + 1)"
        >
          Next
          <ChevronRight :size="17" />
        </button>

      </div>

    </section>

    <Teleport to="body">

      <div
        v-if="detailsOpen"
        class="finance-detail-overlay"
        @click.self="closeDetails"
        @keydown.esc="closeDetails"
      >

        <section
          class="finance-detail-panel"
          role="dialog"
          aria-modal="true"
          aria-label="Financial record details"
        >

          <div class="finance-page-heading">
            <div>
              <h2>Financial record details</h2>
              <p>{{ configuration.title }}</p>
            </div>

            <button
              class="finance-button"
              aria-label="Close details"
              @click="closeDetails"
            >
              <X :size="20" />
            </button>
          </div>

          <div
            v-if="detailLoading"
            class="finance-loading"
          >
            Loading record...
          </div>

          <div
            v-else-if="detailError"
            class="finance-error"
          >
            {{ detailError }}
          </div>

          <div
            v-else
            class="finance-detail-grid"
          >
            <div
              v-for="[field, value] in visibleDetails"
              :key="field"
              class="finance-detail-item"
            >
              <span>{{ fieldLabel(field) }}</span>
              <strong>
                {{ formatValue(
                  field,
                  value,
                  selectedRecord
                ) }}
              </strong>
            </div>
          </div>

          <FinanceCrudActions
            v-if="selectedRecord && !detailLoading && !detailError"
            :resource="resource"
            :record="selectedRecord"
            :currency="filters.currency"
            @changed="handleFinancialChange"
          />

        </section>

      </div>

    </Teleport>

  </div>
</template>
