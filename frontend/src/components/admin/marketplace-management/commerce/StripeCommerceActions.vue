<script setup>
import { ref, onMounted } from 'vue'

import { stripeCommerceApi as stripe }
  from '@/services/marketplace-management/stripeCommerceApi'

import { commerceOperationsApi as operations }
  from '@/services/marketplace-management/commerceOperationsApi'

const props = defineProps({
  module: String,
  record: Object,
})

const emit = defineEmits(['updated'])

const capabilities = ref({})
const busy = ref(false)
const error = ref('')
const success = ref('')

onMounted(async () => {
  try {
    const response = await operations.capabilities()
    capabilities.value = response.data.modules || {}
  } catch (exception) {
    error.value = exception.message
  }
})

async function execute(action) {
  if (busy.value) return

  if (!window.confirm(
    'Confirm this Stripe test-mode operation?'
  )) return

  busy.value = true
  error.value = ''
  success.value = ''

  try {
    const response = await stripe[action](props.record.id)

    success.value =
      response.data.message ||
      `Operation status: ${response.data.status}`

    emit('updated', props.record.id)

  } catch (exception) {
    error.value =
      exception.message || 'Stripe operation unsuccessful.'

  } finally {
    busy.value = false
  }
}
</script>

<template>
  <section
    v-if="record && ['orders', 'refunds'].includes(module)"
    class="stripe-operations"
  >
    <h3>Payment Operations</h3>

    <p class="stripe-notice">
      Stripe test mode only. Payment operations require
      server-side verification and enabled permissions.
    </p>

    <div v-if="error" class="cm-error">
      {{ error }}
    </div>

    <p v-if="success" role="status">
      {{ success }}
    </p>

    <div class="cm-actions">

      <button
        v-if="module === 'orders'
          && capabilities.orders?.cancel
          && record.status === 'pending'
          && record.payment_status === 'unpaid'"
        class="cm-button"
        :disabled="busy"
        @click="execute('cancelOrder')"
      >
        Execute Verified Cancellation
      </button>

      <button
        v-if="module === 'refunds'
          && capabilities.refunds?.process
          && record.status === 'requested'"
        class="cm-button cm-primary"
        :disabled="busy"
        @click="execute('executeRefund')"
      >
        Execute Test Refund
      </button>

      <button
        v-if="module === 'refunds'
          && capabilities.refunds?.process
          && [
            'submitting',
            'pending',
            'requires_action',
            'reconciliation_required'
          ].includes(record.status)"
        class="cm-button"
        :disabled="busy"
        @click="execute('reconcileRefund')"
      >
        Reconcile Stripe Refund
      </button>

    </div>

    <p v-if="busy">Verifying Stripe operation...</p>
  </section>
</template>

<style scoped>
.stripe-operations {
  padding: 20px;
  margin: 16px 0;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
}

.stripe-operations h3 {
  font-size: 15px;
  margin: 0 0 12px;
}

.stripe-notice {
  color: #64748b;
  font-size: 13px;
  line-height: 1.6;
}
</style>
