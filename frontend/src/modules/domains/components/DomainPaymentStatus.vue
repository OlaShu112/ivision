<script setup>
import { ref, onMounted } from 'vue'
import {
  CheckCircle2,
  Clock3,
  AlertCircle,
  RefreshCw,
} from 'lucide-vue-next'

import { domainPaymentApi } from '../services/domainPaymentApi'

const props = defineProps({
  reference: {
    type: String,
    required: true,
  },
})

const emit = defineEmits(['close'])

const payment = ref(null)
const loading = ref(false)
const error = ref('')

async function load() {
  if (loading.value) return

  loading.value = true
  error.value = ''

  try {
    const response = await domainPaymentApi.status(
      props.reference
    )

    payment.value = response.data
  } catch (exception) {
    error.value = exception.message
  } finally {
    loading.value = false
  }
}

function money(value) {
  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
  }).format(Number(value) / 100)
}

onMounted(load)
</script>

<template>
  <section class="payment-status">

    <small>IVISION DOMAINS</small>

    <h2>Domain Order Status</h2>

    <p v-if="loading">Checking payment status...</p>

    <p v-if="error" class="error" role="alert">
      {{ error }}
    </p>

    <template v-if="payment">

      <div
        v-if="payment.payment_status === 'requires_review'"
        class="status warning"
      >
        <AlertCircle :size="28" />

        <div>
          <strong>Payment Requires Review</strong>
          <p>
            Your payment requires further verification.
            Do not make another payment.
          </p>
        </div>
      </div>

      <div
        v-else-if="payment.payment_status === 'paid'"
        class="status success"
      >
        <CheckCircle2 :size="28" />

        <div>
          <strong>Payment Confirmed</strong>

          <p>
            Your payment has been verified.
            Domain registration status is shown below.
          </p>
        </div>
      </div>

      <div
        v-else-if="payment.payment_status === 'expired'"
        class="status warning"
      >
        <AlertCircle :size="28" />

        <div>
          <strong>Payment Session Expired</strong>

          <p>
            Your previous payment session is no longer open.
          </p>
        </div>
      </div>

      <div v-else class="status pending">

        <Clock3 :size="28" />

        <div>
          <strong>Awaiting Payment Confirmation</strong>

          <p>
            We have not yet confirmed your payment.
            Refresh this status before attempting another payment.
          </p>
        </div>

      </div>

      <dl>
        <dt>Order reference</dt>
        <dd>{{ payment.order_reference }}</dd>

        <dt>Order status</dt>
        <dd>{{ payment.order_status }}</dd>

        <dt>Payment status</dt>
        <dd>{{ payment.payment_status || 'Not started' }}</dd>

        <dt>Order total</dt>
        <dd>{{ money(payment.total_minor) }}</dd>
      </dl>

    </template>

    <div class="actions">

      <button :disabled="loading" @click="load">
        <RefreshCw :size="16" />
        Refresh Status
      </button>

      <button class="secondary" @click="$emit('close')">
        Continue Browsing
      </button>

    </div>

  </section>
</template>

<style scoped>
.payment-status {
  max-width: 850px;
  margin: 24px auto;
  padding: 28px;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  background: white;
  color: #0f172a;
}

small {
  font-size: 11px;
  letter-spacing: 2px;
  font-weight: 700;
}

.status {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  padding: 20px;
  border-radius: 8px;
  margin: 20px 0;
}

.status p {
  margin-bottom: 0;
}

.success {
  background: #ecfdf5;
  color: #047857;
}

.warning {
  background: #fffbeb;
  color: #92400e;
}

.pending {
  background: #f1f5f9;
  color: #334155;
}

dl {
  display: grid;
  grid-template-columns: 1fr 2fr;
  gap: 16px;
  padding: 20px 0;
}

dt {
  color: #64748b;
}

dd {
  margin: 0;
  font-weight: 600;
  overflow-wrap: anywhere;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

button {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 18px;
  border: 0;
  border-radius: 7px;
  background: #0f172a;
  color: white;
  font-weight: 600;
  cursor: pointer;
}

button.secondary {
  background: #e2e8f0;
  color: #0f172a;
}

button:disabled {
  opacity: .5;
  cursor: not-allowed;
}

.error {
  color: #b91c1c;
}
</style>
