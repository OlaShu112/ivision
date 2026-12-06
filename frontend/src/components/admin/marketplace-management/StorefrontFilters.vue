<script setup>
import { reactive, watch } from 'vue'

import {
  Search,
  SlidersHorizontal,
  RotateCcw,
} from 'lucide-vue-next'

const props = defineProps({
  filters: {
    type: Object,
    default: () => ({}),
  },

  categories: {
    type: Array,
    default: () => [],
  },

  loading: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits([
  'apply',
  'reset',
])

function defaults() {
  return {
    search: '',
    status: '',
    business_category_id: '',
    payment_status: '',
    date_from: '',
    date_to: '',
    sort_by: 'created_at',
    sort_direction: 'desc',
    per_page: 25,
  }
}

const form = reactive({
  ...defaults(),
  ...props.filters,
})

watch(
  () => props.filters,
  value => {
    Object.assign(form, defaults(), value)
  },
  { deep: true }
)

function applyFilters() {
  emit('apply', {
    ...form,
    search: form.search.trim(),
    page: 1,
  })
}

function resetFilters() {
  Object.assign(form, defaults())

  emit('reset', {
    ...defaults(),
    page: 1,
  })
}
</script>

<template>
  <section class="filter-panel">

    <div class="filter-heading">
      <SlidersHorizontal :size="18" />

      <div>
        <h3>Storefront Filters</h3>

        <p>
          Find and organise storefronts across
          the IVISION marketplace.
        </p>
      </div>
    </div>

    <form @submit.prevent="applyFilters">

      <fieldset :disabled="loading">

        <div class="filter-grid">

          <div class="field search-field">
            <label for="storefront-search">
              Search storefronts
            </label>

            <div class="search-input">
              <Search :size="16" />

              <input
                id="storefront-search"
                v-model="form.search"
                type="search"
                maxlength="150"
                placeholder="Storefront, owner, email or brand..."
              />
            </div>
          </div>

          <div class="field">
            <label for="storefront-status">
              Storefront status
            </label>

            <select
              id="storefront-status"
              v-model="form.status"
            >
              <option value="">All statuses</option>
              <option value="active">Active</option>
              <option value="pending">Pending approval</option>
              <option value="suspended">Suspended</option>
              <option value="rejected">Rejected</option>
            </select>
          </div>

          <div class="field">
            <label for="storefront-category">
              Business category
            </label>

            <select
              id="storefront-category"
              v-model="form.business_category_id"
            >
              <option value="">All categories</option>

              <option
                v-for="category in categories"
                :key="category.id"
                :value="category.id"
              >
                {{ category.name }}
              </option>
            </select>
          </div>

          <div class="field">
            <label for="storefront-payment">
              Stripe payment readiness
            </label>

            <select
              id="storefront-payment"
              v-model="form.payment_status"
            >
              <option value="">All payment statuses</option>
              <option value="enabled">Charges enabled</option>
              <option value="disabled">Charges disabled</option>
              <option value="not_configured">Not configured</option>
            </select>
          </div>

          <div class="field">
            <label for="storefront-date-from">
              Registered from
            </label>

            <input
              id="storefront-date-from"
              v-model="form.date_from"
              type="date"
              :max="form.date_to || undefined"
              :required="Boolean(form.date_to)"
            />
          </div>

          <div class="field">
            <label for="storefront-date-to">
              Registered to
            </label>

            <input
              id="storefront-date-to"
              v-model="form.date_to"
              type="date"
              :min="form.date_from || undefined"
            />
          </div>

          <div class="field">
            <label for="storefront-sort">
              Sort by
            </label>

            <select
              id="storefront-sort"
              v-model="form.sort_by"
            >
              <option value="created_at">Registration date</option>
              <option value="updated_at">Last updated</option>
              <option value="name">Storefront name</option>
              <option value="status">Status</option>
              <option value="id">Storefront ID</option>
            </select>
          </div>

          <div class="field">
            <label for="storefront-direction">
              Sort direction
            </label>

            <select
              id="storefront-direction"
              v-model="form.sort_direction"
            >
              <option value="desc">Descending</option>
              <option value="asc">Ascending</option>
            </select>
          </div>

          <div class="field">
            <label for="storefront-page-size">
              Records per page
            </label>

            <select
              id="storefront-page-size"
              v-model.number="form.per_page"
            >
              <option :value="10">10 records</option>
              <option :value="25">25 records</option>
              <option :value="50">50 records</option>
              <option :value="100">100 records</option>
            </select>
          </div>

        </div>

        <div class="filter-actions">

          <button
            type="button"
            class="button button-secondary"
            @click="resetFilters"
          >
            <RotateCcw :size="15" />
            Reset filters
          </button>

          <button
            type="submit"
            class="button button-primary"
          >
            <Search :size="15" />
            Apply filters
          </button>

        </div>

      </fieldset>

    </form>

  </section>
</template>

<style scoped>
.filter-panel {
  padding: 22px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.filter-heading {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  color: #334155;
  margin-bottom: 22px;
}

.filter-heading h3 {
  margin: 0 0 5px;
  font-size: 15px;
  font-weight: 600;
  color: #172033;
}

.filter-heading p {
  margin: 0;
  font-size: 12px;
  color: #64748b;
}

fieldset {
  border: 0;
  padding: 0;
  margin: 0;
  min-width: 0;
}

fieldset:disabled {
  opacity: 0.65;
}

.filter-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 18px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
}

.search-field {
  grid-column: span 2;
}

.field label {
  font-size: 12px;
  font-weight: 600;
  color: #334155;
}

.field input,
.field select {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  height: 42px;
  padding: 0 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #172033;
  font: inherit;
  font-size: 13px;
}

.field input:focus,
.field select:focus {
  outline: 2px solid #94a3b8;
  outline-offset: 1px;
}

.search-input {
  position: relative;
}

.search-input svg {
  position: absolute;
  top: 13px;
  left: 12px;
  color: #94a3b8;
  pointer-events: none;
}

.search-input input {
  padding-left: 36px;
}

.filter-actions {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 22px;
  padding-top: 18px;
  border-top: 1px solid #e2e8f0;
}

.button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 15px;
  border-radius: 7px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.button-primary {
  background: #172033;
  border: 1px solid #172033;
  color: #ffffff;
}

.button-secondary {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #334155;
}

.button:disabled {
  cursor: not-allowed;
}

@media (max-width: 1100px) {
  .filter-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .filter-grid {
    grid-template-columns: 1fr;
  }

  .search-field {
    grid-column: span 1;
  }

  .filter-panel {
    padding: 16px;
  }
}
</style>
