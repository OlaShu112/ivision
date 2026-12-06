<script setup>
import {
  ref,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import {
  Store,
  Users,
  Package,
  Layers,
  Clock,
  CheckCircle,
  LayoutGrid,
  ShoppingBag,
  Warehouse,
  CreditCard,
  RefreshCw,
  AlertCircle,
  ShieldCheck,
} from 'lucide-vue-next'

import marketplaceApi
  from '@/services/marketplace-management/marketplaceApi'

import MarketplaceStatCard
  from '@/components/admin/marketplace-management/MarketplaceStatCard.vue'

import MarketplaceLoadingState
  from '@/components/admin/marketplace-management/MarketplaceLoadingState.vue'

/*
|--------------------------------------------------------------------------
| Marketplace Overview State
|--------------------------------------------------------------------------
*/

const overview = ref(null)
const loading = ref(false)
const error = ref('')

let disposed = false

/*
|--------------------------------------------------------------------------
| Marketplace Statistics
|--------------------------------------------------------------------------
*/

const statistics = computed(() => [
  {
    title: 'Total Storefronts',
    value: overview.value?.storefronts?.total,
    description: 'Registered marketplace storefronts',
    icon: Store,
    tone: 'neutral',
  },
  {
    title: 'Active Storefronts',
    value: overview.value?.storefronts?.active,
    description: 'Currently active storefronts',
    icon: CheckCircle,
    tone: 'success',
  },
  {
    title: 'Registered Merchants',
    value: overview.value?.merchants?.registered_store_owners,
    description: 'Registered storefront owners',
    icon: Users,
    tone: 'neutral',
  },
  {
    title: 'Pending Storefronts',
    value: overview.value?.storefronts?.pending,
    description: 'Storefronts awaiting approval',
    icon: Clock,
    tone: 'warning',
  },
  {
    title: 'Total Products',
    value: overview.value?.products?.total,
    description: 'Registered catalogue products',
    icon: Package,
    tone: 'neutral',
  },
  {
    title: 'Product Variants',
    value: overview.value?.products?.variants,
    description: 'Registered product variations',
    icon: Layers,
    tone: 'neutral',
  },
  {
    title: 'Business Categories',
    value: overview.value?.categories?.business_categories,
    description: 'Registered business categories',
    icon: LayoutGrid,
    tone: 'neutral',
  },
  {
    title: 'Total Orders',
    value: overview.value?.orders?.total,
    description: 'Recorded marketplace orders',
    icon: ShoppingBag,
    tone: 'neutral',
  },
])

/*
|--------------------------------------------------------------------------
| Marketplace Operational Panels
|--------------------------------------------------------------------------
*/

const panels = computed(() => [
  {
    title: 'Storefront Management',
    icon: Store,
    rows: [
      {
        label: 'Total storefronts',
        value: overview.value?.storefronts?.total,
      },
      {
        label: 'Active storefronts',
        value: overview.value?.storefronts?.active,
        tone: 'success',
      },
      {
        label: 'Pending storefronts',
        value: overview.value?.storefronts?.pending,
        tone: 'warning',
      },
      {
        label: 'Suspended storefronts',
        value: overview.value?.storefronts?.suspended,
        tone: 'danger',
      },
    ],
  },
  {
    title: 'Merchant Management',
    icon: Users,
    rows: [
      {
        label: 'Registered storefront owners',
        value: overview.value?.merchants?.registered_store_owners,
      },
      {
        label: 'Active storefront owners',
        value: overview.value?.merchants?.active_store_owners,
      },
      {
        label: 'Registered payment accounts',
        value: overview.value?.merchants?.payment_accounts,
      },
    ],
  },
  {
    title: 'Product Catalogue',
    icon: Package,
    rows: [
      {
        label: 'Total products',
        value: overview.value?.products?.total,
      },
      {
        label: 'Active products',
        value: overview.value?.products?.active,
        tone: 'success',
      },
      {
        label: 'Inactive products',
        value: overview.value?.products?.inactive,
      },
      {
        label: 'Featured products',
        value: overview.value?.products?.featured,
      },
      {
        label: 'Product variants',
        value: overview.value?.products?.variants,
      },
    ],
  },
  {
    title: 'Inventory Management',
    icon: Warehouse,
    rows: [
      {
        label: 'Total available stock units',
        value: overview.value?.inventory?.total_stock_units,
      },
      {
        label: 'Low-stock variants',
        value: overview.value?.inventory?.low_stock_variants,
        tone: 'warning',
      },
      {
        label: 'Out-of-stock variants',
        value: overview.value?.inventory?.out_of_stock_variants,
        tone: 'danger',
      },
      {
        label: 'Inventory movements',
        value: overview.value?.inventory?.inventory_movements,
      },
    ],
  },
  {
    title: 'Category and Brand Management',
    icon: LayoutGrid,
    rows: [
      {
        label: 'Business categories',
        value: overview.value?.categories?.business_categories,
      },
      {
        label: 'Active business categories',
        value: overview.value?.categories?.active_business_categories,
      },
      {
        label: 'Product categories',
        value: overview.value?.categories?.product_categories,
      },
      {
        label: 'Registered brands',
        value: overview.value?.categories?.brands,
      },
    ],
  },
  {
    title: 'Order Activity',
    icon: ShoppingBag,
    rows: [
      {
        label: 'Total orders',
        value: overview.value?.orders?.total,
      },
      {
        label: 'Orders today',
        value: overview.value?.orders?.today,
      },
      {
        label: 'Orders this month',
        value: overview.value?.orders?.this_month,
      },
      {
        label: 'Orders with recorded payment date',
        value: overview.value?.orders?.with_payment_date,
      },
    ],
  },
  {
    title: 'Merchant Payment Readiness',
    icon: CreditCard,
    rows: [
      {
        label: 'Registered payment accounts',
        value: overview.value?.merchants?.payment_accounts,
      },
      {
        label: 'Charges-enabled accounts',
        value: overview.value?.merchants?.charges_enabled,
        tone: 'success',
      },
      {
        label: 'Payouts-enabled accounts',
        value: overview.value?.merchants?.payouts_enabled,
        tone: 'success',
      },
    ],
  },
])

/*
|--------------------------------------------------------------------------
| Formatting
|--------------------------------------------------------------------------
*/

function formatNumber(value) {
  if (value === null || value === undefined) {
    return '—'
  }

  return typeof value === 'number'
    ? new Intl.NumberFormat('en-GB').format(value)
    : value
}

const lastUpdated = computed(() => {
  const timestamp = overview.value?.generated_at

  if (!timestamp) {
    return null
  }

  const date = new Date(timestamp)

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
| Storefront Distribution
|--------------------------------------------------------------------------
*/

const distribution = computed(() => {
  const stores = overview.value?.storefronts

  if (!stores || !stores.total) {
    return []
  }

  return [
    {
      label: 'Active',
      value: stores.active,
      colour: '#059669',
    },
    {
      label: 'Pending',
      value: stores.pending,
      colour: '#d97706',
    },
    {
      label: 'Suspended',
      value: stores.suspended,
      colour: '#dc2626',
    },
  ].map(item => ({
    ...item,
    percentage: ((item.value || 0) / stores.total) * 100,
  }))
})

/*
|--------------------------------------------------------------------------
| Retrieve Marketplace Overview
|--------------------------------------------------------------------------
*/

async function loadOverview() {
  if (loading.value || disposed) {
    return
  }

  loading.value = true
  error.value = ''

  try {
    const response = await marketplaceApi.overview()

    if (disposed) {
      return
    }

    /*
     * Supports a parsed API envelope or an HTTP
     * response containing the API envelope.
     */

    const payload = response?.success === true
      ? response
      : response?.data

    if (
      payload?.success !== true ||
      !payload?.data ||
      typeof payload.data !== 'object' ||
      Array.isArray(payload.data)
    ) {
      throw new Error(
        'The marketplace API returned an unexpected response.'
      )
    }

    overview.value = payload.data

  } catch (exception) {
    if (disposed) {
      return
    }

    const status =
      exception?.response?.status ??
      exception?.status

    if (status === 401 || status === 403) {
      overview.value = null
    }

    error.value =
      exception?.response?.data?.message ||
      exception?.message ||
      'Unable to retrieve marketplace information.'

  } finally {
    if (!disposed) {
      loading.value = false
    }
  }
}

onMounted(loadOverview)

onBeforeUnmount(() => {
  disposed = true
})
</script>

<template>
  <div class="marketplace-overview">

    <!-- Page Heading -->

    <header class="overview-header">

      <div>

        <div class="eyebrow">
          IVISION MARKETPLACE INTELLIGENCE
        </div>

        <h2>Marketplace Overview</h2>

        <p>
          Monitor marketplace performance, storefronts,
          merchants, catalogue and commerce operations.
        </p>

      </div>

      <button
        type="button"
        class="refresh-button"
        :disabled="loading"
        @click="loadOverview"
      >

        <RefreshCw
          :size="16"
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
      <Clock :size="14" />

      Last successful update: {{ lastUpdated }}
    </div>

    <!-- API Error -->

    <div
      v-if="error"
      class="error-message"
      role="alert"
    >

      <AlertCircle :size="21" />

      <div>

        <strong>
          Unable to load Marketplace Overview
        </strong>

        <p>{{ error }}</p>

        <p v-if="overview">
          Previously displayed statistics may be outdated.
        </p>

      </div>

    </div>

    <!-- Initial Loading -->

    <MarketplaceLoadingState
      v-if="loading && !overview"
    />

    <!-- Statistics -->

    <section
      class="statistics-grid"
      aria-label="Marketplace statistics"
    >

      <MarketplaceStatCard
        v-for="item in statistics"
        :key="item.title"
        :title="item.title"
        :value="item.value"
        :description="item.description"
        :icon="item.icon"
        :tone="item.tone"
        :loading="loading && !overview"
      />

    </section>

    <!-- Storefront Distribution -->

    <section
      v-if="overview"
      class="overview-panel"
    >

      <div class="panel-heading">
        <Store :size="20" />

        <h3>Storefront Distribution</h3>
      </div>

      <p class="panel-description">
        Distribution of registered marketplace storefronts
        by their current operational status.
      </p>

      <template v-if="distribution.length">

        <div class="distribution-bar">

          <div
            v-for="item in distribution"
            :key="item.label"
            :style="{
              width: `${item.percentage}%`,
              backgroundColor: item.colour,
            }"
            :title="`${item.label}: ${item.value}`"
          />

        </div>

        <div class="distribution-legend">

          <div
            v-for="item in distribution"
            :key="item.label"
            class="legend-item"
          >

            <span
              class="legend-dot"
              :style="{ backgroundColor: item.colour }"
            />

            <span>
              {{ item.label }}:
              {{ formatNumber(item.value) }}
            </span>

          </div>

        </div>

      </template>

      <p v-else class="no-data">
        No registered storefronts are available.
      </p>

    </section>

    <!-- Operational Panels -->

    <div
      v-if="overview"
      class="overview-grid"
    >

      <section
        v-for="panel in panels"
        :key="panel.title"
        class="overview-panel"
      >

        <div class="panel-heading">

          <component
            :is="panel.icon"
            :size="20"
          />

          <h3>{{ panel.title }}</h3>

        </div>

        <div
          v-for="item in panel.rows"
          :key="item.label"
          class="detail-row"
        >

          <span>{{ item.label }}</span>

          <strong
            :class="item.value > 0
              ? `value-${item.tone || 'neutral'}`
              : 'value-neutral'"
          >
            {{ formatNumber(item.value) }}
          </strong>

        </div>

      </section>

    </div>

    <!-- Security Information -->

    <section class="security-information">

      <ShieldCheck :size="24" />

      <div>

        <strong>
          Marketplace Administration Controls
        </strong>

        <p>
          Marketplace operations are subject to
          backend authentication, explicit administrative
          permissions and applicable validation requirements.
          This overview provides read-only operational statistics.
        </p>

        <p>
          Payment account readiness does not independently
          authorise payment processing or merchant payouts.
        </p>

      </div>

    </section>

  </div>
</template>

<style scoped>
.marketplace-overview {
  display: flex;
  flex-direction: column;
  gap: 22px;
  min-width: 0;
}

.overview-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
}

.eyebrow {
  margin-bottom: 9px;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.3px;
  color: #64748b;
}

.overview-header h2 {
  margin: 0 0 8px;
  font-size: 23px;
  font-weight: 650;
  color: #172033;
}

.overview-header p {
  margin: 0;
  font-size: 13px;
  color: #64748b;
  line-height: 1.7;
}

.refresh-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 16px;
  border: 1px solid #dbe2ea;
  border-radius: 7px;
  background: #ffffff;
  color: #172033;
  font-size: 13px;
  cursor: pointer;
  white-space: nowrap;
}

.refresh-button:hover {
  background: #f8fafc;
}

.refresh-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.last-updated {
  display: flex;
  align-items: center;
  gap: 7px;
  font-size: 12px;
  color: #64748b;
}

.statistics-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 18px;
}

.overview-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
}

.overview-panel {
  min-width: 0;
  padding: 22px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.panel-heading {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 15px;
  color: #172033;
}

.panel-heading h3 {
  margin: 0;
  font-size: 15px;
  font-weight: 600;
}

.panel-description {
  margin: 0 0 20px;
  color: #64748b;
  font-size: 13px;
  line-height: 1.7;
}

.detail-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 15px;
  padding: 15px 0;
  border-bottom: 1px solid #f1f5f9;
  font-size: 13px;
}

.detail-row:last-child {
  border-bottom: 0;
}

.detail-row span {
  color: #64748b;
}

.detail-row strong {
  font-weight: 600;
  text-align: right;
  font-variant-numeric: tabular-nums;
}

.value-neutral {
  color: #172033;
}

.value-success {
  color: #059669;
}

.value-warning {
  color: #b45309;
}

.value-danger {
  color: #dc2626;
}

.distribution-bar {
  display: flex;
  height: 14px;
  overflow: hidden;
  background: #f1f5f9;
  border-radius: 20px;
}

.distribution-legend {
  display: flex;
  flex-wrap: wrap;
  gap: 20px;
  margin-top: 17px;
}

.legend-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: #475569;
}

.legend-dot {
  width: 10px;
  height: 10px;
  border-radius: 3px;
}

.no-data {
  font-size: 13px;
  color: #64748b;
}

.error-message {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 17px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 8px;
  color: #991b1b;
  font-size: 13px;
}

.error-message svg {
  flex-shrink: 0;
}

.error-message p {
  margin: 6px 0 0;
}

.security-information {
  display: flex;
  align-items: flex-start;
  gap: 15px;
  padding: 20px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  color: #334155;
}

.security-information svg {
  flex-shrink: 0;
}

.security-information strong {
  font-size: 14px;
}

.security-information p {
  margin: 7px 0 0;
  font-size: 13px;
  line-height: 1.7;
}

.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 1200px) {
  .statistics-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 700px) {
  .overview-grid {
    grid-template-columns: 1fr;
  }

  .overview-header {
    align-items: flex-start;
  }
}

@media (max-width: 480px) {
  .statistics-grid {
    grid-template-columns: 1fr;
  }

  .overview-header {
    flex-direction: column;
  }

  .overview-panel {
    padding: 16px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .spinning {
    animation: none;
  }
}
</style>
