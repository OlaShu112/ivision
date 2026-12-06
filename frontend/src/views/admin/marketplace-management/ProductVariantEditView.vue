<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft } from 'lucide-vue-next'

import { api } from '@/api/http'

import { productVariantApi } from
  '@/services/marketplace-management/productVariantApi'

import ProductVariantForm from
  '@/components/admin/marketplace-management/ProductVariantForm.vue'

import '@/components/admin/marketplace-management/catalogue-directory.css'

const route = useRoute()
const router = useRouter()

const variant = ref(null)
const product = ref(null)
const loading = ref(true)
const saving = ref(false)
const permitted = ref(false)
const error = ref('')

function unwrap(response) {
  const body = response?.success === true
    ? response
    : response?.data

  if (body?.success !== true) {
    throw new Error(body?.message || 'Invalid API response.')
  }

  return body.data
}

function errorMessage(exception) {
  return Object.values(
    exception?.response?.data?.errors || {}
  ).flat()[0]
    || exception?.response?.data?.message
    || exception.message
}

function back() {
  router.push('/admin/marketplace/product-variants')
}

async function load() {
  loading.value = true
  error.value = ''
  variant.value = null
  product.value = null

  try {
    const capabilities = unwrap(
      await productVariantApi.capabilities()
    )

    permitted.value = capabilities.can_update === true

    if (!permitted.value) return

    const record = unwrap(
      await productVariantApi.details(route.params.id)
    )

    const result = unwrap(
      await api(
        `/admin/marketplace/products/${record.product_id}`
      )
    )

    const parent = result.product || result

    if (
      !['unreviewed', 'rejected'].includes(
        parent.approval_status
      )
      || Boolean(Number(parent.is_active))
      || parent.store?.status !== 'active'
    ) {
      throw new Error(
        'This product is not currently eligible for variant editing.'
      )
    }

    if (
      Number(record.product?.approval_version)
      !== Number(parent.approval_version)
    ) {
      throw new Error(
        'The product changed while loading. Refresh and try again.'
      )
    }

    variant.value = record
    product.value = parent

  } catch (exception) {
    error.value = errorMessage(exception)
  } finally {
    loading.value = false
  }
}

async function updateVariant(payload) {
  if (!permitted.value || saving.value) return

  saving.value = true
  error.value = ''

  try {
    unwrap(
      await productVariantApi.update(
        route.params.id,
        payload
      )
    )

    await router.push(
      '/admin/marketplace/product-variants'
    )

  } catch (exception) {
    error.value = errorMessage(exception)
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<template>
  <section class="cd-page">

    <header class="cd-header">

      <div>
        <div class="cd-eyebrow">
          IVISION CATALOGUE MANAGEMENT
        </div>

        <h1>Edit Product Variant</h1>

        <p>
          Update SKU information, product attributes
          and inventory thresholds.
        </p>
      </div>

      <button
        class="cd-button"
        :disabled="saving"
        @click="back"
      >
        <ArrowLeft :size="15" />
        Back to Variants
      </button>

    </header>

    <div v-if="error" class="cd-error" role="alert">
      {{ error }}
    </div>

    <div v-if="loading" class="cd-empty">
      Loading variant information...
    </div>

    <div v-else-if="!permitted" class="cd-notice">
      You do not have permission to edit product variants.
    </div>

    <ProductVariantForm
      v-else-if="variant && product"
      :key="`${variant.id}-${product.approval_version}`"
      :variant="variant"
      :product="product"
      :saving="saving"
      @submit="updateVariant"
      @cancel="back"
    />

  </section>
</template>
