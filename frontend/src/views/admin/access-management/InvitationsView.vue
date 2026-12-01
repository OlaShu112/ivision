<script setup>
import {
  ref,
  reactive,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import {
  Mail,
  MailPlus,
  ShieldCheck,
  Search,
  RefreshCw,
  Clock,
  UserCheck,
  CalendarX,
  ShieldOff,
  Send,
  Eye,
  X,
  AlertTriangle,
  CheckCircle,
  ChevronLeft,
  ChevronRight,
  LoaderCircle,
  Users,
} from 'lucide-vue-next'

import {
  accessInvitationApi,
  accessUserApi,
} from '@/api/accessManagement'

/*
|--------------------------------------------------------------------------
| IVISION Employee Invitation Management
|--------------------------------------------------------------------------
*/

const invitations = ref([])
const employees = ref([])

const loading = ref(false)
const employeeLoading = ref(false)
const saving = ref(false)

const error = ref('')
const success = ref('')
const formError = ref('')
const employeeError = ref('')

const search = ref('')
const status = ref('')
const employeeSearch = ref('')

const selectedInvitation = ref(null)
const modal = ref('')

let requestVersion = 0
let employeeRequestVersion = 0
let disposed = false

/*
|--------------------------------------------------------------------------
| Pagination
|--------------------------------------------------------------------------
*/

const pagination = reactive({

  current_page: 1,

  last_page: 1,

  per_page: 25,

  total: 0,

})

const employeePagination = reactive({

  current_page: 1,

  last_page: 1,

})

/*
|--------------------------------------------------------------------------
| Invitation Statistics
|--------------------------------------------------------------------------
*/

const statistics = ref(null)

const configuration = ref({

  expiry_hours: 48,

  resend_cooldown_minutes: 5,

  delivery_enabled: false,

})

const statisticCards = computed(() => [

  {
    label: 'Total Invitations',
    value: statistics.value?.total,
    icon: Mail,
    colour: 'blue',
  },

  {
    label: 'Pending Invitations',
    value: statistics.value?.pending,
    icon: Clock,
    colour: 'amber',
  },

  {
    label: 'Accepted Invitations',
    value: statistics.value?.accepted,
    icon: UserCheck,
    colour: 'green',
  },

  {
    label: 'Expired Invitations',
    value: statistics.value?.expired,
    icon: CalendarX,
    colour: 'neutral',
  },

  {
    label: 'Revoked Invitations',
    value: statistics.value?.revoked,
    icon: ShieldOff,
    colour: 'red',
  },

  {
    label: 'Awaiting Delivery',
    value: statistics.value?.awaiting_delivery,
    icon: Send,
    colour: 'purple',
  },

])

/*
|--------------------------------------------------------------------------
| Invitation Form
|--------------------------------------------------------------------------
*/

const form = reactive({

  user_id: '',

  reason: '',

  confirmed: false,

})

const selectedEmployee = ref(null)

const canSubmit = computed(() => {

  if (saving.value || !form.confirmed) {

    return false

  }

  if (modal.value === 'create') {

    return (

      Number.isSafeInteger(Number(form.user_id))

      && Number(form.user_id) > 0

      && selectedEmployee.value !== null

      && form.reason.trim().length >= 5

      && form.reason.trim().length <= 500

    )

  }

  if (modal.value === 'revoke') {

    return (

      selectedInvitation.value !== null

      && form.reason.trim().length >= 5

      && form.reason.trim().length <= 500

    )

  }

  if (modal.value === 'resend') {

    return selectedInvitation.value !== null

  }

  return false

})

/*
|--------------------------------------------------------------------------
| Load Invitation Register
|--------------------------------------------------------------------------
*/

async function loadInvitations(
  page = pagination.current_page
) {

  const version = ++requestVersion

  loading.value = true
  error.value = ''

  try {

    const response = await accessInvitationApi.index({

      search: search.value.trim() || undefined,

      status: status.value || undefined,

      page,

      per_page: pagination.per_page,

    })

    if (version !== requestVersion || disposed) {

      return false

    }

    if (
      !Array.isArray(response?.data)
      || !response?.meta
      || !response?.statistics
    ) {

      throw new Error(
        'The invitation API returned an invalid response.'
      )

    }

    invitations.value = response.data

    Object.assign(
      pagination,
      response.meta
    )

    statistics.value = response.statistics

    if (response.configuration) {

      configuration.value = {
        ...configuration.value,
        ...response.configuration,
      }

    }

    if (
      pagination.current_page >
      pagination.last_page
    ) {

      return await loadInvitations(
        Math.max(1, pagination.last_page)
      )

    }

    return true

  } catch (exception) {

    if (version !== requestVersion || disposed) {

      return false

    }

    invitations.value = []
    statistics.value = null

    error.value =
      exception?.message ||
      'Unable to retrieve employee invitations.'

    return false

  } finally {

    if (version === requestVersion && !disposed) {

      loading.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Load Employees Awaiting Onboarding
|--------------------------------------------------------------------------
*/

async function loadEmployees(page = 1) {

  const version = ++employeeRequestVersion

  employeeLoading.value = true
  employeeError.value = ''

  try {

    const response = await accessUserApi.index({

      search: employeeSearch.value.trim() || undefined,

      status: 'invited',

      page,

      per_page: 25,

    })

    if (
      version !== employeeRequestVersion
      || disposed
      || modal.value !== 'create'
    ) {

      return

    }

    if (
      !Array.isArray(response?.data)
      || !response?.meta
    ) {

      throw new Error(
        'The employee API returned an invalid response.'
      )

    }

    employees.value = response.data.filter(

      employee => employee.status === 'invited'

    )

    employeePagination.current_page =
      response.meta.current_page

    employeePagination.last_page =
      response.meta.last_page

  } catch (exception) {

    if (
      version !== employeeRequestVersion
      || disposed
    ) {

      return

    }

    employees.value = []

    employeeError.value =
      exception?.message ||
      'Unable to retrieve eligible employees.'

  } finally {

    if (
      version === employeeRequestVersion
      && !disposed
    ) {

      employeeLoading.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Employee Selection
|--------------------------------------------------------------------------
*/

function selectEmployee(employee) {

  selectedEmployee.value = employee

  form.user_id = employee.id

  form.confirmed = false

}

function clearEmployee() {

  selectedEmployee.value = null

  form.user_id = ''

  form.confirmed = false

}

/*
|--------------------------------------------------------------------------
| Search and Filters
|--------------------------------------------------------------------------
*/

function submitSearch() {

  success.value = ''

  loadInvitations(1)

}

function resetFilters() {

  search.value = ''

  status.value = ''

  success.value = ''

  loadInvitations(1)

}

function changePage(page) {

  if (
    loading.value
    || saving.value
    || page < 1
    || page > pagination.last_page
  ) {

    return

  }

  loadInvitations(page)

}

/*
|--------------------------------------------------------------------------
| Modal Management
|--------------------------------------------------------------------------
*/

function resetForm() {

  form.user_id = ''

  form.reason = ''

  form.confirmed = false

  selectedEmployee.value = null

  formError.value = ''

}

function openCreate() {

  if (saving.value) return

  resetForm()

  selectedInvitation.value = null

  employeeSearch.value = ''

  employees.value = []

  employeeError.value = ''

  modal.value = 'create'

  loadEmployees(1)

}

function openDetails(invitation) {

  if (saving.value) return

  resetForm()

  selectedInvitation.value = invitation

  modal.value = 'details'

}

function canManage(invitation) {

  return [

    'pending',

    'expired',

  ].includes(invitation?.status)

}

function openResend(invitation) {

  if (
    saving.value
    || !canManage(invitation)
  ) {

    return

  }

  resetForm()

  selectedInvitation.value = invitation

  modal.value = 'resend'

}

function openRevoke(invitation) {

  if (
    saving.value
    || !canManage(invitation)
  ) {

    return

  }

  resetForm()

  selectedInvitation.value = invitation

  modal.value = 'revoke'

}

function closeModal() {

  if (saving.value) return

  employeeRequestVersion++

  employeeLoading.value = false

  modal.value = ''

  selectedInvitation.value = null

  resetForm()

}

/*
|--------------------------------------------------------------------------
| Submit Administrative Action
|--------------------------------------------------------------------------
*/

async function submitAction() {

  if (!canSubmit.value) return

  saving.value = true

  formError.value = ''

  success.value = ''

  error.value = ''

  const action = modal.value

  try {

    let response

    if (action === 'create') {

      response = await accessInvitationApi.create({

        user_id: Number(form.user_id),

        reason: form.reason.trim(),

        confirmed: true,

      })

    } else if (action === 'resend') {

      response = await accessInvitationApi.resend(

        selectedInvitation.value.id

      )

    } else if (action === 'revoke') {

      response = await accessInvitationApi.revoke(

        selectedInvitation.value.id,

        {

          reason: form.reason.trim(),

          confirmed: true,

        }

      )

    } else {

      throw new Error(
        'Unsupported invitation action.'
      )

    }

    if (disposed) return

    if (!response?.data?.id) {

      throw new Error(
        'The operation returned an unexpected response. Refresh the register before retrying.'
      )

    }

    success.value =

      response.message ||

      'Invitation updated successfully.'

    saving.value = false

    closeModal()

    if (action === 'create') {

      search.value = ''

      status.value = ''

    }

    const refreshed = await loadInvitations(

      action === 'create'
        ? 1
        : pagination.current_page

    )

    if (!refreshed && !disposed) {

      success.value +=
        ' The operation completed, but the register could not be refreshed.'

    }

  } catch (exception) {

    if (disposed) return

    const message =

      exception?.message ||

      'Unable to complete the invitation operation.'

    if (

      exception?.status === 0

      || exception?.status >= 500

      || !exception?.status

    ) {

      saving.value = false

      closeModal()

      await loadInvitations()

      error.value =

        message +

        ' The operation outcome could not be confirmed. Review the invitation register before retrying.'

    } else if (exception?.status === 409) {

      saving.value = false

      closeModal()

      await loadInvitations()

      error.value = message

    } else {

      formError.value = message

    }

  } finally {

    if (!disposed) {

      saving.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Formatting
|--------------------------------------------------------------------------
*/

function formatDate(value) {

  if (!value) return '—'

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {

    return '—'

  }

  return new Intl.DateTimeFormat('en-GB', {

    dateStyle: 'medium',

    timeStyle: 'short',

    timeZone: 'Europe/London',

  }).format(date)

}

function formatNumber(value) {

  if (
    value === undefined
    || value === null
  ) {

    return '—'

  }

  return new Intl.NumberFormat(
    'en-GB'
  ).format(value)

}

function statusLabel(value) {

  const labels = {

    pending: 'Pending',

    accepted: 'Accepted',

    expired: 'Expired',

    revoked: 'Revoked',

  }

  return labels[value] || 'Unknown'

}

function statusColour(value) {

  switch (value) {

    case 'pending':
      return 'amber'

    case 'accepted':
      return 'green'

    case 'revoked':
      return 'red'

    default:
      return 'neutral'

  }

}

function employeeName(invitation) {

  return (

    invitation?.employee?.name

    || `Employee #${invitation?.user_id}`

  )

}

/*
|--------------------------------------------------------------------------
| Modal Titles
|--------------------------------------------------------------------------
*/

const modalTitle = computed(() => {

  switch (modal.value) {

    case 'create':
      return 'Create Employee Invitation'

    case 'details':
      return 'Invitation Details'

    case 'resend':
      return 'Resend Employee Invitation'

    case 'revoke':
      return 'Revoke Employee Invitation'

    default:
      return ''

  }

})

/*
|--------------------------------------------------------------------------
| Lifecycle
|--------------------------------------------------------------------------
*/

onMounted(() => {

  loadInvitations(1)

})

onBeforeUnmount(() => {

  disposed = true

  requestVersion++

  employeeRequestVersion++

})
</script>

<template>

  <section class="invitations-page">

    <!-- Page Header -->

    <header class="panel page-header">

      <div>

        <div class="eyebrow">

          <ShieldCheck :size="15" />

          IVISION SECURITY

        </div>

        <h2>Employee Invitations</h2>

        <p>
          Manage employee invitations, onboarding
          and administrative access requests.
        </p>

      </div>

      <div class="header-actions">

        <button
          type="button"
          class="button secondary"
          :disabled="loading || saving"
          @click="loadInvitations()"
        >

          <RefreshCw
            :size="16"
            :class="{ spinning: loading }"
          />

          Refresh

        </button>

        <button
          type="button"
          class="button primary"
          :disabled="saving"
          @click="openCreate"
        >

          <MailPlus :size="17" />

          Create Invitation

        </button>

      </div>

    </header>

    <!-- Success Message -->

    <div
      v-if="success"
      class="message success-message"
      role="status"
    >

      <CheckCircle :size="20" />

      <span>{{ success }}</span>

      <button
        type="button"
        class="icon-button"
        aria-label="Dismiss message"
        @click="success = ''"
      >

        <X :size="17" />

      </button>

    </div>

    <!-- Error Message -->

    <div
      v-if="error"
      class="message error-message"
      role="alert"
    >

      <AlertTriangle :size="20" />

      <span>{{ error }}</span>

      <button
        type="button"
        class="button secondary small"
        @click="loadInvitations()"
      >

        Retry

      </button>

    </div>

    <!-- Statistics -->

    <div class="statistics-grid">

      <article
        v-for="item in statisticCards"
        :key="item.label"
        class="panel statistic-card"
      >

        <div class="statistic-heading">

          <span>{{ item.label }}</span>

          <div
            class="statistic-icon"
            :class="item.colour"
          >

            <component
              :is="item.icon"
              :size="20"
            />

          </div>

        </div>

        <strong class="statistic-value">

          {{ formatNumber(item.value) }}

        </strong>

      </article>

    </div>

    <!-- Invitation Register -->

    <section class="panel register-panel">

      <div class="section-heading">

        <div>

          <h3>Employee Invitation Register</h3>

          <p>
            View and manage employee onboarding invitations.
          </p>

        </div>

        <Mail :size="23" />

      </div>

      <!-- Filters -->

      <form
        class="filters"
        @submit.prevent="submitSearch"
      >

        <div class="field">

          <label for="invitation-search">

            Search Invitations

          </label>

          <div class="search-input">

            <Search :size="17" />

            <input
              id="invitation-search"
              v-model="search"
              type="search"
              maxlength="150"
              placeholder="Employee name or email..."
            />

          </div>

        </div>

        <div class="field">

          <label for="invitation-status">

            Invitation Status

          </label>

          <select
            id="invitation-status"
            v-model="status"
          >

            <option value="">

              All Statuses

            </option>

            <option value="pending">

              Pending

            </option>

            <option value="accepted">

              Accepted

            </option>

            <option value="expired">

              Expired

            </option>

            <option value="revoked">

              Revoked

            </option>

          </select>

        </div>

        <button
          type="submit"
          class="button primary"
          :disabled="loading || saving"
        >

          <Search :size="15" />

          Search

        </button>

        <button
          type="button"
          class="button secondary"
          :disabled="loading || saving"
          @click="resetFilters"
        >

          Reset

        </button>

      </form>

      <!-- Loading -->

      <div
        v-if="loading"
        class="empty-state"
        role="status"
      >

        <LoaderCircle
          :size="32"
          class="spinning"
        />

        <h3>Loading invitations</h3>

        <p>
          Retrieving employee invitation records.
        </p>

      </div>

      <!-- Empty State -->

      <div
        v-else-if="!invitations.length && !error"
        class="empty-state"
      >

        <div class="empty-icon">

          <Mail :size="32" />

        </div>

        <h3>No invitations found</h3>

        <p>
          Create an employee invitation or change
          your search filters.
        </p>

        <button
          type="button"
          class="button primary"
          @click="openCreate"
        >

          <MailPlus :size="16" />

          Create Invitation

        </button>

      </div>

      <!-- Invitation Table -->

      <div
        v-else-if="invitations.length"
        class="table-wrapper"
      >

        <table>

          <thead>

            <tr>

              <th>Employee</th>

              <th>Status</th>

              <th>Delivery</th>

              <th>Invited By</th>

              <th>Created</th>

              <th>Expires</th>

              <th>Actions</th>

            </tr>

          </thead>

          <tbody>

            <tr
              v-for="invitation in invitations"
              :key="invitation.id"
            >

              <td>

                <div class="employee-cell">

                  <div class="employee-avatar">

                    {{
                      employeeName(invitation)
                        .charAt(0)
                        .toUpperCase()
                    }}

                  </div>

                  <div>

                    <strong>

                      {{ employeeName(invitation) }}

                    </strong>

                    <span class="muted">

                      {{ invitation.email }}

                    </span>

                  </div>

                </div>

              </td>

              <td>

                <span
                  class="badge"
                  :class="
                    statusColour(invitation.status)
                  "
                >

                  {{ statusLabel(invitation.status) }}

                </span>

              </td>

              <td>

                <span
                  class="badge"
                  :class="
                    invitation.sent_at
                      ? 'green'
                      : 'neutral'
                  "
                >

                  {{
                    invitation.sent_at
                      ? 'Submitted'
                      : 'Not confirmed'
                  }}

                </span>

              </td>

              <td>

                {{
                  invitation.inviter?.name
                  || `Administrator #${invitation.invited_by}`
                }}

              </td>

              <td>

                {{ formatDate(invitation.created_at) }}

              </td>

              <td>

                {{ formatDate(invitation.expires_at) }}

              </td>

              <td>

                <div class="table-actions">

                  <button
                    type="button"
                    class="icon-button"
                    title="View invitation"
                    aria-label="View invitation"
                    :disabled="saving"
                    @click="openDetails(invitation)"
                  >

                    <Eye :size="17" />

                  </button>

                  <button
                    v-if="canManage(invitation)"
                    type="button"
                    class="icon-button"
                    title="Resend invitation"
                    aria-label="Resend invitation"
                    :disabled="saving"
                    @click="openResend(invitation)"
                  >

                    <RefreshCw :size="16" />

                  </button>

                  <button
                    v-if="canManage(invitation)"
                    type="button"
                    class="icon-button danger-icon"
                    title="Revoke invitation"
                    aria-label="Revoke invitation"
                    :disabled="saving"
                    @click="openRevoke(invitation)"
                  >

                    <ShieldOff :size="17" />

                  </button>

                </div>

              </td>

            </tr>

          </tbody>

        </table>

      </div>

      <!-- Pagination -->

      <footer
        v-if="!loading && !error"
        class="pagination"
      >

        <span>

          {{ pagination.total }} invitation records

        </span>

        <div class="pagination-actions">

          <button
            type="button"
            class="icon-button"
            aria-label="Previous page"
            :disabled="
              pagination.current_page <= 1
              || saving
            "
            @click="
              changePage(
                pagination.current_page - 1
              )
            "
          >

            <ChevronLeft :size="18" />

          </button>

          <span>

            Page {{ pagination.current_page }}

            of {{ pagination.last_page }}

          </span>

          <button
            type="button"
            class="icon-button"
            aria-label="Next page"
            :disabled="
              pagination.current_page >=
                pagination.last_page
              || saving
            "
            @click="
              changePage(
                pagination.current_page + 1
              )
            "
          >

            <ChevronRight :size="18" />

          </button>

        </div>

      </footer>

    </section>

    <!-- Invitation Configuration -->

    <section class="panel configuration-panel">

      <div class="section-heading">

        <div>

          <h3>Invitation Configuration</h3>

          <p>
            Current employee onboarding settings.
          </p>

        </div>

        <ShieldCheck :size="23" />

      </div>

      <div class="configuration-grid">

        <div class="configuration-item">

          <span>Invitation Validity</span>

          <strong>

            {{ configuration.expiry_hours }} hours

          </strong>

        </div>

        <div class="configuration-item">

          <span>Resend Interval</span>

          <strong>

            {{ configuration.resend_cooldown_minutes }}

            minutes

          </strong>

        </div>

        <div class="configuration-item">

          <span>Email Delivery Configuration</span>

          <strong
            :class="
              configuration.delivery_enabled
                ? 'text-green'
                : 'text-muted'
            "
          >

            {{
              configuration.delivery_enabled
                ? 'Enabled'
                : 'Not enabled'
            }}

          </strong>

        </div>

        <div class="configuration-item">

          <span>Token Storage</span>

          <strong>Hashed Tokens</strong>

        </div>

      </div>

    </section>

    <!-- Invitation Modals -->

    <Teleport to="body">

      <div
        v-if="modal"
        class="modal-overlay"
        @click.self="closeModal"
        @keydown.esc="closeModal"
      >

        <section
          class="modal"
          role="dialog"
          aria-modal="true"
          aria-labelledby="invitation-modal-title"
        >

          <header class="modal-header">

            <div>

              <div class="eyebrow">

                IVISION SECURITY

              </div>

              <h3 id="invitation-modal-title">

                {{ modalTitle }}

              </h3>

            </div>

            <button
              type="button"
              class="icon-button"
              aria-label="Close dialog"
              :disabled="saving"
              @click="closeModal"
            >

              <X :size="21" />

            </button>

          </header>

          <div class="modal-body">

            <!-- Modal Error -->

            <div
              v-if="formError"
              class="message error-message"
              role="alert"
            >

              <AlertTriangle :size="19" />

              <span>{{ formError }}</span>

            </div>

            <!-- Create Invitation -->

            <template v-if="modal === 'create'">

              <p class="modal-description">

                Select an existing employee awaiting
                onboarding and register an invitation.

              </p>

              <div
                v-if="selectedEmployee"
                class="selected-employee"
              >

                <div>

                  <strong>

                    {{ selectedEmployee.name }}

                  </strong>

                  <span class="muted">

                    {{ selectedEmployee.email }}

                  </span>

                  <span class="muted">

                    {{
                      selectedEmployee.employee_reference
                    }}

                  </span>

                </div>

                <button
                  type="button"
                  class="button secondary small"
                  :disabled="saving"
                  @click="clearEmployee"
                >

                  Change

                </button>

              </div>

              <template v-else>

                <form
                  class="employee-search"
                  @submit.prevent="loadEmployees(1)"
                >

                  <div class="search-input">

                    <Search :size="17" />

                    <input
                      v-model="employeeSearch"
                      aria-label="Search employees"
                      maxlength="150"
                      placeholder="Search employee..."
                    />

                  </div>

                  <button
                    type="submit"
                    class="button secondary"
                    :disabled="employeeLoading"
                  >

                    Search

                  </button>

                </form>

                <div
                  v-if="employeeError"
                  class="message error-message"
                >

                  {{ employeeError }}

                </div>

                <div
                  v-if="employeeLoading"
                  class="employee-empty"
                >

                  <LoaderCircle
                    :size="24"
                    class="spinning"
                  />

                  <p>Loading employees...</p>

                </div>

                <div
                  v-else-if="
                    !employees.length
                    && !employeeError
                  "
                  class="employee-empty"
                >

                  <Users :size="27" />

                  <p>

                    No employees awaiting onboarding
                    were found.

                  </p>

                  <RouterLink
                    :to="{ name: 'admin.access.users' }"
                    class="button secondary"
                    @click="closeModal"
                  >

                    Open User Management

                  </RouterLink>

                </div>

                <div
                  v-else
                  class="employee-list"
                >

                  <button
                    v-for="employee in employees"
                    :key="employee.id"
                    type="button"
                    class="employee-option"
                    @click="selectEmployee(employee)"
                  >

                    <div class="employee-avatar">

                      {{
                        (employee.name || 'E')
                          .charAt(0)
                          .toUpperCase()
                      }}

                    </div>

                    <div class="employee-option-text">

                      <strong>

                        {{ employee.name }}

                      </strong>

                      <span class="muted">

                        {{ employee.email }}

                      </span>

                      <span class="muted">

                        {{
                          employee.department?.name
                          || 'No department assigned'
                        }}

                      </span>

                    </div>

                    <ChevronRight :size="18" />

                  </button>

                </div>

                <div class="pagination employee-pagination">

                  <button
                    type="button"
                    class="button secondary small"
                    :disabled="
                      employeeLoading
                      || employeePagination.current_page <= 1
                    "
                    @click="
                      loadEmployees(
                        employeePagination.current_page - 1
                      )
                    "
                  >

                    Previous

                  </button>

                  <span>

                    Page

                    {{ employeePagination.current_page }}

                    of

                    {{ employeePagination.last_page }}

                  </span>

                  <button
                    type="button"
                    class="button secondary small"
                    :disabled="
                      employeeLoading
                      || employeePagination.current_page >=
                        employeePagination.last_page
                    "
                    @click="
                      loadEmployees(
                        employeePagination.current_page + 1
                      )
                    "
                  >

                    Next

                  </button>

                </div>

              </template>

            </template>

            <!-- Invitation Details -->

            <template
              v-if="
                modal === 'details'
                && selectedInvitation
              "
            >

              <div class="details-grid">

                <div class="detail-item">

                  <span>Invitation ID</span>

                  <strong>

                    #{{ selectedInvitation.id }}

                  </strong>

                </div>

                <div class="detail-item">

                  <span>Employee</span>

                  <strong>

                    {{ employeeName(selectedInvitation) }}

                  </strong>

                </div>

                <div class="detail-item">

                  <span>Email Address</span>

                  <strong>

                    {{ selectedInvitation.email }}

                  </strong>

                </div>

                <div class="detail-item">

                  <span>Status</span>

                  <span
                    class="badge"
                    :class="
                      statusColour(
                        selectedInvitation.status
                      )
                    "
                  >

                    {{
                      statusLabel(
                        selectedInvitation.status
                      )
                    }}

                  </span>

                </div>

                <div class="detail-item">

                  <span>Invited By</span>

                  <strong>

                    {{
                      selectedInvitation.inviter?.name

                      || `Administrator #${selectedInvitation.invited_by}`
                    }}

                  </strong>

                </div>

                <div class="detail-item">

                  <span>Created At</span>

                  <strong>

                    {{
                      formatDate(
                        selectedInvitation.created_at
                      )
                    }}

                  </strong>

                </div>

                <div class="detail-item">

                  <span>Email Submitted At</span>

                  <strong>

                    {{
                      formatDate(
                        selectedInvitation.sent_at
                      )
                    }}

                  </strong>

                </div>

                <div class="detail-item">

                  <span>Expires At</span>

                  <strong>

                    {{
                      formatDate(
                        selectedInvitation.expires_at
                      )
                    }}

                  </strong>

                </div>

                <div class="detail-item">

                  <span>Accepted At</span>

                  <strong>

                    {{
                      formatDate(
                        selectedInvitation.accepted_at
                      )
                    }}

                  </strong>

                </div>

                <div class="detail-item">

                  <span>Revoked At</span>

                  <strong>

                    {{
                      formatDate(
                        selectedInvitation.revoked_at
                      )
                    }}

                  </strong>

                </div>

                <div
                  v-if="selectedInvitation.revoked_by"
                  class="detail-item"
                >

                  <span>Revoked By</span>

                  <strong>

                    {{
                      selectedInvitation.revoker?.name

                      || `Administrator #${selectedInvitation.revoked_by}`
                    }}

                  </strong>

                </div>

                <div
                  v-if="
                    selectedInvitation.revocation_reason
                  "
                  class="detail-item full-width"
                >

                  <span>Revocation Reason</span>

                  <strong>

                    {{
                      selectedInvitation.revocation_reason
                    }}

                  </strong>

                </div>

              </div>

            </template>

            <!-- Resend Confirmation -->

            <template
              v-if="
                modal === 'resend'
                && selectedInvitation
              "
            >

              <div class="action-notice">

                <RefreshCw :size="23" />

                <div>

                  <strong>

                    Generate a new invitation link

                  </strong>

                  <p>

                    The previous invitation link will
                    become invalid. The invitation expiry
                    will be renewed.

                  </p>

                </div>

              </div>

              <div class="detail-item">

                <span>Recipient</span>

                <strong>

                  {{ selectedInvitation.email }}

                </strong>

              </div>

            </template>

            <!-- Revoke Confirmation -->

            <template
              v-if="
                modal === 'revoke'
                && selectedInvitation
              "
            >

              <div class="action-notice danger-notice">

                <ShieldOff :size="24" />

                <div>

                  <strong>

                    Revoke employee invitation

                  </strong>

                  <p>

                    The existing invitation link will
                    become invalid. The employee record
                    and invitation history will be retained.

                  </p>

                </div>

              </div>

              <div class="detail-item">

                <span>Recipient</span>

                <strong>

                  {{ selectedInvitation.email }}

                </strong>

              </div>

            </template>

            <!-- Administrative Reason -->

            <div
              v-if="
                modal === 'create'
                || modal === 'revoke'
              "
              class="field reason-field"
            >

              <label for="invitation-reason">

                Administrative Reason *

              </label>

              <textarea
                id="invitation-reason"
                v-model="form.reason"
                rows="4"
                maxlength="500"
                :disabled="saving"
                placeholder="Enter the reason for this action..."
              />

              <span class="character-count">

                {{ form.reason.length }}/500 characters

              </span>

            </div>

            <!-- Confirmation Checkbox -->

            <label
              v-if="modal !== 'details'"
              class="confirmation-checkbox"
            >

              <input
                v-model="form.confirmed"
                type="checkbox"
                :disabled="saving"
              />

              <span>

                I confirm this administrative action.

              </span>

            </label>

          </div>

          <!-- Modal Footer -->

          <footer class="modal-footer">

            <button
              type="button"
              class="button secondary"
              :disabled="saving"
              @click="closeModal"
            >

              {{
                modal === 'details'
                  ? 'Close'
                  : 'Cancel'
              }}

            </button>

            <template
              v-if="
                modal === 'details'
                && canManage(selectedInvitation)
              "
            >

              <button
                type="button"
                class="button secondary"
                @click="openResend(selectedInvitation)"
              >

                <RefreshCw :size="15" />

                Resend

              </button>

              <button
                type="button"
                class="button danger"
                @click="openRevoke(selectedInvitation)"
              >

                Revoke

              </button>

            </template>

            <button
              v-if="modal !== 'details'"
              type="button"
              class="button"
              :class="
                modal === 'revoke'
                  ? 'danger'
                  : 'primary'
              "
              :disabled="!canSubmit"
              @click="submitAction"
            >

              <LoaderCircle
                v-if="saving"
                :size="16"
                class="spinning"
              />

              <template v-if="saving">

                Processing...

              </template>

              <template v-else-if="modal === 'create'">

                Create Invitation

              </template>

              <template v-else-if="modal === 'resend'">

                Resend Invitation

              </template>

              <template v-else>

                Revoke Invitation

              </template>

            </button>

          </footer>

        </section>

      </div>

    </Teleport>

  </section>

</template>

<style scoped>
.invitations-page {
  display: flex;
  flex-direction: column;
  gap: 22px;
  min-width: 0;
  color: #172033;
}

.panel {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 24px;
  min-width: 0;
}

.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 20px;
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 7px;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.5px;
  color: #64748b;
}

h2 {
  font-size: 26px;
  font-weight: 700;
  letter-spacing: -0.6px;
  margin: 10px 0;
}

h3 {
  font-size: 16px;
  font-weight: 650;
  margin: 0 0 6px;
}

p {
  margin: 5px 0;
  font-size: 13px;
  line-height: 1.6;
  color: #64748b;
}

.header-actions,
.table-actions,
.pagination-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 9px;
}

.button {
  display: inline-flex;
  justify-content: center;
  align-items: center;
  gap: 8px;
  padding: 11px 15px;
  border-radius: 7px;
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  text-decoration: none;
  white-space: nowrap;
}

.button.primary {
  background: #111827;
  border: 1px solid #111827;
  color: #ffffff;
}

.button.secondary {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #334155;
}

.button.secondary:hover {
  background: #f8fafc;
}

.button.danger {
  background: #b91c1c;
  border: 1px solid #b91c1c;
  color: #ffffff;
}

.button.small {
  padding: 7px 10px;
  font-size: 11px;
}

.button:disabled,
.icon-button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.icon-button {
  display: inline-flex;
  justify-content: center;
  align-items: center;
  width: 33px;
  height: 33px;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  background: #ffffff;
  color: #475569;
  cursor: pointer;
  flex-shrink: 0;
}

.icon-button:hover:not(:disabled) {
  background: #f1f5f9;
}

.danger-icon {
  color: #b91c1c;
}

.statistics-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.statistic-card {
  padding: 20px;
}

.statistic-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  font-size: 12px;
  font-weight: 600;
  color: #64748b;
}

.statistic-icon {
  width: 42px;
  height: 42px;
  display: grid;
  place-items: center;
  border-radius: 9px;
  flex-shrink: 0;
}

.statistic-icon.blue {
  background: #eff6ff;
  color: #2563eb;
}

.statistic-icon.amber {
  background: #fffbeb;
  color: #d97706;
}

.statistic-icon.green {
  background: #ecfdf5;
  color: #059669;
}

.statistic-icon.neutral {
  background: #f1f5f9;
  color: #64748b;
}

.statistic-icon.red {
  background: #fef2f2;
  color: #dc2626;
}

.statistic-icon.purple {
  background: #f5f3ff;
  color: #7c3aed;
}

.statistic-value {
  display: block;
  font-size: 32px;
  font-weight: 700;
  margin-top: 15px;
}

.section-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 15px;
  padding-bottom: 18px;
  border-bottom: 1px solid #e2e8f0;
}

.section-heading > svg {
  color: #64748b;
}

.filters {
  display: grid;
  grid-template-columns:
    minmax(180px, 2fr)
    minmax(140px, 1fr)
    auto
    auto;
  align-items: end;
  gap: 13px;
  padding: 22px 0;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.field label {
  font-size: 12px;
  font-weight: 600;
  color: #475569;
}

.field input,
.field select,
.field textarea,
.search-input input {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  padding: 11px 12px;
  background: #ffffff;
  color: #172033;
  font: inherit;
  font-size: 12px;
}

.field select {
  height: 40px;
}

.field textarea {
  resize: vertical;
}

.search-input {
  display: flex;
  align-items: center;
  gap: 8px;
  padding-left: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  color: #64748b;
}

.search-input input {
  border: none;
  background: transparent;
}

.search-input svg {
  flex-shrink: 0;
}

.table-wrapper {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 12px;
}

th,
td {
  padding: 15px 12px;
  border-bottom: 1px solid #e2e8f0;
  vertical-align: middle;
}

th {
  background: #f8fafc;
  font-size: 11px;
  color: #64748b;
  font-weight: 650;
  white-space: nowrap;
}

td {
  color: #334155;
}

tbody tr:hover {
  background: #f8fafc;
}

.employee-cell {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 190px;
}

.employee-avatar {
  width: 38px;
  height: 38px;
  display: grid;
  place-items: center;
  border-radius: 9px;
  background: #e2e8f0;
  color: #334155;
  font-size: 15px;
  font-weight: 700;
  flex-shrink: 0;
}

.muted {
  display: block;
  margin-top: 4px;
  color: #64748b;
  font-size: 11px;
  overflow-wrap: anywhere;
}

.badge {
  display: inline-flex;
  align-self: flex-start;
  padding: 5px 8px;
  border-radius: 5px;
  font-size: 10px;
  font-weight: 600;
  white-space: nowrap;
}

.badge.green {
  background: #dcfce7;
  color: #166534;
}

.badge.amber {
  background: #fef3c7;
  color: #92400e;
}

.badge.red {
  background: #fee2e2;
  color: #991b1b;
}

.badge.neutral {
  background: #f1f5f9;
  color: #475569;
}

.table-actions {
  flex-wrap: nowrap;
}

.pagination {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  padding-top: 18px;
  font-size: 12px;
  color: #64748b;
}

.empty-state {
  padding: 45px 20px;
  text-align: center;
  color: #64748b;
}

.empty-state h3 {
  margin-top: 15px;
  color: #172033;
}

.empty-state .button {
  margin-top: 15px;
}

.empty-icon {
  display: grid;
  place-items: center;
  width: 70px;
  height: 70px;
  margin: auto;
  border-radius: 15px;
  background: #f1f5f9;
}

.configuration-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 15px;
  margin-top: 20px;
}

.configuration-item,
.detail-item {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 15px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #f8fafc;
  min-width: 0;
  overflow-wrap: anywhere;
}

.configuration-item > span,
.detail-item > span:not(.badge) {
  font-size: 11px;
  color: #64748b;
}

.configuration-item strong,
.detail-item strong {
  font-size: 13px;
  color: #172033;
}

.configuration-item .text-green {
  color: #059669;
}

.configuration-item .text-muted {
  color: #64748b;
}

.message {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 15px;
  border: 1px solid;
  border-radius: 8px;
  font-size: 13px;
  line-height: 1.6;
}

.message > span {
  flex: 1;
}

.message > svg {
  flex-shrink: 0;
}

.success-message {
  background: #f0fdf4;
  border-color: #bbf7d0;
  color: #166534;
}

.error-message {
  background: #fef2f2;
  border-color: #fecaca;
  color: #991b1b;
}

.modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: rgba(15, 23, 42, 0.55);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  backdrop-filter: blur(3px);
}

.modal {
  display: flex;
  flex-direction: column;
  width: 100%;
  max-width: 680px;
  max-height: 90vh;
  background: #ffffff;
  border-radius: 13px;
  box-shadow: 0 20px 60px rgba(15, 23, 42, 0.2);
  color: #172033;
  overflow: hidden;
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 15px;
  padding: 23px;
  border-bottom: 1px solid #e2e8f0;
}

.modal-header h3 {
  margin-top: 9px;
  font-size: 20px;
}

.modal-body {
  display: flex;
  flex-direction: column;
  gap: 18px;
  padding: 23px;
  overflow-y: auto;
}

.modal-description {
  margin: 0;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  padding: 18px 23px;
  border-top: 1px solid #e2e8f0;
  background: #f8fafc;
}

.employee-search {
  display: flex;
  gap: 10px;
}

.employee-search .search-input {
  flex: 1;
  min-width: 0;
}

.employee-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  max-height: 260px;
  overflow-y: auto;
}

.employee-option {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  text-align: left;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  padding: 12px;
  cursor: pointer;
  color: #334155;
  font: inherit;
  font-size: 13px;
}

.employee-option:hover {
  background: #f8fafc;
  border-color: #94a3b8;
}

.employee-option-text {
  flex: 1;
  min-width: 0;
}

.selected-employee {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 16px;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  background: #f8fafc;
  font-size: 13px;
}

.employee-empty {
  text-align: center;
  padding: 20px;
  color: #64748b;
}

.employee-empty .button {
  margin-top: 12px;
}

.employee-pagination {
  padding-top: 0;
}

.character-count {
  text-align: right;
  font-size: 10px;
  color: #64748b;
}

.confirmation-checkbox {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  font-size: 12px;
  line-height: 1.6;
  color: #334155;
  padding: 14px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  cursor: pointer;
}

.confirmation-checkbox input {
  margin-top: 3px;
  accent-color: #111827;
}

.details-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.full-width {
  grid-column: 1 / -1;
}

.action-notice {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 16px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #f8fafc;
  font-size: 13px;
}

.action-notice > svg {
  flex-shrink: 0;
}

.danger-notice {
  background: #fef2f2;
  border-color: #fecaca;
  color: #991b1b;
}

.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 1100px) {

  .filters,
  .configuration-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

}

@media (max-width: 800px) {

  .statistics-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

}

@media (max-width: 600px) {

  .statistics-grid,
  .filters,
  .configuration-grid,
  .details-grid {
    grid-template-columns: 1fr;
  }

  .panel {
    padding: 17px;
  }

  .header-actions {
    width: 100%;
  }

  .header-actions .button {
    flex: 1;
  }

  .modal-overlay {
    padding: 10px;
  }

  .modal-header,
  .modal-body,
  .modal-footer {
    padding: 16px;
  }

  .employee-search {
    flex-wrap: wrap;
  }

}
</style>