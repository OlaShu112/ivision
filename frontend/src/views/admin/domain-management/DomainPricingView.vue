<script setup>
const props = defineProps({
  permissions: {
    type: Array,
    default: () => [],
  },
})

import DomainRetailPricing from '@/components/admin/domain-management/DomainRetailPricing.vue'

import { ref } from 'vue'
import { Search, Tag } from 'lucide-vue-next'

import {
  domainCatalogueOperationsApi,
} from '@/services/domain-management/domainAdminApi'

const extension = ref('com')
const loading = ref(false)
const error = ref('')
const result = ref(null)

function money(amount, currency) {
  if (amount === null || amount === undefined) {
    return 'Not configured'
  }

  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency,
  }).format(amount / 100)
}

async function retrievePricing() {
  if (loading.value) return

  loading.value = true
  error.value = ''
  result.value = null

  try {
    const response =
      await domainCatalogueOperationsApi
        .registrarPricing(
          extension.value.trim()
            .toLowerCase()
            .replace(/^\./, '')
        )

    result.value = response.data
  } catch (exception) {
    error.value = exception.message
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <section>

    <header class="page-heading">
      <div class="eyebrow">
        IVISION DOMAIN FINANCE
      </div>

      <h2>Domain Pricing Management</h2>

      <p class="page-description">
        Retrieve registrar costs and manage registration
        and renewal pricing for the IVISION marketplace.
      </p>
    </header>

    <article class="admin-panel">

      <div class="panel-heading">
        <h2>Registrar Pricing</h2>
        <Tag :size="22" />
      </div>

      <form
        class="filter-bar"
        @submit.prevent="retrievePricing"
      >
        <input
          v-model="extension"
          class="search-input"
          placeholder="Enter extension, e.g. com"
          aria-label="Domain extension"
          maxlength="100"
          required
        />

        <button
          class="primary-button"
          :disabled="loading"
        >
          <Search :size="16" />

          {{
            loading
              ? 'Retrieving...'
              : 'Retrieve Registrar Pricing'
          }}
        </button>
      </form>

      <p v-if="error" role="alert" class="error">
        {{ error }}
      </p>

      <template v-if="result">

        <p class="page-description">
          Environment: {{ result.environment }}.
          Retrieved:
          {{
            new Date(
              result.retrieved_at
            ).toLocaleString('en-GB')
          }}
        </p>

        <div class="table-wrapper">

          <table>

            <thead>
              <tr>
                <th>Extension</th>
                <th>Operation</th>
                <th>Period</th>
                <th>Registrar Cost</th>
                <th>Additional Cost</th>
                <th>IVISION Price</th>
                <th>Status</th>
              </tr>
            </thead>

            <tbody>

              <tr
                v-for="(item, index) in result.prices"
                :key="index"
              >
                <td>
                  <strong>.{{ item.extension }}</strong>
                </td>

                <td class="capitalise">
                  {{ item.operation }}
                </td>

                <td>
                  {{ item.registration_years }}
                  {{
                    item.registration_years === 1
                      ? 'year'
                      : 'years'
                  }}
                </td>

                <td>
                  {{
                    money(
                      item.registrar_cost_minor,
                      item.cost_currency
                    )
                  }}
                </td>

                <td>
                  {{
                    money(
                      item.additional_cost_minor,
                      item.cost_currency
                    )
                  }}
                </td>

                <td>Not configured</td>

                <td>Unpublished</td>
              </tr>

            </tbody>

          </table>

        </div>

      </template>

    </article>

    <DomainRetailPricing :permissions="props.permissions" />

  </section>
</template>

<style scoped>
.capitalise {
  text-transform: capitalize;
}

.error {
  color: #b91c1c;
  margin: 16px 0;
}
</style>
