<script setup>
import {
  ref,
  reactive,
  computed,
  onMounted,
  onBeforeUnmount
} from 'vue'
import {
  ShieldCheck,
  LockKeyhole,
  RefreshCw,
  Save
} from 'lucide-vue-next'

import { api } from '@/api/http'

const endpoint = '/admin/finance/settings/stripe'

import {
  selectedFinanceEnvironment
} from '@/stores/financeEnvironment'

const selectedEnvironment = ref('test')

const environmentLabel = computed(() =>
  selectedEnvironment.value === 'live'
    ? 'Live Mode'
    : 'Test Mode'
)

const settings = ref(null)

const runtimeEnvironment = ref(null)
const loading = ref(false)
const error = ref('')
const message = ref('')
const verified = ref(false)

const form = reactive({
  publishable_key: '',
  secret_key: '',
  webhook_secret: '',
  subscription_webhook_secret: ''
})

async function selectEnvironment(environment) {
  if (
    loading.value ||
    selectedEnvironment.value === environment
  ) return

  selectedEnvironment.value = environment
  selectedFinanceEnvironment.value = environment

  settings.value = null
  verified.value = false
  message.value = ''
  error.value = ''

  form.publishable_key = ''
  form.secret_key = ''
  form.webhook_secret = ''
    form.subscription_webhook_secret = ''

  await load()
}

async function load() {
  loading.value = true
  error.value = ''

  try {
    const response = await api(endpoint, {
      params: {
        environment: selectedEnvironment.value
      }
    })
    settings.value = response.data ?? response

    runtimeEnvironment.value =
      settings.value.runtime_environment
  } catch {
    error.value =
      'Stripe configuration unavailable or permission required.'
  } finally {
    loading.value = false
  }
}

async function verify() {
  if (loading.value) return

  loading.value = true
  error.value = ''
  message.value = ''
  verified.value = false

  try {
    await api(`${endpoint}/verify`, {
      method: 'POST',
      params: {
        environment: selectedEnvironment.value
      },
      body: {
        secret_key: form.secret_key
      }
    })

    verified.value = true

    message.value =
      `${environmentLabel.value} API key and account identity verified.`

  } catch {
    error.value =
      `Verification failed. Check your ${environmentLabel.value} credentials.`
  } finally {
    loading.value = false
  }
}

async function save() {
  if (loading.value || !settings.value) return

  loading.value = true
  error.value = ''
  message.value = ''

  try {
    const response = await api(endpoint, {
      method: 'PUT',
      params: {
        environment: selectedEnvironment.value
      },
      body: {
        ...form,
        credential_version:
          settings.value.credential_version
      }
    })

    settings.value = response.data ?? response

    runtimeEnvironment.value =
      settings.value.runtime_environment

    form.publishable_key = ''
    form.secret_key = ''
    form.webhook_secret = ''
    form.subscription_webhook_secret = ''

    verified.value = false

    message.value =
      'Credentials saved securely. Runtime activation pending.'

  } catch {
    error.value =
      'Unable to save credentials. Check configuration and permissions.'
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  selectedFinanceEnvironment.value =
    selectedEnvironment.value

  load()
})

onBeforeUnmount(() => {
  selectedFinanceEnvironment.value = null
})
</script>

<template>
  <section class="stripe-gateway">

    <header class="gateway-header">
      <div>
        <span class="gateway-eyebrow">
          IVISION PAYMENT INFRASTRUCTURE
        </span>

        <h2>Stripe Payment Gateway</h2>

        <p>
          Manage secure platform payment credentials.
        </p>
      </div>

      <span
        class="environment-badge"
        :class="{
          'test-badge': runtimeEnvironment === 'test',
          'live-badge': runtimeEnvironment === 'live',
          'inactive-badge': !runtimeEnvironment
        }"
      >
        {{
          runtimeEnvironment === 'live'
            ? 'Live Mode Active'
            : runtimeEnvironment === 'test'
              ? 'Test Mode Active'
              : 'Mode unverified'
        }}
      </span>
    </header>

    <div class="environment-selector">

      <button
        type="button"
        class="environment-option test-option"
        :class="{ selected: selectedEnvironment === 'test' }"
        :aria-pressed="selectedEnvironment === 'test'"
        :disabled="loading"
        @click="selectEnvironment('test')"
      >
        <strong>Test Mode</strong>
        <small>Development and simulated payments</small>
        <span class="test-badge">
          {{
            runtimeEnvironment === 'test'
              ? 'Current environment'
              : 'Test configuration'
          }}
        </span>
      </button>

      <button
        type="button"
        class="environment-option live-option"
        :class="{ selected: selectedEnvironment === 'live' }"
        :aria-pressed="selectedEnvironment === 'live'"
        :disabled="loading"
        @click="selectEnvironment('live')"
      >
        <strong>Live Mode</strong>
        <small>Production and real customer payments</small>
        <span
          :class="runtimeEnvironment === 'live'
            ? 'live-badge'
            : 'inactive-badge'"
        >
          {{
            runtimeEnvironment === 'live'
              ? 'Current environment'
              : 'Inactive'
          }}
        </span>
      </button>

    </div>

    <div class="gateway-notice">
      <ShieldCheck :size="22" />

      <p>
        Configure {{ environmentLabel }} credentials.
        Saving credentials does not change the active
        payment environment.
      </p>
    </div>

    <p v-if="error" class="gateway-error" role="alert">
      {{ error }}
    </p>

    <p v-if="message" class="gateway-success" role="status">
      {{ message }}
    </p>

    <p v-if="loading" class="gateway-loading">
      Loading {{ environmentLabel }} configuration...
    </p>

    <button
      v-if="error && !settings"
      type="button"
      :disabled="loading"
      @click="load"
    >
      <RefreshCw :size="16" />
      Retry
    </button>

    <template v-if="settings">

      <div class="gateway-summary">
        <div>
          <span>Configuration status</span>
          <strong class="configuration-status">
            {{ settings.status.replaceAll('_', ' ') }}
          </strong>
        </div>

        <div>
          <span>Stripe account</span>
          <strong>
            {{ settings.account_id || 'Not verified' }}
          </strong>
        </div>

        <div>
          <span>Runtime configuration</span>
          <strong>
            {{ settings.active ? 'Active' : 'Inactive' }}
          </strong>
        </div>

        <div>
          <span>Currency</span>
          <strong>{{ settings.currency }}</strong>
        </div>
      </div>

      <form @submit.prevent="save">

        <fieldset :disabled="loading">

          <label>
            Publishable key

            <input
              v-model.trim="form.publishable_key"
              type="password"
              autocomplete="off"
              :placeholder="`pk_${selectedEnvironment}_...`"
              maxlength="512"
              required
              @input="verified = false"
            />

            <small>
              {{ settings.publishable_key_configured
                ? 'Credential stored securely'
                : 'Not configured' }}
            </small>
          </label>

          <label>
            Secret API key

            <input
              v-model.trim="form.secret_key"
              type="password"
              autocomplete="new-password"
              :placeholder="`sk_${selectedEnvironment}_...`"
              maxlength="512"
              required
              @input="verified = false"
            />

            <small>
              {{ settings.secret_key_configured
                ? 'Credential stored securely'
                : 'Not configured' }}
            </small>
          </label>

          <label>
            Commerce webhook signing secret

            <input
              v-model.trim="form.webhook_secret"
              type="password"
              autocomplete="new-password"
              placeholder="whsec_..."
              maxlength="512"
              required
              @input="verified = false"
            />

            <small>
              {{ settings.webhook_secret_configured
                ? 'Credential stored securely'
                : 'Not configured' }}
            </small>
          </label>

          <label>
            Subscription webhook signing secret

            <input
              v-model.trim="form.subscription_webhook_secret"
              type="password"
              autocomplete="new-password"
              placeholder="whsec_..."
              maxlength="512"
              required
              @input="verified = false"
            />

            <small>
              {{
                settings.subscription_webhook_secret_configured
                  ? 'Credential stored securely'
                  : 'Not configured'
              }}
            </small>

            <small>
              Use the signing secret for the subscription
              webhook endpoint, not the commerce endpoint.
            </small>
          </label>

          <div class="gateway-actions">

            <button
              type="button"
              :disabled="!form.secret_key"
              @click="verify"
            >
              <RefreshCw :size="16" />
              Test Connection
            </button>

            <button
              type="submit"
              class="primary"
              :disabled="!verified"
            >
              <Save :size="16" />
              Save Configuration
            </button>

          </div>

        </fieldset>

      </form>

    </template>

    <div class="activation-panel">

      <div>
        <h3>Payment environment activation</h3>
        <p>
          Complete the following requirements before
          activating {{ environmentLabel }}.
        </p>

        <ul
          v-if="settings?.activation_blockers?.length"
          class="activation-requirements"
        >
          <li
            v-for="requirement in settings.activation_blockers"
            :key="requirement"
          >
            {{ requirement }}
          </li>
        </ul>
      </div>

      <button
        type="button"
        disabled
        :title="`${environmentLabel} activation requirements are incomplete`"
      >
        <LockKeyhole :size="16" />
        Activate {{ environmentLabel }}
      </button>

    </div>

    <footer class="gateway-footer">
      <LockKeyhole :size="16" />
      Stored credentials are encrypted and never displayed.
    </footer>

  </section>
</template>

<style scoped>

.environment-selector {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
  margin-top: 24px;
}

.environment-option {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  text-align: left;
  padding: 20px;
  gap: 10px;
  border: 1px solid #cbd5e1;
  border-radius: 10px;
  background: #fff;
}

.environment-option strong {
  font-size: 17px;
}

.environment-option small {
  margin: 0;
  font-size: 13px;
}

.test-option.selected {
  border-color: #D97706;
  background: #FFFBEB;
  box-shadow: 0 0 0 1px #D97706;
}

.live-option.selected {
  border-color: #64748B;
  background: #F8FAFC;
  box-shadow: 0 0 0 1px #64748B;
}

.environment-badge,
.live-badge,
.inactive-badge {
  display: inline-flex;
  padding: 7px 12px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
}

.live-badge {
  color: #047857;
  background: #ECFDF5;
  border: 1px solid #A7F3D0;
}

.inactive-badge {
  color: #64748B;
  background: #F1F5F9;
  border: 1px solid #CBD5E1;
}

.configuration-status {
  text-transform: capitalize;
}

.gateway-loading {
  padding: 16px;
  color: #64748B;
}

.activation-panel {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 20px;
  padding: 20px;
  margin-top: 24px;
  background: #F8FAFC;
  border: 1px solid #E2E8F0;
  border-radius: 10px;
}

.activation-requirements {
  margin: 12px 0 0;
  padding-left: 20px;
  color: #475569;
  font-size: 13px;
  line-height: 1.8;
}

.activation-panel h3 {
  font-size: 15px;
  margin: 0 0 8px;
}

.activation-panel p {
  font-size: 13px;
  color: #64748B;
  margin: 0;
}

@media (max-width: 640px) {
  .environment-selector {
    grid-template-columns: 1fr;
  }
}

.stripe-gateway {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 26px;
  margin-bottom: 24px;
  color: #0f172a;
}

.gateway-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 16px;
  flex-wrap: wrap;
}

.gateway-eyebrow {
  color: #64748b;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 1.4px;
}

.gateway-header h2 {
  margin: 8px 0;
  font-size: 23px;
}

.gateway-header p {
  color: #64748b;
  font-size: 14px;
}

.test-badge {
  background: #FFFBEB;
  color: #B45309;
  border: 1px solid #FDE68A;
  padding: 7px 12px;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
}

.gateway-notice {
  display: flex;
  align-items: center;
  gap: 12px;
  background: #eff6ff;
  color: #1e40af;
  padding: 14px;
  border-radius: 8px;
  margin: 20px 0;
  font-size: 13px;
}

.gateway-summary {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  margin: 20px 0;
}

.gateway-summary div {
  background: #f8fafc;
  padding: 16px;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
}

.gateway-summary span,
.gateway-summary strong {
  display: block;
  overflow-wrap: anywhere;
}

.gateway-summary span {
  color: #64748b;
  font-size: 12px;
  margin-bottom: 7px;
}

fieldset {
  border: 0;
  padding: 0;
  margin: 0;
  min-width: 0;
}

label {
  display: block;
  font-size: 14px;
  font-weight: 600;
  margin: 18px 0;
}

input {
  display: block;
  width: 100%;
  box-sizing: border-box;
  padding: 12px;
  margin-top: 8px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  font: inherit;
}

small {
  display: block;
  margin-top: 6px;
  color: #64748b;
  font-weight: 400;
}

.gateway-actions {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 18px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #fff;
  color: #0f172a;
  cursor: pointer;
  font-weight: 600;
}

button.primary {
  background: #005eb8;
  border-color: #005eb8;
  color: #fff;
}

button:disabled {
  opacity: .5;
  cursor: not-allowed;
}

.gateway-footer {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #64748b;
  font-size: 12px;
  margin-top: 22px;
}

.gateway-error {
  color: #b91c1c;
  padding: 12px;
  background: #fef2f2;
  border-radius: 6px;
}

.gateway-success {
  color: #047857;
  padding: 12px;
  background: #ecfdf5;
  border-radius: 6px;
}

@media (max-width: 640px) {
  .stripe-gateway {
    padding: 16px;
  }

  .gateway-summary {
    grid-template-columns: 1fr;
  }

  input {
    font-size: 16px;
  }
}
</style>
