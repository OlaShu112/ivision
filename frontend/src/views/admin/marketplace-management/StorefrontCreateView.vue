<script setup>
import {
  ref,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import { useRouter } from 'vue-router'

import {
  ArrowLeft,
  Store,
  AlertCircle,
  RefreshCw,
} from 'lucide-vue-next'

import marketplaceApi from '@/services/marketplace-management/marketplaceApi'

import StorefrontForm from '@/components/admin/marketplace-management/StorefrontForm.vue'

import MarketplaceLoadingState from '@/components/admin/marketplace-management/MarketplaceLoadingState.vue'

const router = useRouter()

const owners = ref([])
const categories = ref([])

const loading = ref(true)
const submitting = ref(false)
const searchingOwners = ref(false)

const loadError = ref('')
const submitError = ref('')
const ownerSearchError = ref('')
const validationErrors = ref({})

let disposed = false
let ownerRequest = 0
let loadRequest = 0

function unwrap(response) {
  const payload =
    response?.success === true
      ? response
      : response?.data

  if (
    payload?.success !== true ||
    payload.data === undefined ||
    payload.data === null
  ) {
    throw new Error(
      payload?.message || 'Invalid Marketplace response.'
    )
  }

  return payload.data
}

function message(exception) {
  return (
    exception?.response?.data?.message ||
    exception?.data?.message ||
    exception?.message ||
    'Unable to complete the requested operation.'
  )
}

function returnToDirectory() {
  router.push({
    name: 'admin.marketplace.storefronts.index',
  })
}

async function loadForm() {
  const request = ++loadRequest

  loading.value = true
  loadError.value = ''

  try {
    const [ownerResponse, categoryResponse] =
      await Promise.all([
        marketplaceApi.eligibleStorefrontOwners(),
        marketplaceApi.storefrontCategories(),
      ])

    if (disposed || request !== loadRequest) return

    const eligibleOwners = unwrap(ownerResponse)
    const availableCategories = unwrap(categoryResponse)

    if (
      !Array.isArray(eligibleOwners) ||
      !Array.isArray(availableCategories)
    ) {
      throw new Error('Invalid storefront form options.')
    }

    owners.value = eligibleOwners
    categories.value = availableCategories.filter(
      category =>
        category.is_active === true ||
        Number(category.is_active) === 1
    )

  } catch (exception) {
    if (disposed || request !== loadRequest) return

    owners.value = []
    categories.value = []

    loadError.value = message(exception)

  } finally {
    if (!disposed && request === loadRequest) {
      loading.value = false
    }
  }
}

async function searchOwners(search) {
  const request = ++ownerRequest

  searchingOwners.value = true
  ownerSearchError.value = ''

  try {
    const response =
      await marketplaceApi.eligibleStorefrontOwners(search)

    if (disposed || request !== ownerRequest) return

    const results = unwrap(response)

    if (!Array.isArray(results)) {
      throw new Error('Invalid business owner response.')
    }

    owners.value = results

  } catch (exception) {
    if (disposed || request !== ownerRequest) return

    owners.value = []
    ownerSearchError.value = message(exception)

  } finally {
    if (!disposed && request === ownerRequest) {
      searchingOwners.value = false
    }
  }
}

async function createStorefront(data) {
  if (submitting.value || disposed) return

  submitting.value = true
  submitError.value = ''
  validationErrors.value = {}

  try {
    const response =
      await marketplaceApi.createStorefront(data)

    if (disposed) return

    const storefront = unwrap(response)

    if (!Number.isSafeInteger(Number(storefront.id))) {
      throw new Error(
        'The storefront response could not be verified. Check the directory before retrying.'
      )
    }

    await router.replace({
      name: 'admin.marketplace.storefronts.show',
      params: {
        id: storefront.id,
      },
    })

  } catch (exception) {
    if (disposed) return

    validationErrors.value =
      exception?.response?.data?.errors ||
      exception?.data?.errors ||
      {}

    submitError.value = message(exception)

  } finally {
    if (!disposed) {
      submitting.value = false
    }
  }
}

onMounted(loadForm)

onBeforeUnmount(() => {
  disposed = true
  ownerRequest++
  loadRequest++
})
</script>

<template>
  <main class="storefront-create">

    <button
      type="button"
      class="back-button"
      :disabled="submitting"
      @click="returnToDirectory"
    >
      <ArrowLeft :size="16" />
      Back to Storefront Management
    </button>

    <header class="page-header">
      <div class="section-label">
        <Store :size="15" />
        IVISION MARKETPLACE
      </div>

      <h1>Create Storefront</h1>

      <p>
        Register a new independent business storefront
        within the IVISION marketplace.
      </p>
    </header>

    <MarketplaceLoadingState
      v-if="loading"
      message="Loading storefront registration options..."
    />

    <section
      v-else-if="loadError"
      class="error-panel"
      role="alert"
    >
      <AlertCircle :size="20" />

      <div>
        <strong>Unable to load registration form</strong>
        <p>{{ loadError }}</p>
      </div>

      <button
        type="button"
        class="retry-button"
        @click="loadForm"
      >
        <RefreshCw :size="14" />
        Retry
      </button>
    </section>

    <template v-else>

      <section
        v-if="submitError"
        class="error-panel"
        role="alert"
      >
        <AlertCircle :size="20" />

        <div>
          <strong>Storefront registration unsuccessful</strong>
          <p>{{ submitError }}</p>
        </div>
      </section>

      <StorefrontForm
        mode="create"
        :owners="owners"
        :categories="categories"
        :errors="validationErrors"
        :submitting="submitting"
        :searching-owners="searchingOwners"
        :owner-search-error="ownerSearchError"
        @search-owners="searchOwners"
        @submit="createStorefront"
        @cancel="returnToDirectory"
      />

    </template>

  </main>
</template>

<style scoped>
.storefront-create {
  display: flex;
  flex-direction: column;
  gap: 22px;
  min-width: 0;
}

.back-button {
  display: inline-flex;
  align-items: center;
  align-self: flex-start;
  gap: 8px;
  padding: 0;
  border: 0;
  background: transparent;
  color: #475569;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.back-button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.section-label {
  display: flex;
  align-items: center;
  gap: 7px;
  margin-bottom: 10px;
  color: #64748b;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.2px;
}

.page-header h1 {
  margin: 0 0 8px;
  color: #172033;
  font-size: 25px;
  font-weight: 650;
}

.page-header p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.7;
}

.error-panel {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 18px;
  border: 1px solid #fecaca;
  border-radius: 8px;
  background: #fef2f2;
  color: #b91c1c;
}

.error-panel div {
  flex: 1;
}

.error-panel strong {
  font-size: 13px;
}

.error-panel p {
  margin: 6px 0 0;
  font-size: 12px;
  line-height: 1.6;
}

.retry-button {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 12px;
  border: 1px solid #fecaca;
  border-radius: 6px;
  background: #ffffff;
  color: #b91c1c;
  cursor: pointer;
}
</style>
