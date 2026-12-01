<script setup>
import { ref, reactive, onMounted, onBeforeUnmount } from 'vue'

import {
  Building2,
  Plus,
  Search,
  RefreshCw,
  Pencil,
  Archive,
  Eye,
  X,
} from 'lucide-vue-next'

import {
  accessDepartmentApi,
} from '@/api/accessManagement'

const departments = ref([])
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const success = ref('')
const mode = ref('')
const selected = ref(null)

const filters = reactive({
  search: '',
  status: '',
})

const pagination = reactive({
  current_page: 1,
  last_page: 1,
  total: 0,
})

const form = reactive({
  name: '',
  code: '',
  description: '',
  parent_id: null,
  manager_id: null,
  reason: '',
  confirmed: false,
})

let requestVersion = 0

async function loadDepartments(page = 1) {
  const version = ++requestVersion

  loading.value = true
  error.value = ''

  try {
    const response = await accessDepartmentApi.index({
      ...filters,
      page,
      per_page: 25,
    })

    if (version !== requestVersion) return

    if (!Array.isArray(response?.data) || !response?.meta) {
      throw new Error('Invalid department response.')
    }

    departments.value = response.data
    Object.assign(pagination, response.meta)

  } catch (exception) {
    if (version !== requestVersion) return

    departments.value = []
    error.value = exception?.message ||
      'Unable to load departments.'

  } finally {
    if (version === requestVersion) {
      loading.value = false
    }
  }
}

function openForm(action, department = null) {
  if (saving.value || loading.value) return

  error.value = ''
  success.value = ''
  selected.value = department

  Object.assign(form, {
    name: department?.name || '',
    code: department?.code || '',
    description: department?.description || '',
    parent_id: department?.parent_id ?? null,
    manager_id: department?.manager_id ?? null,
    reason: '',
    confirmed: false,
  })

  mode.value = action
}

function closeForm() {
  if (saving.value) return

  mode.value = ''
  selected.value = null
  error.value = ''
}

async function submit() {
  if (saving.value) return

  if (form.reason.trim().length < 5) {
    error.value = 'Enter a reason of at least five characters.'
    return
  }

  if (mode.value !== 'create' && !form.confirmed) {
    error.value = 'Confirm the administrative change.'
    return
  }

  saving.value = true
  error.value = ''
  success.value = ''

  try {
    const payload = {
      name: form.name.trim(),
      code: form.code.trim().toUpperCase(),
      description: form.description.trim() || null,
      parent_id: form.parent_id || null,
      manager_id: form.manager_id || null,
      reason: form.reason.trim(),
    }

    let response

    if (mode.value === 'create') {
      response = await accessDepartmentApi.create(payload)

    } else if (mode.value === 'edit') {
      response = await accessDepartmentApi.update(
        selected.value.id,
        {
          ...payload,
          confirmed: true,
        }
      )

    } else if (mode.value === 'archive') {
      response = await accessDepartmentApi.archive(
        selected.value.id,
        {
          reason: form.reason.trim(),
          confirmed: true,
        }
      )

    } else {
      return
    }

    if (!response?.data?.id) {
      throw new Error(
        'The operation could not be confirmed. Refresh before retrying.'
      )
    }

    success.value = response.message ||
      'Department saved successfully.'

    mode.value = ''
    selected.value = null

    await loadDepartments(1)

  } catch (exception) {
    error.value = exception?.message ||
      'The department operation failed.'

  } finally {
    saving.value = false
  }
}

onMounted(() => loadDepartments())

onBeforeUnmount(() => {
  requestVersion++
})
</script>

<template>
  <section class="department-page">

    <header class="panel page-header">
      <div>
        <span class="eyebrow">IVISION ACCESS MANAGEMENT</span>
        <h2>Department Management</h2>
        <p>Manage organisational departments and reporting structures.</p>
      </div>

      <button
        class="primary"
        :disabled="loading || saving"
        @click="openForm('create')"
      >
        <Plus :size="17" />
        Create Department
      </button>
    </header>

    <div v-if="success" class="success" role="status">
      {{ success }}
    </div>

    <div v-if="error" class="error" role="alert">
      {{ error }}
    </div>

    <div class="summary">
      <article class="panel">
        <Building2 :size="22" />
        <p>Matching departments</p>
        <strong>{{ pagination.total }}</strong>
      </article>

      <article class="panel">
        <p>Active departments on this page</p>
        <strong>
          {{ departments.filter(d => d.status === 'active').length }}
        </strong>
      </article>

      <article class="panel">
        <p>Archived departments on this page</p>
        <strong>
          {{ departments.filter(d => d.status === 'archived').length }}
        </strong>
      </article>
    </div>

    <section v-if="mode" class="panel editor">

      <header class="editor-header">
        <h3>
          {{
            mode === 'create' ? 'Create Department' :
            mode === 'edit' ? 'Edit Department' :
            mode === 'archive' ? 'Archive Department' :
            'Department Details'
          }}
        </h3>

        <button :disabled="saving" @click="closeForm">
          <X :size="18" />
          Close
        </button>
      </header>

      <template v-if="mode === 'view' && selected">
        <dl class="details">
          <dt>Department name</dt>
          <dd>{{ selected.name }}</dd>

          <dt>Department code</dt>
          <dd>{{ selected.code }}</dd>

          <dt>Description</dt>
          <dd>{{ selected.description || '—' }}</dd>

          <dt>Status</dt>
          <dd>{{ selected.status }}</dd>

          <dt>Parent department</dt>
          <dd>{{ selected.parent?.name || 'None' }}</dd>

          <dt>Department manager</dt>
          <dd>{{ selected.manager?.name || 'Not assigned' }}</dd>

          <dt>Employees</dt>
          <dd>{{ selected.staff_count }}</dd>

          <dt>Administrative roles</dt>
          <dd>{{ selected.roles_count }}</dd>

          <dt>Child departments</dt>
          <dd>{{ selected.children_count }}</dd>
        </dl>
      </template>

      <form v-else @submit.prevent="submit">

        <fieldset :disabled="saving">

          <template v-if="mode !== 'archive'">
            <div class="form-grid">

              <label>
                Department name
                <input
                  v-model="form.name"
                  required
                  minlength="2"
                  maxlength="150"
                />
              </label>

              <label>
                Department code
                <input
                  v-model="form.code"
                  required
                  maxlength="30"
                  placeholder="FINANCE"
                />
              </label>

              <label>
                Parent department ID (optional)
                <input
                  v-model.number="form.parent_id"
                  type="number"
                  min="1"
                />
              </label>

              <label>
                Manager user ID (optional)
                <input
                  v-model.number="form.manager_id"
                  type="number"
                  min="1"
                />
              </label>

            </div>

            <label>
              Description
              <textarea
                v-model="form.description"
                maxlength="2000"
                rows="4"
              />
            </label>
          </template>

          <div v-else class="warning">
            Archive {{ selected?.name }}?

            Existing records will be retained.
            Departments with non-archived employees,
            roles or child departments cannot be archived.
          </div>

          <label>
            Administrative reason
            <textarea
              v-model="form.reason"
              required
              minlength="5"
              maxlength="500"
              rows="3"
            />
          </label>

          <label
            v-if="mode !== 'create'"
            class="confirmation"
          >
            <input
              v-model="form.confirmed"
              type="checkbox"
              required
            />
            I confirm this administrative change.
          </label>

          <div class="actions">
            <button
              type="button"
              @click="closeForm"
            >
              Cancel
            </button>

            <button type="submit" class="primary">
              {{ saving ? 'Processing...' : 'Confirm and Save' }}
            </button>
          </div>

        </fieldset>
      </form>

    </section>

    <section class="panel">

      <form
        class="toolbar"
        @submit.prevent="loadDepartments(1)"
      >
        <input
          v-model="filters.search"
          placeholder="Search departments..."
          maxlength="150"
          aria-label="Search departments"
        />

        <select
          v-model="filters.status"
          aria-label="Department status"
        >
          <option value="">All statuses</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
          <option value="archived">Archived</option>
        </select>

        <button :disabled="loading || saving">
          <Search :size="16" />
          Search
        </button>

        <button
          type="button"
          :disabled="loading || saving"
          @click="loadDepartments(pagination.current_page)"
        >
          <RefreshCw :size="16" />
          Refresh
        </button>
      </form>

      <div v-if="loading" class="empty">
        Loading departments...
      </div>

      <div v-else-if="!departments.length" class="empty">
        <Building2 :size="35" />
        <h3>No departments found</h3>
        <p>Create your first organisational department.</p>
      </div>

      <div v-else class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Department</th>
              <th>Code</th>
              <th>Employees</th>
              <th>Roles</th>
              <th>Manager</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="department in departments"
              :key="department.id"
            >
              <td>#{{ department.id }}</td>
              <td><strong>{{ department.name }}</strong></td>
              <td>{{ department.code }}</td>
              <td>{{ department.staff_count }}</td>
              <td>{{ department.roles_count }}</td>
              <td>{{ department.manager?.name || '—' }}</td>

              <td>
                <span
                  class="badge"
                  :class="department.status"
                >
                  {{ department.status }}
                </span>
              </td>

              <td class="actions">
                <button
                  :disabled="saving"
                  @click="openForm('view', department)"
                >
                  <Eye :size="15" />
                  View
                </button>

                <button
                  v-if="department.status !== 'archived'"
                  :disabled="saving"
                  @click="openForm('edit', department)"
                >
                  <Pencil :size="15" />
                  Edit
                </button>

                <button
                  v-if="department.status !== 'archived'"
                  :disabled="saving"
                  @click="openForm('archive', department)"
                >
                  <Archive :size="15" />
                  Archive
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <footer class="toolbar">
        <span>
          Page {{ pagination.current_page }}
          of {{ pagination.last_page }}
        </span>

        <button
          :disabled="loading || saving || pagination.current_page <= 1"
          @click="loadDepartments(pagination.current_page - 1)"
        >
          Previous
        </button>

        <button
          :disabled="loading || saving || pagination.current_page >= pagination.last_page"
          @click="loadDepartments(pagination.current_page + 1)"
        >
          Next
        </button>
      </footer>

    </section>

  </section>
</template>

<style scoped>
.department-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
  color: #172033;
}

.panel {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 22px;
}

.page-header,
.editor-header,
.toolbar,
.actions {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.page-header,
.editor-header {
  justify-content: space-between;
}

.eyebrow {
  color: #64748b;
  font-size: 10px;
  letter-spacing: 1.3px;
  font-weight: 700;
}

h2 {
  margin: 8px 0;
  font-size: 24px;
}

h3 {
  margin: 8px 0;
  font-size: 17px;
}

p {
  color: #64748b;
  font-size: 13px;
  line-height: 1.6;
}

.summary {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.summary strong {
  font-size: 28px;
}

button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  padding: 10px 14px;
  border: 1px solid #dbe2ea;
  border-radius: 7px;
  background: #fff;
  color: #172033;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

button.primary {
  background: #111827;
  border-color: #111827;
  color: #fff;
}

button:disabled {
  opacity: .45;
  cursor: not-allowed;
}

input,
select,
textarea {
  box-sizing: border-box;
  padding: 11px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #fff;
  color: #172033;
  font: inherit;
  font-size: 13px;
}

label {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-bottom: 18px;
  font-size: 13px;
  font-weight: 600;
}

fieldset {
  border: 0;
  padding: 0;
  margin: 20px 0 0;
  min-width: 0;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.confirmation {
  flex-direction: row;
  align-items: center;
}

.details {
  display: grid;
  grid-template-columns: 180px 1fr;
  gap: 14px;
  font-size: 13px;
}

.details dt {
  color: #64748b;
}

.details dd {
  margin: 0;
  overflow-wrap: anywhere;
}

.table-wrapper {
  overflow-x: auto;
  margin: 20px 0;
}

table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 12px;
  white-space: nowrap;
}

th,
td {
  padding: 15px 12px;
  border-bottom: 1px solid #e2e8f0;
}

th {
  background: #f8fafc;
  color: #64748b;
}

.badge {
  padding: 5px 9px;
  border-radius: 5px;
  background: #f1f5f9;
  text-transform: capitalize;
}

.badge.active {
  background: #dcfce7;
  color: #166534;
}

.badge.archived {
  background: #fee2e2;
  color: #991b1b;
}

.empty {
  text-align: center;
  padding: 50px 20px;
  color: #64748b;
}

.error,
.success,
.warning {
  padding: 15px;
  border-radius: 8px;
  font-size: 13px;
  line-height: 1.6;
}

.error {
  background: #fef2f2;
  color: #991b1b;
}

.success {
  background: #f0fdf4;
  color: #166534;
}

.warning {
  background: #fffbeb;
  color: #92400e;
  margin-bottom: 20px;
}

@media (max-width: 768px) {
  .summary,
  .form-grid {
    grid-template-columns: 1fr;
  }

  .details {
    grid-template-columns: 1fr;
  }

  .panel {
    padding: 16px;
  }
}
</style>