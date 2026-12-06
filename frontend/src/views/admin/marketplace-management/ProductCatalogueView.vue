<script setup>
import {
  ref,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import { Plus, RefreshCw } from 'lucide-vue-next'

import productCatalogueApi from
  '@/services/marketplace-management/productCatalogueApi'

import productApprovalApi from
  '@/services/marketplace-management/productApprovalApi'

import ProductStatCards from
  '@/components/admin/marketplace-management/ProductStatCards.vue'

import ProductFilters from
  '@/components/admin/marketplace-management/ProductFilters.vue'

import ProductTable from
  '@/components/admin/marketplace-management/ProductTable.vue'

import '@/components/admin/marketplace-management/product-management.css'

const props = defineProps({
  approvalMode: {
    type: Boolean,
    default: false,
  },
})

const products = ref([])
const statistics = ref({})
const options = ref({})
const capabilities = ref({})
const pagination = ref({})
const loading = ref(false)
const error = ref('')

let generation = 0

const title = computed(() =>
  props.approvalMode
    ? 'Product Approvals'
    : 'Product Catalogue'
)

function defaultFilters() {
  return {
    search: '',
    store_id: '',
    business_category_id: '',
    category_id: '',
    approval_status: props.approvalMode ? 'pending' : '',
    publication_status: '',
    stock_status: '',
    sort_by: 'created_at',
    sort_direction: props.approvalMode ? 'asc' : 'desc',
    page: 1,
    per_page: 25,
  }
}

const filters = ref(defaultFilters())

function unwrap(response) {
  const result = response?.success === true
    ? response
    : response?.data

  if (result?.success !== true) {
    throw new Error('Unexpected marketplace API response.')
  }

  return result.data
}

async function load() {
  const current = ++generation

  loading.value = true
  error.value = ''

  try {
    const source = props.approvalMode
      ? productApprovalApi
      : productCatalogueApi

    const [
      listResponse,
      statisticsResponse,
      optionsResponse,
      permissionsResponse,
    ] = await Promise.all([
      source.index(filters.value),
      source.statistics(),
      productCatalogueApi.options(),
      productCatalogueApi.capabilities(),
    ])

    if (current !== generation) return

    const list = unwrap(listResponse)

    products.value = list.products || []
    pagination.value = list.pagination || {}
    statistics.value = unwrap(statisticsResponse)
    options.value = unwrap(optionsResponse)
    capabilities.value = unwrap(permissionsResponse)

  } catch (exception) {
    if (current !== generation) return

    error.value =
      exception?.response?.data?.message ||
      exception?.message ||
      'Unable to retrieve marketplace products.'

  } finally {
    if (current === generation) {
      loading.value = false
    }
  }
}

function search() {
  filters.value.page = 1
  load()
}

function reset() {
  filters.value = defaultFilters()
  load()
}

function changePage(page) {
  filters.value.page = page
  load()
}

onMounted(load)

onBeforeUnmount(() => {
  generation++
})
</script>

<template>
  <div class="product-page">

    <header class="pm-header">

      <div>
        <div class="pm-eyebrow">
          IVISION CATALOGUE MANAGEMENT
        </div>

        <h2>{{ title }}</h2>

        <p v-if="approvalMode">
          Review marketplace products and administrative decisions.
        </p>

        <p v-else>
          Manage products, categories, variants and storefront listings.
        </p>
      </div>

      <div class="pm-actions">

        <button
          class="pm-button"
          :disabled="loading"
          @click="load"
        >
          <RefreshCw :size="15" />
          Refresh
        </button>

        <RouterLink
          v-if="!approvalMode && capabilities.can_create"
          class="pm-button pm-primary"
          :to="{ name: 'admin.marketplace.products.create' }"
        >
          <Plus :size="16" />
          Add Product
        </RouterLink>

      </div>

    </header>

    <div v-if="error" class="pm-error" role="alert">
      {{ error }}
      Previously displayed information may be outdated.
    </div>

    <ProductStatCards
      :statistics="statistics"
      :loading="loading"
    />

    <ProductFilters
      v-model="filters"
      :options="options"
      :loading="loading"
      @search="search"
      @reset="reset"
    />

    <ProductTable
      :products="products"
      :pagination="pagination"
      :loading="loading"
      @page="changePage"
    />

  </div>
</template>
