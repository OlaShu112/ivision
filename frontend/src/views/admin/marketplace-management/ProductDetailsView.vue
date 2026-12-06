<script setup>
import { ref, computed, watch } from 'vue'
import { useRoute } from 'vue-router'

import productCatalogueApi from
  '@/services/marketplace-management/productCatalogueApi'

import productApprovalApi from
  '@/services/marketplace-management/productApprovalApi'

import ProductStatusBadge from
  '@/components/admin/marketplace-management/ProductStatusBadge.vue'

import ProductApprovalDialog from
  '@/components/admin/marketplace-management/ProductApprovalDialog.vue'

import '@/components/admin/marketplace-management/product-management.css'

const route = useRoute()

const product = ref(null)
const capabilities = ref({})
const history = ref([])
const pagination = ref({})
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const decisionError = ref('')
const operation = ref('')

let generation = 0

const definitions = [
  {
    key: 'submit',
    label: 'Submit for Approval',
    permission: 'can_update',
    statuses: ['unreviewed', 'rejected'],
  },
  {
    key: 'approve',
    label: 'Approve',
    permission: 'can_approve',
    statuses: ['pending'],
  },
  {
    key: 'reject',
    label: 'Reject',
    permission: 'can_reject',
    statuses: ['pending'],
  },
  {
    key: 'suspend',
    label: 'Suspend',
    permission: 'can_suspend',
    statuses: ['approved'],
  },
  {
    key: 'reactivate',
    label: 'Reactivate',
    permission: 'can_reactivate',
    statuses: ['suspended'],
  },
  {
    key: 'archive',
    label: 'Archive',
    permission: 'can_archive',
    statuses: ['unreviewed', 'rejected', 'suspended'],
  },
]

const actions = computed(() =>
  definitions.filter(action =>
    capabilities.value[action.permission] === true &&
    action.statuses.includes(product.value?.approval_status)
  )
)

const canEdit = computed(() =>
  capabilities.value.can_update === true &&
  ['unreviewed', 'rejected'].includes(
    product.value?.approval_status
  )
)

function unwrap(response) {
  const result = response?.success === true
    ? response
    : response?.data

  if (result?.success !== true) {
    throw new Error('Unexpected API response.')
  }

  return result.data
}

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? '—'
    : date.toLocaleString('en-GB')
}

async function load(page = 1) {
  const current = ++generation
  const id = route.params.id

  loading.value = true
  error.value = ''

  try {
    const [detailsResponse, historyResponse] =
      await Promise.all([
        productCatalogueApi.details(id),
        productApprovalApi.history(id, page),
      ])

    if (current !== generation) return

    const details = unwrap(detailsResponse)
    const historyData = unwrap(historyResponse)

    product.value = details.product
    capabilities.value = details.capabilities || {}
    history.value = historyData.history || []
    pagination.value = historyData.pagination || {}

  } catch (exception) {
    if (current !== generation) return

    error.value =
      exception?.response?.data?.message ||
      exception.message

  } finally {
    if (current === generation) loading.value = false
  }
}

function openDecision(action) {
  decisionError.value = ''
  operation.value = action
}

async function confirmDecision(payload) {
  if (saving.value || !operation.value) return

  saving.value = true
  decisionError.value = ''

  const id = product.value.id

  try {
    unwrap(
      await productApprovalApi.transition(
        id,
        operation.value,
        payload
      )
    )

    operation.value = ''
    await load()

  } catch (exception) {
    if (
      exception?.response?.status === 409 ||
      exception?.status === 409
    ) {
      operation.value = ''
      await load()

      error.value =
        'The product changed. Review the latest information.'

    } else {
      decisionError.value =
        exception?.response?.data?.message ||
        exception.message
    }

  } finally {
    saving.value = false
  }
}

watch(
  () => route.params.id,
  () => {
    product.value = null
    operation.value = ''
    load()
  },
  { immediate: true }
)
</script>

<template>
  <div class="product-page">

    <header class="pm-header">

      <div>
        <div class="pm-eyebrow">
          IVISION CATALOGUE MANAGEMENT
        </div>

        <h2>Product Details</h2>

        <p>
          Review product information and administrative governance.
        </p>
      </div>

      <div class="pm-actions">

        <RouterLink
          class="pm-button"
          :to="{ name: 'admin.marketplace.products.index' }"
        >
          Back to Catalogue
        </RouterLink>

        <button
          class="pm-button"
          :disabled="loading || saving"
          @click="load()"
        >
          Refresh
        </button>

        <RouterLink
          v-if="product && canEdit"
          class="pm-button pm-primary"
          :to="{
            name: 'admin.marketplace.products.edit',
            params: { id: product.id },
          }"
        >
          Edit Product
        </RouterLink>

      </div>
    </header>

    <div v-if="error" class="pm-error" role="alert">
      {{ error }}
    </div>

    <div v-if="loading && !product" class="pm-card pm-empty">
      Loading product information...
    </div>

    <template v-if="product">

      <section class="pm-card">

        <div class="pm-section-header">
          <div>
            <h2>{{ product.name }}</h2>
            <p>Product reference #{{ product.id }}</p>
          </div>

          <div class="pm-actions">
            <ProductStatusBadge
              :status="product.approval_status"
            />

            <ProductStatusBadge
              :status="product.is_active"
            />
          </div>
        </div>

        <div class="pm-grid">

          <div>

            <div class="pm-data-row">
              <span>Storefront</span>
              <strong>{{ product.store?.name || '—' }}</strong>
            </div>

            <div class="pm-data-row">
              <span>Brand</span>
              <strong>{{ product.brand?.name || '—' }}</strong>
            </div>

            <div class="pm-data-row">
              <span>Category</span>
              <strong>{{ product.category?.name || '—' }}</strong>
            </div>

            <div class="pm-data-row">
              <span>Weight</span>
              <strong>
                {{ product.weight_kg ?? '—' }}
              </strong>
            </div>

          </div>

          <div>

            <div class="pm-data-row">
              <span>Total variants</span>
              <strong>{{ product.variants?.length || 0 }}</strong>
            </div>

            <div class="pm-data-row">
              <span>Total stock</span>
              <strong>{{ product.total_stock ?? 0 }}</strong>
            </div>

            <div class="pm-data-row">
              <span>Created</span>
              <strong>{{ formatDate(product.created_at) }}</strong>
            </div>

            <div class="pm-data-row">
              <span>Approval version</span>
              <strong>{{ product.approval_version }}</strong>
            </div>

          </div>
        </div>

      </section>

      <section class="pm-card">
        <h3>Product Description</h3>
        <p style="white-space: pre-wrap">
          {{ product.description || 'No description provided.' }}
        </p>
      </section>

      <section class="pm-card">
        <h3>Product Attributes</h3>

        <div
          v-for="(value, key) in product.attributes || {}"
          :key="key"
          class="pm-data-row"
        >
          <span>{{ key }}</span>
          <strong>{{ value }}</strong>
        </div>

        <p v-if="!Object.keys(product.attributes || {}).length">
          No additional attributes configured.
        </p>
      </section>

      <section class="pm-card">

        <h3>Product Images</h3>

        <div class="pm-grid" style="margin-top: 18px">

          <img
            v-for="image in (product.images || []).filter(
              item => item.url
            )"
            :key="image.id"
            :src="image.url"
            :alt="image.alt_text || product.name"
            style="
              width: 100%;
              max-height: 260px;
              object-fit: contain;
              border-radius: 8px;
              background: #f8fafc;
            "
          />

          <img
            v-if="!product.images?.length && product.image_url"
            :src="product.image_url"
            :alt="product.name"
            style="width: 100%; max-height: 260px; object-fit: contain"
          />

        </div>

        <p v-if="!product.images?.length && !product.image_url">
          No product images available.
        </p>

      </section>

      <section class="pm-card">

        <h3>Product Variants</h3>
        <p>SKU, specifications, prices and inventory.</p>

        <div class="pm-table-wrapper">
          <table>
            <thead>
              <tr>
                <th>SKU</th>
                <th>Variant</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Low-stock threshold</th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="variant in product.variants || []"
                :key="variant.id"
              >
                <td>{{ variant.sku }}</td>
                <td>{{ variant.size_label }}</td>
                <td>{{ variant.price }}</td>
                <td>{{ variant.stock }}</td>
                <td>{{ variant.low_stock_threshold }}</td>
              </tr>
            </tbody>
          </table>
        </div>

      </section>

      <section class="pm-card">

        <h3>Product Approval and Lifecycle</h3>

        <p>
          Manage administrative review and approval decisions.
        </p>

        <div class="pm-notice">
          Approval status and public publication are currently
          managed separately.
        </div>

        <div class="pm-actions" style="margin-top: 18px">

          <button
            v-for="action in actions"
            :key="action.key"
            class="pm-button"
            :class="{
              'pm-primary': ['submit', 'approve'].includes(action.key),
              'pm-danger': ['reject', 'suspend', 'archive'].includes(action.key),
            }"
            :disabled="saving || loading"
            @click="openDecision(action.key)"
          >
            {{ action.label }}
          </button>

        </div>

        <p v-if="!actions.length">
          No permitted lifecycle actions are currently available.
        </p>

      </section>

      <section class="pm-card">

        <h3>Product Approval History</h3>
        <p>Historical administrative decisions.</p>

        <div v-if="!history.length" class="pm-empty">
          No approval decisions recorded.
        </div>

        <div v-else class="pm-table-wrapper">

          <table>
            <thead>
              <tr>
                <th>Previous status</th>
                <th>New status</th>
                <th>Administrator</th>
                <th>Version</th>
                <th>Date</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="record in history" :key="record.id">

                <td>
                  <ProductStatusBadge
                    :status="record.previous_status"
                  />
                </td>

                <td>
                  <ProductStatusBadge
                    :status="record.new_status"
                  />
                </td>

                <td>{{ record.administrator_name || '—' }}</td>
                <td>{{ record.approval_version }}</td>
                <td>{{ formatDate(record.created_at) }}</td>

              </tr>
            </tbody>
          </table>

        </div>

        <div class="pm-actions" style="margin-top: 18px">

          <button
            class="pm-button"
            :disabled="loading || (pagination.current_page || 1) <= 1"
            @click="load(pagination.current_page - 1)"
          >
            Previous
          </button>

          <button
            class="pm-button"
            :disabled="
              loading ||
              !pagination.last_page ||
              pagination.current_page >= pagination.last_page
            "
            @click="load(pagination.current_page + 1)"
          >
            Next
          </button>

        </div>

      </section>

      <ProductApprovalDialog
        v-if="operation"
        :key="operation"
        :product="product"
        :operation="operation"
        :saving="saving"
        :error="decisionError"
        @cancel="operation = ''"
        @confirm="confirmDecision"
      />

    </template>
  </div>
</template>
