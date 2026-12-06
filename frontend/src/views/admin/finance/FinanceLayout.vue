<script setup>
import {
  Landmark,
  LayoutDashboard
} from 'lucide-vue-next'

import { useFinanceStore } from '@/stores/finance'

import '@/assets/platform-finance.css'

const finance = useFinanceStore()

const navigation = [
  {
    label: 'Settings',
    route: 'admin-finance-settings',
    icon: LayoutDashboard
  },

  {
    label: 'Overview',
    route: 'admin-finance-overview',
    icon: LayoutDashboard
  },
  {
    label: 'Transactions',
    route: 'admin-finance-transactions',
    icon: LayoutDashboard
  },
  {
    label: 'Invoices',
    route: 'admin-finance-invoices',
    icon: LayoutDashboard
  },
  {
    label: 'Payments',
    route: 'admin-finance-payments',
    icon: LayoutDashboard
  },
  {
    label: 'Expenses',
    route: 'admin-finance-expenses',
    icon: LayoutDashboard
  },
  {
    label: 'Credit Notes',
    route: 'admin-finance-credit-notes',
    icon: LayoutDashboard
  },
  {
    label: 'Tax Management',
    route: 'admin-finance-tax-rates',
    icon: LayoutDashboard
  },
  {
    label: 'Reconciliation',
    route: 'admin-finance-reconciliation',
    icon: LayoutDashboard
  },
  {
    label: 'Reports',
    route: 'admin-finance-reports',
    icon: LayoutDashboard
  },
]

import {
  ref as environmentRef,
  onMounted as environmentMounted
} from 'vue'

import { api as environmentApi } from '@/api/http'

const verifiedEnvironment = environmentRef(null)
const environmentLoading = environmentRef(true)
const environmentError = environmentRef('')

async function verifyFinanceEnvironment() {
  environmentLoading.value = true
  environmentError.value = ''
  verifiedEnvironment.value = null

  try {
    const response = await environmentApi(
      '/admin/finance/environment'
    )

    const data = response?.data ?? response

    if (
      typeof data?.livemode !== 'boolean' ||
      typeof data?.live_operations_enabled !== 'boolean'
    ) {
      throw new Error('Invalid financial environment response.')
    }

    verifiedEnvironment.value = data

  } catch (error) {
    environmentError.value =
      'Unable to verify the financial environment.'

  } finally {
    environmentLoading.value = false
  }
}

environmentMounted(verifyFinanceEnvironment)

</script>

<template>
  <section class="finance-module">

    <header class="finance-module-header">

      <div class="finance-module-heading">

        <div class="finance-module-icon">
          <Landmark :size="28" />
        </div>

        <div>
          <h1>Finance</h1>

          <p>
            IVISION platform financial management
          </p>
        </div>

      </div>

      <span
        class="finance-mode-badge"
        :class="{
          'finance-mode-live':
            verifiedEnvironment?.livemode === true
        }"
      >
        {{
          environmentLoading
            ? 'Verifying mode...'
            : verifiedEnvironment === null
              ? 'Mode unverified'
              : verifiedEnvironment.livemode
                ? 'Live mode'
                : 'Test mode'
        }}
      </span>

    </header>

    <nav
      class="finance-navigation"
      aria-label="Finance navigation"
    >

      <RouterLink
        v-for="item in navigation"
        :key="item.route"
        :to="{ name: item.route }"
        active-class="finance-nav-active"
        class="finance-nav-link"
      >

        <component
          :is="item.icon"
          :size="18"
        />

        {{ item.label }}

      </RouterLink>

    </nav>

    <div class="finance-mode-notice">

      <template v-if="environmentLoading">
        Verifying financial environment...
      </template>

      <template v-else-if="environmentError">
        {{ environmentError }}

        <button
          type="button"
          class="finance-button"
          @click="verifyFinanceEnvironment"
        >
          Retry
        </button>
      </template>

      <template v-else-if="verifiedEnvironment?.livemode">
        Live financial environment.

        {{
          verifiedEnvironment.live_operations_enabled
            ? 'Live administrative writes are enabled.'
            : 'Live administrative writes remain restricted.'
        }}
      </template>

      <template v-else>
        Test financial environment.
      </template>

    </div>



    <RouterView />

  </section>
</template>
