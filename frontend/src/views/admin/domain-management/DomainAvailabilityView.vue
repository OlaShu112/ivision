<script setup>
import { ref } from 'vue'
import { Search } from 'lucide-vue-next'

import {
  domainCatalogueOperationsApi,
} from '@/services/domain-management/domainAdminApi'

const query = ref('')
const loading = ref(false)
const error = ref('')
const result = ref(null)

async function searchDomains() {
  if (loading.value) return

  const domains = [
    ...new Set(
      query.value
        .split(/[\s,]+/)
        .map(item => item.trim().toLowerCase())
        .filter(Boolean)
    ),
  ]

  if (!domains.length || domains.length > 20) {
    error.value = 'Enter between 1 and 20 domain names.'
    return
  }

  loading.value = true
  error.value = ''
  result.value = null

  try {
    const response =
      await domainCatalogueOperationsApi
        .availability(domains)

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
        IVISION DOMAIN INTELLIGENCE
      </div>

      <h2>Domain Availability</h2>

      <p class="page-description">
        Verify domain availability directly with
        the active Namecheap registrar environment.
      </p>
    </header>

    <article class="admin-panel">

      <form @submit.prevent="searchDomains">

        <label for="domain-search">
          Domain Names
        </label>

        <textarea
          id="domain-search"
          v-model="query"
          placeholder="example.com, example.co.uk"
          rows="4"
          maxlength="6000"
          required
        />

        <button
          class="primary-button"
          :disabled="loading"
        >
          <Search :size="17" />

          {{
            loading
              ? 'Checking Availability...'
              : 'Check Availability'
          }}
        </button>

      </form>

      <p v-if="error" role="alert" class="error">
        {{ error }}
      </p>

    </article>

    <article v-if="result" class="admin-panel">

      <div class="panel-heading">
        <h2>Availability Results</h2>
      </div>

      <p class="page-description">
        Registrar environment: {{ result.environment }}
      </p>

      <p
        v-if="result.environment === 'sandbox'"
        class="sandbox-notice"
      >
        Sandbox results are simulated and must not
        be used for real domain purchases.
      </p>

      <div class="table-wrapper">

        <table>

          <thead>
            <tr>
              <th>Domain</th>
              <th>Availability</th>
              <th>Premium</th>
              <th>Purchase Status</th>
            </tr>
          </thead>

          <tbody>

            <tr
              v-for="item in result.results"
              :key="item.domain"
            >
              <td>
                <strong>{{ item.domain }}</strong>
              </td>

              <td>
                <span
                  :class="{
                    available:
                      item.availability_verified &&
                      item.available === true,
                  }"
                >
                  {{
                    !item.availability_verified
                      ? 'Unverified'
                      : item.available
                        ? 'Available'
                        : 'Unavailable'
                  }}
                </span>
              </td>

              <td>
                {{
                  item.is_premium === null
                    ? 'Unknown'
                    : item.is_premium
                      ? 'Yes'
                      : 'No'
                }}
              </td>

              <td>Checkout disabled</td>
            </tr>

          </tbody>

        </table>

      </div>

    </article>

  </section>
</template>

<style scoped>
label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 10px;
}

textarea {
  width: 100%;
  box-sizing: border-box;
  padding: 14px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font: inherit;
  margin-bottom: 16px;
}

.available {
  color: #047857;
  font-weight: 600;
}

.error {
  color: #b91c1c;
}

.sandbox-notice {
  padding: 12px;
  background: #fffbeb;
  color: #92400e;
  border-radius: 7px;
}
</style>
