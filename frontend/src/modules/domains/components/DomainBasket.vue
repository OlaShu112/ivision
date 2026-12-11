<script setup>
import DomainCheckoutReview from './DomainCheckoutReview.vue'

import { ref, onMounted } from 'vue'
import { ShoppingCart, Trash2, RefreshCw } from 'lucide-vue-next'
import { domainCommerceApi } from '../services/domainCommerceApi'

const checkoutVisible = ref(false)

const basket = ref(null)
const loading = ref(false)
const error = ref('')

function money(value) {
  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
  }).format(Number(value || 0) / 100)
}

async function load() {
  if (loading.value) return

  loading.value = true
  error.value = ''

  try {
    const response = await domainCommerceApi.basket()
    basket.value = response.data
  } catch (exception) {
    error.value = exception.message
  } finally {
    loading.value = false
  }
}

async function remove(id) {
  if (loading.value) return

  loading.value = true
  error.value = ''

  try {
    const response = await domainCommerceApi.removeItem(id)
    basket.value = response.data
  } catch (exception) {
    error.value = exception.message
  } finally {
    loading.value = false
  }
}

async function refresh(item) {
  if (loading.value) return

  loading.value = true
  error.value = ''

  try {
    const response = await domainCommerceApi.addItem({
      domain: item.domain,
      registration_years: item.registration_years,
      promotion_code: item.promotion_code,
      billing_country: item.billing_country,
      buyer_type: item.buyer_type,
    })

    basket.value = response.data
  } catch (exception) {
    error.value = exception.message
  } finally {
    loading.value = false
  }
}

function replaceBasket(value) {
  basket.value = value
  error.value = ''
}

defineExpose({ load, replaceBasket })

onMounted(load)
</script>

<template>
  <DomainCheckoutReview
    v-if="checkoutVisible"
    @close="checkoutVisible = false; load()"
  />

  <section v-else class="domain-basket">

    <header>
      <ShoppingCart :size="22" />
      <h2>Your Domain Basket</h2>

      <span v-if="basket">
        ({{ basket.item_count }})
      </span>
    </header>

    <p v-if="loading">Updating basket...</p>

    <p v-if="error" class="error" role="alert">
      {{ error }}
    </p>

    <template v-if="basket">

      <p v-if="!basket.items.length">
        Your domain basket is empty.
      </p>

      <article
        v-for="item in basket.items"
        :key="item.id"
        class="basket-item"
      >
        <div>
          <strong>{{ item.domain }}</strong>

          <p>
            {{ item.registration_years }} year(s)
          </p>

          <p>
            Renewal: {{ money(item.renewal_price_minor) }}/year
          </p>

          <p v-if="item.quote_expired" class="error">
            Price verification required.
          </p>
        </div>

        <div class="item-actions">

          <strong>{{ money(item.total_minor) }}</strong>

          <button
            type="button"
            :disabled="loading"
            @click="refresh(item)"
          >
            <RefreshCw :size="15" />
            Refresh Quote
          </button>

          <button
            type="button"
            :disabled="loading"
            @click="remove(item.id)"
          >
            <Trash2 :size="15" />
            Remove
          </button>

        </div>
      </article>

      <div v-if="basket.items.length" class="basket-totals">

        <div>
          <span>Subtotal</span>
          <strong>{{ money(basket.subtotal_minor) }}</strong>
        </div>

        <div>
          <span>Discount</span>
          <strong>-{{ money(basket.discount_minor) }}</strong>
        </div>

        <div>
          <span>VAT included</span>
          <strong>{{ money(basket.tax_minor) }}</strong>
        </div>

        <div class="total">
          <span>Estimated total</span>
          <strong>{{ money(basket.total_minor) }}</strong>
        </div>

        <p v-if="basket.requires_refresh" class="error">
          Refresh expired quotations before checkout.
        </p>

        <button
          type="button"
          class="checkout"
          :disabled="loading || basket.requires_refresh"
          @click="checkoutVisible = true"
        >
          Continue to Checkout
        </button>

      </div>
    </template>
  </section>
</template>

<style scoped>
.checkout:not(:disabled) {
  background: #0f172a;
  color: white;
  cursor: pointer;
  font-weight: 600;
}

.domain-basket {
  padding: 24px;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  background: white;
  color: #0f172a;
}

header {
  display: flex;
  align-items: center;
  gap: 10px;
}

header h2 {
  font-size: 20px;
}

.basket-item {
  display: flex;
  justify-content: space-between;
  gap: 20px;
  padding: 18px 0;
  border-bottom: 1px solid #e2e8f0;
}

.basket-item p {
  margin: 6px 0;
  font-size: 13px;
}

.item-actions {
  display: grid;
  justify-items: end;
  gap: 8px;
}

.item-actions button {
  display: flex;
  align-items: center;
  gap: 6px;
  border: 0;
  background: transparent;
  color: #475569;
  cursor: pointer;
}

.basket-totals {
  display: grid;
  gap: 12px;
  padding-top: 20px;
}

.basket-totals > div {
  display: flex;
  justify-content: space-between;
}

.total {
  padding-top: 14px;
  border-top: 1px solid #e2e8f0;
  font-size: 20px;
}

.checkout {
  padding: 14px;
  border: 0;
  border-radius: 8px;
  background: #e2e8f0;
  color: #64748b;
}

.error {
  color: #b91c1c;
}
</style>
