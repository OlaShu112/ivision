<script setup>
defineProps({
  modelValue: {
    type: Object,
    required: true,
  },
  options: {
    type: Object,
    default: () => ({}),
  },
  loading: Boolean,
})

const emit = defineEmits([
  'update:modelValue',
  'search',
  'reset',
])

function update(filters, key, value) {
  emit('update:modelValue', {
    ...filters,
    [key]: value,
  })
}

const statuses = [
  'unreviewed',
  'pending',
  'approved',
  'rejected',
  'suspended',
  'archived',
]
</script>

<template>
  <form class="pm-card" @submit.prevent="emit('search')">

    <h3>Search and Filter Products</h3>
    <p>Find products across marketplace storefronts.</p>

    <div class="pm-filters">

      <label>
        Search
        <input
          :value="modelValue.search"
          placeholder="Product name, SKU or storefront"
          @input="update(
            modelValue, 'search', $event.target.value
          )"
        />
      </label>

      <label>
        Storefront
        <select
          :value="modelValue.store_id"
          @change="update(
            modelValue, 'store_id', $event.target.value
          )"
        >
          <option value="">All storefronts</option>

          <option
            v-for="store in options.storefronts || []"
            :key="store.id"
            :value="store.id"
          >
            {{ store.name }}
          </option>
        </select>
      </label>

      <label>
        Business category
        <select
          :value="modelValue.business_category_id"
          @change="update(
            modelValue,
            'business_category_id',
            $event.target.value
          )"
        >
          <option value="">All industries</option>

          <option
            v-for="category in options.business_categories || []"
            :key="category.id"
            :value="category.id"
          >
            {{ category.name }}
          </option>
        </select>
      </label>

      <label>
        Product category
        <select
          :value="modelValue.category_id"
          @change="update(
            modelValue, 'category_id', $event.target.value
          )"
        >
          <option value="">All product categories</option>

          <option
            v-for="category in options.categories || []"
            :key="category.id"
            :value="category.id"
          >
            {{ category.name }}
          </option>
        </select>
      </label>

      <label>
        Approval status
        <select
          :value="modelValue.approval_status"
          @change="update(
            modelValue,
            'approval_status',
            $event.target.value
          )"
        >
          <option value="">All statuses</option>

          <option
            v-for="status in statuses"
            :key="status"
            :value="status"
          >
            {{ status }}
          </option>
        </select>
      </label>

      <label>
        Publication status
        <select
          :value="modelValue.publication_status"
          @change="update(
            modelValue,
            'publication_status',
            $event.target.value
          )"
        >
          <option value="">All products</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </label>

      <label>
        Stock status
        <select
          :value="modelValue.stock_status"
          @change="update(
            modelValue, 'stock_status', $event.target.value
          )"
        >
          <option value="">All stock levels</option>
          <option value="in_stock">In stock</option>
          <option value="low_stock">Low stock</option>
          <option value="out_of_stock">Out of stock</option>
          <option value="no_variants">No variants</option>
        </select>
      </label>

      <label>
        Sort by
        <select
          :value="modelValue.sort_by"
          @change="update(
            modelValue, 'sort_by', $event.target.value
          )"
        >
          <option value="created_at">Date created</option>
          <option value="name">Product name</option>
          <option value="updated_at">Last updated</option>
        </select>
      </label>

      <label>
        Sort direction
        <select
          :value="modelValue.sort_direction"
          @change="update(
            modelValue,
            'sort_direction',
            $event.target.value
          )"
        >
          <option value="desc">Descending</option>
          <option value="asc">Ascending</option>
        </select>
      </label>

    </div>

    <div class="pm-actions" style="margin-top: 20px">
      <button
        type="button"
        class="pm-button"
        :disabled="loading"
        @click="emit('reset')"
      >
        Reset Filters
      </button>

      <button
        type="submit"
        class="pm-button pm-primary"
        :disabled="loading"
      >
        Apply Filters
      </button>
    </div>

  </form>
</template>
