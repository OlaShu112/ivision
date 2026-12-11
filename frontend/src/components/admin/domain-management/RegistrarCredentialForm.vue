<script setup>
import { ref, reactive, watch } from 'vue'

import {
  Save,
  ShieldCheck,
  RefreshCw,
  Eye,
  EyeOff,
} from 'lucide-vue-next'

import {
  domainAdminApi,
  domainRegistrarConnectionApi,
} from '@/services/domain-management/domainAdminApi'

const props = defineProps({
  environment: {
    type: String,
    required: true,
  },

  configuration: {
    type: Object,
    default: null,
  },

  permissions: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits([
  'updated',
  'balance',
])

const busy = ref(false)
const error = ref('')
const message = ref('')
const showKey = ref(false)

const form = reactive({
  api_username: '',
  api_key: '',
  account_username: '',
  client_ip: '',
})

function reset() {
  Object.assign(form, {
    api_username: '',
    api_key: '',
    account_username: '',
    client_ip: '',
  })

  showKey.value = false
}

watch(
  () => props.environment,
  () => {
    reset()
    error.value = ''
    message.value = ''
  }
)

function permitted(permission) {
  return props.permissions.includes(permission)
}

async function save() {
  if (
    busy.value ||
    !props.configuration ||
    props.configuration.is_active ||
    !permitted('domains.registrar.manage')
  ) return

  busy.value = true
  error.value = ''
  message.value = ''

  try {
    const response =
      await domainAdminApi.saveRegistrarCredentials(
        props.environment,
        {
          ...form,
          credential_version:
            props.configuration.credential_version,
        }
      )

    message.value =
      response.message ||
      'Registrar credentials saved securely.'

    reset()

    emit('updated')
    emit('balance', null)

  } catch (exception) {
    error.value =
      exception.message ||
      'Unable to save registrar credentials.'

  } finally {
    form.api_key = ''
    showKey.value = false
    busy.value = false
  }
}

async function verify() {
  if (
    busy.value ||
    !permitted('domains.registrar.verify')
  ) return

  busy.value = true
  error.value = ''
  message.value = ''

  try {
    const response =
      await domainRegistrarConnectionApi.verify(
        props.environment
      )

    message.value = response.message

    emit('balance', response.data.balance)
    emit('updated')

  } catch (exception) {
    error.value =
      exception.message ||
      'Registrar verification failed.'

  } finally {
    busy.value = false
  }
}

async function refreshBalance() {
  if (busy.value) return

  busy.value = true
  error.value = ''

  try {
    const response =
      await domainRegistrarConnectionApi.balance(
        props.environment
      )

    emit('balance', response.data)

  } catch (exception) {
    error.value =
      exception.message ||
      'Unable to retrieve balance.'

    emit('balance', null)

  } finally {
    busy.value = false
  }
}
</script>

<template>
  <section class="credential-configuration">

    <h2>API Configuration</h2>

    <p v-if="error" role="alert" class="error">
      {{ error }}
    </p>

    <p v-if="message" role="status" class="success">
      {{ message }}
    </p>

    <form
      v-if="permitted('domains.registrar.manage')"
      @submit.prevent="save"
      autocomplete="off"
    >
      <fieldset
        :disabled="
          busy ||
          !configuration ||
          configuration.is_active
        "
      >
        <div class="credential-grid">

          <label>
            API Username

            <input
              v-model.trim="form.api_username"
              maxlength="150"
              autocomplete="off"
              placeholder="Namecheap username"
              required
            />
          </label>

          <label>
            Account Username

            <input
              v-model.trim="form.account_username"
              maxlength="150"
              autocomplete="off"
              placeholder="Namecheap username"
              required
            />
          </label>

          <label>
            API Key

            <div class="password-field">

              <input
                v-model="form.api_key"
                :type="showKey ? 'text' : 'password'"
                maxlength="512"
                autocomplete="new-password"
                placeholder="Enter new API key"
                required
              />

              <button
                type="button"
                :aria-label="
                  showKey ? 'Hide API key' : 'Show API key'
                "
                @click="showKey = !showKey"
              >
                <EyeOff v-if="showKey" :size="18" />
                <Eye v-else :size="18" />
              </button>

            </div>
          </label>

          <label>
            Whitelisted IPv4 Address

            <input
              v-model.trim="form.client_ip"
              maxlength="45"
              placeholder="Public server IPv4"
              required
            />
          </label>

        </div>

        <button
          type="submit"
          class="primary-button"
        >
          <Save :size="16" />
          Save Configuration
        </button>

      </fieldset>
    </form>

    <div class="credential-actions">

      <button
        v-if="permitted('domains.registrar.verify')"
        class="secondary-button"
        :disabled="
          busy ||
          !configuration?.api_key_configured ||
          !configuration?.api_username_configured ||
          !configuration?.account_username_configured ||
          !configuration?.client_ip_configured
        "
        @click="verify"
      >
        <ShieldCheck :size="17" />
        Verify Connection
      </button>

      <button
        class="secondary-button"
        :disabled="
          busy ||
          configuration?.status !== 'verified'
        "
        @click="refreshBalance"
      >
        <RefreshCw :size="16" />
        Refresh Balance
      </button>

    </div>

    <p class="page-description">
      Saved credentials are never displayed again.
      Enter all four values when replacing a configuration.
    </p>

  </section>
</template>

<style scoped>
.credential-configuration {
  margin: 25px 0;
  padding-top: 25px;
  border-top: 1px solid #e2e8f0;
}

.credential-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 18px;
  margin: 22px 0;
}

fieldset {
  border: 0;
  padding: 0;
  margin: 0;
  min-width: 0;
}

label {
  display: flex;
  flex-direction: column;
  gap: 8px;
  font-size: 13px;
  font-weight: 600;
}

input {
  width: 100%;
  min-width: 0;
  padding: 12px;
  box-sizing: border-box;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #fff;
  color: #111827;
  font: inherit;
}

.password-field {
  display: flex;
  align-items: center;
  gap: 8px;
}

.password-field button {
  background: transparent;
  border: 0;
  cursor: pointer;
  color: #475569;
}

.credential-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 20px;
}

.error,
.success {
  padding: 12px;
  border-radius: 7px;
  font-size: 13px;
}

.error {
  background: #fef2f2;
  color: #b91c1c;
}

.success {
  background: #ecfdf5;
  color: #047857;
}

@media (max-width: 700px) {
  .credential-grid {
    grid-template-columns: 1fr;
  }
}
</style>
