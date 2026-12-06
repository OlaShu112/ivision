<script setup>
import {
  ref,
  reactive,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import {
  Layers,
  CheckCircle,
  Archive,
  Store,
  Package,
  Plus,
  Pencil,
  RefreshCw,
  Search,
  Eye,
} from 'lucide-vue-next'

import categoryApi from
  '@/services/marketplace-management/businessCategoryApi'

import MarketplaceStatCard from
  '@/components/admin/marketplace-management/MarketplaceStatCard.vue'

import
  '@/components/admin/marketplace-management/merchant-management.css'

const statistics = ref(null)
const categories = ref([])
const pagination = ref({})
const capabilities = ref({})

const loading = ref(false)
const saving = ref(false)
const error = ref('')
const formError = ref('')
const success = ref('')

const mode = ref('')
const selected = ref(null)
const statusTarget = ref(null)

let generation = 0
let disposed = false

const filters = reactive({
  search: '',
  status: '',
  sort_by: 'sort_order',
  sort_direction: 'asc',
  per_page: 25,
})

const appliedFilters = ref({ ...filters })

const form = reactive({
  name: '',
  description: '',
  icon: '',
  sort_order: 0,
})

const cards = computed(() => [
  {
    title: 'Total Categories',
    value: statistics.value?.total_categories,
    description: 'All supported business classifications',
    icon: Layers,
  },
  {
    title: 'Active Categories',
    value: statistics.value?.active_categories,
    description: 'Available for business registration',
    icon: CheckCircle,
  },
  {
    title: 'Inactive Categories',
    value: statistics.value?.inactive_categories,
    description: 'Unavailable for new registrations',
    icon: Archive,
  },
  {
    title: 'Categories with Storefronts',
    value: statistics.value?.categories_with_storefronts,
    description: 'Industries with registered businesses',
    icon: Store,
  },
  {
    title: 'Linked Product Categories',
    value: statistics.value?.categories_with_products,
    description: 'Industries with catalogue categories',
    icon: Package,
  },
])

function unwrap(response) {
  const payload = response?.success === true
    ? response
    : response?.data

  if (payload?.success !== true || payload.data == null) {
    throw new Error('Invalid business category response.')
  }

  return payload.data
}

function errorMessage(exception) {
  const validation = exception?.response?.data?.errors

  if (validation) {
    return Object.values(validation).flat().join(' ')
  }

  return exception?.response?.data?.message ||
    exception?.message ||
    'Unable to complete the requested operation.'
}

async function load(page = 1) {
  const current = ++generation

  loading.value = true
  error.value = ''

  try {
    const [stats, directory, permissions] = (
      await Promise.all([
        categoryApi.statistics(),

        categoryApi.index({
          ...appliedFilters.value,
          page,
        }),

        categoryApi.capabilities(),
      ])
    ).map(unwrap)

    if (disposed || current !== generation) return

    if (
      !Array.isArray(directory.categories) ||
      !directory.pagination
    ) {
      throw new Error('Invalid category directory.')
    }

    statistics.value = stats
    categories.value = directory.categories
    pagination.value = directory.pagination
    capabilities.value = permissions

  } catch (exception) {
    if (disposed || current !== generation) return

    error.value = errorMessage(exception)

    statistics.value = null
    categories.value = []
    pagination.value = {}
    capabilities.value = {}

  } finally {
    if (!disposed && current === generation) {
      loading.value = false
    }
  }
}

function applyFilters() {
  appliedFilters.value = {
    ...filters,
    search: filters.search.trim(),
  }

  load()
}

function resetFilters() {
  Object.assign(filters, {
    search: '',
    status: '',
    sort_by: 'sort_order',
    sort_direction: 'asc',
    per_page: 25,
  })

  applyFilters()
}

function openForm(action, category = null) {
  if (loading.value || saving.value) return

  if (
    action === 'create' &&
    !capabilities.value.can_create
  ) return

  if (
    action === 'edit' &&
    !capabilities.value.can_update
  ) return

  selected.value = category
  statusTarget.value = null
  formError.value = ''
  success.value = ''

  Object.assign(form, {
    name: category?.name || '',
    description: category?.description || '',
    icon: category?.icon || '',
    sort_order: category?.sort_order ?? 0,
  })

  mode.value = action
}

function closeForm() {
  if (saving.value) return

  mode.value = ''
  selected.value = null
  formError.value = ''
}

async function saveCategory() {
  if (saving.value) return

  if (
    mode.value !== 'create' &&
    mode.value !== 'edit'
  ) return

  if (
    mode.value === 'create' &&
    !capabilities.value.can_create
  ) return

  if (
    mode.value === 'edit' &&
    !capabilities.value.can_update
  ) return

  saving.value = true
  formError.value = ''

  const payload = {
    name: form.name.trim(),
    description: form.description.trim() || null,
    icon: form.icon.trim() || null,
    sort_order: Number(form.sort_order),
  }

  try {
    if (mode.value === 'create') {
      unwrap(await categoryApi.create(payload))
      success.value = 'Business category created.'
    } else {
      unwrap(
        await categoryApi.update(
          selected.value.id,
          payload
        )
      )

      success.value = 'Business category updated.'
    }

    if (disposed) return

    mode.value = ''
    selected.value = null

    await load()

  } catch (exception) {
    if (!disposed) {
      formError.value = errorMessage(exception)
    }

  } finally {
    saving.value = false
  }
}

function requestStatus(category) {
  if (loading.value || saving.value) return

  const permitted = category.is_active
    ? capabilities.value.can_deactivate
    : capabilities.value.can_activate

  if (!permitted) return

  mode.value = ''
  statusTarget.value = category
  formError.value = ''
  success.value = ''
}

async function confirmStatus() {
  if (!statusTarget.value || saving.value) return

  const category = statusTarget.value

  const permitted = category.is_active
    ? capabilities.value.can_deactivate
    : capabilities.value.can_activate

  if (!permitted) return

  saving.value = true
  formError.value = ''

  try {
    const response = category.is_active
      ? await categoryApi.deactivate(category.id)
      : await categoryApi.activate(category.id)

    unwrap(response)

    if (disposed) return

    success.value = category.is_active
      ? 'Business category deactivated.'
      : 'Business category activated.'

    statusTarget.value = null

    await load(pagination.value.current_page || 1)

  } catch (exception) {
    if (!disposed) {
      formError.value = errorMessage(exception)
    }

  } finally {
    saving.value = false
  }
}

onMounted(() => load())

onBeforeUnmount(() => {
  disposed = true
  generation++
})
</script>

<template>
  <main class="merchant-page">

    <header class="mm-header">
      <div>
        <div class="mm-eyebrow">
          IVISION MARKETPLACE
        </div>

        <h1>Business Categories Management</h1>

        <p>
          Manage supported industries, business
          classifications and marketplace categories.
        </p>
      </div>

      <div class="mm-actions">
        <button
          class="mm-button"
          :disabled="loading || saving"
          @click="load()"
        >
          <RefreshCw :size="15" />
          Refresh
        </button>

        <button
          v-if="capabilities.can_create"
          class="mm-button mm-button--primary"
          :disabled="loading || saving"
          @click="openForm('create')"
        >
          <Plus :size="15" />
          Add Category
        </button>
      </div>
    </header>

    <div v-if="error" class="mm-error">
      {{ error }}
    </div>

    <div v-if="success" class="category-success">
      {{ success }}
    </div>

    <div class="category-statistics">
      <MarketplaceStatCard
        v-for="card in cards"
        :key="card.title"
        v-bind="card"
        :loading="loading"
      />
    </div>

    <section v-if="mode" class="mm-card">
      <h2>
        {{
          mode === 'create'
            ? 'Create Business Category'
            : mode === 'edit'
              ? 'Edit Business Category'
              : 'Business Category Details'
        }}
      </h2>

      <div v-if="formError" class="mm-error">
        {{ formError }}
      </div>

      <form @submit.prevent="saveCategory">

        <fieldset
          class="category-form"
          :disabled="saving || mode === 'view'"
        >
          <div class="mm-field">
            <label for="category-name">
              Category Name
            </label>

            <input
              id="category-name"
              v-model="form.name"
              required
              minlength="2"
              maxlength="100"
            />
          </div>

          <div class="mm-field">
            <label for="category-icon">
              Icon Identifier
            </label>

            <input
              id="category-icon"
              v-model="form.icon"
              maxlength="100"
              placeholder="e.g. shopping-bag"
            />
          </div>

          <div class="mm-field">
            <label for="category-sort">
              Display Order
            </label>

            <input
              id="category-sort"
              v-model.number="form.sort_order"
              type="number"
              min="0"
              max="10000"
              required
            />
          </div>

          <div class="mm-field category-full">
            <label for="category-description">
              Description
            </label>

            <textarea
              id="category-description"
              v-model="form.description"
              rows="4"
              maxlength="2000"
            />
          </div>
        </fieldset>

        <div v-if="selected" class="mm-notice">
          Category identifier:
          {{ selected.slug }}
        </div>

        <div class="mm-actions">
          <button
            class="mm-button"
            type="button"
            :disabled="saving"
            @click="closeForm"
          >
            Close
          </button>

          <button
            v-if="mode !== 'view'"
            class="mm-button mm-button--primary"
            type="submit"
            :disabled="saving"
          >
            {{ saving ? 'Saving...' : 'Save Category' }}
          </button>
        </div>
      </form>
    </section>

    <section v-if="statusTarget" class="mm-card">
      <h2>
        {{
          statusTarget.is_active
            ? 'Deactivate Business Category'
            : 'Activate Business Category'
        }}
      </h2>

      <p>
        Confirm the status change for
        <strong>{{ statusTarget.name }}</strong>.
      </p>

      <p>
        Existing storefronts and product categories
        will not be deleted.
      </p>

      <div v-if="formError" class="mm-error">
        {{ formError }}
      </div>

      <div class="mm-actions">
        <button
          class="mm-button"
          :disabled="saving"
          @click="statusTarget = null"
        >
          Cancel
        </button>

        <button
          class="mm-button mm-button--primary"
          :disabled="saving"
          @click="confirmStatus"
        >
          {{ saving ? 'Processing...' : 'Confirm' }}
        </button>
      </div>
    </section>

    <section class="mm-card">
      <h2>Search and Filter Categories</h2>

      <form @submit.prevent="applyFilters">
        <fieldset
          class="category-form"
          :disabled="loading || saving"
        >
          <div class="mm-field">
            <label for="category-search">Search</label>

            <input
              id="category-search"
              v-model="filters.search"
              maxlength="150"
              placeholder="Search name or description"
            />
          </div>

          <div class="mm-field">
            <label for="category-status">Status</label>

            <select
              id="category-status"
              v-model="filters.status"
            >
              <option value="">All categories</option>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>

          <div class="mm-field">
            <label for="category-sort-by">Sort By</label>

            <select
              id="category-sort-by"
              v-model="filters.sort_by"
            >
              <option value="sort_order">Display order</option>
              <option value="name">Category name</option>
              <option value="created_at">Date created</option>
              <option value="updated_at">Last updated</option>
            </select>
          </div>

          <div class="mm-field">
            <label for="category-direction">Direction</label>

            <select
              id="category-direction"
              v-model="filters.sort_direction"
            >
              <option value="asc">Ascending</option>
              <option value="desc">Descending</option>
            </select>
          </div>

          <div class="mm-field">
            <label for="category-page-size">
              Results per Page
            </label>

            <select
              id="category-page-size"
              v-model.number="filters.per_page"
            >
              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
            </select>
          </div>
        </fieldset>

        <div class="mm-actions">
          <button
            class="mm-button mm-button--primary"
            type="submit"
            :disabled="loading || saving"
          >
            <Search :size="15" />
            Apply Filters
          </button>

          <button
            class="mm-button"
            type="button"
            :disabled="loading || saving"
            @click="resetFilters"
          >
            Reset
          </button>
        </div>
      </form>
    </section>

    <section v-if="!error" class="mm-card">

      <header class="mm-header">
        <div>
          <h2>Business Category Directory</h2>
          <p>
            {{ pagination.total ?? 0 }} registered categories
          </p>
        </div>
      </header>

      <div v-if="loading" class="mm-empty">
        Loading business categories...
      </div>

      <div
        v-else-if="!categories.length"
        class="mm-empty"
      >
        No matching business categories.
      </div>

      <div v-else class="mm-table-wrap">
        <table class="mm-table">
          <thead>
            <tr>
              <th>Category</th>
              <th>Storefronts</th>
              <th>Product Categories</th>
              <th>Display Order</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="category in categories"
              :key="category.id"
            >
              <td>
                <strong>{{ category.name }}</strong>

                <span class="mm-secondary">
                  {{ category.slug }}
                </span>
              </td>

              <td>{{ category.stores_count ?? 0 }}</td>

              <td>{{ category.categories_count ?? 0 }}</td>

              <td>{{ category.sort_order }}</td>

              <td>
                <span
                  class="category-status"
                  :class="category.is_active ? 'active' : 'inactive'"
                >
                  {{ category.is_active ? 'Active' : 'Inactive' }}
                </span>
              </td>

              <td>
                <div class="mm-actions">
                  <button
                    class="mm-button"
                    :disabled="saving"
                    @click="openForm('view', category)"
                  >
                    <Eye :size="14" />
                    View
                  </button>

                  <button
                    v-if="capabilities.can_update"
                    class="mm-button"
                    :disabled="saving"
                    @click="openForm('edit', category)"
                  >
                    <Pencil :size="14" />
                    Edit
                  </button>

                  <button
                    v-if="
                      category.is_active
                        ? capabilities.can_deactivate
                        : capabilities.can_activate
                    "
                    class="mm-button"
                    :disabled="saving"
                    @click="requestStatus(category)"
                  >
                    {{
                      category.is_active
                        ? 'Deactivate'
                        : 'Activate'
                    }}
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div
        v-if="pagination.last_page > 1"
        class="mm-pagination"
      >
        <p>
          Page {{ pagination.current_page }}
          of {{ pagination.last_page }}
        </p>

        <div class="mm-actions">
          <button
            class="mm-button"
            :disabled="
              loading ||
              saving ||
              pagination.current_page <= 1
            "
            @click="load(pagination.current_page - 1)"
          >
            Previous
          </button>

          <button
            class="mm-button"
            :disabled="
              loading ||
              saving ||
              pagination.current_page >= pagination.last_page
            "
            @click="load(pagination.current_page + 1)"
          >
            Next
          </button>
        </div>
      </div>
    </section>

  </main>
</template>

<style scoped>
.category-statistics {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18px;
}

.category-form {
  border: 0;
  padding: 0;
  margin: 18px 0;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.category-full {
  grid-column: 1 / -1;
}

.category-form textarea {
  box-sizing: border-box;
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  padding: 12px;
  font: inherit;
  resize: vertical;
}

.category-status {
  display: inline-flex;
  padding: 6px 11px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 650;
}

.category-status.active {
  background: #ecfdf5;
  color: #047857;
}

.category-status.inactive {
  background: #f1f5f9;
  color: #64748b;
}

.category-success {
  background: #ecfdf5;
  color: #047857;
  border: 1px solid #a7f3d0;
  padding: 14px;
  border-radius: 8px;
}

@media (max-width: 1000px) {
  .category-statistics,
  .category-form {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .category-statistics,
  .category-form {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
