<script setup>
import DomainAvailabilityView from './DomainAvailabilityView.vue'

import DomainCatalogueSynchronisation from
  '@/components/admin/domain-management/DomainCatalogueSynchronisation.vue'

import {
  ref,
  reactive,
  computed,
  onMounted,
} from 'vue'

import {
  Plus,
  Search,
  RefreshCw,
  Pencil,
  Trash2,
  Save,
  X,
} from 'lucide-vue-next'

import { domainAdminApi } from
  '@/services/domain-management/domainAdminApi'

const props = defineProps({
  permissions: {
    type: Array,
    default: () => [],
  },
})

const records = ref([])
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const message = ref('')
const search = ref('')
const page = ref(1)
const lastPage = ref(1)
const total = ref(0)
const showForm = ref(false)
const editingId = ref(null)

const canManage = computed(() =>
  props.permissions.includes(
    'domains.extensions.manage'
  )
)

const form = reactive({
  extension: '',
  display_name: '',
  description: '',
  is_featured: false,
})

function resetForm() {
  editingId.value = null

  Object.assign(form, {
    extension: '',
    display_name: '',
    description: '',
    is_featured: false,
  })
}

function createExtension() {
  resetForm()
  error.value = ''
  message.value = ''
  showForm.value = true
}

function editExtension(item) {
  editingId.value = item.id

  Object.assign(form, {
    extension: item.extension,
    display_name: item.display_name || '',
    description: item.description || '',
    is_featured: item.is_featured === true,
  })

  error.value = ''
  message.value = ''
  showForm.value = true
}

function closeForm() {
  showForm.value = false
  resetForm()
}

async function loadExtensions(targetPage = 1) {
  if (loading.value) return

  loading.value = true
  error.value = ''
  records.value = []

  try {
    const response = await domainAdminApi.extensions({
      search: search.value.trim(),
      per_page: 25,
      page: targetPage,
    })

    records.value = response.data || []
    page.value = response.current_page || 1
    lastPage.value = response.last_page || 1
    total.value = response.total || 0
  } catch (exception) {
    error.value =
      exception.message ||
      'Unable to load domain extensions.'
  } finally {
    loading.value = false
  }
}

async function saveExtension() {
  if (saving.value || !canManage.value) return

  saving.value = true
  error.value = ''
  message.value = ''

  const payload = {
    display_name: form.display_name.trim(),
    description: form.description.trim() || null,
    is_featured: form.is_featured,
  }

  try {
    let response

    if (editingId.value !== null) {
      response = await domainAdminApi.updateExtension(
        editingId.value,
        payload
      )
    } else {
      response = await domainAdminApi.createExtension({
        ...payload,
        extension: form.extension
          .trim()
          .toLowerCase()
          .replace(/^\./, ''),
      })
    }

    message.value =
      response.message ||
      'Domain extension saved.'

    closeForm()

    await loadExtensions(page.value)
  } catch (exception) {
    error.value =
      exception.message ||
      'Unable to save domain extension.'
  } finally {
    saving.value = false
  }
}

async function deleteExtension(item) {
  if (
    saving.value ||
    !canManage.value ||
    item.is_active
  ) return

  if (!window.confirm(
    `Delete .${item.extension}?`
  )) return

  saving.value = true
  error.value = ''
  message.value = ''

  try {
    const response =
      await domainAdminApi.deleteExtension(item.id)

    message.value =
      response.message ||
      'Domain extension deleted.'

    await loadExtensions(1)
  } catch (exception) {
    error.value =
      exception.message ||
      'Unable to delete domain extension.'
  } finally {
    saving.value = false
  }
}

onMounted(() => loadExtensions())
</script>

<template>
  <section>

    <header class="extension-heading">
      <div>
        <div class="eyebrow">
          IVISION DOMAIN CATALOGUE
        </div>

        <h2>Domain Extensions</h2>

        <p class="page-description">
          Manage domain extension records and
          featured marketplace extensions.
        </p>
      </div>

      <button
        v-if="canManage"
        class="primary-button"
        :disabled="saving || loading"
        @click="createExtension"
      >
        <Plus :size="17" />
        Add Extension
      </button>
    </header>

    <p v-if="error" class="error" role="alert">
      {{ error }}
    </p>

    <p v-if="message" class="success" role="status">
      {{ message }}
    </p>

    <DomainCatalogueSynchronisation
      v-if="canManage"
      @synchronised="loadExtensions(1)"
    />

    <article v-if="showForm" class="admin-panel">

      <div class="panel-heading">
        <h2>
          {{
            editingId === null
              ? 'Create Domain Extension'
              : 'Edit Domain Extension'
          }}
        </h2>

        <button
          class="secondary-button"
          :disabled="saving"
          @click="closeForm"
        >
          <X :size="16" />
          Close
        </button>
      </div>

      <form @submit.prevent="saveExtension">

        <fieldset :disabled="saving">

          <div class="form-grid">

            <label>
              Domain Extension

              <input
                v-model="form.extension"
                placeholder="com"
                maxlength="100"
                :disabled="editingId !== null"
                required
              />
            </label>

            <label>
              Display Name

              <input
                v-model="form.display_name"
                placeholder="The global standard"
                maxlength="150"
                required
              />
            </label>

          </div>

          <label>
            Description

            <textarea
              v-model="form.description"
              rows="4"
              maxlength="2000"
            />
          </label>

          <label class="checkbox-label">
            <input
              v-model="form.is_featured"
              type="checkbox"
            />

            Feature this extension in the marketplace
            when it becomes eligible for publication
          </label>

          <button
            type="submit"
            class="primary-button"
            :disabled="saving"
          >
            <Save :size="16" />

            {{
              saving
                ? 'Saving...'
                : 'Save Extension'
            }}
          </button>

        </fieldset>

      </form>

      <p class="page-description">
        Registration capabilities and supported periods
        must be verified against the registrar.
      </p>

    </article>

    <article class="admin-panel">

      <div class="panel-heading">
        <h2>Extension Catalogue ({{ total }})</h2>
      </div>

      <form
        class="filter-bar"
        @submit.prevent="loadExtensions(1)"
      >
        <input
          v-model="search"
          class="search-input"
          placeholder="Search extensions..."
          aria-label="Search extensions"
          maxlength="100"
        />

        <button
          class="primary-button"
          :disabled="loading"
          type="submit"
        >
          <Search :size="16" />
          Search
        </button>

        <button
          class="secondary-button"
          :disabled="loading"
          type="button"
          @click="loadExtensions(page)"
        >
          <RefreshCw :size="16" />
          Refresh
        </button>
      </form>

      <p v-if="loading">Loading extensions...</p>

      <div v-else class="table-wrapper">

        <table>

          <thead>
            <tr>
              <th>Extension</th>
              <th>Registrar</th>
              <th>Registration</th>
              <th>Renewal</th>
              <th>Featured</th>
              <th>Status</th>
              <th v-if="canManage">Actions</th>
            </tr>
          </thead>

          <tbody>

            <tr v-for="item in records" :key="item.id">

              <td>
                <strong>.{{ item.extension }}</strong>

                <small>{{ item.display_name }}</small>
              </td>

              <td>
                {{ item.registrar?.name ?? '—' }}
              </td>

              <td>
                {{
                  item.registration_enabled
                    ? 'Enabled'
                    : 'Disabled'
                }}
              </td>

              <td>
                {{
                  item.renewal_enabled
                    ? 'Enabled'
                    : 'Disabled'
                }}
              </td>

              <td>
                {{ item.is_featured ? 'Yes' : 'No' }}
              </td>

              <td>
                <span
                  class="status"
                  :class="{ active: item.is_active }"
                >
                  {{
                    item.is_active
                      ? 'Active'
                      : 'Inactive'
                  }}
                </span>
              </td>

              <td v-if="canManage">
                <div class="actions">

                  <button
                    class="secondary-button"
                    :disabled="saving"
                    @click="editExtension(item)"
                  >
                    <Pencil :size="14" />
                    Edit
                  </button>

                  <button
                    class="danger-button"
                    :disabled="saving || item.is_active"
                    @click="deleteExtension(item)"
                  >
                    <Trash2 :size="14" />
                    Delete
                  </button>

                </div>
              </td>

            </tr>

            <tr v-if="!records.length">
              <td :colspan="canManage ? 7 : 6">
                No extension records available.
              </td>
            </tr>

          </tbody>

        </table>

      </div>

      <div class="pagination">

        <button
          class="secondary-button"
          :disabled="page <= 1 || loading"
          @click="loadExtensions(page - 1)"
        >
          Previous
        </button>

        <span>Page {{ page }} of {{ lastPage }}</span>

        <button
          class="secondary-button"
          :disabled="page >= lastPage || loading"
          @click="loadExtensions(page + 1)"
        >
          Next
        </button>

      </div>

    </article>

  
    <details class="admin-panel">
      <summary style="cursor: pointer; font-weight: 600;">
        Domain Availability Checker
      </summary>

      <DomainAvailabilityView />
    </details>

    </section>
</template>

<style scoped>
.extension-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 15px;
  margin-bottom: 24px;
}

.extension-heading h2 {
  font-size: 25px;
  margin-top: 8px;
}

fieldset {
  border: 0;
  padding: 0;
  margin: 0;
  min-width: 0;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 18px;
}

label {
  display: flex;
  flex-direction: column;
  gap: 8px;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 18px;
}

label input:not([type="checkbox"]),
label textarea {
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  font: inherit;
  background: #fff;
  color: #111827;
  width: 100%;
  box-sizing: border-box;
}

.checkbox-label {
  flex-direction: row;
  align-items: center;
  font-weight: 400;
}

.actions,
.pagination {
  display: flex;
  align-items: center;
  gap: 10px;
}

.pagination {
  justify-content: space-between;
  margin-top: 22px;
  font-size: 13px;
}

.status {
  padding: 5px 10px;
  background: #f1f5f9;
  color: #64748b;
  border-radius: 5px;
  font-size: 12px;
}

.status.active,
.success {
  background: #ecfdf5;
  color: #047857;
}

.error,
.success {
  padding: 14px;
  border-radius: 7px;
}

.error {
  background: #fef2f2;
  color: #b91c1c;
}

@media (max-width: 700px) {
  .form-grid {
    grid-template-columns: 1fr;
    gap: 0;
  }
}
</style>
