<script setup>
import { ref, onMounted } from 'vue'
import { LockKeyhole, CreditCard, RefreshCw } from 'lucide-vue-next'
import { domainPaymentApi } from '../services/domainPaymentApi'

const props = defineProps({
  order: {
    type: Object,
    required: true,
  },
})

const emit = defineEmits(['recovered'])

const available = ref(false)
const busy = ref(false)
const recovered = ref(false)
const error = ref('')
const message = ref('')

async function readiness() {
  try {
    const response = await domainPaymentApi.readiness()

    available.value =
      response.data.payment_available === true
  } catch {
    available.value = false
  }
}

async function pay() {
  if (!available.value || busy.value || recovered.value) {
    return
  }

  busy.value = true
  error.value = ''

  try {
    const response = await domainPaymentApi.checkout(
      props.order.reference
    )

    const destination = new URL(
      response.data.checkout_url
    )

    if (
      destination.protocol !== 'https:' ||
      destination.hostname !== 'checkout.stripe.com'
    ) {
      throw new Error('Invalid payment destination.')
    }

    window.location.assign(destination.href)
  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}

async function recover() {
  if (busy.value || recovered.value) return

  if (!window.confirm(
    'Cancel this unpaid order and restore its domains to your basket?'
  )) {
    return
  }

  busy.value = true
  error.value = ''

  try {
    const response = await domainPaymentApi.recover(
      props.order.reference
    )

    recovered.value = true
    message.value = response.message

    emit('recovered', response.data)
  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}

onMounted(readiness)
</script>

<template>
  <section class="payment-actions">

    <div class="secure-heading">
      <LockKeyhole :size="20" />
      <strong>Secure Payment</strong>
    </div>

    <p v-if="!available && !recovered">
      Payment collection is not currently available.
      Your order has not been charged.
    </p>

    <button
      v-if="!recovered"
      class="pay-button"
      :disabled="busy || !available"
      @click="pay"
    >
      <CreditCard :size="18" />

      {{ busy ? 'Please wait...' : 'Pay Securely with Stripe' }}
    </button>

    <button
      v-if="!recovered"
      class="recover-button"
      :disabled="busy"
      @click="recover"
    >
      <RefreshCw :size="16" />
      Return Domains to Basket
    </button>

    <p v-if="error" class="error" role="alert">
      {{ error }}
    </p>

    <p v-if="message" class="success" role="status">
      {{ message }}
    </p>

  </section>
</template>

<style scoped>
.payment-actions {
  display: grid;
  gap: 14px;
  padding: 20px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  color: #0f172a;
  background: #f8fafc;
}

.secure-heading,
button {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
}

button {
  padding: 14px;
  border: 0;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
}

.pay-button {
  background: #0f172a;
  color: white;
}

.recover-button {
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

.success {
  color: #047857;
}
</style>
