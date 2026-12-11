<script setup>
import {
  ref,
  computed,
  onMounted,
} from 'vue'

import { domainApi } from '../services/domainApi'

const filter = ref('')
const expanded = ref(false)
const loading = ref(false)
const error = ref('')
const prices = ref([])

const extensions = computed(() => {
  const grouped = new Map()

  for (const item of prices.value) {
    const key =
      `${item.extension}:${item.registration_years}`

    if (!grouped.has(key)) {
      grouped.set(key, {
        key,
        extension: item.extension,
        years: item.registration_years,
        registration: null,
        renewal: null,
      })
    }

    const record = grouped.get(key)

    if (item.operation === 'register') {
      record.registration = item.retail_price_minor
    }

    if (item.operation === 'renew') {
      record.renewal = item.retail_price_minor
    }
  }

  return [...grouped.values()]
    .filter(item => item.registration !== null)
    .sort((a, b) =>
      a.extension.localeCompare(b.extension) ||
      a.years - b.years
    )
})

const filtered = computed(() =>
  extensions.value.filter(item =>
    item.extension.includes(
      filter.value
        .trim()
        .toLowerCase()
        .replace(/^\./, '')
    )
  )
)

const visible = computed(() =>
  expanded.value || filter.value
    ? filtered.value
    : filtered.value.slice(0, 10)
)

function money(amount) {
  if (amount === null || amount === undefined) {
    return 'Not published'
  }

  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
  }).format(amount / 100)
}

async function loadPricing() {
  if (loading.value) return

  loading.value = true
  error.value = ''
  prices.value = []

  try {
    const response = await domainApi.pricing()

    if (!Array.isArray(response.data)) {
      throw new Error('Unexpected pricing response.')
    }

    prices.value = response.data.filter(
      item => item.currency === 'GBP'
    )

  } catch (exception) {
    error.value =
      exception.message ||
      'Domain pricing is temporarily unavailable.'

  } finally {
    loading.value = false
  }
}

onMounted(loadPricing)
</script>

<template>
  <section class="domain-section">
    <div class="domain-container">

      <div class="domain-heading">

        <span class="domain-eyebrow">
          DOMAIN PRICING
        </span>

        <h2>Transparent domain pricing</h2>

        <p>
          Compare published registration and renewal prices
          across supported domain extensions.
        </p>

      </div>

      <div class="domain-pricing">

        <div class="domain-pricing-toolbar">

          <input
            v-model="filter"
            type="search"
            placeholder="Search domain extensions"
            aria-label="Filter domain extensions"
          />

          <span>Currency: GBP</span>

        </div>

        <div
          v-if="error"
          class="domain-notice"
          role="alert"
        >
          <p>{{ error }}</p>

          <button
            type="button"
            class="domain-button domain-button-outline"
            @click="loadPricing"
          >
            Try Again
          </button>
        </div>

        <div v-else class="domain-table-scroll">

          <table class="domain-table">

            <thead>
              <tr>
                <th>Domain extension</th>
                <th>Registration</th>
                <th>Renewal</th>
                <th>Registration period</th>
              </tr>
            </thead>

            <tbody>

              <tr
                v-for="item in visible"
                :key="item.key"
              >
                <td>
                  <strong>.{{ item.extension }}</strong>
                </td>

                <td>{{ money(item.registration) }}</td>

                <td>{{ money(item.renewal) }}</td>

                <td>
                  {{ item.years }}
                  {{ item.years === 1 ? 'year' : 'years' }}
                </td>
              </tr>

              <tr v-if="!visible.length">
                <td colspan="4">
                  {{
                    loading
                      ? 'Loading domain prices...'
                      : filter
                        ? 'No matching extensions.'
                        : 'Domain prices are not yet published.'
                  }}
                </td>
              </tr>

            </tbody>

          </table>

        </div>

        <button
          v-if="!filter && filtered.length > 10"
          type="button"
          class="domain-show-more"
          @click="expanded = !expanded"
        >
          {{
            expanded
              ? '− Show fewer'
              : '+ Show more extensions'
          }}
        </button>

      </div>

      <p class="domain-disclaimer">
        Prices are shown in GBP for the specified period.
        Applicable tax treatment and the final payable
        amount will be confirmed before purchase.
      </p>

    </div>
  </section>
</template>
