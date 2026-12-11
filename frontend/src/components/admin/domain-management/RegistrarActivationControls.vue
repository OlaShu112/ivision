<script setup>
import { ref } from 'vue'

import {
  ShieldCheck,
  Power,
} from 'lucide-vue-next'

import {
  domainCatalogueOperationsApi,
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

const emit = defineEmits(['updated'])

const busy = ref(false)
const error = ref('')
const message = ref('')

async function activate() {
  if (
    busy.value ||
    props.configuration?.status !== 'verified' ||
    !props.permissions.includes(
      'domains.registrar.activate'
    )
  ) return

  if (!window.confirm(
    `Activate ${props.environment} for read-only registrar operations?`
  )) return

  busy.value = true
  error.value = ''
  message.value = ''

  try {
    const response =
      await domainCatalogueOperationsApi.activate(
        props.environment,
        props.configuration.credential_version
      )

    message.value = response.message

    emit('updated')
  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}

async function deactivate() {
  if (
    busy.value ||
    !props.permissions.includes(
      'domains.registrar.activate'
    )
  ) return

  if (!window.confirm(
    `Deactivate ${props.environment}?`
  )) return

  busy.value = true
  error.value = ''
  message.value = ''

  try {
    const response =
      await domainCatalogueOperationsApi.deactivate(
        props.environment
      )

    message.value = response.message

    emit('updated')
  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <section
    v-if="permissions.includes(
      'domains.registrar.activate'
    )"
    class="activation-panel"
  >
    <h2>Registrar Activation</h2>

    <p>
      Activate a verified registrar environment for
      catalogue synchronisation, pricing and availability.
      Domain purchases remain disabled.
    </p>

    <p v-if="error" class="error" role="alert">
      {{ error }}
    </p>

    <p v-if="message" class="success" role="status">
      {{ message }}
    </p>

    <button
      v-if="!configuration?.is_active"
      class="primary-button"
      :disabled="
        busy ||
        configuration?.status !== 'verified'
      "
      @click="activate"
    >
      <ShieldCheck :size="17" />

      Activate
      {{
        environment === 'production'
          ? 'Production'
          : 'Sandbox'
      }}
    </button>

    <button
      v-else
      class="danger-button"
      :disabled="busy"
      @click="deactivate"
    >
      <Power :size="17" />
      Deactivate Environment
    </button>
  </section>
</template>

<style scoped>
.activation-panel {
  padding: 22px 0;
  border-top: 1px solid #e2e8f0;
  margin-top: 22px;
}

.activation-panel p {
  color: #64748b;
  font-size: 13px;
  line-height: 1.7;
  margin: 12px 0 18px;
}

.activation-panel .error {
  color: #b91c1c;
}

.activation-panel .success {
  color: #047857;
}
</style>
