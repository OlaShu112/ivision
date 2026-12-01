<script setup>
import {
  ref,
  reactive,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import {
  Users,
  Plus,
  Search,
  RefreshCw,
  ShieldCheck,
  Eye,
  Pencil,
  Archive,
  X,
} from 'lucide-vue-next'

import {
  accessUserApi,
  accessDepartmentApi,
  accessRoleApi,
} from '@/api/accessManagement'

const employees = ref([])
const departments = ref([])
const availableRoles = ref([])
const assignments = ref([])
const permissions = ref(null)
const activity = ref([])

const loading = ref(false)
const saving = ref(false)
const provisioningEnabled = ref(false)

const error = ref('')
const success = ref('')

const mode = ref('')
const selected = ref(null)

const selectedRoles = ref([])
const reason = ref('')
const confirmed = ref(false)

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
  first_name: '',
  last_name: '',
  email: '',
  employee_reference: '',
  job_title: '',
  phone: '',
  department_id: null,
  employment_type: 'full_time',
  start_date: '',
  end_date: '',
})

let requestVersion = 0
let panelVersion = 0

async function loadEmployees(page = 1) {
  const version = ++requestVersion

  loading.value = true
  error.value = ''

  try {
    const response = await accessUserApi.index({
      ...filters,
      page,
      per_page: 25,
    })

    if (version !== requestVersion) return

    if (!Array.isArray(response?.data) || !response?.meta) {
      throw new Error('Invalid employee response.')
    }

    employees.value = response.data

    Object.assign(pagination, response.meta)

    provisioningEnabled.value =
      response.meta.provisioning_enabled === true

  } catch (exception) {
    if (version !== requestVersion) return

    employees.value = []
    provisioningEnabled.value = false

    error.value =
      exception?.message || 'Unable to load employees.'

  } finally {
    if (version === requestVersion) {
      loading.value = false
    }
  }
}

async function loadAll(api, params) {
  const items = []
  let page = 1

  while (page <= 100) {
    const response = await api.index({
      ...params,
      page,
      per_page: 100,
    })

    if (
      !Array.isArray(response?.data) ||
      !Number.isInteger(response?.meta?.last_page)
    ) {
      throw new Error('Invalid catalogue response.')
    }

    items.push(...response.data)

    if (page >= response.meta.last_page) {
      return items
    }

    page++
  }

  throw new Error('Catalogue exceeds the supported size.')
}

function resetConfirmation() {
  reason.value = ''
  confirmed.value = false
  selectedRoles.value = []
}

async function openPanel(action, employee = null) {
  if (saving.value || loading.value) return

  const version = ++panelVersion

  error.value = ''
  success.value = ''

  selected.value = employee
  mode.value = action

  assignments.value = []
  permissions.value = null
  activity.value = []
  availableRoles.value = []

  resetConfirmation()

  Object.assign(form, {
    first_name: employee?.first_name || '',
    last_name: employee?.last_name || '',
    email: employee?.email || '',
    employee_reference: employee?.employee_reference || '',
    job_title: employee?.job_title || '',
    phone: employee?.phone || '',
    department_id: employee?.department_id ?? null,
    employment_type: employee?.employment_type || 'full_time',
    start_date: employee?.start_date || '',
    end_date: employee?.end_date || '',
  })

  loading.value = true

  try {
    if (action === 'create' || action === 'edit') {
      const result = await loadAll(
        accessDepartmentApi,
        { status: 'active' }
      )

      if (version !== panelVersion) return

      departments.value = result
    }

    if (action === 'roles') {
      const [roleResponse, catalogue] = await Promise.all([
        accessUserApi.roles(employee.id),

        loadAll(
          accessRoleApi,
          { status: 'active' }
        ),
      ])

      if (version !== panelVersion) return

      if (!Array.isArray(roleResponse?.data)) {
        throw new Error('Invalid role assignment response.')
      }

      assignments.value = roleResponse.data

      availableRoles.value = catalogue.filter(role =>
        role.status === 'active' &&
        role.scope === 'platform' &&
        !role.is_system &&
        !role.is_protected &&
        role.slug !== 'super-administrator' &&
        role.permission_count > 0
      )
    }

    if (action === 'permissions') {
      const response = await accessUserApi.permissions(
        employee.id
      )

      if (version !== panelVersion) return

      permissions.value = response.data
    }

    if (action === 'activity') {
      const response = await accessUserApi.activity(
        employee.id,
        { per_page: 100 }
      )

      if (version !== panelVersion) return

      activity.value = response.data
    }

  } catch (exception) {
    if (version !== panelVersion) return

    mode.value = ''

    error.value =
      exception?.message || 'Unable to load employee information.'

  } finally {
    if (version === panelVersion) {
      loading.value = false
    }
  }
}

function closePanel() {
  if (saving.value || loading.value) return

  panelVersion++

  mode.value = ''
  selected.value = null

  resetConfirmation()
}

function confirmationValid() {
  if (reason.value.trim().length < 5) {
    error.value =
      'Enter an administrative reason of at least five characters.'

    return false
  }

  if (mode.value !== 'create' && !confirmed.value) {
    error.value = 'Confirm the administrative change.'

    return false
  }

  return true
}

async function submitEmployee() {
  if (
    saving.value ||
    loading.value ||
    !confirmationValid()
  ) return

  saving.value = true
  error.value = ''
  success.value = ''

  try {
    const payload = {
      ...form,
      department_id: form.department_id || null,
      phone: form.phone || null,
      end_date: form.end_date || null,
      reason: reason.value.trim(),
    }

    let response

    if (mode.value === 'create') {
      if (!provisioningEnabled.value) {
        throw new Error('Employee provisioning is disabled.')
      }

      response = await accessUserApi.create(payload)

    } else if (mode.value === 'edit') {
      delete payload.email
      delete payload.employee_reference

      response = await accessUserApi.update(
        selected.value.id,
        {
          ...payload,
          confirmed: true,
        }
      )

    } else if (mode.value === 'suspend') {
      response = await accessUserApi.suspend(
        selected.value.id,
        {
          reason: reason.value.trim(),
          confirmed: true,
        }
      )

    } else if (mode.value === 'archive') {
      response = await accessUserApi.archive(
        selected.value.id,
        {
          reason: reason.value.trim(),
          confirmed: true,
        }
      )
    }

    if (!response?.data?.id) {
      throw new Error(
        'Operation could not be confirmed. Refresh before retrying.'
      )
    }

    success.value = response.message || 'Employee saved.'

    mode.value = ''
    selected.value = null

    await loadEmployees()

  } catch (exception) {
    error.value =
      exception?.message || 'Employee operation failed.'

  } finally {
    saving.value = false
  }
}

async function assignRoles() {
  if (
    saving.value ||
    loading.value ||
    !selectedRoles.value.length ||
    !confirmationValid()
  ) return

  saving.value = true
  error.value = ''

  try {
    const response = await accessUserApi.assignRoles(
      selected.value.id,
      {
        role_ids: selectedRoles.value,
        reason: reason.value.trim(),
        confirmed: true,
      }
    )

    if (!Array.isArray(response?.data)) {
      throw new Error(
        'Assignment could not be confirmed. Reload before retrying.'
      )
    }

    assignments.value = response.data

    success.value = response.message

    resetConfirmation()

    await loadEmployees(pagination.current_page)

  } catch (exception) {
    error.value =
      exception?.message || 'Role assignment failed.'

  } finally {
    saving.value = false
  }
}

async function revokeRole(roleId) {
  if (
    saving.value ||
    loading.value ||
    !confirmationValid()
  ) return

  saving.value = true
  error.value = ''

  try {
    const response = await accessUserApi.revokeRole(
      selected.value.id,
      roleId,
      {
        reason: reason.value.trim(),
        confirmed: true,
      }
    )

    if (!Array.isArray(response?.data)) {
      throw new Error(
        'Revocation could not be confirmed. Reload before retrying.'
      )
    }

    assignments.value = response.data

    success.value = response.message

    resetConfirmation()

    await loadEmployees(pagination.current_page)

  } catch (exception) {
    error.value =
      exception?.message || 'Role revocation failed.'

  } finally {
    saving.value = false
  }
}

onMounted(() => loadEmployees())

onBeforeUnmount(() => {
  requestVersion++
  panelVersion++
})
</script>

<template>
  <section class="employee-page">

    <header class="panel page-header">
      <div>
        <span class="eyebrow">IVISION SECURITY</span>
        <h2>User Management</h2>
        <p>
          Manage platform employees, employment records
          and administrative role assignments.
        </p>
      </div>

      <button
        class="primary"
        :disabled="loading || saving || !provisioningEnabled"
        @click="openPanel('create')"
      >
        <Plus :size="17" />
        Create Employee
      </button>
    </header>

    <div v-if="!provisioningEnabled" class="notice">
      <ShieldCheck :size="20" />

      <div>
        <strong>Employee provisioning restricted</strong>

        <p>
          New employee accounts cannot be created until
          authentication security checks are completed.
        </p>
      </div>
    </div>

    <div v-if="error" class="error" role="alert">
      {{ error }}
    </div>

    <div v-if="success" class="success" role="status">
      {{ success }}
    </div>

    <div class="summary">
      <article class="panel">
        <Users :size="22" />
        <p>Matching employees</p>
        <strong>{{ pagination.total }}</strong>
      </article>

      <article class="panel">
        <p>Active on this page</p>
        <strong>
          {{ employees.filter(e => e.status === 'active').length }}
        </strong>
      </article>

      <article class="panel">
        <p>Invited on this page</p>
        <strong>
          {{ employees.filter(e => e.status === 'invited').length }}
        </strong>
      </article>

      <article class="panel">
        <p>Suspended on this page</p>
        <strong>
          {{ employees.filter(e => e.status === 'suspended').length }}
        </strong>
      </article>
    </div>

    <section v-if="mode" class="panel">

      <header class="page-header">
        <h3>
          {{ mode === 'create' ? 'Create Employee' : selected?.name }}
          — {{ mode }}
        </h3>

        <button
          :disabled="saving || loading"
          @click="closePanel"
        >
          <X :size="16" />
          Close
        </button>
      </header>

      <div v-if="loading" class="empty">
        Loading employee information...
      </div>

      <template v-else-if="mode === 'view'">
        <dl class="details">
          <template
            v-for="item in [
              ['Employee reference', selected.employee_reference],
              ['Name', selected.name],
              ['Email', selected.email],
              ['Department', selected.department?.name],
              ['Job title', selected.job_title],
              ['Employment type', selected.employment_type],
              ['Start date', selected.start_date],
              ['End date', selected.end_date],
              ['Status', selected.status],
              ['MFA required', selected.mfa_required ? 'Yes' : 'No'],
            ]"
            :key="item[0]"
          >
            <dt>{{ item[0] }}</dt>
            <dd>{{ item[1] || '—' }}</dd>
          </template>
        </dl>
      </template>

      <template v-else-if="mode === 'roles'">

        <h3>Assigned Administrative Roles</h3>

        <div v-if="!assignments.length" class="empty">
          No role assignments.
        </div>

        <div
          v-for="assignment in assignments"
          :key="assignment.id"
          class="role-row"
        >
          <div>
            <strong>{{ assignment.role_name }}</strong>

            <p>
              {{
                assignment.revoked_at
                  ? 'Revoked'
                  : assignment.assignment_active
                    ? 'Current assignment'
                    : 'Inactive or expired assignment'
              }}
            </p>
          </div>

          <button
            v-if="!assignment.revoked_at"
            :disabled="saving || loading"
            @click="revokeRole(assignment.role_id)"
          >
            Revoke Role
          </button>
        </div>

        <template
          v-if="['invited', 'active'].includes(selected.status)"
        >
          <h3>Assign Additional Roles</h3>

          <div
            v-for="role in availableRoles"
            :key="role.id"
            class="role-row"
          >
            <label class="check-label">
              <input
                v-model="selectedRoles"
                type="checkbox"
                :value="role.id"
                :disabled="
                  saving ||
                  assignments.some(a =>
                    a.role_id === role.id &&
                    a.assignment_active
                  )
                "
              />

              {{ role.name }}
            </label>
          </div>

          <p v-if="!availableRoles.length">
            No eligible active roles are currently available.
          </p>
        </template>

        <label>
          Administrative reason
          <textarea
            v-model="reason"
            rows="3"
            maxlength="500"
            :disabled="saving"
          />
        </label>

        <label class="check-label">
          <input
            v-model="confirmed"
            type="checkbox"
            :disabled="saving"
          />

          I confirm the role assignment or revocation.
        </label>

        <button
          v-if="['invited', 'active'].includes(selected.status)"
          class="primary"
          :disabled="saving || !selectedRoles.length"
          @click="assignRoles"
        >
          Assign Selected Roles
        </button>

        <p class="muted">
          A current role assignment does not establish
          that employee authentication is enabled.
        </p>

      </template>

      <template v-else-if="mode === 'permissions'">

        <h3>Effective Permissions</h3>

        <p>
          Effective permissions are calculated by
          the backend security resolver.
        </p>

        <div
          v-if="!permissions?.permissions?.length"
          class="empty"
        >
          No effective permissions are currently available.
        </div>

        <div
          v-for="permission in permissions?.permissions || []"
          :key="permission"
          class="role-row"
        >
          {{ permission }}
        </div>

      </template>

      <template v-else-if="mode === 'activity'">

        <h3>Administrative Activity</h3>

        <p>Showing up to 100 most recent employee audit records.</p>

        <div v-if="!activity.length" class="empty">
          No activity recorded.
        </div>

        <article
          v-for="event in activity"
          :key="event.id"
          class="role-row"
        >
          <div>
            <strong>{{ event.action }}</strong>

            <p>{{ event.reason }}</p>

            <p>
              Administrator #{{ event.administrator_id }}
              · {{ event.created_at }}
            </p>
          </div>
        </article>

      </template>

      <form v-else @submit.prevent="submitEmployee">

        <fieldset :disabled="saving || loading">

          <div
            v-if="['create', 'edit'].includes(mode)"
            class="form-grid"
          >
            <label>
              First name
              <input
                v-model="form.first_name"
                required
                maxlength="100"
              />
            </label>

            <label>
              Last name
              <input
                v-model="form.last_name"
                required
                maxlength="100"
              />
            </label>

            <label>
              Work email
              <input
                v-model="form.email"
                type="email"
                required
                :disabled="mode === 'edit'"
              />
            </label>

            <label>
              Employee reference
              <input
                v-model="form.employee_reference"
                placeholder="IV-EMP-0001"
                required
                maxlength="50"
                :disabled="mode === 'edit'"
              />
            </label>

            <label>
              Job title
              <input
                v-model="form.job_title"
                required
                maxlength="150"
              />
            </label>

            <label>
              Telephone number
              <input
                v-model="form.phone"
                type="tel"
                maxlength="30"
              />
            </label>

            <label>
              Department

              <select v-model="form.department_id">
                <option :value="null">
                  No department
                </option>

                <option
                  v-for="department in departments"
                  :key="department.id"
                  :value="department.id"
                >
                  {{ department.name }}
                </option>
              </select>
            </label>

            <label>
              Employment type

              <select v-model="form.employment_type">
                <option value="full_time">Full time</option>
                <option value="part_time">Part time</option>
                <option value="contractor">Contractor</option>
                <option value="temporary">Temporary</option>
                <option value="intern">Intern</option>
              </select>
            </label>

            <label>
              Start date
              <input
                v-model="form.start_date"
                type="date"
                required
              />
            </label>

            <label>
              End date (optional)
              <input
                v-model="form.end_date"
                type="date"
                :min="form.start_date"
              />
            </label>
          </div>

          <div v-else class="notice">
            <ShieldCheck :size="20" />

            <p>
              Confirm {{ mode }} for {{ selected?.name }}.
              Authentication tokens will be revoked.
              Existing employment records will be retained.
            </p>
          </div>

          <label>
            Administrative reason

            <textarea
              v-model="reason"
              rows="3"
              required
              minlength="5"
              maxlength="500"
            />
          </label>

          <label
            v-if="mode !== 'create'"
            class="check-label"
          >
            <input
              v-model="confirmed"
              type="checkbox"
              required
            />

            I confirm this administrative change.
          </label>

          <button type="submit" class="primary">
            {{ saving ? 'Processing...' : 'Confirm and Save' }}
          </button>

        </fieldset>

      </form>

    </section>

    <section class="panel">

      <form
        class="toolbar"
        @submit.prevent="loadEmployees(1)"
      >
        <input
          v-model="filters.search"
          placeholder="Search employees..."
          aria-label="Search employees"
        />

        <select
          v-model="filters.status"
          aria-label="Employee status"
        >
          <option value="">All statuses</option>
          <option value="invited">Invited</option>
          <option value="active">Active</option>
          <option value="suspended">Suspended</option>
          <option value="archived">Archived</option>
        </select>

        <button :disabled="loading || saving || !!mode">
          <Search :size="16" />
          Search
        </button>

        <button
          type="button"
          :disabled="loading || saving || !!mode"
          @click="loadEmployees(pagination.current_page)"
        >
          <RefreshCw :size="16" />
          Refresh
        </button>
      </form>

      <div v-if="loading" class="empty">
        Loading employees...
      </div>

      <div v-else-if="!employees.length" class="empty">
        <Users :size="36" />
        <h3>No employees found</h3>
        <p>Platform employees will appear here.</p>
      </div>

      <div v-else class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>Employee</th>
              <th>Reference</th>
              <th>Department</th>
              <th>Job title</th>
              <th>Roles</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="employee in employees"
              :key="employee.id"
            >
              <td>
                <strong>{{ employee.name }}</strong>
                <small>{{ employee.email }}</small>
              </td>

              <td>{{ employee.employee_reference }}</td>

              <td>{{ employee.department?.name || '—' }}</td>

              <td>{{ employee.job_title }}</td>

              <td>{{ employee.roles_count }}</td>

              <td>
                <span
                  class="status"
                  :class="employee.status"
                >
                  {{ employee.status }}
                </span>
              </td>

              <td>
                <div class="actions">

                  <button
                    :disabled="saving || loading"
                    @click="openPanel('view', employee)"
                  >
                    <Eye :size="14" />
                    View
                  </button>

                  <button
                    v-if="employee.status !== 'archived'"
                    :disabled="saving || loading"
                    @click="openPanel('edit', employee)"
                  >
                    <Pencil :size="14" />
                    Edit
                  </button>

                  <button
                    :disabled="saving || loading"
                    @click="openPanel('roles', employee)"
                  >
                    Roles
                  </button>

                  <button
                    :disabled="saving || loading"
                    @click="openPanel('permissions', employee)"
                  >
                    Permissions
                  </button>

                  <button
                    :disabled="saving || loading"
                    @click="openPanel('activity', employee)"
                  >
                    Activity
                  </button>

                  <button
                    v-if="['active', 'invited'].includes(employee.status)"
                    :disabled="saving || loading"
                    @click="openPanel('suspend', employee)"
                  >
                    Suspend
                  </button>

                  <button
                    v-if="employee.status !== 'archived'"
                    :disabled="saving || loading"
                    @click="openPanel('archive', employee)"
                  >
                    <Archive :size="14" />
                    Archive
                  </button>

                </div>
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
          :disabled="
            loading ||
            saving ||
            !!mode ||
            pagination.current_page <= 1
          "
          @click="loadEmployees(pagination.current_page - 1)"
        >
          Previous
        </button>

        <button
          :disabled="
            loading ||
            saving ||
            !!mode ||
            pagination.current_page >= pagination.last_page
          "
          @click="loadEmployees(pagination.current_page + 1)"
        >
          Next
        </button>
      </footer>

    </section>

  </section>
</template>

<style scoped>
.employee-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
  color: #172033;
  min-width: 0;
}

.panel {
  padding: 22px;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
}

.page-header,
.toolbar,
.actions,
.role-row {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.page-header,
.role-row {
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
  margin: 16px 0;
  font-size: 16px;
}

p,
small {
  color: #64748b;
  font-size: 12px;
  line-height: 1.6;
}

small {
  display: block;
  margin-top: 5px;
}

.summary {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.summary strong {
  font-size: 28px;
}

button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 9px 12px;
  background: #fff;
  border: 1px solid #dbe2ea;
  border-radius: 7px;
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
  margin: 14px 0;
  font-size: 13px;
  font-weight: 600;
}

.check-label {
  flex-direction: row;
  align-items: center;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px 20px;
}

fieldset {
  border: 0;
  padding: 0;
  margin: 0;
  min-width: 0;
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
}

th,
td {
  padding: 14px 10px;
  border-bottom: 1px solid #e2e8f0;
}

th {
  color: #64748b;
  background: #f8fafc;
  white-space: nowrap;
}

.actions {
  gap: 6px;
  min-width: 220px;
}

.status {
  padding: 5px 9px;
  border-radius: 5px;
  background: #f1f5f9;
  text-transform: capitalize;
}

.status.active {
  background: #dcfce7;
  color: #166534;
}

.status.invited {
  background: #fef3c7;
  color: #92400e;
}

.status.suspended,
.status.archived {
  background: #fee2e2;
  color: #991b1b;
}

.role-row {
  padding: 14px 0;
  border-bottom: 1px solid #e2e8f0;
  font-size: 13px;
}

.empty {
  padding: 45px 20px;
  text-align: center;
  color: #64748b;
}

.notice,
.error,
.success {
  padding: 15px;
  border-radius: 8px;
  font-size: 13px;
  line-height: 1.6;
}

.notice {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  background: #fffbeb;
  color: #92400e;
}

.error {
  background: #fef2f2;
  color: #991b1b;
}

.success {
  background: #f0fdf4;
  color: #166534;
}

.muted {
  color: #64748b;
}

@media (max-width: 1000px) {
  .summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 650px) {
  .summary,
  .form-grid,
  .details {
    grid-template-columns: 1fr;
  }

  .panel {
    padding: 16px;
  }
}
</style>