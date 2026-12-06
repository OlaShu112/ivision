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

  activityTypes: {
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

const defaults = () => ({
  search: '',
  action: '',
  store_id: '',
  user_id: '',
  date_from: '',
  date_to: '',
  sort_by: 'created_at',
  sort_direction: 'desc',
  per_page: 25,
})

const form = reactive({
  ...defaults(),
  ...props.filters,
})

watch(
  () => props.filters,
  value => {
    Object.assign(
      form,
      defaults(),
      value
    )
  },
  { deep: true }
)

function formatAction(action) {
  return action
    .replace(/^marketplace\./, '')
    .replace(/[._-]/g, ' ')
    .replace(/\b\w/g, letter =>
      letter.toUpperCase()
    )
}

function applyFilters() {
  emit('apply', {
    ...form,
    page: 1,
  })
}

function resetFilters() {
  Object.assign(form, defaults())

  emit('reset')
}
</script>

<template>
  <section class="activity-filters">

    <div class="filter-heading">
      <SlidersHorizontal :size="19" />

      <div>
        <h3>Activity Filters</h3>

        <p>
          Search and refine marketplace activity records.
        </p>
      </div>
    </div>

    <form @submit.prevent="applyFilters">

      <fieldset :disabled="loading">

        <div class="search-field">
          <label for="activity-search">
            Search activities
          </label>

          <div class="search-input">
            <Search :size="18" />

            <input
              id="activity-search"
              v-model="form.search"
              type="search"
              maxlength="150"
              placeholder="Search action, actor or storefront..."
            />
          </div>
        </div>

        <div class="filter-grid">

          <div class="field">
            <label for="activity-type">
              Activity type
            </label>

            <select
              id="activity-type"
              v-model="form.action"
            >
              <option value="">
                All activity types
              </option>

              <option
                v-for="type in activityTypes"
                :key="type"
                :value="type"
              >
                {{ formatAction(type) }}
              </option>
            </select>
          </div>

          <div class="field">
            <label for="storefront-id">
              Storefront ID
            </label>

            <input
              id="storefront-id"
              v-model="form.store_id"
              type="number"
              min="1"
              step="1"
              placeholder="All storefronts"
            />
          </div>

          <div class="field">
            <label for="actor-id">
              Actor ID
            </label>

            <input
              id="actor-id"
              v-model="form.user_id"
              type="number"
              min="1"
              step="1"
              placeholder="All users"
            />
          </div>

          <div class="field">
            <label for="date-from">
              Date from
            </label>

            <input
              id="date-from"
              v-model="form.date_from"
              type="date"
              :max="form.date_to || undefined"
            />
          </div>

          <div class="field">
            <label for="date-to">
              Date to
            </label>

            <input
              id="date-to"
              v-model="form.date_to"
              type="date"
              :min="form.date_from || undefined"
            />
          </div>

          <div class="field">
            <label for="sort-by">
              Sort by
            </label>

            <select
              id="sort-by"
              v-model="form.sort_by"
            >
              <option value="created_at">
                Activity date
              </option>

              <option value="id">
                Activity ID
              </option>

              <option value="action">
                Activity type
              </option>
            </select>
          </div>

          <div class="field">
            <label for="sort-direction">
              Sort direction
            </label>

            <select
              id="sort-direction"
              v-model="form.sort_direction"
            >
              <option value="desc">
                Descending
              </option>

              <option value="asc">
                Ascending
              </option>
            </select>
          </div>

          <div class="field">
            <label for="per-page">
              Records per page
            </label>

            <select
              id="per-page"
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
            class="reset-button"
            @click="resetFilters"
          >
            <RotateCcw :size="16" />
            Reset filters
          </button>

          <button
            type="submit"
            class="apply-button"
          >
            <Search :size="16" />
            Apply filters
          </button>

        </div>

      </fieldset>

    </form>

  </section>
</template>

<style scoped>
.activity-filters {
  padding: 22px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.filter-heading {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  margin-bottom: 22px;
  color: #334155;
}

.filter-heading h3 {
  margin: 0 0 5px;
  font-size: 15px;
  font-weight: 600;
  color: #172033;
}

.filter-heading p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
}

fieldset {
  padding: 0;
  margin: 0;
  border: 0;
  min-width: 0;
}

.search-field {
  margin-bottom: 18px;
}

.field {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

label {
  display: block;
  margin-bottom: 7px;
  font-size: 12px;
  font-weight: 600;
  color: #334155;
}

.search-input {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  color: #64748b;
}

.search-input input {
  border: none;
  padding-left: 0;
  outline: none;
}

.search-input:focus-within {
  border-color: #64748b;
  box-shadow: 0 0 0 2px #e2e8f0;
}

input,
select {
  width: 100%;
  min-width: 0;
  height: 40px;
  box-sizing: border-box;
  padding: 0 11px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #172033;
  font: inherit;
  font-size: 13px;
}

input:focus-visible,
select:focus-visible {
  outline: 2px solid #94a3b8;
  outline-offset: 1px;
}

.filter-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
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

button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 16px;
  border-radius: 7px;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.reset-button {
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #334155;
}

.apply-button {
  border: 1px solid #172033;
  background: #172033;
  color: #ffffff;
}

.reset-button:hover {
  background: #f8fafc;
}

.apply-button:hover {
  background: #334155;
}

fieldset:disabled {
  opacity: 0.65;
}

fieldset:disabled button {
  cursor: not-allowed;
}

@media (max-width: 1100px) {
  .filter-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .activity-filters {
    padding: 16px;
  }

  .filter-grid {
    grid-template-columns: 1fr;
  }

  .filter-actions button {
    flex: 1;
  }
}
</style>
