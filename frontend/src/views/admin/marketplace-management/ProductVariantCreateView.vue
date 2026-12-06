<script setup>
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ArrowLeft, Search } from 'lucide-vue-next'

import { api } from '@/api/http'

import { productVariantApi } from
  '@/services/marketplace-management/productVariantApi'

import ProductVariantForm from
  '@/components/admin/marketplace-management/ProductVariantForm.vue'

import '@/components/admin/marketplace-management/catalogue-directory.css'

const router = useRouter()
const route = useRoute()

const productId = ref(route.query.product_id || '')
const product = ref(null)
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const permitted = ref(false)
const checkingPermission = ref(true)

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

async function loadProduct() {
  if (saving.value || !permitted.value) return

  product.value = null
  error.value = ''

  const id = Number(productId.value)

  if (!Number.isSafeInteger(id) || id < 1) {
    error.value = 'Enter a valid product ID.'
    return
  }

  loading.value = true

  try {
    const result = unwrap(
      await api(`/admin/marketplace/products/${id}`)
    )

    const record = result.product || result

    if (
      !['unreviewed', 'rejected'].includes(
        record.approval_status
      )
      || Boolean(Number(record.is_active))
      || record.store?.status !== 'active'
    ) {
      throw new Error(
        'This product is not eligible for variant creation.'
      )
    }

    product.value = record

  } catch (exception) {
    error.value = errorMessage(exception)
  } finally {
    loading.value = false
  }
}

async function createVariant(payload) {
  if (!permitted.value || saving.value) return

  saving.value = true
  error.value = ''

  try {
    unwrap(await productVariantApi.create(payload))

    await router.push(
      '/admin/marketplace/product-variants'
    )

  } catch (exception) {
    error.value = errorMessage(exception)
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  try {
    const capabilities = unwrap(
      await productVariantApi.capabilities()
    )

    permitted.value = capabilities.can_create === true

    if (permitted.value && productId.value) {
      await loadProduct()
    }

  } catch (exception) {
    error.value = errorMessage(exception)
  } finally {
    checkingPermission.value = false
  }
})
</script>

<template>
  <section class="cd-page">

    <header class="cd-header">

      <div>
        <div class="cd-eyebrow">
          IVISION CATALOGUE MANAGEMENT
        </div>

        <h1>Create Product Variant</h1>

        <p>
          Configure a new product variation, SKU,
          initial price and inventory threshold.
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

    <div v-if="checkingPermission" class="cd-empty">
      Checking administrative permissions...
    </div>

    <div v-else-if="!permitted" class="cd-notice">
      You do not have permission to create product variants.
    </div>

    <template v-else>

      <article class="cd-card">

        <h2>Select Product</h2>

        <form
          class="cd-toolbar"
          @submit.prevent="loadProduct"
        >
          <input
            v-model="productId"
            type="number"
            min="1"
            placeholder="Enter product ID"
            aria-label="Product ID"
            :disabled="saving || loading"
            required
          />

          <button
            class="cd-button cd-primary"
            :disabled="loading || saving"
          >
            <Search :size="15" />

            {{ loading ? 'Loading...' : 'Find Product' }}
          </button>

        </form>

        <div v-if="product" class="cd-notice">
          Selected product:
          <strong>{{ product.name }}</strong>

          <p>
            Storefront: {{ product.store?.name }}
          </p>

          <p>
            Approval status: {{ product.approval_status }}
          </p>
        </div>

        <p v-else class="cd-muted">
          Select an eligible product before configuring
          its new variant.
        </p>

      </article>

      <ProductVariantForm
        v-if="product"
        :key="`${product.id}-${product.approval_version}`"
        :product="product"
        :saving="saving"
        @submit="createVariant"
        @cancel="back"
      />

    </template>

  </section>
</template>
