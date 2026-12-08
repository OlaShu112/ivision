<script setup>
import {
  ref,
  reactive,
  computed,
  onMounted,
} from 'vue'

import {
  ShieldCheck,
  Clock,
  Package,
  CircleX,
  ShieldAlert,
  Archive,
  RefreshCw,
  Search,
  ChevronLeft,
  ChevronRight,
  Eye,
} from 'lucide-vue-next'

import { productCatalogueApi } from
  '@/services/marketplace-management/productCatalogueApi'

import ProductStatusBadge from
  '@/components/admin/marketplace-management/ProductStatusBadge.vue'

const loading = ref(false)
const error = ref('')
const products = ref([])
const statistics = ref({})
const storefronts = ref([])
const pagination = ref({})

const filters = reactive({
  search: '',
  approval_status: 'pending',
  store_id: '',
  page: 1,
  per_page: 25,
})

const cards = [
  {
    label: 'Awaiting Review',
    key: 'pending_products',
    status: 'pending',
    icon: Clock,
  },
  {
    label: 'Approved Products',
    key: 'approved_products',
    status: 'approved',
    icon: ShieldCheck,
  },
  {
    label: 'Rejected Products',
    key: 'rejected_products',
    status: 'rejected',
    icon: CircleX,
  },
  {
    label: 'Suspended Products',
    key: 'suspended_products',
    status: 'suspended',
    icon: ShieldAlert,
  },
  {
    label: 'Unreviewed Products',
    key: 'unreviewed_products',
    status: 'unreviewed',
    icon: Package,
  },
  {
    label: 'Archived Products',
    key: 'archived_products',
    status: 'archived',
    icon: Archive,
  },
]

const statuses = [
  'unreviewed',
  'pending',
  'approved',
  'rejected',
  'suspended',
  'archived',
]

const total = computed(
  () => pagination.value.total ?? 0
)

let requestVersion = 0

function unwrap(response) {
  const result = response?.success === true
    ? response
    : response?.data

  if (result?.success !== true) {
    throw new Error('Invalid marketplace response.')
  }

  return result.data
}

function message(exception) {
  return exception?.response?.data?.message
    || exception?.message
    || 'Unable to load product approvals.'
}

async function load() {
  const version = ++requestVersion

  loading.value = true
  error.value = ''

  try {
    const [records, stats, options] =
      await Promise.all([
        productCatalogueApi.index({ ...filters }),
        productCatalogueApi.statistics(),
        productCatalogueApi.options(),
      ])

    if (version !== requestVersion) return

    const result = unwrap(records)

    products.value = result.products ?? []
    pagination.value = result.pagination ?? {}
    statistics.value = unwrap(stats)
    storefronts.value = unwrap(options).storefronts ?? []

  } catch (exception) {
    if (version !== requestVersion) return

    error.value = message(exception)
    products.value = []
    pagination.value = {}
    statistics.value = {}

  } finally {
    if (version === requestVersion) {
      loading.value = false
    }
  }
}

function applyFilters() {
  filters.page = 1
  load()
}

function selectStatus(status) {
  filters.approval_status = status
  applyFilters()
}

function resetFilters() {
  filters.search = ''
  filters.approval_status = ''
  filters.store_id = ''
  applyFilters()
}

function changePage(page) {
  if (
    loading.value ||
    page < 1 ||
    page > (pagination.value.last_page ?? 1)
  ) return

  filters.page = page
  load()
}

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? '—'
    : date.toLocaleDateString('en-GB')
}

onMounted(load)
</script>

<template>
  <section class="approval-page">

    <header class="page-heading">
      <div>
        <div class="eyebrow">
          IVISION MARKETPLACE GOVERNANCE
        </div>

        <h1>Product Approvals</h1>

        <p>
          Review, approve and govern products across
          independent marketplace storefronts.
        </p>
      </div>

      <button
        class="secondary-button"
        :disabled="loading"
        @click="load"
      >
        <RefreshCw :size="16" />
        Refresh
      </button>
    </header>

    <div
      v-if="error"
      class="error-message"
      role="alert"
    >
      {{ error }}
    </div>

    <div class="statistics-grid">
      <button
        v-for="card in cards"
        :key="card.key"
        class="stat-card"
        :class="{
          selected: filters.approval_status === card.status
        }"
        :aria-pressed="filters.approval_status === card.status"
        @click="selectStatus(card.status)"
      >
        <div class="stat-icon" :class="card.status">
          <component :is="card.icon" :size="20" />
        </div>

        <span>{{ card.label }}</span>

        <strong>
          {{ statistics[card.key] ?? '—' }}
        </strong>
      </button>
    </div>

    <div class="governance-notice">
      <ShieldCheck :size="22" />

      <div>
        <strong>Product governance controls</strong>

        <p>
          Product approval and publication are separate.
          Only eligible approved products may be publicly
          available. Administrative decisions are recorded
          in the approval history.
        </p>
      </div>
    </div>

    <div class="review-panel">

      <div class="panel-heading">
        <div>
          <h2>Product Review Queue</h2>
          <p>{{ total }} matching products</p>
        </div>
      </div>

      <form
        class="filters"
        @submit.prevent="applyFilters"
      >
        <div class="search-field">
          <Search :size="17" />

          <input
            v-model="filters.search"
            aria-label="Search products"
            placeholder="Search product, SKU or storefront"
          />
        </div>

        <select
          v-model="filters.approval_status"
          aria-label="Approval status"
          @change="applyFilters"
        >
          <option value="">All statuses</option>

          <option
            v-for="status in statuses"
            :key="status"
            :value="status"
          >
            {{ status }}
          </option>
        </select>

        <select
          v-model="filters.store_id"
          aria-label="Storefront"
          @change="applyFilters"
        >
          <option value="">All storefronts</option>

          <option
            v-for="store in storefronts"
            :key="store.id"
            :value="store.id"
          >
            {{ store.name }}
          </option>
        </select>

        <button class="primary-button" type="submit">
          Search
        </button>

        <button
          class="secondary-button"
          type="button"
          @click="resetFilters"
        >
          Reset
        </button>
      </form>

      <div v-if="loading" class="empty-state">
        Loading product approvals...
      </div>

      <div
        v-else-if="!products.length"
        class="empty-state"
      >
        <Package :size="32" />

        <h3>No matching products</h3>

        <p>
          Change the filters to view other products.
        </p>
      </div>

      <div v-else class="table-wrapper">

        <table>
          <thead>
            <tr>
              <th>Product</th>
              <th>Storefront</th>
              <th>Category</th>
              <th>Approval</th>
              <th>Publication flag</th>
              <th>Created</th>
              <th>Action</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="product in products"
              :key="product.id"
            >
              <td>
                <div class="product-name">
                  <img
                    v-if="product.image_url"
                    :src="product.image_url"
                    alt=""
                  />

                  <div>
                    <strong>{{ product.name }}</strong>

                    <small>
                      Product #{{ product.id }}
                    </small>
                  </div>
                </div>
              </td>

              <td>{{ product.store?.name ?? '—' }}</td>

              <td>{{ product.category?.name ?? '—' }}</td>

              <td>
                <ProductStatusBadge
                  :status="product.approval_status"
                />
              </td>

              <td>
                <ProductStatusBadge
                  :status="product.is_active"
                />
              </td>

              <td>{{ formatDate(product.created_at) }}</td>

              <td>
                <RouterLink
                  class="review-link"
                  :to="{
                    name: 'admin.marketplace.products.show',
                    params: { id: product.id },
                  }"
                >
                  <Eye :size="15" />
                  Review
                </RouterLink>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <footer class="pagination">
        <span>
          Page {{ pagination.current_page ?? 1 }}
          of {{ pagination.last_page ?? 1 }}
        </span>

        <div>
          <button
            aria-label="Previous page"
            :disabled="loading || filters.page <= 1"
            @click="changePage(filters.page - 1)"
          >
            <ChevronLeft :size="18" />
          </button>

          <button
            aria-label="Next page"
            :disabled="
              loading ||
              filters.page >= (pagination.last_page ?? 1)
            "
            @click="changePage(filters.page + 1)"
          >
            <ChevronRight :size="18" />
          </button>
        </div>
      </footer>

    </div>

  </section>
</template>

<style scoped>
.approval-page {
  display: grid;
  gap: 24px;
  color: #172033;
}

.page-heading,
.panel-heading,
.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.eyebrow {
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.5px;
  color: #64748b;
}

h1 {
  margin: 8px 0;
  font-size: 28px;
}

h2 {
  margin: 0;
  font-size: 18px;
}

p {
  margin: 6px 0 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.6;
}

.statistics-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 14px;
}

.stat-card {
  display: grid;
  gap: 12px;
  text-align: left;
  padding: 18px;
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  cursor: pointer;
}

.stat-card.selected {
  border-color: #2563eb;
  box-shadow: 0 0 0 1px #2563eb;
}

.stat-card span {
  font-size: 12px;
  color: #64748b;
}

.stat-card strong {
  font-size: 26px;
  color: #172033;
}

.stat-icon {
  width: 38px;
  height: 38px;
  display: grid;
  place-items: center;
  border-radius: 9px;
  background: #f1f5f9;
  color: #475569;
}

.stat-icon.pending {
  color: #b45309;
  background: #fffbeb;
}

.stat-icon.approved {
  color: #047857;
  background: #ecfdf5;
}

.stat-icon.rejected,
.stat-icon.suspended {
  color: #b91c1c;
  background: #fef2f2;
}

.governance-notice {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 18px;
  border: 1px solid #dbeafe;
  border-radius: 10px;
  background: #f8fbff;
  color: #1e40af;
}

.review-panel {
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  overflow: hidden;
}

.panel-heading,
.filters,
.pagination {
  padding: 20px;
}

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  border-bottom: 1px solid #e2e8f0;
}

.search-field {
  display: flex;
  align-items: center;
  flex: 1;
  min-width: 220px;
  gap: 10px;
  padding: 0 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  color: #64748b;
}

.search-field input {
  width: 100%;
  border: 0;
  outline: 0;
  padding: 11px 0;
  font: inherit;
  font-size: 13px;
}

select,
button {
  font: inherit;
}

select,
.secondary-button,
.primary-button,
.pagination button {
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: white;
  padding: 10px 14px;
  font-size: 13px;
}

.secondary-button,
.primary-button,
.pagination button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  cursor: pointer;
}

.primary-button {
  background: #172033;
  border-color: #172033;
  color: white;
}

button:disabled {
  opacity: .5;
  cursor: not-allowed;
}

.table-wrapper {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  white-space: nowrap;
}

th,
td {
  padding: 16px 20px;
  text-align: left;
  border-bottom: 1px solid #f1f5f9;
  font-size: 13px;
}

th {
  background: #f8fafc;
  color: #64748b;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: .5px;
}

.product-name {
  display: flex;
  align-items: center;
  gap: 12px;
}

.product-name img {
  width: 42px;
  height: 42px;
  object-fit: contain;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
}

.product-name small {
  display: block;
  margin-top: 5px;
  color: #64748b;
}

.review-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  text-decoration: none;
  color: #2563eb;
  font-weight: 600;
}

.empty-state {
  display: grid;
  justify-items: center;
  padding: 55px 20px;
  color: #64748b;
  text-align: center;
}

.pagination {
  font-size: 12px;
  color: #64748b;
}

.pagination div {
  display: flex;
  gap: 8px;
}

.error-message {
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 8px;
  color: #b91c1c;
  padding: 14px;
}

@media (max-width: 1200px) {
  .statistics-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 650px) {
  .statistics-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .page-heading {
    align-items: flex-start;
    flex-direction: column;
  }

  .filters > * {
    width: 100%;
  }
}
</style>
