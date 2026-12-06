<script setup>
import { ref, reactive, onMounted } from 'vue'

import {
  RefreshCw,
  Plus,
  Pencil,
  Search,
  Eye,
} from 'lucide-vue-next'

import { productVariantApi } from
  '@/services/marketplace-management/productVariantApi'

import '@/components/admin/marketplace-management/catalogue-directory.css'

const variantCapabilities = ref({
  can_create: false,
  can_update: false,
})

const loading = ref(false)
const error = ref('')
const statistics = ref({})
const records = ref([])
const selected = ref(null)

const filters = reactive({
  search: '',
  stock_status: '',
  sort_by: 'sku',
  sort_direction: 'asc',
  page: 1,
  per_page: 25,
})

const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
})

const statItems = [
  ['total_variants', 'Total Variants'],
  ['products_with_variants', 'Products with Variants'],
  ['total_stock_units', 'Total Stock Units'],
  ['in_stock_variants', 'Variants with Stock'],
  ['low_stock_variants', 'Low-stock Variants'],
  ['out_of_stock_variants', 'Out-of-stock Variants'],
]

function unwrap(response) {
  const body = response?.success === true
    ? response
    : response?.data

  if (body?.success !== true) {
    throw new Error(body?.message || 'Invalid API response.')
  }

  return body.data
}

function number(value) {
  return value == null
    ? '—'
    : new Intl.NumberFormat('en-GB').format(value)
}

function price(value) {
  if (value == null) return '—'

  return Number(value).toLocaleString('en-GB', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
}

function stockStatus(variant) {
  const stock = Number(variant.stock)
  const threshold = Number(variant.low_stock_threshold ?? 5)

  if (stock === 0) {
    return {
      label: 'Out of Stock',
      className: 'cd-critical',
    }
  }

  if (stock <= threshold) {
    return {
      label: 'Low Stock',
      className: 'cd-warning',
    }
  }

  return {
    label: 'In Stock',
    className: 'cd-success',
  }
}

async function load() {
  loading.value = true
  error.value = ''

  try {
    const [stats, directory] = await Promise.all([
      productVariantApi.statistics(),
      productVariantApi.index(filters),
    ])

    statistics.value = unwrap(stats)

    const result = unwrap(directory)

    records.value = result.records || []
    pagination.value = result.pagination

  } catch (exception) {
    error.value =
      exception?.response?.data?.message
      || exception.message
      || 'Unable to retrieve product variants.'
  } finally {
    loading.value = false
  }
}

async function details(id) {
  error.value = ''

  try {
    selected.value = unwrap(
      await productVariantApi.details(id)
    )
  } catch (exception) {
    error.value = exception.message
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

async function loadCapabilities() {
  try {
    variantCapabilities.value = unwrap(
      await productVariantApi.capabilities()
    )
  } catch {
    variantCapabilities.value = {
      can_create: false,
      can_update: false,
    }
  }
}

onMounted(async () => {
  await Promise.all([
    load(),
    loadCapabilities(),
  ])
})
</script>

<template>
  <section class="cd-page">

    <header class="cd-header">

      <div>
        <div class="cd-eyebrow">
          IVISION CATALOGUE MANAGEMENT
        </div>

        <h1>Product Variant Management</h1>

        <p>
          Monitor product variations, SKUs, attributes,
          pricing and inventory across marketplace storefronts.
        </p>
      </div>

      <div class="cd-actions">

        <button
          class="cd-button"
          :disabled="loading"
          @click="load"
        >
          <RefreshCw :size="15" />
          Refresh
        </button>

        <RouterLink
          v-if="variantCapabilities.can_create"
          to="/admin/marketplace/product-variants/create"
          class="cd-button cd-primary"
          style="text-decoration: none"
        >
          <Plus :size="15" />
          Create Variant
        </RouterLink>

      </div>

    </header>

    <div v-if="error" class="cd-error" role="alert">
      {{ error }}
    </div>

    <div class="cd-stats">
      <article
        v-for="[key, label] in statItems"
        :key="key"
        class="cd-card"
      >
        <div class="cd-stat-label">{{ label }}</div>

        <div class="cd-stat-value">
          {{ number(statistics[key]) }}
        </div>
      </article>
    </div>

    <article class="cd-card">

      <h2>Variant Directory</h2>

      <form class="cd-toolbar" @submit.prevent="search">

        <input
          v-model="filters.search"
          class="cd-search"
          placeholder="Search SKU, product or variant"
          aria-label="Search variants"
        />

        <select
          v-model="filters.stock_status"
          aria-label="Stock status"
        >
          <option value="">All Stock Statuses</option>
          <option value="in_stock">In Stock</option>
          <option value="low_stock">Low Stock</option>
          <option value="out_of_stock">Out of Stock</option>
        </select>

        <select
          v-model="filters.sort_by"
          aria-label="Sort by"
        >
          <option value="sku">SKU</option>
          <option value="price">Price</option>
          <option value="stock">Stock</option>
          <option value="created_at">Created Date</option>
          <option value="updated_at">Updated Date</option>
        </select>

        <select
          v-model="filters.sort_direction"
          aria-label="Sort direction"
        >
          <option value="asc">Ascending</option>
          <option value="desc">Descending</option>
        </select>

        <button class="cd-button" :disabled="loading">
          <Search :size="15" />
          Search
        </button>

      </form>

      <div v-if="loading" class="cd-empty">
        Loading product variants...
      </div>

      <div v-else-if="!records.length" class="cd-empty">
        No matching product variants found.
      </div>

      <div v-else class="cd-table-wrapper">

        <table class="cd-table">
          <thead>
            <tr>
              <th>SKU</th>
              <th>Product</th>
              <th>Storefront</th>
              <th>Variant</th>
              <th>Price</th>
              <th>Stock</th>
              <th>Threshold</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="variant in records"
              :key="variant.id"
            >
              <td><strong>{{ variant.sku }}</strong></td>

              <td>{{ variant.product?.name || '—' }}</td>

              <td>{{ variant.product?.store?.name || '—' }}</td>

              <td>
                {{ variant.label || variant.size_label || 'One size' }}
              </td>

              <td>{{ price(variant.price) }}</td>

              <td>{{ number(variant.stock) }}</td>

              <td>{{ number(variant.low_stock_threshold) }}</td>

              <td>
                <span
                  class="cd-badge"
                  :class="stockStatus(variant).className"
                >
                  {{ stockStatus(variant).label }}
                </span>
              </td>

              <td>
                <button
                  class="cd-button"
                  @click="details(variant.id)"
                >
                  <Eye :size="14" />
                  View
                </button>

                <RouterLink
                  v-if="variantCapabilities.can_update &&
                    ['unreviewed', 'rejected'].includes(
                      variant.product?.approval_status
                    )"
                  :to="`/admin/marketplace/product-variants/${variant.id}/edit`"
                  class="cd-button"
                  style="text-decoration: none"
                >
                  <Pencil :size="14" />
                  Edit
                </RouterLink>

              </td>
            </tr>
          </tbody>
        </table>

      </div>

      <div class="cd-pagination">

        <span class="cd-muted">
          {{ pagination.total }} variants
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
        <div>
          <h2>Variant Details</h2>
          <p>{{ selected.sku }}</p>
        </div>

        <button
          class="cd-button"
          @click="selected = null"
        >
          Close
        </button>
      </div>

      <dl class="cd-details">

        <div>
          <dt>Product</dt>
          <dd>{{ selected.product?.name || '—' }}</dd>
        </div>

        <div>
          <dt>Storefront</dt>
          <dd>{{ selected.product?.store?.name || '—' }}</dd>
        </div>

        <div>
          <dt>SKU</dt>
          <dd>{{ selected.sku }}</dd>
        </div>

        <div>
          <dt>Variant</dt>
          <dd>{{ selected.label || 'One size' }}</dd>
        </div>

        <div>
          <dt>Recorded Price</dt>
          <dd>{{ price(selected.price) }}</dd>
        </div>

        <div>
          <dt>Available Stock</dt>
          <dd>{{ number(selected.stock) }}</dd>
        </div>

        <div>
          <dt>Low-stock Threshold</dt>
          <dd>{{ number(selected.low_stock_threshold) }}</dd>
        </div>

        <div>
          <dt>Stock Status</dt>
          <dd>{{ stockStatus(selected).label }}</dd>
        </div>

      </dl>

      <h3>Product Attributes</h3>

      <dl
        v-if="selected.attributes &&
          Object.keys(selected.attributes).length"
        class="cd-details"
      >
        <div
          v-for="(value, key) in selected.attributes"
          :key="key"
        >
          <dt>{{ key }}</dt>
          <dd>{{ value }}</dd>
        </div>
      </dl>

      <p v-else class="cd-muted">
        No additional variant attributes recorded.
      </p>

    </article>

  </section>
</template>
