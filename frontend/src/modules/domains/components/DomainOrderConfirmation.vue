<script setup>
import DomainPaymentActions from './DomainPaymentActions.vue'

import { reactive, ref } from 'vue'
import { domainCheckoutApi } from '../services/domainCheckoutApi'

const props = defineProps({
  review: {
    type: Object,
    required: true,
  },

  contact: {
    type: Object,
    required: true,
  },
})

const emit = defineEmits(['created'])

const busy = ref(false)
const error = ref('')
const confirmed = ref(false)
const order = ref(null)

let pendingPayload = null

const billing = reactive({
  name: '',
  organisation: '',
  email: '',
  address_line_one: '',
  address_line_two: '',
  city: '',
  region: '',
  postal_code: '',
  country_code: 'GB',
})

const fields = [
  { key: 'name', label: 'Billing name', required: true },
  { key: 'organisation', label: 'Business name' },
  { key: 'email', label: 'Billing email', type: 'email', required: true },
  { key: 'address_line_one', label: 'Address line 1', required: true },
  { key: 'address_line_two', label: 'Address line 2' },
  { key: 'city', label: 'Town or city', required: true },
  { key: 'region', label: 'County or region' },
  { key: 'postal_code', label: 'Postcode', required: true },
]

function copyRegistrant() {
  const contact = props.contact

  Object.assign(billing, {
    name: `${contact.first_name} ${contact.last_name}`,
    organisation: contact.organisation || '',
    email: contact.email,
    address_line_one: contact.address_line_one,
    address_line_two: contact.address_line_two || '',
    city: contact.city,
    region: contact.region || '',
    postal_code: contact.postal_code,
    country_code: contact.country_code,
  })
}

function money(value) {
  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
  }).format(Number(value) / 100)
}

async function createOrder() {
  if (busy.value || order.value || !confirmed.value) return

  busy.value = true
  error.value = ''

  try {
    if (!pendingPayload) {
      pendingPayload = {
        idempotency_key: crypto.randomUUID(),
        basket_reference: props.review.basket_reference,
        contact_id: props.contact.id,
        billing_country: 'GB',
        buyer_type: props.review.buyer_type,
        accepted_total_minor: props.review.total_minor,
        confirmed: true,
        billing: { ...billing },
      }
    }

    const response = await domainCheckoutApi.createOrder(
      pendingPayload
    )

    order.value = response.data

    emit('created', order.value)
  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <section class="order-confirmation">

    <div v-if="order" class="order-success">

      <h3>Order Prepared Successfully</h3>

      <p>
        Order reference: {{ order.reference }}
      </p>

      <p>
        Status: Awaiting payment
      </p>

      <strong>
        {{ money(order.total_minor) }}
      </strong>

      <p>
        No payment has been collected and no domain
        has been registered.
      </p>

      <DomainPaymentActions :order="order" />


    </div>

    <form v-else @submit.prevent="createOrder">

      <h3>4. Billing Address and Confirmation</h3>

      <button
        type="button"
        class="secondary"
        :disabled="busy || !!pendingPayload"
        @click="copyRegistrant"
      >
        Use Registrant Address
      </button>

      <fieldset :disabled="busy || !!pendingPayload">

        <div class="form-grid">

          <label
            v-for="field in fields"
            :key="field.key"
          >
            {{ field.label }}

            <input
              v-model.trim="billing[field.key]"
              :type="field.type || 'text'"
              :required="
                field.required ||
                (
                  field.key === 'organisation' &&
                  review.buyer_type === 'business'
                )
              "
            />
          </label>

          <label>
            Country

            <select v-model="billing.country_code">
              <option value="GB">United Kingdom</option>
            </select>
          </label>

        </div>

      </fieldset>

      <label class="confirmation">

        <input
          v-model="confirmed"
          type="checkbox"
          required
          :disabled="busy || !!pendingPayload"
        />

        <span>
          I confirm that the registrant and billing
          information is correct and accept the
          reviewed total of
          <strong>{{ money(review.total_minor) }}</strong>.
        </span>

      </label>

      <p v-if="error" class="error" role="alert">
        {{ error }}
      </p>

      <p v-if="pendingPayload && error">
        Retry to check the same order request.
        Do not create a duplicate order.
      </p>

      <button
        type="submit"
        :disabled="busy || !confirmed"
      >
        {{
          busy
            ? 'Preparing Order...'
            : pendingPayload
              ? 'Retry Order Request'
              : 'Confirm and Prepare Order'
        }}
      </button>

      <p>
        Payment collection is not yet enabled.
      </p>

    </form>

  </section>
</template>

<style scoped>
.order-confirmation {
  padding: 24px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #fff;
}

fieldset {
  padding: 0;
  margin: 0;
  border: 0;
  min-width: 0;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
  margin: 20px 0;
}

label {
  display: grid;
  gap: 8px;
  font-size: 14px;
  font-weight: 600;
}

input:not([type="checkbox"]),
select {
  width: 100%;
  box-sizing: border-box;
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: white;
  font: inherit;
}

.confirmation {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  margin: 20px 0;
}

button {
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

.order-success {
  color: #047857;
  overflow-wrap: anywhere;
}

@media (max-width: 700px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
}
</style>
