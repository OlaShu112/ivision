<script setup>
import DomainPaymentStatus from '../components/DomainPaymentStatus.vue'
import {
  computed as paymentComputed,
} from 'vue'
import {
  useRoute as usePaymentRoute,
  useRouter as usePaymentRouter,
} from 'vue-router'

const paymentRoute = usePaymentRoute()
const paymentRouter = usePaymentRouter()

const returnedOrder = paymentComputed(() => {
  const reference = paymentRoute.query.order
  const state = paymentRoute.query.payment

  if (!['returned', 'cancelled'].includes(state)) {
    return null
  }

  if (
    typeof reference !== 'string' ||
    !/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(reference)
  ) {
    return null
  }

  return reference
})

function closePaymentStatus() {
  const query = { ...paymentRoute.query }

  delete query.order
  delete query.payment

  paymentRouter.replace({ query })
}

import { ref, computed, watch } from 'vue'
import { useRoute } from 'vue-router'

import {
  Globe,
  CheckCircle2,
  XCircle,
  ShoppingCart,
  Search,
} from 'lucide-vue-next'

import DomainSearchForm from '../components/DomainSearchForm.vue'
import DomainPurchaseQuote from '../components/DomainPurchaseQuote.vue'
import DomainBasket from '../components/DomainBasket.vue'

import { domainApi } from '../services/domainApi'
import { domainCommerceApi } from '../services/domainCommerceApi'

const route = useRoute()

const query = computed(() =>
  typeof route.query.q === 'string'
    ? route.query.q.trim().toLowerCase()
    : ''
)

const loading = ref(false)
const error = ref('')
const pricingNotice = ref('')
const results = ref([])
const prices = ref([])
const checkedAt = ref(null)

const basketVisible = ref(false)
const basketComponent = ref(null)
const basketCount = ref(null)

let requestVersion = 0

function money(value) {
  if (value === null || value === undefined) {
    return 'Price unavailable'
  }

  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
  }).format(Number(value) / 100)
}

function priceFor(domain) {
  return prices.value
    .filter(item =>
      domain.endsWith(`.${item.extension}`)
    )
    .sort((a, b) =>
      b.extension.length - a.extension.length
    )[0] || null
}

function available(item) {
  return (
    item.availability_verified === true &&
    item.available === true &&
    item.is_premium === false
  )
}

function status(item) {
  if (!item.availability_verified) {
    return 'Availability unverified'
  }

  if (!item.available) {
    return 'Unavailable'
  }

  if (item.is_premium === true) {
    return 'Premium domain'
  }

  if (item.is_premium !== false) {
    return 'Pricing verification required'
  }

  return 'Available'
}

async function searchDomains() {
  const version = ++requestVersion
  const currentQuery = query.value

  results.value = []
  prices.value = []
  error.value = ''
  pricingNotice.value = ''
  checkedAt.value = null

  if (!currentQuery) {
    loading.value = false
    return
  }

  loading.value = true

  try {
    const response = await domainApi.search(currentQuery)

    if (version !== requestVersion) return

    const data = response.data

    if (
      data?.environment !== 'production' ||
      !Array.isArray(data.results)
    ) {
      throw new Error(
        'Production domain availability could not be verified.'
      )
    }

    results.value = data.results
    checkedAt.value = data.checked_at || null

    try {
      const pricing = await domainCommerceApi.promotionalPricing({
        years: 1,
      })

      if (version !== requestVersion) return

      prices.value = Array.isArray(pricing.data)
        ? pricing.data
        : []

    } catch {
      if (version !== requestVersion) return

      pricingNotice.value =
        'Retail pricing is temporarily unavailable.'
    }

  } catch (exception) {
    if (version !== requestVersion) return

    error.value = exception.message
  } finally {
    if (version === requestVersion) {
      loading.value = false
    }
  }
}

function onAdded(basket) {
  basketCount.value = basket.item_count
  basketVisible.value = true

  basketComponent.value?.replaceBasket(basket)
}

watch(query, searchDomains, { immediate: true })
</script>

<template>
  <DomainPaymentStatus
    v-if="returnedOrder"
    :key="returnedOrder"
    :reference="returnedOrder"
    @close="closePaymentStatus"
  />

  <template v-else>

  <main class="domain-search-page">

    <section class="search-heading">

      <div class="content">

        <span class="eyebrow">
          IVISION DOMAINS
        </span>

        <h1>Find your perfect domain</h1>

        <p>
          Search, compare and register a domain for your business.
        </p>

        <DomainSearchForm :initial-value="query" />

      </div>

    </section>

    <section class="search-content">

      <div class="results-heading">

        <div>
          <h2>Domain Search Results</h2>

          <p v-if="query">
            Results for "{{ query }}"
          </p>
        </div>

        <button
          type="button"
          class="basket-button"
          @click="basketVisible = !basketVisible"
        >
          <ShoppingCart :size="19" />

          Your Basket

          <span v-if="basketCount !== null">
            ({{ basketCount }})
          </span>
        </button>

      </div>

      <div v-if="basketVisible" class="basket-section">
        <DomainBasket ref="basketComponent" />
      </div>

      <div v-if="loading" class="notice">
        <Search :size="22" />
        Checking domain availability and pricing...
      </div>

      <p v-if="error" class="error" role="alert">
        {{ error }}
      </p>

      <p v-if="pricingNotice" class="notice">
        {{ pricingNotice }}
      </p>

      <p v-if="!query && !loading">
        Enter a domain name to begin your search.
      </p>

      <p
        v-if="query && !loading && !error && !results.length"
        class="notice"
      >
        No matching domain results were returned.
      </p>

      <article
        v-for="item in results"
        :key="item.domain"
        class="domain-result"
      >
        <div class="domain-details">

          <div class="domain-name">

            <Globe :size="24" />

            <div>
              <h3>{{ item.domain }}</h3>

              <span
                class="domain-status"
                :class="{ available: available(item) }"
              >
                <CheckCircle2
                  v-if="available(item)"
                  :size="15"
                />

                <XCircle
                  v-else
                  :size="15"
                />

                {{ status(item) }}
              </span>
            </div>

          </div>

          <div
            v-if="available(item) && priceFor(item.domain)"
            class="domain-price"
          >
            <span
              v-if="priceFor(item.domain).discount_minor > 0"
              class="original-price"
            >
              {{
                money(
                  priceFor(item.domain).registration_price_minor
                )
              }}
            </span>

            <strong>
              {{
                money(
                  priceFor(item.domain).total_minor
                )
              }}
            </strong>

            <small>
              First year
            </small>

            <small>
              Renewal:
              {{
                money(
                  priceFor(item.domain).renewal_price_minor
                )
              }}/year
            </small>

            <span
              v-if="priceFor(item.domain).promotion_name"
              class="promotion"
            >
              {{ priceFor(item.domain).promotion_name }}
            </span>

          </div>

          <p
            v-else-if="available(item)"
            class="muted"
          >
            Retail pricing unavailable
          </p>

        </div>

        <DomainPurchaseQuote
          v-if="available(item) && priceFor(item.domain)"
          :domain="item.domain"
          @added="onAdded"
        />

      </article>

      <p v-if="checkedAt" class="muted">
        Availability checked:
        {{ new Date(checkedAt).toLocaleString('en-GB') }}
      </p>

      <p class="muted">
        Prices are shown in GBP for supported UK purchases.
        Applicable VAT is included. Domain availability is
        not guaranteed until registration is completed.
        Renewal prices may change.
      </p>

    </section>

  </main>
  </template>
</template>

<style scoped>
.domain-search-page {
  background: #f8fafc;
  min-height: 75vh;
  color: #0f172a;
}

.search-heading {
  background: linear-gradient(120deg, #0f172a, #1e3a5f);
  color: white;
  padding: 64px 24px;
}

.content,
.search-content {
  max-width: 1200px;
  margin: 0 auto;
}

.eyebrow {
  font-size: 12px;
  letter-spacing: .16em;
  font-weight: 700;
}

h1 {
  font-size: clamp(32px, 5vw, 52px);
  margin: 16px 0;
}

.search-content {
  padding: 40px 24px 64px;
}

.results-heading,
.domain-details {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 24px;
}

.results-heading {
  margin-bottom: 24px;
}

.results-heading p {
  color: #64748b;
}

.basket-button {
  display: flex;
  align-items: center;
  gap: 10px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  padding: 12px 18px;
  background: white;
  color: #0f172a;
  font-weight: 600;
  cursor: pointer;
}

.basket-section {
  margin-bottom: 28px;
}

.domain-result {
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 24px;
  margin-bottom: 14px;
}

.domain-name {
  display: flex;
  align-items: center;
  gap: 16px;
  min-width: 0;
}

.domain-name h3 {
  margin: 0 0 8px;
  font-size: 22px;
  overflow-wrap: anywhere;
}

.domain-status {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: #64748b;
}

.domain-status.available {
  color: #047857;
}

.domain-price {
  display: grid;
  gap: 5px;
  text-align: right;
}

.domain-price strong {
  font-size: 27px;
}

.original-price {
  color: #64748b;
  text-decoration: line-through;
}

.promotion {
  font-size: 12px;
  font-weight: 600;
  color: #1d4ed8;
}

.muted,
small {
  color: #64748b;
  font-size: 13px;
}

.notice {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 20px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: white;
}

.error {
  color: #b91c1c;
}

@media (max-width: 700px) {
  .results-heading,
  .domain-details {
    align-items: flex-start;
    flex-direction: column;
  }

  .domain-price {
    text-align: left;
  }

  .domain-result {
    padding: 18px;
  }
}
</style>
