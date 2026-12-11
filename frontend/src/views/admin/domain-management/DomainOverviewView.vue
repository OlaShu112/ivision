<script setup>
import { ref, computed, onMounted } from 'vue'

import {
  Globe,
  CheckCircle,
  Clock,
  CalendarClock,
  AlertCircle,
  Layers,
  Tag,
  Percent,
  RefreshCw,
  Server,
  Wallet,
} from 'lucide-vue-next'

import { domainAdminApi } from
  '@/services/domain-management/domainAdminApi'

const props = defineProps({
  permissions: {
    type: Array,
    default: () => [],
  },
})

const data = ref(null)
const loading = ref(false)
const error = ref('')

const statistics = computed(() => [
  {
    label: 'Total Domains',
    value: data.value?.statistics?.total_domains,
    description: 'All domain records in this environment',
    icon: Globe,
  },
  {
    label: 'Active Domains',
    value: data.value?.statistics?.active_domains,
    description: 'Successfully registered domains',
    icon: CheckCircle,
  },
  {
    label: 'Pending Registrations',
    value: data.value?.statistics?.pending_registrations,
    description: 'Awaiting registrar completion',
    icon: Clock,
  },
  {
    label: 'Expiring Domains',
    value: data.value?.statistics?.expiring_domains,
    description: 'Expiring within 30 days',
    icon: CalendarClock,
  },
  {
    label: 'Expired Domains',
    value: data.value?.statistics?.expired_domains,
    description: 'Domains past their expiry date',
    icon: AlertCircle,
  },
  {
    label: 'Domain Extensions',
    value: data.value?.statistics?.total_extensions,
    description: 'Configured extension records',
    icon: Layers,
  },
  {
    label: 'Pricing Records',
    value: data.value?.statistics?.pricing_records,
    description: 'Registration and renewal pricing',
    icon: Tag,
  },
  {
    label: 'Active Promotions',
    value: data.value?.statistics?.active_promotions,
    description: 'Currently effective promotions',
    icon: Percent,
  },
])

async function loadOverview() {
  if (loading.value) return

  loading.value = true
  error.value = ''
  data.value = null

  try {
    const response = await domainAdminApi.overview()

    data.value = response.data
  } catch (exception) {
    error.value =
      exception.message ||
      'Unable to load Domain Overview.'
  } finally {
    loading.value = false
  }
}

onMounted(loadOverview)
</script>

<template>
  <section>

    <header class="overview-heading">
      <div>
        <div class="eyebrow">
          IVISION DOMAIN OPERATIONS
        </div>

        <h2>Domain Overview</h2>

        <p class="page-description">
          Monitor domain registrations, registrar
          connectivity and marketplace readiness.
        </p>
      </div>

      <button
        class="secondary-button"
        :disabled="loading"
        @click="loadOverview"
      >
        <RefreshCw :size="16" />
        Refresh
      </button>
    </header>

    <p
      v-if="error"
      class="error-message"
      role="alert"
    >
      {{ error }}
    </p>

    <div class="statistics-grid">

      <article
        v-for="item in statistics"
        :key="item.label"
        class="statistic-card"
      >
        <div class="statistic-heading">
          <span>{{ item.label }}</span>

          <component
            :is="item.icon"
            :size="20"
          />
        </div>

        <strong>{{ item.value ?? '—' }}</strong>

        <small>{{ item.description }}</small>
      </article>

    </div>

    <div class="overview-panels">

      <article class="admin-panel">
        <div class="panel-heading">
          <h2>Registrar Status</h2>
          <Server :size="21" />
        </div>

        <div class="detail-row">
          <span>Registrar provider</span>
          <strong>
            {{ data?.registrar?.name ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Configured environment</span>
          <strong class="capitalise">
            {{ data?.environment ?? '—' }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Connection</span>

          <strong>
            {{
              data
                ? data.registrar.verified
                  ? 'Verified'
                  : 'Not verified'
                : '—'
            }}
          </strong>
        </div>

        <div class="detail-row">
          <span>Registrar activation</span>

          <strong>
            {{
              data
                ? data.registrar.active
                  ? 'Active'
                  : 'Inactive'
                : '—'
            }}
          </strong>
        </div>

        <RouterLink
          v-if="props.permissions.includes(
            'domains.registrar.view'
          )"
          to="/admin/domains/registrars"
          class="primary-button"
        >
          Registrar Settings
        </RouterLink>

      </article>

      <article class="admin-panel">
        <div class="panel-heading">
          <h2>Domain Revenue</h2>
          <Wallet :size="21" />
        </div>

        <div class="revenue-value">
          {{
            data?.statistics?.revenue_minor == null
              ? '—'
              : new Intl.NumberFormat('en-GB', {
                  style: 'currency',
                  currency: 'GBP',
                }).format(
                  data.statistics.revenue_minor / 100
                )
          }}
        </div>

        <p class="page-description">
          Revenue reporting will become available
          when domain payment settlement is integrated.
        </p>
      </article>

    </div>

    <article class="admin-panel">

      <div class="panel-heading">
        <h2>Operational Readiness</h2>
      </div>

      <div
        v-for="(label, key) in {
          search_enabled: 'Real-time domain search',
          checkout_enabled: 'Domain checkout',
          registration_enabled: 'Domain registration',
          renewal_enabled: 'Domain renewals',
          publication_enabled: 'Website publication',
        }"
        :key="key"
        class="detail-row"
      >
        <span>{{ label }}</span>

        <span
          class="status"
          :class="{
            enabled: data?.capabilities?.[key] === true
          }"
        >
          {{
            data
              ? data.capabilities[key]
                ? 'Enabled'
                : 'Disabled'
              : 'Unknown'
          }}
        </span>
      </div>

    </article>

  </section>
</template>

<style scoped>
.overview-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 15px;
  margin-bottom: 24px;
}

.overview-heading h2 {
  margin-top: 8px;
  font-size: 25px;
}

.statistic-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  color: #64748b;
}

.statistic-card small {
  display: block;
  font-size: 12px;
  color: #64748b;
  margin-top: 10px;
  line-height: 1.5;
}

.overview-panels {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}

.detail-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 15px;
  padding: 15px 0;
  border-bottom: 1px solid #e2e8f0;
  font-size: 13px;
}

.primary-button {
  margin-top: 20px;
  text-decoration: none;
}

.capitalise {
  text-transform: capitalize;
}

.revenue-value {
  font-size: 36px;
  font-weight: 700;
  margin: 24px 0;
}

.status {
  padding: 5px 10px;
  border-radius: 5px;
  background: #f1f5f9;
  color: #64748b;
  font-size: 12px;
}

.status.enabled {
  background: #ecfdf5;
  color: #047857;
}

.error-message {
  padding: 14px;
  background: #fef2f2;
  color: #b91c1c;
  border-radius: 8px;
}

@media (max-width: 800px) {
  .overview-panels {
    grid-template-columns: 1fr;
    gap: 0;
  }
}
</style>
