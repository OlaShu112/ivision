<script setup>
const props = defineProps({
  modelValue: {
    type: Object,
    required: true
  },
  storefronts: {
    type: Array,
    default: () => []
  },
  loading: Boolean
})

const emit = defineEmits([
  'update:modelValue',
  'search',
  'reset'
])

function update(field, value) {
  emit('update:modelValue', {
    ...props.modelValue,
    [field]: value
  })
}
</script>

<template>
  <article class="im-card">
    <h2>Search and Filters</h2>

    <form
      class="im-filters"
      @submit.prevent="emit('search')"
    >
      <label>
        Search
        <input
          :value="modelValue.search"
          placeholder="Product name or SKU"
          maxlength="150"
          @input="update('search', $event.target.value)"
        />
      </label>

      <label>
        Storefront
        <select
          :value="modelValue.store_id"
          @change="update('store_id', $event.target.value)"
        >
          <option value="">All storefronts</option>

          <option
            v-for="store in storefronts"
            :key="store.id"
            :value="store.id"
          >
            {{ store.name }}
          </option>
        </select>
      </label>

      <label>
        Stock Status
        <select
          :value="modelValue.stock_status"
          @change="update('stock_status', $event.target.value)"
        >
          <option value="">All statuses</option>
          <option value="in_stock">In Stock</option>
          <option value="low_stock">Low Stock</option>
          <option value="out_of_stock">Out of Stock</option>
        </select>
      </label>

      <label>
        Sort By
        <select
          :value="modelValue.sort_by"
          @change="update('sort_by', $event.target.value)"
        >
          <option value="sku">SKU</option>
          <option value="stock">Stock Quantity</option>
          <option value="updated_at">Last Updated</option>
          <option value="created_at">Date Created</option>
        </select>
      </label>

      <label>
        Direction
        <select
          :value="modelValue.sort_direction"
          @change="update('sort_direction', $event.target.value)"
        >
          <option value="asc">Ascending</option>
          <option value="desc">Descending</option>
        </select>
      </label>

      <div class="im-actions">
        <button
          type="submit"
          class="im-button im-primary"
          :disabled="loading"
        >
          Apply Filters
        </button>

        <button
          type="button"
          class="im-button"
          :disabled="loading"
          @click="emit('reset')"
        >
          Reset
        </button>
      </div>
    </form>
  </article>
</template>
