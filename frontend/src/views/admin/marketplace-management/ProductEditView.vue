<script setup>
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import ProductForm from
  '@/components/admin/marketplace-management/ProductForm.vue'

import productCatalogueApi from
  '@/services/marketplace-management/productCatalogueApi'

import '@/components/admin/marketplace-management/product-management.css'

const route = useRoute()
const router = useRouter()

const product = ref(null)
const options = ref({})
const allowed = ref(false)
const loading = ref(true)
const saving = ref(false)
const error = ref('')

let generation = 0

function unwrap(response) {
  const result = response?.success === true
    ? response
    : response?.data

  if (result?.success !== true) {
    throw new Error('Unexpected API response.')
  }

  return result.data
}

async function load() {
  const current = ++generation

  loading.value = true
  error.value = ''
  allowed.value = false
  product.value = null

  try {
    const [detailsResponse, optionsResponse] =
      await Promise.all([
        productCatalogueApi.details(route.params.id),
        productCatalogueApi.options(),
      ])

    if (current !== generation) return

    const details = unwrap(detailsResponse)

    product.value = details.product
    options.value = unwrap(optionsResponse)

    allowed.value =
      details.capabilities?.can_update === true &&
      ['unreviewed', 'rejected'].includes(
        product.value.approval_status
      )

  } catch (exception) {
    if (current !== generation) return

    error.value =
      exception?.response?.data?.message ||
      exception.message

  } finally {
    if (current === generation) loading.value = false
  }
}

async function update(payload) {
  if (saving.value || !allowed.value) return

  saving.value = true
  error.value = ''

  const id = product.value.id

  try {
    unwrap(
      await productCatalogueApi.update(id, payload)
    )

    await router.push({
      name: 'admin.marketplace.products.show',
      params: { id },
    })

  } catch (exception) {
    const data = exception?.response?.data

    error.value = data?.errors
      ? Object.values(data.errors).flat().join(' ')
      : data?.message || exception.message

  } finally {
    saving.value = false
  }
}

watch(() => route.params.id, load, {
  immediate: true,
})
</script>

<template>
  <div class="product-page">

    <header>
      <div class="pm-eyebrow">
        IVISION CATALOGUE MANAGEMENT
      </div>

      <h2>Edit Product</h2>
      <p>Update general product information and specifications.</p>
    </header>

    <div v-if="error" class="pm-error" role="alert">
      {{ error }}
    </div>

    <div v-if="loading" class="pm-card pm-empty">
      Loading product...
    </div>

    <div v-else-if="!allowed" class="pm-notice">
      This product cannot be edited in its current approval status,
      or you do not have the required permission.
    </div>

    <ProductForm
      v-else-if="product"
      :product="product"
      :options="options"
      :saving="saving"
      @submit="update"
    />

  </div>
</template>
