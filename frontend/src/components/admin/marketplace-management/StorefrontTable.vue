<script setup>
import { computed } from 'vue'

import {
  Store,
  Eye,
  Pencil,
  ChevronLeft,
  ChevronRight,
  CreditCard,
  ShieldCheck,
  LoaderCircle,
} from 'lucide-vue-next'

import StorefrontStatusBadge from './StorefrontStatusBadge.vue'

const props = defineProps({
  storefronts: {
    type: Array,
    default: () => [],
  },

  pagination: {
    type: Object,
    default: () => ({}),
  },

  loading: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits([
  'view',
  'edit',
  'page-change',
])

const currentPage = computed(() =>
  Number(props.pagination.current_page || 1)
)

const lastPage = computed(() =>
  Number(props.pagination.last_page || 1)
)

const total = computed(() =>
  Number(props.pagination.total || 0)
)

function formatNumber(value) {
  if (value === null || value === undefined) {
    return '—'
  }

  return new Intl.NumberFormat('en-GB')
    .format(Number(value))
}

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(
    String(value).replace(' ', 'T')
  )

  if (Number.isNaN(date.getTime())) {
    return '—'
  }

  return new Intl.DateTimeFormat('en-GB', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  }).format(date)
}

function initials(name) {
  return String(name || 'Store')
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map(word => word.charAt(0))
    .join('')
    .toUpperCase()
}

function changePage(page) {
  if (
    props.loading ||
    page < 1 ||
    page > lastPage.value ||
    page === currentPage.value
  ) {
    return
  }

  emit('page-change', page)
}
</script>

<template>
  <section class="storefront-directory">

    <header class="directory-header">
      <div>
        <h3>Storefront Directory</h3>

        <p>
          Manage registered businesses across
          the IVISION marketplace.
        </p>
      </div>

      <span class="record-count">
        {{ formatNumber(total) }} records
      </span>
    </header>

    <div
      v-if="loading"
      class="empty-state"
      role="status"
    >
      <LoaderCircle
        :size="30"
        class="spinner"
      />

      <h4>Loading storefronts</h4>

      <p>
        Retrieving storefront information.
      </p>
    </div>

    <div
      v-else-if="storefronts.length === 0"
      class="empty-state"
    >
      <Store :size="38" />

      <h4>No storefronts found</h4>

      <p>
        No storefronts match the current filters.
      </p>
    </div>

    <template v-else>

      <div class="table-wrapper">

        <table class="storefront-table">

          <thead>
            <tr>
              <th>Storefront</th>
              <th>Business Owner</th>
              <th>Business Category</th>
              <th>Products</th>
              <th>Orders</th>
              <th>Stripe Charges</th>
              <th>Registered</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>

          <tbody>

            <tr
              v-for="storefront in storefronts"
              :key="storefront.id"
            >

              <td>
                <div class="storefront-identity">

                  <div class="storefront-avatar">
                    {{ initials(storefront.name) }}
                  </div>

                  <div class="identity-content">

                    <button
                      type="button"
                      class="storefront-name"
                      @click="emit('view', storefront.id)"
                    >
                      {{ storefront.name }}
                    </button>

                    <span class="secondary-text">
                      {{ storefront.slug }}
                    </span>

                    <span
                      v-if="Number(storefront.is_main) === 1"
                      class="main-store-label"
                    >
                      <ShieldCheck :size="12" />
                      Main storefront
                    </span>

                  </div>
                </div>
              </td>

              <td>
                <div class="owner-details">

                  <strong>
                    {{ storefront.owner_name || 'Unknown owner' }}
                  </strong>

                  <span class="secondary-text">
                    {{ storefront.owner_email || '—' }}
                  </span>

                </div>
              </td>

              <td>
                <span class="category-label">
                  {{
                    storefront.business_category_name ||
                    storefront.type ||
                    'Uncategorised'
                  }}
                </span>
              </td>

              <td class="numeric-cell">
                {{ formatNumber(storefront.products_count) }}
              </td>

              <td class="numeric-cell">
                {{ formatNumber(storefront.orders_count) }}
              </td>

              <td>
                <span
                  class="payment-status"
                  :class="{
                    'payment-enabled':
                      Number(storefront.payment_enabled) > 0,
                  }"
                >
                  <CreditCard :size="13" />

                  {{
                    Number(storefront.payment_enabled) > 0
                      ? 'Enabled'
                      : 'Not enabled'
                  }}
                </span>
              </td>

              <td class="date-cell">
                {{ formatDate(storefront.created_at) }}
              </td>

              <td>
                <StorefrontStatusBadge
                  :status="storefront.status"
                />
              </td>

              <td>
                <div class="row-actions">

                  <button
                    type="button"
                    class="action-button"
                    :aria-label="`View ${storefront.name}`"
                    title="View storefront"
                    @click="emit('view', storefront.id)"
                  >
                    <Eye :size="16" />
                  </button>

                  <button
                    type="button"
                    class="action-button"
                    :aria-label="`Edit ${storefront.name}`"
                    title="Edit storefront"
                    @click="emit('edit', storefront.id)"
                  >
                    <Pencil :size="15" />
                  </button>

                </div>
              </td>

            </tr>

          </tbody>

        </table>

      </div>

      <footer class="pagination">

        <span class="pagination-summary">
          Showing
          {{ pagination.from || 0 }}
          to
          {{ pagination.to || 0 }}
          of
          {{ formatNumber(total) }}
          storefronts
        </span>

        <div class="pagination-controls">

          <button
            type="button"
            class="pagination-button"
            :disabled="currentPage <= 1 || loading"
            @click="changePage(currentPage - 1)"
          >
            <ChevronLeft :size="15" />
            Previous
          </button>

          <span class="page-indicator">
            Page {{ currentPage }} of {{ lastPage }}
          </span>

          <button
            type="button"
            class="pagination-button"
            :disabled="currentPage >= lastPage || loading"
            @click="changePage(currentPage + 1)"
          >
            Next
            <ChevronRight :size="15" />
          </button>

        </div>

      </footer>

    </template>

  </section>
</template>

<style scoped>
.storefront-directory {
  min-width: 0;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  overflow: hidden;
}

.directory-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  padding: 22px;
  border-bottom: 1px solid #e2e8f0;
}

.directory-header h3 {
  margin: 0 0 6px;
  color: #172033;
  font-size: 15px;
  font-weight: 600;
}

.directory-header p {
  margin: 0;
  color: #64748b;
  font-size: 12px;
}

.record-count {
  padding: 6px 10px;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  background: #f8fafc;
  color: #475569;
  font-size: 12px;
  white-space: nowrap;
}

.table-wrapper {
  width: 100%;
  overflow-x: auto;
}

.storefront-table {
  width: 100%;
  min-width: 1250px;
  border-collapse: collapse;
  text-align: left;
}

.storefront-table th {
  padding: 14px 16px;
  background: #f8fafc;
  color: #64748b;
  font-size: 11px;
  font-weight: 600;
  white-space: nowrap;
  border-bottom: 1px solid #e2e8f0;
}

.storefront-table td {
  padding: 17px 16px;
  border-bottom: 1px solid #f1f5f9;
  color: #334155;
  font-size: 12px;
  vertical-align: middle;
}

.storefront-table tbody tr:hover {
  background: #f8fafc;
}

.storefront-identity {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 190px;
}

.storefront-avatar {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 42px;
  height: 42px;
  flex-shrink: 0;
  border-radius: 8px;
  background: #e2e8f0;
  color: #334155;
  font-size: 13px;
  font-weight: 700;
}

.identity-content,
.owner-details {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.storefront-name {
  padding: 0;
  border: 0;
  background: transparent;
  text-align: left;
  color: #172033;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.storefront-name:hover {
  text-decoration: underline;
}

.owner-details strong {
  font-weight: 600;
  color: #334155;
}

.secondary-text {
  color: #64748b;
  font-size: 11px;
  overflow-wrap: anywhere;
}

.main-store-label {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: #0369a1;
  font-size: 10px;
  font-weight: 600;
}

.category-label {
  display: inline-block;
  padding: 5px 8px;
  border-radius: 5px;
  background: #f1f5f9;
  color: #475569;
  font-size: 11px;
}

.numeric-cell {
  font-variant-numeric: tabular-nums;
  font-weight: 600;
}

.date-cell {
  white-space: nowrap;
}

.payment-status {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  color: #64748b;
  font-size: 11px;
  white-space: nowrap;
}

.payment-enabled {
  color: #047857;
}

.row-actions {
  display: flex;
  align-items: center;
  gap: 7px;
}

.action-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  background: #ffffff;
  color: #475569;
  cursor: pointer;
}

.action-button:hover {
  background: #f1f5f9;
  color: #172033;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 64px 20px;
  text-align: center;
  color: #94a3b8;
}

.empty-state h4 {
  margin: 16px 0 6px;
  color: #334155;
  font-size: 14px;
}

.empty-state p {
  margin: 0;
  color: #64748b;
  font-size: 12px;
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 15px;
  padding: 18px 22px;
}

.pagination-summary,
.page-indicator {
  font-size: 12px;
  color: #64748b;
}

.pagination-controls {
  display: flex;
  align-items: center;
  gap: 12px;
}

.pagination-button {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 8px 11px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  background: #ffffff;
  color: #334155;
  font-size: 12px;
  cursor: pointer;
}

.pagination-button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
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

@media (max-width: 600px) {
  .directory-header,
  .pagination {
    padding: 16px;
  }

  .pagination-controls {
    flex-wrap: wrap;
  }
}
</style>
