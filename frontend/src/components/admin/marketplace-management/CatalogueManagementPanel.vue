<script setup>
import {
  ref,
  reactive,
  computed,
  onMounted
} from 'vue'

import './catalogue-management.css'

const props = defineProps({
  service: {
    type: Object,
    required: true
  },
  resource: {
    type: String,
    required: true
  }
})

const isCategory = computed(
  () => props.resource === 'categories'
)

const singular = computed(
  () => isCategory.value ? 'Category' : 'Brand'
)

const title = computed(
  () => isCategory.value
    ? 'Product Categories'
    : 'Brand Management'
)

const loading = ref(false)
const saving = ref(false)
const error = ref('')
const success = ref('')

const records = ref([])
const statistics = ref({})
const capabilities = ref({})
const industries = ref([])

const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0
})

const filters = reactive({
  search: '',
  status: '',
  business_category_id: '',
  sort_by: 'name',
  sort_direction: 'asc',
  per_page: 25,
  page: 1
})

const mode = ref('')
const selected = ref(null)
const formError = ref('')

const form = reactive({
  name: '',
  business_category_id: '',
  description: ''
})

const cards = computed(() => [
  {
    label: 'Total Records',
    value: statistics.value.total
  },
  {
    label: 'Active Records',
    value: statistics.value.active
  },
  {
    label: 'Archived Records',
    value: statistics.value.archived
  },
  {
    label: 'Records with Products',
    value: statistics.value.with_products
  }
])

function unwrap(response) {
  const body = response?.success === true
    ? response
    : response?.data

  if (body?.success !== true) {
    throw new Error('Invalid marketplace response.')
  }

  return body.data
}

function errorMessage(exception) {
  const body = exception?.response?.data

  if (body?.errors) {
    return Object.values(body.errors)
      .flat()
      .join(' ')
  }

  return body?.message ||
    exception?.message ||
    'The request could not be completed.'
}

function formatNumber(value) {
  if (value === null || value === undefined) {
    return '—'
  }

  return new Intl.NumberFormat('en-GB')
    .format(Number(value))
}

async function loadRecords() {
  const data = unwrap(
    await props.service.index({ ...filters })
  )

  records.value = data.records || []
  pagination.value = data.pagination
}

async function refresh() {
  loading.value = true
  error.value = ''

  try {
    const [stats, permissions, options] =
      await Promise.all([
        props.service.statistics(),
        props.service.capabilities(),
        props.service.options()
      ])

    statistics.value = unwrap(stats)
    capabilities.value = unwrap(permissions)

    industries.value =
      unwrap(options).business_categories || []

    await loadRecords()
  } catch (exception) {
    error.value = errorMessage(exception)
  } finally {
    loading.value = false
  }
}

async function applyFilters() {
  filters.page = 1
  await refresh()
}

async function resetFilters() {
  Object.assign(filters, {
    search: '',
    status: '',
    business_category_id: '',
    sort_by: 'name',
    sort_direction: 'asc',
    page: 1
  })

  await refresh()
}

async function changePage(page) {
  if (
    page < 1 ||
    page > pagination.value.last_page
  ) return

  filters.page = page
  await refresh()
}

function openCreate() {
  selected.value = null
  formError.value = ''

  Object.assign(form, {
    name: '',
    business_category_id: '',
    description: ''
  })

  mode.value = 'create'
}

async function openRecord(record, action) {
  formError.value = ''
  error.value = ''
  loading.value = true

  try {
    selected.value = unwrap(
      await props.service.details(record.id)
    )

    Object.assign(form, {
      name: selected.value.name || '',
      business_category_id:
        selected.value.business_category_id || '',
      description:
        selected.value.description || ''
    })

    mode.value = action
  } catch (exception) {
    error.value = errorMessage(exception)
  } finally {
    loading.value = false
  }
}

function closeDialog() {
  if (saving.value) return

  mode.value = ''
  selected.value = null
  formError.value = ''
}

async function saveRecord() {
  if (saving.value) return

  saving.value = true
  formError.value = ''
  success.value = ''

  try {
    const payload = {
      name: form.name.trim()
    }

    if (isCategory.value) {
      payload.description =
        form.description.trim() || null

      if (mode.value === 'create') {
        payload.business_category_id =
          Number(form.business_category_id)
      }
    }

    if (mode.value === 'create') {
      unwrap(await props.service.create(payload))

      success.value =
        `${singular.value} created successfully.`
    } else {
      unwrap(await props.service.update(
        selected.value.id,
        payload
      ))

      success.value =
        `${singular.value} updated successfully.`
    }

    mode.value = ''
    selected.value = null

    await refresh()
  } catch (exception) {
    formError.value = errorMessage(exception)
  } finally {
    saving.value = false
  }
}

async function confirmStatus() {
  if (saving.value || !selected.value) return

  saving.value = true
  formError.value = ''
  success.value = ''

  try {
    const record = selected.value

    if (mode.value === 'archive') {
      unwrap(await props.service.archive(
        record.id,
        record.status_version
      ))

      success.value =
        `${singular.value} archived successfully.`
    } else {
      unwrap(await props.service.reactivate(
        record.id,
        record.status_version
      ))

      success.value =
        `${singular.value} reactivated successfully.`
    }

    mode.value = ''
    selected.value = null

    await refresh()
  } catch (exception) {
    formError.value = errorMessage(exception)
  } finally {
    saving.value = false
  }
}

function canArchive(record) {
  return capabilities.value.can_archive &&
    Boolean(Number(record.is_active)) &&
    Number(record.products_count || 0) === 0 &&
    Number(record.storefronts_count || 0) === 0
}

function canEdit(record) {
  return capabilities.value.can_update &&
    Boolean(Number(record.is_active)) &&
    (
      isCategory.value ||
      Number(record.storefronts_count || 0) === 0
    )
}

onMounted(refresh)
</script>

<template>
  <section class="cm-page">
    <header class="cm-header">
      <div>
        <span class="cm-eyebrow">
          IVISION CATALOGUE MANAGEMENT
        </span>

        <h1>{{ title }}</h1>

        <p>
          {{ isCategory
            ? 'Organise products across marketplace industries.'
            : 'Manage brand identities and marketplace associations.'
          }}
        </p>
      </div>

      <div class="cm-actions">
        <button
          class="cm-button"
          :disabled="loading"
          @click="refresh"
        >
          Refresh
        </button>

        <button
          v-if="capabilities.can_create"
          class="cm-button cm-primary"
          :disabled="loading"
          @click="openCreate"
        >
          + Add {{ singular }}
        </button>
      </div>
    </header>

    <div v-if="error" class="cm-error" role="alert">
      {{ error }}
    </div>

    <div v-if="success" class="cm-success" role="status">
      {{ success }}
    </div>

    <div class="cm-stat-grid">
      <article
        v-for="card in cards"
        :key="card.label"
        class="cm-card cm-stat"
      >
        <span>{{ card.label }}</span>

        <strong>
          {{ formatNumber(card.value) }}
        </strong>
      </article>
    </div>

    <article class="cm-card">
      <h2>Search and Filters</h2>

      <form
        class="cm-filters"
        @submit.prevent="applyFilters"
      >
        <label>
          Search
          <input
            v-model="filters.search"
            placeholder="Search by name or slug"
            maxlength="150"
          />
        </label>

        <label>
          Status
          <select v-model="filters.status">
            <option value="">All statuses</option>
            <option value="active">Active</option>
            <option value="archived">Archived</option>
          </select>
        </label>

        <label v-if="isCategory">
          Business Industry
          <select v-model="filters.business_category_id">
            <option value="">All industries</option>

            <option
              v-for="industry in industries"
              :key="industry.id"
              :value="industry.id"
            >
              {{ industry.name }}
            </option>
          </select>
        </label>

        <label>
          Sort by
          <select v-model="filters.sort_by">
            <option value="name">Name</option>
            <option value="created_at">Date created</option>
            <option value="updated_at">Last updated</option>
          </select>
        </label>

        <label>
          Direction
          <select v-model="filters.sort_direction">
            <option value="asc">Ascending</option>
            <option value="desc">Descending</option>
          </select>
        </label>

        <div class="cm-actions">
          <button
            class="cm-button cm-primary"
            :disabled="loading"
            type="submit"
          >
            Apply Filters
          </button>

          <button
            class="cm-button"
            type="button"
            :disabled="loading"
            @click="resetFilters"
          >
            Reset
          </button>
        </div>
      </form>
    </article>

    <article class="cm-card">
      <div class="cm-directory-header">
        <h2>{{ singular }} Directory</h2>

        <span>
          {{ formatNumber(pagination.total) }} records
        </span>
      </div>

      <div v-if="loading" class="cm-empty">
        Loading marketplace records...
      </div>

      <div v-else-if="!records.length" class="cm-empty">
        <h3>No records found</h3>
        <p>Create a record or adjust your search filters.</p>
      </div>

      <div v-else class="cm-table-wrap">
        <table class="cm-table">
          <thead>
            <tr>
              <th>Name</th>
              <th v-if="isCategory">Industry</th>
              <th>Products</th>
              <th v-if="!isCategory">Storefronts</th>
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
                <strong>{{ record.name }}</strong>
                <small>{{ record.slug }}</small>
              </td>

              <td v-if="isCategory">
                {{ record.business_category?.name || 'Unassigned' }}
              </td>

              <td>
                {{ formatNumber(record.products_count) }}
              </td>

              <td v-if="!isCategory">
                {{ formatNumber(record.storefronts_count) }}
              </td>

              <td>
                <span
                  class="cm-badge"
                  :class="Number(record.is_active)
                    ? 'cm-active'
                    : 'cm-archived'"
                >
                  {{ Number(record.is_active)
                    ? 'Active'
                    : 'Archived'
                  }}
                </span>
              </td>

              <td>
                <div class="cm-actions">
                  <button
                    class="cm-button cm-small"
                    @click="openRecord(record, 'details')"
                  >
                    View
                  </button>

                  <button
                    v-if="canEdit(record)"
                    class="cm-button cm-small"
                    @click="openRecord(record, 'edit')"
                  >
                    Edit
                  </button>

                  <button
                    v-if="canArchive(record)"
                    class="cm-button cm-small cm-danger"
                    @click="openRecord(record, 'archive')"
                  >
                    Archive
                  </button>

                  <button
                    v-if="
                      !Number(record.is_active) &&
                      capabilities.can_reactivate
                    "
                    class="cm-button cm-small"
                    @click="openRecord(record, 'reactivate')"
                  >
                    Reactivate
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <footer class="cm-pagination">
        <span>
          Page {{ pagination.current_page }}
          of {{ pagination.last_page }}
        </span>

        <div class="cm-actions">
          <button
            class="cm-button"
            :disabled="
              loading || pagination.current_page <= 1
            "
            @click="changePage(pagination.current_page - 1)"
          >
            Previous
          </button>

          <button
            class="cm-button"
            :disabled="
              loading ||
              pagination.current_page >= pagination.last_page
            "
            @click="changePage(pagination.current_page + 1)"
          >
            Next
          </button>
        </div>
      </footer>
    </article>

    <div
      v-if="mode"
      class="cm-dialog-overlay"
      @click.self="closeDialog"
      @keydown.esc="closeDialog"
    >
      <section
        class="cm-dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cm-dialog-title"
      >
        <header class="cm-directory-header">
          <h2 id="cm-dialog-title">
            {{ mode === 'details'
              ? `${singular} Details`
              : `${mode.charAt(0).toUpperCase()}${mode.slice(1)} ${singular}`
            }}
          </h2>

          <button
            class="cm-button"
            :disabled="saving"
            @click="closeDialog"
          >
            Close
          </button>
        </header>

        <div v-if="formError" class="cm-error" role="alert">
          {{ formError }}
        </div>

        <form
          v-if="['create', 'edit'].includes(mode)"
          class="cm-form"
          @submit.prevent="saveRecord"
        >
          <label>
            {{ singular }} Name
            <input
              v-model="form.name"
              required
              minlength="2"
              maxlength="120"
              :disabled="saving"
            />
          </label>

          <label v-if="isCategory && mode === 'create'">
            Business Industry
            <select
              v-model="form.business_category_id"
              required
              :disabled="saving"
            >
              <option value="">Select industry</option>

              <option
                v-for="industry in industries"
                :key="industry.id"
                :value="industry.id"
              >
                {{ industry.name }}
              </option>
            </select>
          </label>

          <label v-if="isCategory">
            Description
            <textarea
              v-model="form.description"
              maxlength="255"
              rows="4"
              :disabled="saving"
            />
          </label>

          <button
            class="cm-button cm-primary"
            type="submit"
            :disabled="saving"
          >
            {{ saving ? 'Saving...' : 'Save Record' }}
          </button>
        </form>

        <dl
          v-else-if="mode === 'details' && selected"
          class="cm-details"
        >
          <dt>Name</dt>
          <dd>{{ selected.name }}</dd>

          <dt>Slug</dt>
          <dd>{{ selected.slug }}</dd>

          <template v-if="isCategory">
            <dt>Business Industry</dt>
            <dd>
              {{ selected.business_category?.name || 'Unassigned' }}
            </dd>

            <dt>Description</dt>
            <dd>{{ selected.description || 'Not provided' }}</dd>
          </template>

          <dt>Products</dt>
          <dd>{{ selected.products_count }}</dd>

          <template v-if="!isCategory">
            <dt>Storefronts</dt>
            <dd>{{ selected.storefronts_count }}</dd>
          </template>

          <dt>Status</dt>
          <dd>
            {{ Number(selected.is_active)
              ? 'Active'
              : 'Archived'
            }}
          </dd>

          <dt>Created</dt>
          <dd>
            {{ selected.created_at
              ? new Date(selected.created_at).toLocaleString('en-GB')
              : 'Not available'
            }}
          </dd>
        </dl>

        <div
          v-else-if="selected"
          class="cm-form"
        >
          <p>
            Are you sure you want to
            {{ mode }} <strong>{{ selected.name }}</strong>?
          </p>

          <p v-if="mode === 'archive'">
            This record will be retained for historical
            and administrative purposes.
          </p>

          <div class="cm-actions">
            <button
              class="cm-button"
              :disabled="saving"
              @click="closeDialog"
            >
              Cancel
            </button>

            <button
              class="cm-button cm-primary"
              :disabled="saving"
              @click="confirmStatus"
            >
              {{ saving ? 'Processing...' : 'Confirm' }}
            </button>
          </div>
        </div>
      </section>
    </div>
  </section>
</template>
