<script setup>
import {
  ref,
  watch,
  onBeforeUnmount,
} from 'vue'

import {
  useRoute,
  useRouter,
} from 'vue-router'

import {
  ArrowLeft,
  Pencil,
  AlertCircle,
  RefreshCw,
} from 'lucide-vue-next'

import marketplaceApi from '@/services/marketplace-management/marketplaceApi'

import StorefrontForm from '@/components/admin/marketplace-management/StorefrontForm.vue'

import StorefrontStatusBadge from '@/components/admin/marketplace-management/StorefrontStatusBadge.vue'

import MarketplaceLoadingState from '@/components/admin/marketplace-management/MarketplaceLoadingState.vue'

const route = useRoute()
const router = useRouter()

const storefront = ref(null)

const loading = ref(true)
const submitting = ref(false)

const loadError = ref('')
const submitError = ref('')
const validationErrors = ref({})

let disposed = false
let requestVersion = 0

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

function returnToDetails() {
  if (!storefront.value) {
    returnToDirectory()
    return
  }

  router.push({
    name: 'admin.marketplace.storefronts.show',
    params: {
      id: storefront.value.id,
    },
  })
}

async function loadStorefront() {
  const request = ++requestVersion

  loading.value = true

  storefront.value = null
  loadError.value = ''
  submitError.value = ''
  validationErrors.value = {}

  try {
    const id = Number(route.params.id)

    if (!Number.isSafeInteger(id) || id < 1) {
      throw new Error('Invalid storefront ID.')
    }

    const response =
      await marketplaceApi.storefrontDetails(id)

    if (disposed || request !== requestVersion) return

    const details = unwrap(response)

    if (
      !details.storefront ||
      Number(details.storefront.id) !== id
    ) {
      throw new Error('Invalid storefront details response.')
    }

    storefront.value = details.storefront

  } catch (exception) {
    if (disposed || request !== requestVersion) return

    storefront.value = null
    loadError.value = message(exception)

  } finally {
    if (!disposed && request === requestVersion) {
      loading.value = false
    }
  }
}

async function updateStorefront(data) {
  if (
    submitting.value ||
    !storefront.value ||
    disposed
  ) {
    return
  }

  const id = storefront.value.id
  const request = requestVersion

  submitting.value = true
  submitError.value = ''
  validationErrors.value = {}

  try {
    const response =
      await marketplaceApi.updateStorefront(id, data)

    if (disposed || request !== requestVersion) return

    const updated = unwrap(response)

    if (Number(updated.id) !== Number(id)) {
      throw new Error(
        'The updated storefront response could not be verified.'
      )
    }

    await router.replace({
      name: 'admin.marketplace.storefronts.show',
      params: { id },
    })

  } catch (exception) {
    if (disposed || request !== requestVersion) return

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

watch(
  () => route.params.id,
  loadStorefront,
  { immediate: true }
)

onBeforeUnmount(() => {
  disposed = true
  requestVersion++
})
</script>

<template>
  <main class="storefront-edit">

    <button
      type="button"
      class="back-button"
      :disabled="submitting"
      @click="returnToDetails"
    >
      <ArrowLeft :size="16" />
      Back to Storefront
    </button>

    <header class="page-header">

      <div>
        <div class="section-label">
          <Pencil :size="15" />
          IVISION MARKETPLACE
        </div>

        <h1>Edit Storefront</h1>

        <p>
          Manage permitted storefront branding
          and business presentation settings.
        </p>
      </div>

      <StorefrontStatusBadge
        v-if="storefront"
        :status="storefront.status"
      />

    </header>

    <MarketplaceLoadingState
      v-if="loading"
      message="Loading storefront information..."
    />

    <section
      v-else-if="loadError"
      class="error-panel"
      role="alert"
    >
      <AlertCircle :size="20" />

      <div>
        <strong>Unable to retrieve storefront</strong>
        <p>{{ loadError }}</p>
      </div>

      <button
        type="button"
        class="retry-button"
        @click="loadStorefront"
      >
        <RefreshCw :size="14" />
        Retry
      </button>
    </section>

    <template v-else-if="storefront">

      <section class="storefront-summary">
        <div class="summary-label">
          CURRENT STOREFRONT
        </div>

        <h2>{{ storefront.name }}</h2>

        <p>
          Storefront ID: #{{ storefront.id }}
        </p>
      </section>

      <section
        v-if="submitError"
        class="error-panel"
        role="alert"
      >
        <AlertCircle :size="20" />

        <div>
          <strong>Storefront update unsuccessful</strong>
          <p>{{ submitError }}</p>
        </div>
      </section>

      <StorefrontForm
        mode="edit"
        :initial-values="storefront"
        :errors="validationErrors"
        :submitting="submitting"
        @submit="updateStorefront"
        @cancel="returnToDetails"
      />

    </template>

  </main>
</template>

<style scoped>
.storefront-edit {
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

.page-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 15px;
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

.storefront-summary {
  padding: 22px;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  background: #ffffff;
}

.summary-label {
  margin-bottom: 8px;
  color: #64748b;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1px;
}

.storefront-summary h2 {
  margin: 0 0 6px;
  color: #172033;
  font-size: 19px;
}

.storefront-summary p {
  margin: 0;
  color: #64748b;
  font-size: 12px;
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
