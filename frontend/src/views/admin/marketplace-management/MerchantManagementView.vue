<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { useRouter } from 'vue-router'
import { RefreshCw } from 'lucide-vue-next'

import merchantApi from '@/services/marketplace-management/merchantApi'

import MerchantStatCards from '@/components/admin/marketplace-management/MerchantStatCards.vue'
import MerchantFilters from '@/components/admin/marketplace-management/MerchantFilters.vue'
import MerchantTable from '@/components/admin/marketplace-management/MerchantTable.vue'

import '@/components/admin/marketplace-management/merchant-management.css'

const router = useRouter()

const statistics = ref(null)
const merchants = ref([])
const categories = ref([])
const capabilities = ref({})
const pagination = ref({})
const loading = ref(false)
const error = ref('')
const lastUpdated = ref(null)

const filters = ref({
  sort_by: 'created_at',
  sort_direction: 'desc',
  per_page: 25,
  page: 1,
})

let requestVersion = 0
let disposed = false

function unwrap(response) {
  const payload = response?.success === true
    ? response
    : response?.data

  if (payload?.success !== true || payload.data == null) {
    throw new Error('Invalid merchant API response.')
  }

  return payload.data
}

async function load() {
  const version = ++requestVersion

  loading.value = true
  error.value = ''

  try {
    const responses = await Promise.all([
      merchantApi.statistics(),
      merchantApi.index(filters.value),
      merchantApi.categories(),
      merchantApi.capabilities(),
    ])

    const [stats, directory, categoryList, permissions] =
      responses.map(unwrap)

    if (disposed || version !== requestVersion) return

    if (
      !Array.isArray(directory.merchants) ||
      !Array.isArray(categoryList) ||
      !directory.pagination
    ) {
      throw new Error('Unexpected merchant directory response.')
    }

    statistics.value = stats
    merchants.value = directory.merchants
    pagination.value = directory.pagination
    categories.value = categoryList
    capabilities.value = permissions

    lastUpdated.value = new Date()

  } catch (exception) {
    if (disposed || version !== requestVersion) return

    statistics.value = null
    merchants.value = []
    pagination.value = {}
    capabilities.value = {}

    error.value =
      exception?.response?.data?.message ||
      exception?.message ||
      'Unable to retrieve merchant information.'

  } finally {
    if (!disposed && version === requestVersion) {
      loading.value = false
    }
  }
}

function applyFilters(value) {
  filters.value = {
    ...value,
    page: 1,
  }

  load()
}

function changePage(page) {
  filters.value = {
    ...filters.value,
    page,
  }

  load()
}

function viewMerchant(id) {
  router.push({
    name: 'admin.marketplace.merchants.show',
    params: { id },
  })
}

function editMerchant(id) {
  if (!capabilities.value.can_update) return

  router.push({
    name: 'admin.marketplace.merchants.edit',
    params: { id },
  })
}


function approveMerchant(id) {
  router.push({
    name: 'admin.marketplace.merchants.verification',
    params: { id },
  })
}

onMounted(load)

onBeforeUnmount(() => {
  disposed = true
  requestVersion++
})
</script>

<template>
  <main class="merchant-page">
    <header class="mm-header">
      <div>
        <div class="mm-eyebrow">
          IVISION MERCHANT GOVERNANCE
        </div>

        <h1>Merchant Management</h1>

        <p>
          Manage independent business owners,
          merchant profiles, verification and
          payment account readiness.
        </p>
      </div>

      <button
        class="mm-button"
        :disabled="loading"
        @click="load"
      >
        <RefreshCw :size="15" />
        {{ loading ? 'Refreshing...' : 'Refresh' }}
      </button>
    </header>

    <div v-if="error" class="mm-error">
      <strong>Merchant information unavailable</strong>
      <div>{{ error }}</div>
    </div>

    <MerchantStatCards
      :statistics="statistics"
      :loading="loading"
    />

    <template v-if="!error">
      <MerchantFilters
        :filters="filters"
        :categories="categories"
        :loading="loading"
        @apply="applyFilters"
        @reset="applyFilters"
      />

      <MerchantTable
        :merchants="merchants"
        :pagination="pagination"
        :capabilities="capabilities"
        :loading="loading"
        @view="viewMerchant"
        @edit="editMerchant"
        @approve="approveMerchant"
        @page-change="changePage"
      />
    </template>

    <p v-if="lastUpdated">
      Last successful refresh:
      {{ lastUpdated.toLocaleString('en-GB') }}
    </p>
  </main>
</template>
