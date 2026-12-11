<script setup>
import { ref, reactive, computed } from 'vue'
import { ArrowLeftRight, Save } from 'lucide-vue-next'

import {
  domainRetailPricingApi,
} from '@/services/domain-management/domainAdminApi'

const props = defineProps({
  price: {
    type: Object,
    required: true,
  },

  permissions: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['saved'])

const visible = ref(false)
const busy = ref(false)
const error = ref('')

const form = reactive({
  exchange_rate: '',
  source: '',
  observed_at: '',
  confirmed: false,
})

const allowed = computed(() =>
  props.permissions.includes('domains.pricing.manage') &&
  props.permissions.includes('domains.pricing.activate') &&
  !props.price.is_active &&
  !props.price.starts_at &&
  props.price.cost_currency !== 'GBP'
)

const estimate = computed(() => {
  const rate = Number(form.exchange_rate)

  if (!Number.isFinite(rate) || rate <= 0) {
    return null
  }

  return Math.ceil(
    Number(props.price.registrar_cost_minor) * rate
  )
})

function money(amount, currency = 'GBP') {
  if (amount === null || amount === undefined) {
    return 'Not configured'
  }

  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency,
  }).format(Number(amount) / 100)
}

function open() {
  error.value = ''

  Object.assign(form, {
    exchange_rate: props.price.exchange_rate || '',
    source: props.price.exchange_rate_source || '',
    observed_at: '',
    confirmed: false,
  })

  visible.value = true
}

async function approve() {
  if (!allowed.value || busy.value) return

  busy.value = true
  error.value = ''

  try {
    if (!form.confirmed) {
      throw new Error('Confirm the exchange rate source.')
    }

    if (!/^\d{1,2}(?:\.\d{1,8})?$/.test(form.exchange_rate)) {
      throw new Error('Enter a valid exchange rate.')
    }

    const observed = new Date(form.observed_at)

    if (
      !Number.isFinite(observed.getTime()) ||
      observed.getTime() > Date.now() ||
      observed.getTime() < Date.now() - 86400000
    ) {
      throw new Error('The exchange rate must be observed within the last 24 hours.')
    }

    await domainRetailPricingApi.approveCurrencyConversion(
      props.price.id,
      {
        exchange_rate: form.exchange_rate,
        source: form.source.trim(),
        observed_at: observed.toISOString(),
        confirmed: true,
      }
    )

    visible.value = false

    emit('saved')

  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div v-if="allowed">

    <button
      type="button"
      class="secondary-button"
      @click="open"
    >
      <ArrowLeftRight :size="15" />

      {{
        price.exchange_rate
          ? 'Update Exchange Rate'
          : 'Approve Exchange Rate'
      }}
    </button>

    <Teleport to="body">
      <div
        v-if="visible"
        class="currency-overlay"
        @click.self="!busy && (visible = false)"
      >
        <form
          class="currency-dialog"
          role="dialog"
          aria-modal="true"
          aria-labelledby="currency-title"
          @submit.prevent="approve"
        >
          <h2 id="currency-title">
            Registrar Currency Conversion
          </h2>

          <p>
            Wholesale cost:
            <strong>
              {{
                money(
                  price.registrar_cost_minor,
                  price.cost_currency
                )
              }}
            </strong>
          </p>

          <label>
            Exchange rate

            <small>
              1 {{ price.cost_currency }} equals how many GBP?
            </small>

            <input
              v-model="form.exchange_rate"
              type="text"
              inputmode="decimal"
              placeholder="Enter observed rate"
              required
            />
          </label>

          <label>
            Exchange rate source

            <input
              v-model="form.source"
              maxlength="150"
              placeholder="Financial provider or bank"
              required
            />
          </label>

          <label>
            Date and time observed

            <input
              v-model="form.observed_at"
              type="datetime-local"
              required
            />
          </label>

          <div class="conversion-summary">

            <span>Estimated converted cost</span>

            <strong>{{ money(estimate) }}</strong>

          </div>

          <label class="confirmation">

            <input
              v-model="form.confirmed"
              type="checkbox"
              required
            />

            I confirm that this rate was obtained from the
            stated source and is suitable for pricing review.

          </label>

          <p v-if="error" class="error" role="alert">
            {{ error }}
          </p>

          <div class="dialog-actions">

            <button
              type="button"
              class="secondary-button"
              :disabled="busy"
              @click="visible = false"
            >
              Cancel
            </button>

            <button
              type="submit"
              class="primary-button"
              :disabled="busy || !form.confirmed"
            >
              <Save :size="16" />

              {{ busy ? 'Saving...' : 'Approve Conversion' }}
            </button>

          </div>
        </form>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
.currency-overlay {
  position: fixed;
  inset: 0;
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  background: rgba(15, 23, 42, 0.65);
}

.currency-dialog {
  width: 100%;
  max-width: 560px;
  max-height: 90vh;
  overflow-y: auto;
  padding: 28px;
  border-radius: 14px;
  background: white;
  color: #0f172a;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
}

label {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-top: 18px;
  font-size: 14px;
  font-weight: 600;
}

input:not([type="checkbox"]) {
  min-height: 44px;
  padding: 10px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  font: inherit;
}

small {
  color: #64748b;
  font-weight: 400;
}

.confirmation {
  flex-direction: row;
  align-items: flex-start;
  font-weight: 400;
  line-height: 1.6;
}

.conversion-summary {
  display: flex;
  justify-content: space-between;
  padding: 18px;
  margin-top: 20px;
  background: #f1f5f9;
  border-radius: 8px;
}

.dialog-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  margin-top: 24px;
}

.error {
  color: #b91c1c;
}
</style>
