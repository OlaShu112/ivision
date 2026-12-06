<script setup>
import { ref, reactive, onMounted } from 'vue'
import { RefreshCw, Search } from 'lucide-vue-next'

import { inventoryMovementApi } from
  '@/services/marketplace-management/inventoryMovementApi'

import '@/components/admin/marketplace-management/catalogue-directory.css'

const records = ref([])
const loading = ref(false)
const error = ref('')
const selected = ref(null)

const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
})

const filters = reactive({
  product_variant_id: '',
  type: '',
  date_from: '',
  date_to: '',
  page: 1,
  per_page: 25,
})

function formatType(value) {
  return String(value || 'Unknown')
    .replaceAll('_', ' ')
    .replace(/\b\w/g, letter => letter.toUpperCase())
}

function formatDate(value) {
  return value
    ? new Date(value).toLocaleString('en-GB')
    : '—'
}

async function load() {
  loading.value = true
  error.value = ''

  try {
    const response = await inventoryMovementApi.index(filters)

    const body = response?.success === true
      ? response
      : response?.data

    if (body?.success !== true) {
      throw new Error(body?.message || 'Invalid API response.')
    }

    records.value = body.data.records || []
    pagination.value = body.data.pagination

  } catch (exception) {
    error.value =
      exception?.response?.data?.message
      || exception.message
  } finally {
    loading.value = false
  }
}

function search() {
  filters.page = 1
  load()
}

function changePage(page) {
  filters.page = page
  load()
}

onMounted(load)
</script>

<template>
  <section class="cd-page">

    <header class="cd-header">

      <div>
        <div class="cd-eyebrow">
          IVISION INVENTORY MANAGEMENT
        </div>

        <h1>Inventory Movement History</h1>

        <p>
          Review recorded stock movements, adjustments,
          transaction references and administrative activity.
        </p>
      </div>

      <button
        class="cd-button"
        :disabled="loading"
        @click="load"
      >
        <RefreshCw :size="15" />
        Refresh
      </button>

    </header>

    <div v-if="error" class="cd-error" role="alert">
      {{ error }}
    </div>

    <div class="cd-notice">
      This directory displays recorded inventory movements.
      Historical checkout and cancellation activity may not
      yet be represented in the movement ledger.
    </div>

    <article class="cd-card">

      <h2>Movement Directory</h2>

      <form class="cd-toolbar" @submit.prevent="search">

        <input
          v-model="filters.product_variant_id"
          type="number"
          min="1"
          placeholder="Variant ID"
          aria-label="Variant ID"
        />

        <select v-model="filters.type" aria-label="Movement type">
          <option value="">All Movement Types</option>
          <option value="stock_received">Stock Received</option>
          <option value="stock_correction">Stock Correction</option>
          <option value="damaged_goods">Damaged Goods</option>
          <option value="lost_stock">Lost Stock</option>
          <option value="returned_stock">Returned Stock</option>
          <option value="opening_stock">Opening Stock</option>
          <option value="manual_adjustment">Manual Adjustment</option>
        </select>

        <label class="cd-field">
          From
          <input v-model="filters.date_from" type="date" />
        </label>

        <label class="cd-field">
          To
          <input
            v-model="filters.date_to"
            type="date"
            :min="filters.date_from || undefined"
          />
        </label>

        <button class="cd-button" :disabled="loading">
          <Search :size="15" />
          Search
        </button>

      </form>

      <div v-if="loading" class="cd-empty">
        Loading inventory movements...
      </div>

      <div v-else-if="!records.length" class="cd-empty">
        No inventory movements found.
      </div>

      <div v-else class="cd-table-wrapper">

        <table class="cd-table">

          <thead>
            <tr>
              <th>Date</th>
              <th>Product / SKU</th>
              <th>Storefront</th>
              <th>Movement</th>
              <th>Before</th>
              <th>Change</th>
              <th>After</th>
              <th>Performed By</th>
              <th>Actions</th>
            </tr>
          </thead>

          <tbody>

            <tr
              v-for="movement in records"
              :key="movement.id"
            >

              <td>{{ formatDate(movement.created_at) }}</td>

              <td>
                <strong>{{ movement.product_name || '—' }}</strong>

                <div class="cd-muted">
                  {{ movement.sku || '—' }}
                </div>
              </td>

              <td>{{ movement.storefront_name || '—' }}</td>

              <td>{{ formatType(movement.type) }}</td>

              <td>{{ movement.stock_before }}</td>

              <td>
                <span
                  class="cd-badge"
                  :class="movement.quantity_change > 0
                    ? 'cd-success'
                    : 'cd-critical'"
                >
                  {{ movement.quantity_change > 0 ? '+' : '' }}
                  {{ movement.quantity_change }}
                </span>
              </td>

              <td>{{ movement.stock_after }}</td>

              <td>{{ movement.performed_by || '—' }}</td>

              <td>
                <button
                  class="cd-button"
                  @click="selected = movement"
                >
                  View
                </button>
              </td>

            </tr>

          </tbody>

        </table>

      </div>

      <div class="cd-pagination">

        <span class="cd-muted">
          {{ pagination.total }} movements
        </span>

        <div class="cd-actions">

          <button
            class="cd-button"
            :disabled="loading || pagination.current_page <= 1"
            @click="changePage(pagination.current_page - 1)"
          >
            Previous
          </button>

          <span class="cd-muted">
            {{ pagination.current_page }} /
            {{ pagination.last_page }}
          </span>

          <button
            class="cd-button"
            :disabled="loading ||
              pagination.current_page >= pagination.last_page"
            @click="changePage(pagination.current_page + 1)"
          >
            Next
          </button>

        </div>

      </div>

    </article>

    <article v-if="selected" class="cd-card">

      <div class="cd-header">

        <h2>Movement Details</h2>

        <button
          class="cd-button"
          @click="selected = null"
        >
          Close
        </button>

      </div>

      <dl class="cd-details">

        <div>
          <dt>Reference</dt>
          <dd>{{ selected.reference || '—' }}</dd>
        </div>

        <div>
          <dt>Movement Type</dt>
          <dd>{{ formatType(selected.type) }}</dd>
        </div>

        <div>
          <dt>Previous Stock</dt>
          <dd>{{ selected.stock_before }}</dd>
        </div>

        <div>
          <dt>Quantity Change</dt>
          <dd>{{ selected.quantity_change }}</dd>
        </div>

        <div>
          <dt>Resulting Stock</dt>
          <dd>{{ selected.stock_after }}</dd>
        </div>

        <div>
          <dt>Performed By</dt>
          <dd>{{ selected.performed_by || '—' }}</dd>
        </div>

      </dl>

      <h3>Adjustment Reason</h3>

      <p style="white-space: pre-wrap; overflow-wrap: anywhere">
        {{ selected.reason || 'No reason recorded.' }}
      </p>

    </article>

  </section>
</template>
