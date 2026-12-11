<script setup>
import {
  Landmark,
  LayoutDashboard
} from 'lucide-vue-next'

import { useFinanceStore } from '@/stores/finance'

import '@/assets/platform-finance.css'

import {
  selectedFinanceEnvironment
} from '@/stores/financeEnvironment'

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
  <section
    class="finance-module"
    :data-finance-mode="
      verifiedEnvironment
        ? (verifiedEnvironment.livemode ? 'live' : 'test')
        : 'unverified'
    "
  >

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
                ? 'Live Mode'
                : 'Test Mode'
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

    <div
      class="finance-mode-notice"

      v-if="
        selectedFinanceEnvironment !== 'live' &&
        (
          environmentLoading ||
          environmentError ||
          verifiedEnvironment?.livemode === false
        )
      "
    >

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


<style scoped>
/* IVISION FINANCE MODE COLOURS */

.finance-module[data-finance-mode="live"] {
  --finance-mode-background: #ECFDF5;
  --finance-mode-colour: #047857;
  --finance-mode-border: #A7F3D0;
}

.finance-module[data-finance-mode="test"] {
  --finance-mode-background: #FFFBEB;
  --finance-mode-colour: #B45309;
  --finance-mode-border: #FDE68A;
}

.finance-module[data-finance-mode="unverified"] {
  --finance-mode-background: #F1F5F9;
  --finance-mode-colour: #64748B;
  --finance-mode-border: #CBD5E1;
}


.finance-module[data-finance-mode="test"]
.finance-mode-badge {
  background: #FFFBEB !important;
  color: #B45309 !important;
  border: 1px solid #FDE68A !important;
}

.finance-module[data-finance-mode="live"]
.finance-mode-badge {
  background: #ECFDF5 !important;
  color: #047857 !important;
  border: 1px solid #A7F3D0 !important;
}

.finance-module[data-finance-mode="unverified"]
.finance-mode-badge {
  background: #F1F5F9 !important;
  color: #64748B !important;
  border: 1px solid #CBD5E1 !important;
}

.finance-mode-badge {
  font-weight: 600;
}


</style>
