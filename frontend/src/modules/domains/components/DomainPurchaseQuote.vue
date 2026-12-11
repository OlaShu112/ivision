<script setup>
import { ref, computed, watch } from 'vue'
import { domainCommerceApi } from '../services/domainCommerceApi'

const props = defineProps({
  domain: {
    type: String,
    required: true,
  },
})

const emit = defineEmits(['added'])

const visible = ref(false)
const loading = ref(false)
const error = ref('')
const message = ref('')
const quote = ref(null)

const years = ref(1)
const promotionCode = ref('')
const buyerType = ref('individual')

const payload = computed(() => ({
  domain: props.domain,
  registration_years: Number(years.value),
  promotion_code: promotionCode.value.trim() || null,
  billing_country: 'GB',
  buyer_type: buyerType.value,
}))

watch(
  [years, promotionCode, buyerType, () => props.domain],
  () => {
    quote.value = null
    message.value = ''
  }
)

function money(value) {
  if (value === null || value === undefined) return '—'

  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
  }).format(Number(value) / 100)
}

async function requestQuote() {
  if (loading.value) return

  loading.value = true
  error.value = ''
  message.value = ''
  quote.value = null

  try {
    const response = await domainCommerceApi.quote(
      payload.value
    )

    quote.value = response.data
  } catch (exception) {
    error.value = exception.message
  } finally {
    loading.value = false
  }
}

async function addToBasket() {
  if (loading.value || !quote.value) return

  if (
    new Date(quote.value.quote_expires_at).getTime() <= Date.now()
  ) {
    quote.value = null
    error.value = 'Your quotation has expired. Check the price again.'
    return
  }

  loading.value = true
  error.value = ''
  message.value = ''

  try {
    const response = await domainCommerceApi.addItem(
      payload.value
    )

    message.value = 'Domain added to your basket.'

    emit('added', response.data)

  } catch (exception) {
    error.value = exception.message
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="domain-purchase-quote">

    <button
      v-if="!visible"
      type="button"
      class="quote-button"
      @click="visible = true"
    >
      Configure Domain
    </button>

    <div v-else class="quote-panel">

      <h3>{{ domain }}</h3>

      <fieldset :disabled="loading">

        <label>
          Registration period

          <select v-model.number="years">
            <option
              v-for="year in 10"
              :key="year"
              :value="year"
            >
              {{ year }} {{ year === 1 ? 'year' : 'years' }}
            </option>
          </select>
        </label>

        <label>
          Purchasing as

          <select v-model="buyerType">
            <option value="individual">Individual</option>
            <option value="business">Business</option>
          </select>
        </label>

        <label>
          Promotion code (optional)

          <input
            v-model="promotionCode"
            maxlength="100"
            placeholder="Enter promotion code"
          />
        </label>

      </fieldset>

      <p class="muted">
        Billing country: United Kingdom
      </p>

      <button
        type="button"
        class="quote-button"
        :disabled="loading"
        @click="requestQuote"
      >
        {{ loading ? 'Checking...' : 'Check Price' }}
      </button>

      <div v-if="quote" class="quote-summary">

        <div>
          <span>Registration price</span>
          <strong>
            {{ money(quote.registration_price_minor) }}
          </strong>
        </div>

        <div v-if="quote.discount_minor">
          <span>Promotional discount</span>
          <strong>
            -{{ money(quote.discount_minor) }}
          </strong>
        </div>

        <div>
          <span>VAT included</span>
          <strong>
            {{ money(quote.tax.tax_minor) }}
          </strong>
        </div>

        <div class="quote-total">
          <span>Total</span>
          <strong>{{ money(quote.total_minor) }}</strong>
        </div>

        <div>
          <span>Current annual renewal price</span>
          <strong>
            {{ money(quote.renewal_price_minor) }}
          </strong>
        </div>

        <p
          v-if="promotionCode && !quote.promotion"
          class="muted"
        >
          The supplied promotion code is not applicable.
        </p>

        <p class="muted">
          Renewal prices may change. Domain availability
          is not reserved until registration is completed.
        </p>

        <button
          type="button"
          class="quote-button"
          :disabled="loading"
          @click="addToBasket"
        >
          Add to Basket
        </button>

      </div>

      <p v-if="error" class="error" role="alert">
        {{ error }}
      </p>

      <p v-if="message" class="success" role="status">
        {{ message }}
      </p>

      <button
        type="button"
        class="close-button"
        :disabled="loading"
        @click="visible = false"
      >
        Close
      </button>

    </div>
  </div>
</template>

<style scoped>
.domain-purchase-quote {
  margin-top: 12px;
}

.quote-panel {
  padding: 20px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #fff;
  color: #0f172a;
}

fieldset {
  display: grid;
  gap: 14px;
  padding: 0;
  border: 0;
}

label {
  display: grid;
  gap: 6px;
  font-size: 14px;
  font-weight: 600;
}

input,
select {
  width: 100%;
  min-height: 42px;
  padding: 10px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  background: white;
  font: inherit;
}

.quote-button {
  padding: 11px 18px;
  border: 0;
  border-radius: 7px;
  background: #0f172a;
  color: white;
  font-weight: 600;
  cursor: pointer;
}

.quote-button:disabled {
  opacity: .55;
  cursor: not-allowed;
}

.quote-summary {
  display: grid;
  gap: 14px;
  margin-top: 20px;
}

.quote-summary > div {
  display: flex;
  justify-content: space-between;
  gap: 16px;
}

.quote-total {
  padding: 14px 0;
  border-top: 1px solid #e2e8f0;
  border-bottom: 1px solid #e2e8f0;
  font-size: 18px;
}

.muted {
  font-size: 13px;
  color: #64748b;
}

.error {
  color: #b91c1c;
}

.success {
  color: #047857;
}

.close-button {
  margin-top: 12px;
  padding: 8px 0;
  border: 0;
  background: transparent;
  color: #475569;
  cursor: pointer;
}
</style>
