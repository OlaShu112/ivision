<script setup>
import RegistrarActivationControls from
  '@/components/admin/domain-management/RegistrarActivationControls.vue'

import RegistrarCredentialForm from
  '@/components/admin/domain-management/RegistrarCredentialForm.vue'

import { watch } from 'vue'

const props = defineProps({
  permissions: {
    type: Array,
    default: () => [],
  },
})

const balance = ref(null)

import {
  ref,
  computed,
  onMounted,
} from 'vue'

import {
  Server,
  ShieldCheck,
  RefreshCw,
  ExternalLink,
  Wallet,
} from 'lucide-vue-next'

import { domainAdminApi } from
  '@/services/domain-management/domainAdminApi'

const registrars = ref([])
const environment = ref('production')

watch(environment, () => {
  balance.value = null
})

const loading = ref(false)
const error = ref('')

const registrar = computed(() =>
  registrars.value.find(
    item => item.code === 'namecheap'
  )
)

const configuration = computed(() =>
  registrar.value?.environments?.find(
    item => item.environment === environment.value
  )
)

const credentials = computed(() => [
  {
    label: 'API Username',
    configured:
      configuration.value?.api_username_configured,
  },
  {
    label: 'API Key',
    configured:
      configuration.value?.api_key_configured,
  },
  {
    label: 'Account Username',
    configured:
      configuration.value?.account_username_configured,
  },
  {
    label: 'Whitelisted IPv4 Address',
    configured:
      configuration.value?.client_ip_configured,
  },
])

async function loadRegistrars() {
  if (loading.value) return

  loading.value = true
  error.value = ''
  registrars.value = []

  try {
    const response = await domainAdminApi.registrars()

    registrars.value = response.data || []
  } catch (exception) {
    error.value =
      exception.message ||
      'Unable to load registrar configuration.'
  } finally {
    loading.value = false
  }
}

onMounted(loadRegistrars)
</script>

<template>
  <section>

    <header class="registrar-heading">

      <div>
        <div class="eyebrow">
          IVISION DOMAIN INFRASTRUCTURE
        </div>

        <h2>Registrar Settings</h2>

        <p class="page-description">
          Configure registrar connectivity,
          environments and domain account funding.
        </p>
      </div>

      <button
        class="secondary-button"
        :disabled="loading"
        @click="loadRegistrars"
      >
        <RefreshCw :size="16" />
        Refresh
      </button>

    </header>

    <p v-if="error" class="error" role="alert">
      {{ error }}
    </p>

    <article class="admin-panel">

      <div class="provider-heading">

        <div class="provider-icon">
          <Server :size="26" />
        </div>

        <div class="provider-information">
          <h2>{{ registrar?.name ?? 'Namecheap' }}</h2>

          <p>Domain registrar provider</p>
        </div>

        <span
          class="status"
          :class="{ active: configuration?.is_active }"
        >
          {{
            configuration
              ? configuration.status.replaceAll('_', ' ')
              : 'Unknown'
          }}
        </span>

      </div>

      <div class="environment-tabs">

        <button
          v-for="mode in ['sandbox', 'production']"
          :key="mode"
          type="button"
          :class="{ selected: environment === mode }"
          :aria-pressed="environment === mode"
          @click="environment = mode"
        >
          {{ mode === 'sandbox' ? 'Sandbox' : 'Production' }}
          Mode
        </button>

      </div>

      <div class="environment-description">
        <strong>
          {{
            environment === 'production'
              ? 'Production Environment'
              : 'Sandbox Environment'
          }}
        </strong>

        <p>
          {{
            environment === 'production'
              ? 'Real domain registrations and registrar charges.'
              : 'Simulated domain operations for development and testing.'
          }}
        </p>
      </div>

      <div
        v-for="item in credentials"
        :key="item.label"
        class="detail-row"
      >
        <span>{{ item.label }}</span>

        <strong>
          {{
            configuration
              ? item.configured
                ? 'Configured'
                : 'Not configured'
              : 'Unknown'
          }}
        </strong>
      </div>

      <div class="detail-row">
        <span>Connection verified</span>

        <strong>
          {{
            configuration?.verified_at
              ? new Date(
                  configuration.verified_at
                ).toLocaleString('en-GB')
              : 'Not verified'
          }}
        </strong>
      </div>

      <div class="detail-row">
        <span>Environment activation</span>

        <strong>
          {{
            configuration
              ? configuration.is_active
                ? 'Active'
                : 'Inactive'
              : 'Unknown'
          }}
        </strong>
      </div>

      <RegistrarCredentialForm
        :key="environment"
        :environment="environment"
        :configuration="configuration"
        :permissions="props.permissions"
        @updated="loadRegistrars"
        @balance="balance = $event"
      />

      <RegistrarActivationControls
        :key="'activation-' + environment"
        :environment="environment"
        :configuration="configuration"
        :permissions="props.permissions"
        @updated="loadRegistrars"
      />

      <a
        :href="environment === 'sandbox'
          ? 'https://www.sandbox.namecheap.com/'
          : 'https://www.namecheap.com/'"
        target="_blank"
        rel="noopener noreferrer"
        class="primary-button"
      >
        Open Namecheap Account
        <ExternalLink :size="15" />
      </a>

    </article>

    <article class="admin-panel">

      <div class="panel-heading">
        <h2>Registrar Account Balance</h2>
        <Wallet :size="22" />
      </div>

      <div class="balance-grid">

        <div>
          <span>Available Balance</span>
          <strong>
            {{ balance
              ? balance.currency + ' ' + balance.available_balance
              : '—'
            }}
          </strong>
        </div>

        <div>
          <span>Required Renewal Funds</span>
          <strong>
            {{ balance
              ? balance.currency + ' ' + balance.renewal_funds_required
              : '—'
            }}
          </strong>
        </div>

        <div>
          <span>Account Currency</span>
          <strong>{{ balance?.currency ?? '—' }}</strong>
        </div>

      </div>

      <p class="page-description">
        {{ balance
          ? 'Last retrieved: ' +
            new Date(balance.retrieved_at).toLocaleString('en-GB')
          : 'Verify the registrar connection or refresh the balance.'
        }}
      </p>

    </article>

  </section>
</template>

<style scoped>
.registrar-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 15px;
  margin-bottom: 24px;
}

.registrar-heading h2 {
  font-size: 25px;
  margin-top: 8px;
}

.provider-heading {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 15px;
  margin-bottom: 24px;
}

.provider-icon {
  width: 56px;
  height: 56px;
  display: grid;
  place-items: center;
  background: #f1f5f9;
  color: #142033;
  border-radius: 10px;
}

.provider-information {
  flex: 1;
}

.provider-information p {
  color: #64748b;
  font-size: 13px;
  margin: 5px 0 0;
}

.status {
  background: #f1f5f9;
  color: #475569;
  padding: 7px 12px;
  border-radius: 6px;
  font-size: 12px;
  text-transform: capitalize;
}

.status.active {
  background: #ecfdf5;
  color: #047857;
}

.environment-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  padding: 6px;
  background: #f1f5f9;
  border-radius: 8px;
  margin-bottom: 22px;
}

.environment-tabs button {
  flex: 1;
  padding: 12px;
  border: 0;
  border-radius: 6px;
  background: transparent;
  color: #475569;
  cursor: pointer;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
}

.environment-tabs button.selected {
  background: #142033;
  color: #fff;
}

.environment-description {
  padding: 16px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  margin-bottom: 12px;
}

.environment-description p,
.security-notice p {
  font-size: 13px;
  line-height: 1.6;
  margin: 7px 0 0;
}

.detail-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  padding: 16px 0;
  border-bottom: 1px solid #e2e8f0;
  font-size: 13px;
}

.security-notice {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 16px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  margin: 24px 0;
}

.security-notice svg {
  flex-shrink: 0;
}

.primary-button {
  text-decoration: none;
}

.balance-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 15px;
}

.balance-grid > div {
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  padding: 20px;
}

.balance-grid span {
  display: block;
  color: #64748b;
  font-size: 13px;
}

.balance-grid strong {
  display: block;
  font-size: 28px;
  margin-top: 12px;
}

.error {
  padding: 14px;
  background: #fef2f2;
  color: #b91c1c;
  border-radius: 7px;
}

@media (max-width: 700px) {
  .balance-grid {
    grid-template-columns: 1fr;
  }
}
</style>
