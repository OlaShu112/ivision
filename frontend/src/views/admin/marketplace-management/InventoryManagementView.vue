<script setup>
import { ref, onMounted } from 'vue'
import { RefreshCw } from 'lucide-vue-next'

import { inventoryManagementApi } from
  '@/services/marketplace-management/inventoryManagementApi'

import InventoryStatCards from
  '@/components/admin/marketplace-management/InventoryStatCards.vue'

import InventoryFilters from
  '@/components/admin/marketplace-management/InventoryFilters.vue'

import InventoryTable from
  '@/components/admin/marketplace-management/InventoryTable.vue'

import InventoryStatusBadge from
  '@/components/admin/marketplace-management/InventoryStatusBadge.vue'

import '@/components/admin/marketplace-management/inventory-management.css'

const loading = ref(false)
const detailLoading = ref(false)
const error = ref('')
const statistics = ref({})
const records = ref([])
const storefronts = ref([])
const selected = ref(null)

const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0
})

function defaultFilters() {
  return {
    search: '',
    store_id: '',
    stock_status: '',
    sort_by: 'sku',
    sort_direction: 'asc',
    page: 1,
    per_page: 25
  }
}

const filters = ref(defaultFilters())

let generation = 0

function unwrap(response) {
  const body = response?.success === true
    ? response
    : response?.data

  if (body?.success !== true) {
    throw new Error('Invalid inventory response.')
  }

  return body.data
}

function message(exception) {
  return exception?.response?.data?.message ||
    exception?.message ||
    'Unable to load inventory.'
}

async function load() {
  const request = ++generation

  loading.value = true
  error.value = ''

  try {
    const [stats, options, directory] = await Promise.all([
      inventoryManagementApi.statistics(),
      inventoryManagementApi.options(),
      inventoryManagementApi.index({ ...filters.value })
    ])

    if (request !== generation) return

    statistics.value = unwrap(stats)
    storefronts.value = unwrap(options).storefronts || []

    const data = unwrap(directory)

    records.value = data.records || []
    pagination.value = data.pagination
  } catch (exception) {
    if (request === generation) {
      error.value = message(exception)
    }
  } finally {
    if (request === generation) {
      loading.value = false
    }
  }
}

function search() {
  filters.value.page = 1
  load()
}

function reset() {
  filters.value = defaultFilters()
  load()
}

function changePage(page) {
  if (page < 1 || page > pagination.value.last_page) {
    return
  }

  filters.value.page = page
  load()
}

function filterStock(status) {
  filters.value.stock_status = status
  search()
}

async function viewDetails(id) {
  if (detailLoading.value) return

  detailLoading.value = true
  error.value = ''

  try {
    selected.value = unwrap(
      await inventoryManagementApi.details(id)
    )
  } catch (exception) {
    error.value = message(exception)
  } finally {
    detailLoading.value = false
  }
}

onMounted(load)
</script>

<template>
  <section class="im-page">
    <header class="im-header">
      <div>
        <span class="im-eyebrow">
          IVISION CATALOGUE MANAGEMENT
        </span>

        <h1>Inventory Management</h1>

        <p>
          Monitor inventory, stock availability and
          product variants across marketplace storefronts.
        </p>
      </div>

      <button
        class="im-button"
        :disabled="loading"
        @click="load"
      >
        <RefreshCw :size="16" />
        Refresh
      </button>
    </header>

    <div v-if="error" class="im-error" role="alert">
      {{ error }}
    </div>

    <InventoryStatCards
      :statistics="statistics"
      :loading="loading"
    />

    <div class="im-actions">
      <button
        v-for="item in [
          { value: '', label: 'All Inventory' },
          { value: 'in_stock', label: 'In Stock' },
          { value: 'low_stock', label: 'Low Stock' },
          { value: 'out_of_stock', label: 'Out of Stock' }
        ]"
        :key="item.value"
        class="im-button"
        :class="{
          'im-primary': filters.stock_status === item.value
        }"
        :disabled="loading"
        @click="filterStock(item.value)"
      >
        {{ item.label }}
      </button>
    </div>

    <InventoryFilters
      v-model="filters"
      :storefronts="storefronts"
      :loading="loading"
      @search="search"
      @reset="reset"
    />

    <InventoryTable
      :records="records"
      :pagination="pagination"
      :loading="loading"
      @page="changePage"
      @details="viewDetails"
    />

    <div
      v-if="selected"
      class="im-overlay"
      @click.self="selected = null"
      @keydown.esc="selected = null"
    >
      <section
        class="im-dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="inventory-details-title"
      >
        <div class="im-section-header">
          <h2 id="inventory-details-title">
            Inventory Details
          </h2>

          <button
            class="im-button"
            @click="selected = null"
          >
            Close
          </button>
        </div>

        <h3>{{ selected.product_name }}</h3>

        <dl class="im-details">
          <dt>SKU</dt>
          <dd>{{ selected.sku }}</dd>

          <dt>Storefront</dt>
          <dd>{{ selected.storefront_name || 'Unassigned' }}</dd>

          <dt>Stock Quantity</dt>
          <dd>{{ selected.stock }}</dd>

          <dt>Low-stock Threshold</dt>
          <dd>{{ selected.low_stock_threshold }}</dd>

          <dt>Stock Status</dt>
          <dd>
            <InventoryStatusBadge
              :status="selected.stock_status"
            />
          </dd>

          <dt>Last Updated</dt>
          <dd>
            {{ selected.updated_at
              ? new Date(selected.updated_at).toLocaleString('en-GB')
              : 'Not available' }}
          </dd>
        </dl>
      </section>
    </div>
  </section>
</template>
