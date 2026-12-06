<script setup>
import { Package } from 'lucide-vue-next'
import ProductStatusBadge from './ProductStatusBadge.vue'

defineProps({
  products: {
    type: Array,
    default: () => [],
  },
  pagination: {
    type: Object,
    default: () => ({}),
  },
  loading: Boolean,
})

const emit = defineEmits(['page'])

function formatPrice(value) {
  if (value == null) return '—'

  return new Intl.NumberFormat('en-GB', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(Number(value))
}
</script>

<template>
  <section class="pm-card">

    <div class="pm-section-header">
      <div>
        <h3>Marketplace Product Directory</h3>
        <p>{{ pagination.total ?? 0 }} product records</p>
      </div>
    </div>

    <div v-if="loading" class="pm-empty">
      Loading products...
    </div>

    <div v-else-if="!products.length" class="pm-empty">
      <Package :size="36" />
      <h3>No products found</h3>
      <p>Try changing your filters or register a new product.</p>
    </div>

    <div v-else class="pm-table-wrapper">
      <table>
        <thead>
          <tr>
            <th>Product</th>
            <th>Storefront</th>
            <th>Category</th>
            <th>Variants</th>
            <th>Stock</th>
            <th>Price range</th>
            <th>Approval</th>
            <th>Publication</th>
            <th>Action</th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="product in products" :key="product.id">

            <td>
              <div class="pm-product-cell">
                <img
                  v-if="product.image_url"
                  :src="product.image_url"
                  :alt="product.name"
                  class="pm-image"
                />

                <Package v-else :size="28" color="#94a3b8" />

                <div>
                  <div class="pm-product-name">
                    {{ product.name }}
                  </div>

                  <div class="pm-muted">
                    #{{ product.id }}
                  </div>
                </div>
              </div>
            </td>

            <td>{{ product.store?.name || '—' }}</td>
            <td>{{ product.category?.name || '—' }}</td>
            <td>{{ product.variants_count ?? 0 }}</td>
            <td>{{ product.total_stock ?? 0 }}</td>

            <td>
              {{ formatPrice(product.minimum_price) }}
              –
              {{ formatPrice(product.maximum_price) }}
            </td>

            <td>
              <ProductStatusBadge
                :status="product.approval_status"
              />
            </td>

            <td>
              <ProductStatusBadge
                :status="product.is_active"
              />
            </td>

            <td>
              <RouterLink
                class="pm-button"
                :to="{
                  name: 'admin.marketplace.products.show',
                  params: { id: product.id },
                }"
              >
                View Details
              </RouterLink>
            </td>

          </tr>
        </tbody>
      </table>
    </div>

    <div class="pm-actions" style="margin-top: 20px">

      <span class="pm-muted">
        Page {{ pagination.current_page || 1 }}
        of {{ pagination.last_page || 1 }}
      </span>

      <div class="pm-actions">
        <button
          class="pm-button"
          :disabled="loading || pagination.current_page <= 1"
          @click="emit('page', pagination.current_page - 1)"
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
          @click="emit('page', pagination.current_page + 1)"
        >
          Next
        </button>
      </div>

    </div>
  </section>
</template>
