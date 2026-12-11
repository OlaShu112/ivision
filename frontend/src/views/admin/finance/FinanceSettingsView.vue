<script setup>
import StripeGatewaySettings from '@/components/admin/finance/StripeGatewaySettings.vue'

import { ref, computed, onMounted } from 'vue'

import {
  Settings,
  ShieldCheck,
  CreditCard,
  Wallet,
  RefreshCw,
  LockKeyhole,
  Percent,
  CheckCircle,
  XCircle
} from 'lucide-vue-next'

import { api } from '@/api/http'

import {
  financeError,
  formatMoney
} from '@/utils/finance'

const settings = ref(null)
const loading = ref(false)
const error = ref('')
const search = ref('')

const environment = computed(() =>
  settings.value?.environment || {}
)

const stripe = computed(() =>
  settings.value?.stripe || {}
)

const refunds = computed(() =>
  settings.value?.refunds || {}
)

const payouts = computed(() =>
  settings.value?.payouts || {}
)

const commissions = computed(() =>
  settings.value?.commissions || {}
)

const permissions = computed(() =>
  settings.value?.permissions?.available || []
)

const granted = computed(() =>
  settings.value?.permissions?.granted || []
)

const filteredPermissions = computed(() =>
  permissions.value.filter(permission =>
    permission.toLowerCase().includes(
      search.value.toLowerCase()
    )
  )
)

const profiles = computed(() =>
  settings.value?.permissions?.profiles || {}
)

const groups = computed(() => [
  {
    title: 'Financial environment',
    icon: Settings,
    items: [
      {
        label: 'Default reporting environment',
        value: environment.value.livemode
          ? 'Live'
          : 'Test'
      },
      {
        label: 'Default currency',
        value: environment.value.currency
      },
      {
        label: 'Live administrative writes',
        enabled: environment.value.live_operations_enabled
      }
    ]
  },
  {
    title: 'Stripe integration',
    icon: CreditCard,
    items: [
      {
        label: 'API credential configured',
        enabled: stripe.value.configured
      },
      {
        label: 'Configured key environment',
        value: stripe.value.mode
      },
      {
        label: 'Webhook secret configured',
        enabled: stripe.value.webhook_configured
      },
      {
        label: 'Stripe Connect',
        enabled: stripe.value.connect_enabled
      }
    ]
  },
  {
    title: 'Commission configuration',
    icon: Percent,
    items: [
      {
        label: 'Default commission',
        value: `${commissions.value.default_percentage}%`
      }
    ]
  },
  {
    title: 'Refund configuration',
    icon: RefreshCw,
    items: [
      {
        label: 'Refund functionality flag',
        enabled: refunds.value.enabled
      },
      {
        label: 'Live refunds allowed by configuration',
        enabled: refunds.value.allow_live
      },
      {
        label: 'Partial refunds',
        enabled: refunds.value.partial_refunds
      }
    ]
  },
  {
    title: 'Merchant payout configuration',
    icon: Wallet,
    items: [
      {
        label: 'Payout functionality flag',
        enabled: payouts.value.enabled
      },
      {
        label: 'Live payouts allowed by configuration',
        enabled: payouts.value.allow_live
      },
      {
        label: 'Minimum payout',
        value: formatMoney(
          payouts.value.minimum_amount_minor,
          environment.value.currency || 'GBP'
        )
      },
      {
        label: 'Holding period',
        value: `${payouts.value.holding_period_days} days`
      }
    ]
  }
])

async function loadSettings() {
  if (loading.value) return

  loading.value = true
  error.value = ''
  settings.value = null

  try {
    const response = await api(
      '/admin/finance/settings'
    )

    settings.value = response.data ?? response

  } catch (exception) {
    error.value = financeError(exception)

  } finally {
    loading.value = false
  }
}

onMounted(loadSettings)
</script>

<template>
  <div class="finance-settings">

    <header class="finance-settings-header">

      <div>
        <span class="finance-settings-eyebrow">
          IVISION FINANCIAL GOVERNANCE
        </span>

        <h1>Finance Settings</h1>

        <p>
          Monitor financial configuration,
          operational restrictions and administrator access.
        </p>
      </div>

      <button
        class="finance-button"
        :disabled="loading"
        @click="loadSettings"
      >
        <RefreshCw :size="16" />
        Refresh
      </button>

    </header>

    <div v-if="loading" class="finance-settings-panel">
      Loading financial configuration...
    </div>

    <div
      v-if="error"
      class="finance-error"
      role="alert"
    >
      {{ error }}
    </div>

    <template v-if="settings">

      <StripeGatewaySettings
        v-if="granted.includes('finance.gateway.manage')"
      />


      <div class="finance-settings-notice">

        <ShieldCheck :size="24" />

        <div>
          <strong>Protected financial configuration</strong>

          <p>
            Financial settings are controlled by the backend.
            Configuration flags do not independently confirm
            operational readiness or payment connectivity.
          </p>
        </div>

      </div>

      <div class="finance-settings-grid">

        <section
          v-for="group in groups"
          :key="group.title"
          class="finance-settings-panel"
        >

          <div class="finance-settings-panel-title">

            <component
              :is="group.icon"
              :size="21"
            />

            <h2>{{ group.title }}</h2>

          </div>

          <div
            v-for="item in group.items"
            :key="item.label"
            class="finance-settings-row"
          >

            <span>{{ item.label }}</span>

            <strong v-if="item.enabled === undefined">
              {{ item.value }}
            </strong>

            <span
              v-else
              class="finance-settings-status"
              :class="item.enabled
                ? 'status-enabled'
                : 'status-restricted'"
            >
              {{ item.enabled ? 'Enabled' : 'Restricted' }}
            </span>

          </div>

        </section>

        <section class="finance-settings-panel">

          <div class="finance-settings-panel-title">
            <LockKeyhole :size="21" />
            <h2>Security controls</h2>
          </div>

          <p>
            Financial access is enforced by backend
            authentication and permission middleware.
          </p>

          <p>
            Live administrative writes require explicit
            backend configuration.
          </p>

          <p>
            Stripe credentials are never displayed here.
          </p>

        </section>

      </div>

      <section class="finance-settings-panel">

        <div class="finance-settings-panel-title">
          <ShieldCheck :size="21" />
          <h2>My financial permissions</h2>
        </div>

        <div class="finance-settings-permission-summary">

          <div>
            <span>Available permissions</span>
            <strong>{{ permissions.length }}</strong>
          </div>

          <div>
            <span>Granted permissions</span>
            <strong>{{ granted.length }}</strong>
          </div>

          <div>
            <span>Restricted permissions</span>
            <strong>
              {{ permissions.filter(
                p => !granted.includes(p)
              ).length }}
            </strong>
          </div>

        </div>

        <input
          v-model="search"
          class="finance-settings-search"
          placeholder="Search financial permissions..."
          aria-label="Search financial permissions"
        />

        <div class="finance-table-wrapper">

          <table class="finance-table">

            <thead>
              <tr>
                <th>Permission</th>
                <th>Access status</th>
              </tr>
            </thead>

            <tbody>

              <tr
                v-for="permission in filteredPermissions"
                :key="permission"
              >

                <td>{{ permission }}</td>

                <td>

                  <span
                    class="finance-settings-status"
                    :class="granted.includes(permission)
                      ? 'status-enabled'
                      : 'status-restricted'"
                  >

                    <CheckCircle
                      v-if="granted.includes(permission)"
                      :size="14"
                    />

                    <XCircle v-else :size="14" />

                    {{ granted.includes(permission)
                      ? 'Granted'
                      : 'Not granted' }}

                  </span>

                </td>

              </tr>

            </tbody>

          </table>

          <p v-if="!filteredPermissions.length">
            No matching permissions.
          </p>

        </div>

      </section>

      <section class="finance-settings-panel">

        <div class="finance-settings-panel-title">
          <ShieldCheck :size="21" />
          <h2>Finance permission profiles</h2>
        </div>

        <div class="finance-settings-grid">

          <div
            v-for="(profilePermissions, profile) in profiles"
            :key="profile"
            class="finance-settings-profile"
          >

            <strong>
              {{ profile.replaceAll('_', ' ') }}
            </strong>

            <p>
              {{ profilePermissions.length }}
              configured permissions
            </p>

          </div>

        </div>

      </section>

    </template>

  </div>
</template>
