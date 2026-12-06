<script setup>
import StripeCommerceActions from './StripeCommerceActions.vue'

import CommerceCompletionActions from './CommerceCompletionActions.vue'

import CommerceRecordActions from './CommerceRecordActions.vue'

import { ref, computed, onMounted } from 'vue'
import {
  RefreshCw,
  Search,
  Eye,
  X,
  ChevronLeft,
  ChevronRight,
  Database,
} from 'lucide-vue-next'

import { api } from '@/api/http'
import '../commerce-management.css'

const props = defineProps({
  module: {
    type: String,
    required: true,
  },
  title: {
    type: String,
    required: true,
  },
  description: {
    type: String,
    required: true,
  },
  columns: {
    type: Array,
    required: true,
  },
  statuses: {
    type: Array,
    default: () => [],
  },
  searchable: {
    type: Boolean,
    default: true,
  },
})

const base = computed(
  () => `/admin/marketplace/commerce/${props.module}`
)

const loading = ref(false)
const detailLoading = ref(false)
const error = ref('')
const detailError = ref('')
const records = ref([])
const statistics = ref({})
const selectedRecord = ref(null)
const detailsOpen = ref(false)

const search = ref('')
const status = ref('')
const perPage = ref(25)

const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
  from: null,
  to: null,
})

let requestVersion = 0
let detailVersion = 0

function unwrap(response) {
  if (response?.success !== true) {
    throw new Error('Invalid Commerce Management response.')
  }

  return response.data
}

function humanise(value) {
  return String(value)
    .replaceAll('_', ' ')
    .replace(/\b\w/g, letter => letter.toUpperCase())
}

function formatValue(value, column = {}) {
  if (value === null || value === undefined || value === '') {
    return '—'
  }

  if (column.type === 'money') {
    return Number(value).toLocaleString('en-GB', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    })
  }

  if (column.type === 'date') {
    const date = new Date(value)

    return Number.isNaN(date.getTime())
      ? value
      : date.toLocaleString('en-GB')
  }

  if (column.type === 'boolean') {
    return Number(value) === 1 || value === true
      ? 'Enabled'
      : 'Disabled'
  }

  if (column.type === 'status') {
    return humanise(value)
  }

  if (typeof value === 'object') {
    return JSON.stringify(value, null, 2)
  }

  return value
}

function statusTone(value) {
  if ([
    'paid',
    'delivered',
    'succeeded',
    'approved',
    'completed',
    'received',
  ].includes(value)) {
    return 'success'
  }

  if ([
    'failed',
    'cancelled',
    'rejected',
  ].includes(value)) {
    return 'danger'
  }

  if ([
    'pending',
    'processing',
    'requested',
    'unpaid',
    'reconciliation_required',
  ].includes(value)) {
    return 'warning'
  }

  return 'neutral'
}

const statCards = computed(() => {
  const result = []

  Object.entries(statistics.value).forEach(([key, value]) => {
    if (key === 'generated_at') return

    if (key === 'status_counts' && value) {
      Object.entries(value).forEach(([name, count]) => {
        result.push({
          label: humanise(name),
          value: count,
        })
      })

      return
    }

    if (typeof value !== 'object' || value === null) {
      result.push({
        label: humanise(key),
        value: value ?? '—',
      })
    }
  })

  return result
})

async function load(page = 1) {
  const version = ++requestVersion

  loading.value = true
  error.value = ''

  try {
    const [directoryResponse, statisticsResponse] =
      await Promise.all([
        api(base.value, {
          params: {
            search: props.searchable ? search.value : '',
            status: status.value,
            page,
            per_page: perPage.value,
          },
        }),
        api(`${base.value}/statistics`),
      ])

    if (version !== requestVersion) return

    const directory = unwrap(directoryResponse)

    records.value = directory.records || []
    pagination.value = directory.pagination
    statistics.value = unwrap(statisticsResponse)

  } catch (exception) {
    if (version !== requestVersion) return

    error.value =
      exception?.message ||
      'Unable to load Commerce Management records.'

    records.value = []
    statistics.value = {}

  } finally {
    if (version === requestVersion) {
      loading.value = false
    }
  }
}

async function openDetails(id) {
  const version = ++detailVersion

  detailsOpen.value = true
  detailLoading.value = true
  detailError.value = ''
  selectedRecord.value = null

  try {
    const response = await api(`${base.value}/${id}`)

    if (version !== detailVersion) return

    selectedRecord.value = unwrap(response)

  } catch (exception) {
    if (version !== detailVersion) return

    detailError.value =
      exception?.message ||
      'Unable to retrieve record details.'

  } finally {
    if (version === detailVersion) {
      detailLoading.value = false
    }
  }
}

function closeDetails() {
  detailVersion++
  detailsOpen.value = false
  selectedRecord.value = null
  detailError.value = ''
  detailLoading.value = false
}

function resetFilters() {
  search.value = ''
  status.value = ''
  perPage.value = 25

  load(1)
}

onMounted(() => load())
</script>

<template>
  <section class="cm-page">

    <header class="cm-header">
      <div>
        <div class="cm-eyebrow">
          IVISION COMMERCE MANAGEMENT
        </div>

        <h2>{{ title }}</h2>

        <p>{{ description }}</p>
      </div>

      <button
        class="cm-button"
        :disabled="loading"
        @click="load(pagination.current_page)"
      >
        <RefreshCw :size="16" />
        Refresh
      </button>
    </header>

    <div v-if="error" class="cm-error" role="alert">
      {{ error }}
    </div>


    <CommerceCompletionActions
      v-if="module === 'promotions'"
      :module="module"
      @updated="load(1)"
    />

    <div class="cm-statistics">
      <article
        v-for="card in statCards"
        :key="card.label"
        class="cm-stat-card"
      >
        <span>{{ card.label }}</span>

        <strong>{{ card.value }}</strong>
      </article>
    </div>

    <section class="cm-card">

      <form
        class="cm-toolbar"
        @submit.prevent="load(1)"
      >
        <div
          v-if="searchable"
          class="cm-search"
        >
          <Search :size="17" />

          <input
            v-model="search"
            aria-label="Search records"
            placeholder="Search records..."
          />
        </div>

        <select
          v-if="statuses.length"
          v-model="status"
          aria-label="Filter by status"
        >
          <option value="">All statuses</option>

          <option
            v-for="item in statuses"
            :key="item"
            :value="item"
          >
            {{ humanise(item) }}
          </option>
        </select>

        <select
          v-model.number="perPage"
          aria-label="Records per page"
        >
          <option :value="25">25 records</option>
          <option :value="50">50 records</option>
          <option :value="100">100 records</option>
        </select>

        <button
          class="cm-button cm-primary"
          :disabled="loading"
          type="submit"
        >
          Apply Filters
        </button>

        <button
          class="cm-button"
          type="button"
          :disabled="loading"
          @click="resetFilters"
        >
          Reset
        </button>
      </form>

      <div
        v-if="loading"
        class="cm-empty"
        role="status"
      >
        Loading {{ title.toLowerCase() }}...
      </div>

      <div
        v-else-if="error"
        class="cm-empty"
      >
        Records could not be retrieved.
      </div>

      <div
        v-else-if="!records.length"
        class="cm-empty"
      >
        <Database :size="32" />

        <h3>No records found</h3>

        <p>No records match the current filters.</p>
      </div>

      <div v-else class="cm-table-wrapper">
        <table class="cm-table">
          <thead>
            <tr>
              <th
                v-for="column in columns"
                :key="column.key"
              >
                {{ column.label }}
              </th>

              <th>Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="record in records"
              :key="record.id"
            >
              <td
                v-for="column in columns"
                :key="column.key"
              >
                <span
                  v-if="column.type === 'status'"
                  class="cm-badge"
                  :class="statusTone(record[column.key])"
                >
                  {{ formatValue(record[column.key], column) }}
                </span>

                <span v-else>
                  {{ formatValue(record[column.key], column) }}
                </span>
              </td>

              <td>
                <button
                  class="cm-button cm-small"
                  @click="openDetails(record.id)"
                >
                  <Eye :size="15" />
                  View
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <footer
        v-if="!error"
        class="cm-pagination"
      >
        <span>
          Showing {{ pagination.from || 0 }}
          to {{ pagination.to || 0 }}
          of {{ pagination.total }} records
        </span>

        <div class="cm-actions">
          <button
            class="cm-button cm-small"
            :disabled="loading || pagination.current_page <= 1"
            @click="load(pagination.current_page - 1)"
          >
            <ChevronLeft :size="16" />
            Previous
          </button>

          <span>
            {{ pagination.current_page }}
            / {{ pagination.last_page }}
          </span>

          <button
            class="cm-button cm-small"
            :disabled="loading ||
              pagination.current_page >= pagination.last_page"
            @click="load(pagination.current_page + 1)"
          >
            Next
            <ChevronRight :size="16" />
          </button>
        </div>
      </footer>

    </section>

    <section
      v-if="detailsOpen"
      class="cm-card cm-details"
      aria-label="Record details"
    >
      <header class="cm-header">
        <h3>Record Details</h3>

        <button
          class="cm-button"
          aria-label="Close details"
          @click="closeDetails"
        >
          <X :size="18" />
          Close
        </button>
      </header>

      <div v-if="detailLoading" class="cm-empty">
        Loading details...
      </div>

      <div v-else-if="detailError" class="cm-error">
        {{ detailError }}
      </div>

      <template v-else-if="selectedRecord">
        <div class="cm-detail-grid">
          <div
            v-for="(value, key) in selectedRecord"
            v-show="key !== 'items'"
            :key="key"
            class="cm-detail-field"
          >
            <span>{{ humanise(key) }}</span>

            <strong>
              {{ formatValue(
                value,
                columns.find(column => column.key === key)
              ) }}
            </strong>
          </div>
        </div>


        <CommerceRecordActions
          :module="module"
          :record="selectedRecord"
          @updated="id => {
            openDetails(id)
            load(pagination.current_page)
          }"
        />


        <CommerceCompletionActions
          :key="`${module}-${selectedRecord.id}`"
          :module="module"
          :record="selectedRecord"
          @updated="id => {
            openDetails(id)
            load(pagination.current_page)
          }"
        />


        <StripeCommerceActions
          :key="`stripe-${module}-${selectedRecord.id}`"
          :module="module"
          :record="selectedRecord"
          @updated="id => {
            openDetails(id)
            load(pagination.current_page)
          }"
        />

        <template v-if="selectedRecord.items">
          <h3>Order Items</h3>

          <div class="cm-table-wrapper">
            <table class="cm-table">
              <thead>
                <tr>
                  <th>Product</th>
                  <th>Variant</th>
                  <th>Quantity</th>
                  <th>Unit Price</th>
                  <th>Line Total</th>
                </tr>
              </thead>

              <tbody>
                <tr
                  v-for="item in selectedRecord.items"
                  :key="item.id"
                >
                  <td>{{ item.name }}</td>
                  <td>{{ item.variant_label || '—' }}</td>
                  <td>{{ item.quantity }}</td>
                  <td>{{ item.unit_price }}</td>
                  <td>{{ item.line_total }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>
      </template>
    </section>

  </section>
</template>
