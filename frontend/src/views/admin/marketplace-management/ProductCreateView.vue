<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'

import ProductForm from
  '@/components/admin/marketplace-management/ProductForm.vue'

import productCatalogueApi from
  '@/services/marketplace-management/productCatalogueApi'

import '@/components/admin/marketplace-management/product-management.css'

const router = useRouter()

const options = ref({})
const loading = ref(true)
const saving = ref(false)
const allowed = ref(false)
const error = ref('')

function unwrap(response) {
  const result = response?.success === true
    ? response
    : response?.data

  if (result?.success !== true) {
    throw new Error('Unexpected API response.')
  }

  return result.data
}

function errorMessage(exception) {
  const data = exception?.response?.data

  if (data?.errors) {
    return Object.values(data.errors).flat().join(' ')
  }

  return data?.message ||
    exception?.message ||
    'Unable to create product.'
}

async function load() {
  try {
    const [optionsResponse, permissionResponse] =
      await Promise.all([
        productCatalogueApi.options(),
        productCatalogueApi.capabilities(),
      ])

    options.value = unwrap(optionsResponse)
    allowed.value = unwrap(permissionResponse).can_create

  } catch (exception) {
    error.value = errorMessage(exception)
  } finally {
    loading.value = false
  }
}

async function create(payload) {
  if (saving.value || !allowed.value) return

  saving.value = true
  error.value = ''

  try {
    const product = unwrap(
      await productCatalogueApi.create(payload)
    )

    await router.push({
      name: 'admin.marketplace.products.show',
      params: { id: product.id },
    })

  } catch (exception) {
    error.value = errorMessage(exception)
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="product-page">

    <header>
      <div class="pm-eyebrow">
        IVISION CATALOGUE MANAGEMENT
      </div>

      <h2>Create Product</h2>

      <p>Register a new product within a marketplace storefront.</p>
    </header>

    <div v-if="error" class="pm-error" role="alert">
      {{ error }}
    </div>

    <div v-if="loading" class="pm-card pm-empty">
      Loading product configuration...
    </div>

    <div v-else-if="!allowed" class="pm-notice">
      You do not have permission to create marketplace products.
    </div>

    <ProductForm
      v-else
      :options="options"
      :saving="saving"
      @submit="create"
    />

  </div>
</template>
