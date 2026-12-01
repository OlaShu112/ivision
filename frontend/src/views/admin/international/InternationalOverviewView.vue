<script setup>
import {
  computed,
  onMounted,
} from 'vue'

import {
  Coins,
  Globe,
  CreditCard,
  ArrowLeftRight,
  RefreshCw,
  AlertCircle,
  Settings,
  ShieldCheck,
  Tags,
} from 'lucide-vue-next'

import { useInternationalStore }
  from '../../../stores/international'

import InternationalStatCard
  from '../../../components/admin/international/InternationalStatCard.vue'

const international = useInternationalStore()

const overview = computed(
  () => international.overview
)

const loading = computed(
  () => international.loading.overview
)

const error = computed(
  () => international.errors.overview
)

const statistics = computed(() => [
  {
    title: 'Total Currencies',

    value: international.totalCurrencies,

    description:
      `${international.activeCurrencies ?? '—'} active currencies`,

    icon: Coins,
  },
  {
    title: 'Countries and Territories',

    value: international.totalCountries,

    description:
      `${overview.value?.countries?.active ?? '—'} active markets`,

    icon: Globe,
  },
  {
    title: 'Payment Markets',

    value: international.paymentCountries,

    description:
      'Countries enabled for payments',

    icon: CreditCard,
  },
  {
    title: 'Exchange Rates',

    value: international.totalExchangeRates,

    description:
      `${overview.value?.exchange_rates?.current ?? '—'} current rates`,

    icon: ArrowLeftRight,
  },
])

function status(value) {
  if (value === null || value === undefined) {
    return '—'
  }

  return value ? 'Enabled' : 'Disabled'
}

const configuration = computed(() => [
  {
    label: 'Default currency',
    value: overview.value?.settings?.default_currency,
  },
  {
    label: 'Reporting currency',
    value: overview.value?.settings?.reporting_currency,
  },
  {
    label: 'Exchange rate provider',
    value: overview.value?.settings?.exchange_rate_provider,
  },
  {
    label: 'Exchange rate conversion',
    value: status(
      overview.value?.settings?.exchange_rates_enabled
    ),
  },
  {
    label: 'Automatic conversion',
    value: status(
      overview.value?.settings?.automatic_conversion_enabled
    ),
  },
  {
    label: 'Manual currency selection',
    value: status(
      overview.value?.settings?.manual_selection_enabled
    ),
  },
  {
    label: 'IP geolocation',
    value: status(
      overview.value?.settings?.ip_geolocation_enabled
    ),
  },
])

async function loadOverview() {
  if (loading.value) {
    return
  }

  try {
    await international.loadOverview()
  } catch {
    // The store provides the visible error state.
  }
}

onMounted(loadOverview)
</script>

<template>
  <div class="international-overview">

    <!-- Page heading -->

    <header class="overview-header">
      <div>
        <h2>International Overview</h2>

        <p>
          Monitor international operations
          across the IVISION platform.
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

        {{ loading ? 'Loading...' : 'Refresh' }}
      </button>
    </header>

    <!-- API error -->

    <div
      v-if="error"
      class="error-message"
      role="alert"
    >
      <AlertCircle :size="20" />

      <div>
        <strong>
          Unable to load international overview
        </strong>

        <p>{{ error }}</p>
      </div>
    </div>

    <!-- Overview statistics -->

    <div class="statistics-grid">
      <InternationalStatCard
        v-for="item in statistics"
        :key="item.title"
        :title="item.title"
        :value="item.value"
        :description="item.description"
        :icon="item.icon"
        :loading="loading"
      />
    </div>

    <!-- Currency and country statistics -->

    <div class="overview-grid">

      <section class="overview-panel">
        <div class="panel-heading">
          <Coins :size="20" />

          <h3>Currency Management</h3>
        </div>

        <div class="detail-row">
          <span>Registered currencies</span>

          <strong>
            {{ overview?.currencies?.total ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Active currencies</span>

          <strong>
            {{ overview?.currencies?.active ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Inactive currencies</span>

          <strong>
            {{ overview?.currencies?.inactive ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Payment-enabled currencies</span>

          <strong>
            {{ overview?.currencies?.payment_enabled ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Conversion-enabled currencies</span>

          <strong>
            {{ overview?.currencies?.conversion_enabled ?? '—' }}
          </strong>
        </div>
      </section>

      <section class="overview-panel">
        <div class="panel-heading">
          <Globe :size="20" />

          <h3>International Markets</h3>
        </div>

        <div class="detail-row">
          <span>Total countries and territories</span>

          <strong>
            {{ overview?.countries?.total ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Active markets</span>

          <strong>
            {{ overview?.countries?.active ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Inactive markets</span>

          <strong>
            {{ overview?.countries?.inactive ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Registration-enabled markets</span>

          <strong>
            {{ overview?.countries?.registration_enabled ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Payment-enabled markets</span>

          <strong>
            {{ overview?.countries?.payment_enabled ?? '—' }}
          </strong>
        </div>
      </section>

      <!-- Exchange rates -->

      <section class="overview-panel">
        <div class="panel-heading">
          <ArrowLeftRight :size="20" />

          <h3>Exchange Rates</h3>
        </div>

        <div class="detail-row">
          <span>Total exchange rates</span>

          <strong>
            {{ overview?.exchange_rates?.total ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Current exchange rates</span>

          <strong>
            {{ overview?.exchange_rates?.current ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Manual exchange rates</span>

          <strong>
            {{ overview?.exchange_rates?.manual ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Automatic exchange rates</span>

          <strong>
            {{ overview?.exchange_rates?.automatic ?? '—' }}
          </strong>
        </div>
      </section>

      <!-- Regional pricing -->

      <section class="overview-panel">
        <div class="panel-heading">
          <Tags :size="20" />

          <h3>Regional Pricing</h3>
        </div>

        <div class="detail-row">
          <span>Total regional prices</span>

          <strong>
            {{ overview?.regional_pricing?.total ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Active regional prices</span>

          <strong>
            {{ overview?.regional_pricing?.active ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Test mode prices</span>

          <strong>
            {{ overview?.regional_pricing?.test_mode ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Live mode prices</span>

          <strong>
            {{ overview?.regional_pricing?.live_mode ?? '—' }}
          </strong>
        </div>
      </section>
    </div>

    <!-- Platform configuration -->

    <section class="overview-panel">
      <div class="panel-heading">
        <Settings :size="20" />

        <h3>International Configuration</h3>
      </div>

      <div
        v-for="item in configuration"
        :key="item.label"
        class="detail-row"
      >
        <span>{{ item.label }}</span>

        <strong>{{ item.value ?? '—' }}</strong>
      </div>
    </section>

    <!-- Security information -->

    <section class="security-information">
      <ShieldCheck :size="24" />

      <div>
        <strong>
          International Administration Controls
        </strong>

        <p>
          Administrative changes are subject to
          backend permissions, validation and
          audit requirements. Display currency
          availability does not automatically
          enable payment processing.
        </p>
      </div>
    </section>

  </div>
</template>

<style scoped>
.international-overview {
  display: flex;
  flex-direction: column;
  gap: 22px;
}

.overview-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 15px;
}

.overview-header h2 {
  font-size: 21px;
  font-weight: 650;
  color: #172033;
  margin: 0 0 7px;
}

.overview-header p {
  margin: 0;
  font-size: 13px;
  color: #64748b;
}

.refresh-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 15px;
  background: #ffffff;
  border: 1px solid #dbe2ea;
  border-radius: 7px;
  color: #172033;
  font-size: 13px;
  cursor: pointer;
}

.refresh-button:hover {
  background: #f8fafc;
}

.refresh-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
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
  padding: 22px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.panel-heading {
  display: flex;
  align-items: center;
  gap: 10px;
  color: #172033;
  margin-bottom: 15px;
}

.panel-heading h3 {
  font-size: 15px;
  font-weight: 600;
  margin: 0;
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
  color: #172033;
  font-weight: 600;
  text-align: right;
}

.error-message {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 16px;
  border: 1px solid #fecaca;
  background: #fef2f2;
  color: #991b1b;
  border-radius: 8px;
  font-size: 13px;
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
  font-size: 13px;
  line-height: 1.7;
  margin: 7px 0 0;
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
}
</style>