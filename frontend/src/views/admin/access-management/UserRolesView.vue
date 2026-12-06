<script setup>

import {
  ref,
  computed,
  watch,
  onBeforeUnmount,
} from 'vue'

import {
  useRoute,
} from 'vue-router'

import {
  ShieldCheck,
  ShieldOff,
  Plus,
  RefreshCw,
  ArrowLeft,
  AlertCircle,
  AlertTriangle,
  CheckCircle2,
  LoaderCircle,
  Search,
  Users,
  Clock,
  X,
} from 'lucide-vue-next'

import {
  accessUserApi,
} from '@/api/accessManagement'

/*
|--------------------------------------------------------------------------
| IVISION Employee Role Assignments
|--------------------------------------------------------------------------
*/

const route = useRoute()

const userId = computed(() =>
  Number(route.params.id)
)

const employee = ref(null)
const assignments = ref([])
const availableRoles = ref([])

const loading = ref(false)
const submitting = ref(false)

const error = ref('')
const success = ref('')
const modalError = ref('')

const search = ref('')
const statusFilter = ref('')

const modal = ref('')
const selectedRoleIds = ref([])
const selectedAssignment = ref(null)

const roleSearch = ref('')
const assignmentType = ref('permanent')
const expiresAt = ref('')
const reason = ref('')
const confirmed = ref(false)
const uncertainOutcome = ref(false)

let requestVersion = 0
let disposed = false

/*
|--------------------------------------------------------------------------
| Assignment Statistics
|--------------------------------------------------------------------------
*/

const statistics = computed(() => [

  {
    label: 'Total Assignments',
    value: assignments.value.length,
    icon: Users,
  },

  {
    label: 'Active Roles',
    value: assignments.value.filter(
      item => item.status === 'active'
    ).length,
    icon: ShieldCheck,
  },

  {
    label: 'Temporary Access',
    value: assignments.value.filter(
      item =>
        item.status === 'active' &&
        item.expires_at
    ).length,
    icon: Clock,
  },

  {
    label: 'Revoked Assignments',
    value: assignments.value.filter(
      item => item.status === 'revoked'
    ).length,
    icon: ShieldOff,
  },

])

/*
|--------------------------------------------------------------------------
| Filtering
|--------------------------------------------------------------------------
*/

const filteredAssignments = computed(() => {

  const query = search.value.trim().toLowerCase()

  return assignments.value.filter(item => {

    const matchesSearch = !query ||

      String(item.role?.name || '')
        .toLowerCase()
        .includes(query) ||

      String(item.role?.description || '')
        .toLowerCase()
        .includes(query)

    const matchesStatus = !statusFilter.value ||

      item.status === statusFilter.value

    return matchesSearch && matchesStatus

  })

})

const filteredAvailableRoles = computed(() => {

  const query = roleSearch.value.trim().toLowerCase()

  return availableRoles.value.filter(role =>

    !query ||

    String(role.name || '')
      .toLowerCase()
      .includes(query) ||

    String(role.description || '')
      .toLowerCase()
      .includes(query)

  )

})

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
*/

const canSubmit = computed(() => {

  if (
    submitting.value ||
    uncertainOutcome.value ||
    !confirmed.value ||
    reason.value.trim().length < 5 ||
    reason.value.trim().length > 500
  ) return false

  if (modal.value === 'assign') {

    if (
      selectedRoleIds.value.length < 1 ||
      selectedRoleIds.value.length > 50
    ) return false

    if (assignmentType.value === 'temporary') {

      const expiry = Date.parse(expiresAt.value)

      if (
        !Number.isFinite(expiry) ||
        expiry <= Date.now()
      ) return false

    }

    return true

  }

  return modal.value === 'revoke' &&
    Boolean(selectedAssignment.value?.id)

})

/*
|--------------------------------------------------------------------------
| Formatting
|--------------------------------------------------------------------------
*/

function formatDate(value) {

  if (!value) return 'Not recorded'

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {

    return 'Not recorded'

  }

  return new Intl.DateTimeFormat('en-GB', {

    dateStyle: 'medium',

    timeStyle: 'short',

  }).format(date)

}

function formatStatus(value) {

  return {

    active: 'Active',

    inactive: 'Inactive',

    expired: 'Expired',

    revoked: 'Revoked',

  }[value] || 'Unknown'

}

/*
|--------------------------------------------------------------------------
| Load Employee Access
|--------------------------------------------------------------------------
*/

async function loadAccess() {

  const version = ++requestVersion

  const id = userId.value

  loading.value = true
  error.value = ''

  employee.value = null
  assignments.value = []

  try {

    if (!Number.isSafeInteger(id) || id < 1) {

      throw new Error(
        'Invalid employee identifier.'
      )

    }

    const [
      employeeResponse,
      assignmentResponse,
    ] = await Promise.all([

      accessUserApi.show(id),

      accessUserApi.roles(id),

    ])

    if (
      disposed ||
      version !== requestVersion
    ) return

    if (
      !employeeResponse?.data ||
      !Array.isArray(assignmentResponse?.data)
    ) {

      throw new Error(
        'Invalid employee access response.'
      )

    }

    employee.value = employeeResponse.data

    assignments.value = assignmentResponse.data

  } catch (err) {

    if (
      disposed ||
      version !== requestVersion
    ) return

    error.value = err?.message ||

      'Unable to load employee access.'

  } finally {

    if (
      !disposed &&
      version === requestVersion
    ) {

      loading.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Open Assignment Modal
|--------------------------------------------------------------------------
*/

async function openAssign() {

  if (loading.value || submitting.value) return

  const id = userId.value

  resetModal()

  modal.value = 'assign'

  loading.value = true

  try {

    const response = await accessUserApi
      .availableRoles(id)

    if (
      disposed ||
      id !== userId.value ||
      modal.value !== 'assign'
    ) return

    if (!Array.isArray(response?.data)) {

      throw new Error(
        'Invalid available roles response.'
      )

    }

    availableRoles.value = response.data

  } catch (err) {

    if (
      disposed ||
      id !== userId.value
    ) return

    modalError.value = err?.message ||

      'Unable to retrieve available roles.'

  } finally {

    if (
      !disposed &&
      id === userId.value
    ) {

      loading.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Open Revocation Modal
|--------------------------------------------------------------------------
*/

function openRevoke(assignment) {

  if (
    submitting.value ||
    loading.value ||
    assignment.revoked_at
  ) return

  resetModal()

  selectedAssignment.value = {
    ...assignment,
  }

  modal.value = 'revoke'

}

function resetModal() {

  selectedRoleIds.value = []

  selectedAssignment.value = null

  availableRoles.value = []

  roleSearch.value = ''

  assignmentType.value = 'permanent'

  expiresAt.value = ''

  reason.value = ''

  confirmed.value = false

  modalError.value = ''

  uncertainOutcome.value = false

}

function closeModal() {

  if (submitting.value) return

  modal.value = ''

  resetModal()

}

/*
|--------------------------------------------------------------------------
| Submit Access Changes
|--------------------------------------------------------------------------
*/

async function submitAccessChange() {

  if (!canSubmit.value) return

  const id = userId.value

  const operation = modal.value

  submitting.value = true

  modalError.value = ''

  success.value = ''

  try {

    let response

    if (operation === 'assign') {

      response = await accessUserApi.assignRoles(

        id,

        {

          role_ids: [...selectedRoleIds.value],

          expires_at:

            assignmentType.value === 'temporary'

              ? new Date(expiresAt.value)
                  .toISOString()

              : null,

          reason: reason.value.trim(),

        }

      )

    } else {

      response = await accessUserApi.revokeRole(

        id,

        selectedAssignment.value.id,

        {

          reason: reason.value.trim(),

        }

      )

    }

    if (
      disposed ||
      id !== userId.value
    ) return

    if (!response?.data) {

      throw new Error(
        'The operation outcome could not be verified.'
      )

    }

    success.value =

      operation === 'assign'

        ? 'Employee roles assigned successfully.'

        : 'Employee role revoked successfully.'

    const revokedSessions = Number(
      response.data.revoked_sessions || 0
    )

    success.value +=

      ` ${revokedSessions} session(s) invalidated.`

    submitting.value = false

    closeModal()

    await loadAccess()

  } catch (err) {

    if (
      disposed ||
      id !== userId.value
    ) return

    const status = Number(err?.status)

    if (
      !Number.isFinite(status) ||
      status === 0 ||
      status >= 500
    ) {

      uncertainOutcome.value = true

      modalError.value =

        'The operation outcome could not be confirmed. Close this window and refresh the assignments before attempting another change.'

    } else {

      modalError.value = err?.message ||

        'Unable to update employee access.'

    }

  } finally {

    if (!disposed) {

      submitting.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Lifecycle
|--------------------------------------------------------------------------
*/

watch(
  userId,
  () => {

    modal.value = ''

    resetModal()

    success.value = ''

    loadAccess()

  },
  {
    immediate: true,
  }
)

onBeforeUnmount(() => {

  disposed = true

  requestVersion++

})

</script>

<template>

  <section class="roles-page">

    <!-- Page Heading -->

    <header class="page-heading">

      <div>

        <RouterLink
          to="/admin/access/users"
          class="back-link"
        >

          <ArrowLeft :size="16" />

          Employee Management

        </RouterLink>

        <h2>Employee Role Assignments</h2>

        <p>

          Manage assigned roles, temporary access
          and employee access history.

        </p>

      </div>

      <div class="actions">

        <button
          class="button secondary"
          :disabled="loading || submitting"
          @click="loadAccess"
        >

          <RefreshCw :size="17" />

          Refresh

        </button>

        <button
          class="button primary"
          :disabled="
            loading ||
            submitting ||
            !employee ||
            !['active', 'invited'].includes(employee.status)
          "
          @click="openAssign"
        >

          <Plus :size="17" />

          Assign Roles

        </button>

      </div>

    </header>

    <!-- Notifications -->

    <div
      v-if="error"
      class="notification error"
      role="alert"
    >

      <AlertCircle :size="20" />

      {{ error }}

    </div>

    <div
      v-if="success"
      class="notification success"
      role="status"
    >

      <CheckCircle2 :size="20" />

      {{ success }}

    </div>

    <!-- Employee Profile -->

    <article
      v-if="employee"
      class="employee-profile"
    >

      <div class="profile-icon">

        <Users :size="28" />

      </div>

      <div class="profile-information">

        <h3>{{ employee.name }}</h3>

        <p>{{ employee.email }}</p>

        <small>

          {{ employee.employee_reference }}

          ·

          {{ employee.job_title }}

        </small>

      </div>

      <span
        class="status-badge"
        :class="employee.status"
      >

        {{ employee.status }}

      </span>

    </article>

    <!-- Access Statistics -->

    <div class="statistics-grid">

      <article
        v-for="item in statistics"
        :key="item.label"
        class="statistic-card"
      >

        <div class="statistic-heading">

          <span>{{ item.label }}</span>

          <component
            :is="item.icon"
            :size="21"
          />

        </div>

        <strong>

          {{ loading || error ? '—' : item.value }}

        </strong>

      </article>

    </div>

    <!-- Access Navigation -->

    <nav class="access-navigation">

      <RouterLink
        :to="`/admin/access/users/${userId}/roles`"
      >
	<RouterLink
  :to="`/admin/access/users/${userId}`"
>

  Employee Details

</RouterLink>

        Assigned Roles

      </RouterLink>

      <RouterLink
        :to="`/admin/access/users/${userId}/permissions`"
      >

        Effective Permissions

      </RouterLink>

      <RouterLink
        :to="`/admin/access/users/${userId}/activity`"
      >

        Access History

      </RouterLink>

    </nav>

    <!-- Assignment Directory -->

    <article class="directory">

      <header class="directory-heading">

        <h3>Role Assignment Directory</h3>

        <p>

          Current and historical employee role assignments.

        </p>

      </header>

      <div class="filters">

        <div class="search-field">

          <Search :size="17" />

          <input
            v-model="search"
            type="search"
            aria-label="Search assigned roles"
            placeholder="Search assigned roles..."
          />

        </div>

        <select
          v-model="statusFilter"
          aria-label="Assignment status"
        >

          <option value="">All Statuses</option>

          <option value="active">Active</option>

          <option value="inactive">Inactive</option>

          <option value="expired">Expired</option>

          <option value="revoked">Revoked</option>

        </select>

      </div>

      <div
        v-if="loading"
        class="empty-state"
      >

        <LoaderCircle
          :size="30"
          class="spinning"
        />

        Loading employee roles...

      </div>

      <div
        v-else-if="error"
        class="empty-state"
      >

        Role assignments are unavailable.

      </div>

      <div
        v-else-if="!filteredAssignments.length"
        class="empty-state"
      >

        <ShieldCheck :size="34" />

        <h3>No matching role assignments</h3>

        <p>

          Assign an eligible role to grant employee access.

        </p>

      </div>

      <div
        v-else
        class="table-wrapper"
      >

        <table>

          <thead>

            <tr>

              <th>Role</th>

              <th>Status</th>

              <th>Assigned By</th>

              <th>Assigned At</th>

              <th>Expires At</th>

              <th>Revoked At</th>

              <th>Actions</th>

            </tr>

          </thead>

          <tbody>

            <tr
              v-for="assignment in filteredAssignments"
              :key="assignment.id"
            >

              <td>

                <strong>

                  {{ assignment.role?.name || 'Unavailable' }}

                </strong>

                <small class="role-description">

                  {{ assignment.role?.description }}

                </small>

              </td>

              <td>

                <span
                  class="status-badge"
                  :class="assignment.status"
                >

                  {{ formatStatus(assignment.status) }}

                </span>

              </td>

              <td>

                {{
                  assignment.assigned_by_name ||
                  'Unavailable'
                }}

              </td>

              <td>

                {{ formatDate(assignment.assigned_at) }}

              </td>

              <td>

                {{
                  assignment.expires_at

                    ? formatDate(assignment.expires_at)

                    : 'Permanent'
                }}

              </td>

              <td>

                {{
                  assignment.revoked_at

                    ? formatDate(assignment.revoked_at)

                    : 'Not revoked'
                }}

              </td>

              <td>

                <button
                  v-if="!assignment.revoked_at"
                  class="button danger-outline"
                  :disabled="submitting"
                  @click="openRevoke(assignment)"
                >

                  <ShieldOff :size="15" />

                  Revoke

                </button>

                <span v-else>—</span>

              </td>

            </tr>

          </tbody>

        </table>

      </div>

    </article>

    <!-- Security Notice -->

    <div class="security-notice">

      <ShieldCheck :size="24" />

      <div>

        <strong>Employee Access Security</strong>

        <p>

          Role assignment changes invalidate existing
          employee authentication sessions.

          All administrative changes require a reason
          and are retained in the access audit history.

        </p>

      </div>

    </div>

    <!-- Assignment and Revocation Modal -->

    <Teleport to="body">

      <div
        v-if="modal"
        class="modal-backdrop"
        @click.self="closeModal"
        @keydown.esc="closeModal"
      >

        <section
          class="modal"
          role="dialog"
          aria-modal="true"
          aria-labelledby="role-modal-title"
        >

          <header class="modal-heading">

            <h3 id="role-modal-title">

              {{
                modal === 'assign'

                  ? 'Assign Employee Roles'

                  : 'Revoke Employee Role'
              }}

            </h3>

            <button
              class="close-button"
              aria-label="Close dialog"
              :disabled="submitting"
              @click="closeModal"
            >

              <X :size="21" />

            </button>

          </header>

          <form @submit.prevent="submitAccessChange">

            <div class="modal-body">

              <div
                v-if="modalError"
                class="notification error"
                role="alert"
              >

                <AlertCircle :size="20" />

                {{ modalError }}

              </div>

              <template v-if="modal === 'assign'">

                <label class="field-label">

                  Available Roles

                </label>

                <input
                  v-model="roleSearch"
                  type="search"
                  aria-label="Search available roles"
                  placeholder="Search available roles..."
                />

                <div
                  v-if="loading"
                  class="empty-state"
                >

                  Loading available roles...

                </div>

                <div
                  v-else
                  class="role-options"
                >

                  <label
                    v-for="role in filteredAvailableRoles"
                    :key="role.id"
                    class="role-option"
                  >

                    <input
                      v-model="selectedRoleIds"
                      type="checkbox"
                      :value="role.id"
                      :disabled="
                        submitting ||
                        uncertainOutcome ||
                        (
                          selectedRoleIds.length >= 50 &&
                          !selectedRoleIds.includes(role.id)
                        )
                      "
                    />

                    <div>

                      <strong>{{ role.name }}</strong>

                      <p>{{ role.description }}</p>

                    </div>

                  </label>

                  <p v-if="!filteredAvailableRoles.length">

                    No eligible roles available.

                  </p>

                </div>

                <small>

                  {{ selectedRoleIds.length }} / 50 roles selected

                </small>

                <label for="assignment-type">

                  Assignment Type

                </label>

                <select
                  id="assignment-type"
                  v-model="assignmentType"
                  :disabled="submitting || uncertainOutcome"
                >

                  <option value="permanent">

                    Permanent Access

                  </option>

                  <option value="temporary">

                    Temporary Access

                  </option>

                </select>

                <template
                  v-if="assignmentType === 'temporary'"
                >

                  <label for="assignment-expiry">

                    Access Expiration

                  </label>

                  <input
                    id="assignment-expiry"
                    v-model="expiresAt"
                    type="datetime-local"
                    :disabled="submitting || uncertainOutcome"
                    required
                  />

                  <small>

                    Expiration uses your local time.

                  </small>

                </template>

              </template>

              <div
                v-else
                class="notification warning"
              >

                <AlertTriangle :size="23" />

                <div>

                  <strong>Confirm Role Revocation</strong>

                  <p>

                    Revoke the role

                    {{ selectedAssignment?.role?.name }}

                    from this employee.

                  </p>

                </div>

              </div>

              <label for="administrative-reason">

                Administrative Reason *

              </label>

              <textarea
                id="administrative-reason"
                v-model="reason"
                rows="4"
                minlength="5"
                maxlength="500"
                :disabled="submitting || uncertainOutcome"
                required
                placeholder="Explain the reason for this access change."
              ></textarea>

              <small>

                {{ reason.length }} / 500 characters

              </small>

              <label class="confirmation">

                <input
                  v-model="confirmed"
                  type="checkbox"
                  :disabled="submitting || uncertainOutcome"
                  required
                />

                <span>

                  I confirm this access change and understand
                  that existing employee sessions will be invalidated.

                </span>

              </label>

            </div>

            <footer class="modal-footer">

              <button
                type="button"
                class="button secondary"
                :disabled="submitting"
                @click="closeModal"
              >

                {{ uncertainOutcome ? 'Close' : 'Cancel' }}

              </button>

              <button
                type="submit"
                class="button"
                :class="
                  modal === 'assign'
                    ? 'primary'
                    : 'danger'
                "
                :disabled="!canSubmit || loading"
              >

                <LoaderCircle
                  v-if="submitting"
                  :size="17"
                  class="spinning"
                />

                {{
                  submitting

                    ? 'Processing...'

                    : modal === 'assign'

                      ? 'Confirm Assignment'

                      : 'Confirm Revocation'
                }}

              </button>

            </footer>

          </form>

        </section>

      </div>

    </Teleport>

  </section>

</template>

<style scoped>

.roles-page {
  display: flex;
  flex-direction: column;
  gap: 24px;
  min-width: 0;
  color: #172033;
}

.page-heading,
.actions,
.employee-profile,
.statistic-heading {
  display: flex;
  align-items: center;
  gap: 14px;
}

.page-heading,
.statistic-heading {
  justify-content: space-between;
}

.page-heading h2 {
  margin: 12px 0 8px;
  font-size: 25px;
}

.page-heading p,
.directory-heading p {
  margin: 0;
  font-size: 13px;
  color: #64748b;
  line-height: 1.7;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  color: #475569;
  font-size: 12px;
  text-decoration: none;
}

.button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 15px;
  border: 1px solid transparent;
  border-radius: 7px;
  font-family: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.primary {
  background: var(--platform-primary, #142033);
  color: #fff;
}

.secondary {
  background: #fff;
  border-color: #dce2e9;
  color: #334155;
}

.danger {
  background: #b91c1c;
  color: #fff;
}

.danger-outline {
  background: #fff;
  border-color: #fecaca;
  color: #b91c1c;
}

button:disabled {
  opacity: .5;
  cursor: not-allowed;
}

.employee-profile,
.statistic-card,
.directory {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.employee-profile {
  padding: 22px;
}

.profile-icon {
  display: grid;
  place-items: center;
  width: 60px;
  height: 60px;
  border-radius: 12px;
  background: #eef2f7;
  color: #334155;
  flex-shrink: 0;
}

.profile-information {
  flex: 1;
  min-width: 0;
  overflow-wrap: anywhere;
}

.profile-information h3 {
  margin: 0 0 6px;
  font-size: 18px;
}

.profile-information p,
.profile-information small {
  color: #64748b;
  font-size: 12px;
}

.profile-information p {
  margin: 0 0 6px;
}

.statistics-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.statistic-card {
  padding: 20px;
}

.statistic-heading {
  color: #64748b;
  font-size: 12px;
  font-weight: 600;
}

.statistic-card > strong {
  display: block;
  margin-top: 18px;
  font-size: 30px;
}

.access-navigation {
  display: flex;
  flex-wrap: wrap;
  gap: 20px;
  border-bottom: 1px solid #e2e8f0;
}

.access-navigation a {
  padding: 12px 4px;
  color: #64748b;
  font-size: 13px;
  font-weight: 600;
  text-decoration: none;
  border-bottom: 2px solid transparent;
}

.access-navigation a.router-link-active {
  color: #172033;
  border-bottom-color: var(--platform-primary, #142033);
}

.directory-heading {
  padding: 22px;
}

.directory-heading h3 {
  margin: 0 0 8px;
  font-size: 17px;
}

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  padding: 18px 22px;
  background: #f8fafc;
  border-block: 1px solid #e2e8f0;
}

.search-field {
  position: relative;
  flex: 1;
  min-width: 200px;
}

.search-field svg {
  position: absolute;
  left: 12px;
  top: 12px;
  color: #94a3b8;
}

input:not([type="checkbox"]),
select,
textarea {
  box-sizing: border-box;
  padding: 11px 12px;
  border: 1px solid #dce2e9;
  border-radius: 6px;
  background: #fff;
  color: #334155;
  font-family: inherit;
  font-size: 13px;
}

.search-field input {
  width: 100%;
  padding-left: 38px;
}

.table-wrapper {
  overflow-x: auto;
}

table {
  width: 100%;
  min-width: 1000px;
  border-collapse: collapse;
  text-align: left;
}

th {
  padding: 15px;
  background: #f8fafc;
  color: #64748b;
  font-size: 11px;
  font-weight: 650;
  white-space: nowrap;
}

td {
  padding: 17px 15px;
  border-top: 1px solid #eef2f7;
  color: #475569;
  font-size: 12px;
  vertical-align: middle;
}

td strong {
  color: #172033;
}

.role-description {
  display: block;
  max-width: 250px;
  margin-top: 6px;
  color: #64748b;
  line-height: 1.6;
}

.status-badge {
  display: inline-flex;
  padding: 6px 10px;
  border-radius: 5px;
  background: #f1f5f9;
  color: #64748b;
  font-size: 11px;
  font-weight: 600;
  text-transform: capitalize;
}

.status-badge.active {
  background: #ecfdf5;
  color: #047857;
}

.status-badge.revoked,
.status-badge.suspended {
  background: #fef2f2;
  color: #b91c1c;
}

.status-badge.expired,
.status-badge.invited {
  background: #fffbeb;
  color: #92400e;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: 45px 20px;
  color: #64748b;
  text-align: center;
  font-size: 13px;
}

.empty-state h3,
.empty-state p {
  margin: 0;
}

.notification,
.security-notice {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 16px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  font-size: 13px;
  line-height: 1.7;
}

.notification svg,
.security-notice svg {
  flex-shrink: 0;
}

.notification.error {
  background: #fef2f2;
  border-color: #fecaca;
  color: #b91c1c;
}

.notification.success {
  background: #ecfdf5;
  border-color: #a7f3d0;
  color: #047857;
}

.notification.warning {
  background: #fffbeb;
  border-color: #fde68a;
  color: #92400e;
}

.security-notice {
  background: #f8fafc;
  color: #475569;
}

.security-notice p {
  margin: 6px 0 0;
}

.modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  background: rgba(15, 23, 42, .55);
}

.modal {
  width: 100%;
  max-width: 650px;
  max-height: 90dvh;
  overflow-y: auto;
  border-radius: 12px;
  background: #fff;
  color: #172033;
  box-shadow: 0 20px 60px rgba(15, 23, 42, .2);
}

.modal-heading,
.modal-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 20px 24px;
}

.modal-heading {
  border-bottom: 1px solid #e2e8f0;
}

.modal-heading h3 {
  margin: 0;
  font-size: 18px;
}

.close-button {
  display: grid;
  place-items: center;
  padding: 6px;
  border: 0;
  background: transparent;
  color: #64748b;
  cursor: pointer;
}

.modal-body {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 24px;
}

.modal-body > label {
  font-size: 13px;
  font-weight: 600;
}

.modal-body small {
  color: #64748b;
  font-size: 11px;
}

.role-options {
  display: flex;
  flex-direction: column;
  gap: 8px;
  max-height: 240px;
  overflow-y: auto;
  padding: 10px;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
}

.role-option {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 13px;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  cursor: pointer;
}

.role-option strong {
  font-size: 13px;
}

.role-option p {
  margin: 5px 0 0;
  color: #64748b;
  font-size: 12px;
  line-height: 1.6;
}

input[type="checkbox"] {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
  accent-color: #142033;
}

.confirmation {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  line-height: 1.7;
}

textarea {
  resize: vertical;
}

.modal-footer {
  justify-content: flex-end;
  flex-wrap: wrap;
  background: #f8fafc;
  border-top: 1px solid #e2e8f0;
}

.spinning {
  animation: spin .8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

button:focus-visible,
input:focus-visible,
select:focus-visible,
textarea:focus-visible,
a:focus-visible {
  outline: 2px solid #2563eb;
  outline-offset: 3px;
}

@media (max-width: 1100px) {

  .statistics-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

}

@media (max-width: 768px) {

  .page-heading,
  .employee-profile {
    flex-wrap: wrap;
  }

  .actions {
    flex-wrap: wrap;
  }

  .modal-body,
  .modal-heading,
  .modal-footer {
    padding: 16px;
  }

}

@media (max-width: 420px) {

  .statistics-grid {
    grid-template-columns: 1fr;
  }

}

@media (prefers-reduced-motion: reduce) {

  .spinning {
    animation: none;
  }

}

</style>