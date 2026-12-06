<script setup>
import InventoryStatusBadge from './InventoryStatusBadge.vue'

defineProps({
  records: {
    type: Array,
    default: () => []
  },
  pagination: {
    type: Object,
    required: true
  },
  loading: Boolean
})

const emit = defineEmits([
  'page',
  'details'
])
</script>

<template>
  <article class="im-card">
    <div class="im-section-header">
      <h2>Inventory Directory</h2>
      <span>{{ pagination.total || 0 }} records</span>
    </div>

    <div v-if="loading" class="im-empty">
      Loading inventory records...
    </div>

    <div v-else-if="!records.length" class="im-empty">
      <h3>No inventory records found</h3>
      <p>Inventory will appear when products have variants.</p>
    </div>

    <div v-else class="im-table-wrapper">
      <table class="im-table">
        <thead>
          <tr>
            <th>Product</th>
            <th>Storefront</th>
            <th>SKU</th>
            <th>Variant</th>
            <th>Stock</th>
            <th>Threshold</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>

        <tbody>
          <tr
            v-for="record in records"
            :key="record.id"
          >
            <td>
              <strong>{{ record.product_name }}</strong>
              <small>Product #{{ record.product_id }}</small>
            </td>

            <td>{{ record.storefront_name || 'Unassigned' }}</td>

            <td>{{ record.sku }}</td>

            <td>
              {{ record.size_label ||
                 (record.size_ml ? `${record.size_ml} ml` : 'One size') }}
            </td>

            <td>
              <strong>{{ record.stock }}</strong>
            </td>

            <td>{{ record.low_stock_threshold }}</td>

            <td>
              <InventoryStatusBadge
                :status="record.stock_status"
              />
            </td>

            <td>
              <button
                class="im-button"
                @click="emit('details', record.id)"
              >
                View Details
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <footer class="im-section-header im-pagination">
      <span>
        Page {{ pagination.current_page }}
        of {{ pagination.last_page }}
      </span>

      <div class="im-actions">
        <button
          class="im-button"
          :disabled="loading || pagination.current_page <= 1"
          @click="emit('page', pagination.current_page - 1)"
        >
          Previous
        </button>

        <button
          class="im-button"
          :disabled="loading || pagination.current_page >= pagination.last_page"
          @click="emit('page', pagination.current_page + 1)"
        >
          Next
        </button>
      </div>
    </footer>
  </article>
</template>
