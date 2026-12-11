<script setup>
import DomainOrderConfirmation from './DomainOrderConfirmation.vue'

import { ref, onMounted, watch } from 'vue'
import DomainRegistrantForm from './DomainRegistrantForm.vue'
import { domainCheckoutApi } from '../services/domainCheckoutApi'

const emit = defineEmits(['close'])

const contacts = ref([])
const selectedContact = ref('')
const buyerType = ref('individual')
const showForm = ref(false)
const editing = ref(null)
const busy = ref(false)
const error = ref('')
const review = ref(null)
const preparedOrder = ref(null)

watch([selectedContact, buyerType], () => {
  review.value = null
})

function money(value) {
  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
  }).format(Number(value) / 100)
}

async function loadContacts() {
  busy.value = true
  error.value = ''

  try {
    const response = await domainCheckoutApi.contacts()

    contacts.value = response.data

    if (!contacts.value.length) {
      showForm.value = true
    }
  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}

function createContact() {
  editing.value = null
  review.value = null
  showForm.value = true
}

function editContact() {
  editing.value = contacts.value.find(
    item => item.id === Number(selectedContact.value)
  ) || null

  if (!editing.value) return

  review.value = null
  showForm.value = true
}

async function contactSaved(contact) {
  showForm.value = false
  editing.value = null
  review.value = null

  await loadContacts()

  selectedContact.value = contact.id
}

async function removeContact() {
  if (!selectedContact.value || busy.value) return

  if (!window.confirm('Delete this saved registrant?')) {
    return
  }

  busy.value = true
  error.value = ''

  try {
    await domainCheckoutApi.deleteContact(
      selectedContact.value
    )

    selectedContact.value = ''
    review.value = null

    await loadContacts()
  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}

async function reviewOrder() {
  if (busy.value || !selectedContact.value) return

  busy.value = true
  error.value = ''
  review.value = null

  try {
    const response = await domainCheckoutApi.review({
      contact_id: Number(selectedContact.value),
      billing_country: 'GB',
      buyer_type: buyerType.value,
    })

    review.value = response.data
  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}

onMounted(loadContacts)
</script>

<template>
  <section class="checkout-review">

    <header>
      <div>
        <small>IVISION DOMAINS</small>
        <h2>Registration and Checkout Review</h2>
      </div>

      <button
        class="secondary"
        :disabled="busy"
        @click="$emit('close')"
      >
        Back to Basket
      </button>
    </header>

    <article>

      <h3>1. Registrant Information</h3>

      <p>
        Select the legal owner of your domain registrations.
      </p>

      <select
        v-model="selectedContact"
        :disabled="busy || showForm || !!preparedOrder"
      >
        <option value="">Select saved registrant</option>

        <option
          v-for="contact in contacts"
          :key="contact.id"
          :value="contact.id"
        >
          {{ contact.first_name }}
          {{ contact.last_name }}
          {{ contact.organisation ? `— ${contact.organisation}` : '' }}
        </option>
      </select>

      <div class="actions">

        <button
          class="secondary"
          :disabled="busy || showForm || !!preparedOrder"
          @click="createContact"
        >
          Add Registrant
        </button>

        <button
          class="secondary"
          :disabled="busy || showForm || !selectedContact || !!preparedOrder"
          @click="editContact"
        >
          Edit
        </button>

        <button
          class="secondary"
          :disabled="busy || showForm || !selectedContact || !!preparedOrder"
          @click="removeContact"
        >
          Delete
        </button>

      </div>

      <DomainRegistrantForm
        v-if="showForm"
        :contact="editing"
        @saved="contactSaved"
        @cancel="showForm = false"
      />

    </article>

    <article>

      <h3>2. Billing Information</h3>

      <label>
        Purchasing as

        <select
          v-model="buyerType"
          :disabled="busy || !!preparedOrder"
        >
          <option value="individual">Individual</option>
          <option value="business">Business</option>
        </select>
      </label>

      <label>
        Billing country

        <select disabled>
          <option>United Kingdom</option>
        </select>
      </label>

      <p>
        Applicable VAT is calculated using IVISION's
        configured tax policy.
      </p>

    </article>

    <button
      :disabled="busy || showForm || !selectedContact || !!preparedOrder"
      @click="reviewOrder"
    >
      {{
        busy
          ? 'Verifying...'
          : 'Review Registration and Pricing'
      }}
    </button>

    <p v-if="error" class="error" role="alert">
      {{ error }}
    </p>

    <article v-if="review">

      <h3>3. Order Summary</h3>

      <p v-if="review.prices_changed" class="warning">
        One or more prices have changed since you added
        these domains. Review the updated totals.
      </p>

      <div
        v-for="item in review.items"
        :key="item.basket_item_id"
        class="order-item"
      >
        <div>
          <strong>{{ item.domain }}</strong>

          <p>
            {{ item.registration_years }} year(s)
          </p>

          <p>
            Renewal:
            {{ money(item.renewal_price_minor) }}/year
          </p>
        </div>

        <strong>{{ money(item.total_minor) }}</strong>
      </div>

      <div class="totals">

        <div>
          <span>Registration subtotal</span>
          <strong>{{ money(review.subtotal_minor) }}</strong>
        </div>

        <div>
          <span>Discount</span>
          <strong>-{{ money(review.discount_minor) }}</strong>
        </div>

        <div>
          <span>Net amount excluding VAT</span>
          <strong>{{ money(review.net_minor) }}</strong>
        </div>

        <div>
          <span>VAT</span>
          <strong>{{ money(review.tax_minor) }}</strong>
        </div>

        <div class="total">
          <span>Total payable</span>
          <strong>{{ money(review.total_minor) }}</strong>
        </div>

      </div>

      <p>
        Domain availability is not reserved.
        Prices will be revalidated before payment.
      </p>

      <DomainOrderConfirmation
        v-if="contacts.find(item => item.id === Number(selectedContact))"
        :key="review.reviewed_at"
        :review="review"
        :contact="contacts.find(item => item.id === Number(selectedContact))"
        @created="preparedOrder = $event"
      />

    </article>

  </section>
</template>

<style scoped>
.checkout-review {
  display: grid;
  gap: 20px;
  padding: 24px;
  background: white;
  color: #0f172a;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
}

header,
.order-item,
.totals > div {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
}

article {
  padding: 20px;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
}

label {
  display: grid;
  gap: 8px;
  margin: 16px 0;
}

select {
  width: 100%;
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: white;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin: 16px 0;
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

.secondary {
  background: #f1f5f9;
  color: #0f172a;
}

button:disabled {
  opacity: .5;
  cursor: not-allowed;
}

.order-item {
  padding: 16px 0;
  border-bottom: 1px solid #e2e8f0;
}

.order-item p {
  margin: 5px 0;
  font-size: 13px;
  color: #64748b;
}

.totals {
  display: grid;
  gap: 14px;
  margin: 24px 0;
}

.total {
  padding-top: 18px;
  border-top: 1px solid #e2e8f0;
  font-size: 22px;
}

.error {
  color: #b91c1c;
}

.warning {
  color: #92400e;
  background: #fffbeb;
  padding: 14px;
  border-radius: 7px;
}

.payment-disabled {
  width: 100%;
  background: #e2e8f0;
  color: #475569;
}

@media (max-width: 700px) {
  header {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
