<script setup>

import {
  ref,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import {
  Monitor,
  Activity,
  Clock,
  Moon,
  ShieldOff,
  ShieldCheck,
  RefreshCw,
  Search,
  Eye,
  X,
  AlertTriangle,
  AlertCircle,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  LoaderCircle,
  Users,
  LockKeyhole,
  Ban,
  CalendarDays,
} from 'lucide-vue-next'

import {
  accessSessionApi,
} from '@/api/accessManagement'

/*
|--------------------------------------------------------------------------
| IVISION Sessions Management
|--------------------------------------------------------------------------
*/

const sessions = ref([])

const statistics = ref({
  total: 0,
  active: 0,
  expired: 0,
  inactive: 0,
  revoked: 0,
  mfa_verified: 0,
})

const loading = ref(false)
const statisticsLoading = ref(false)
const statisticsAvailable = ref(false)
const statisticsError = ref('')

const submitting = ref(false)

const error = ref('')
const success = ref('')

const search = ref('')
const status = ref('')
const authenticationMethod = ref('')
const dateFrom = ref('')
const dateTo = ref('')

const page = ref(1)
const perPage = ref(20)

const pagination = ref({
  current_page: 1,
  per_page: 20,
  total: 0,
  last_page: 1,
})

const selectedIds = ref([])

const selectedSession = ref(null)

const detailsOpen = ref(false)
const detailsLoading = ref(false)
const detailsError = ref('')

const revokeOpen = ref(false)
const revokeMode = ref('individual')
const revokeTarget = ref(null)

const reason = ref('')
const confirmed = ref(false)
const revokeError = ref('')

const uncertainOutcome = ref(false)

let listRequestVersion = 0
let statisticsRequestVersion = 0
let detailsRequestVersion = 0

let disposed = false

/*
|--------------------------------------------------------------------------
| Statistics Cards
|--------------------------------------------------------------------------
*/

const summaryCards = computed(() => [

  {
    label: 'Total Sessions',
    value: statistics.value.total,
    icon: Monitor,
    colour: 'neutral',
    description: 'All recorded employee sessions',
  },

  {
    label: 'Active Sessions',
    value: statistics.value.active,
    icon: Activity,
    colour: 'green',
    description: 'Currently active sessions',
  },

  {
    label: 'Expired Sessions',
    value: statistics.value.expired,
    icon: Clock,
    colour: 'slate',
    description: 'Session lifetime exceeded',
  },

  {
    label: 'Inactive Sessions',
    value: statistics.value.inactive,
    icon: Moon,
    colour: 'amber',
    description: 'Inactive or unavailable sessions',
  },

  {
    label: 'Revoked Sessions',
    value: statistics.value.revoked,
    icon: ShieldOff,
    colour: 'red',
    description: 'Previously revoked sessions',
  },

  {
    label: 'MFA Verified',
    value: statistics.value.mfa_verified,
    icon: ShieldCheck,
    colour: 'blue',
    description: 'Sessions with MFA verification',
  },

])

/*
|--------------------------------------------------------------------------
| Selection Management
|--------------------------------------------------------------------------
*/

const selectableSessions = computed(() =>

  sessions.value.filter(
    session => !session.revoked_at
      && session.status !== 'revoked'
  )

)

const allSelected = computed(() =>

  selectableSessions.value.length > 0 &&

  selectableSessions.value.every(
    session => selectedIds.value.includes(session.id)
  )

)

const canRevoke = computed(() =>

  reason.value.trim().length >= 5 &&

  reason.value.trim().length <= 500 &&

  confirmed.value &&

  !submitting.value &&

  !uncertainOutcome.value

)

const firstRecord = computed(() =>

  pagination.value.total === 0

    ? 0

    : (
        pagination.value.current_page - 1
      ) * pagination.value.per_page + 1

)

const lastRecord = computed(() =>

  Math.min(

    pagination.value.current_page
      * pagination.value.per_page,

    pagination.value.total

  )

)

/*
|--------------------------------------------------------------------------
| Formatting Helpers
|--------------------------------------------------------------------------
*/

function formatDate(value) {

  if (!value) return 'Not available'

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {

    return 'Not available'

  }

  return new Intl.DateTimeFormat('en-GB', {

    day: '2-digit',

    month: 'short',

    year: 'numeric',

    hour: '2-digit',

    minute: '2-digit',

    second: '2-digit',

  }).format(date)

}

function formatNumber(value) {

  return new Intl.NumberFormat('en-GB')
    .format(Number(value) || 0)

}

function formatStatus(value) {

  const labels = {

    active: 'Active',

    expired: 'Expired',

    inactive: 'Inactive',

    revoked: 'Revoked',

  }

  return labels[value] || 'Unknown'

}

function statusClass(value) {

  const allowed = [
    'active',
    'expired',
    'inactive',
    'revoked',
  ]

  return allowed.includes(value)

    ? `status-${value}`

    : 'status-unknown'

}

function formatMethod(value) {

  const methods = {

    password_totp: 'Password + Authenticator',

    password_recovery: 'Password + Recovery Code',

  }

  return methods[value] || 'Unknown'

}

function initials(name) {

  return String(name || 'Employee')

    .trim()

    .split(/\s+/)

    .slice(0, 2)

    .map(part => part.charAt(0))

    .join('')

    .toUpperCase()

}

function isUncertainError(err) {

  const statusCode = Number(err?.status)

  return !Number.isFinite(statusCode)
    || statusCode === 0
    || statusCode >= 500

}

/*
|--------------------------------------------------------------------------
| Load Session Statistics
|--------------------------------------------------------------------------
*/

async function loadStatistics() {

  const version = ++statisticsRequestVersion

  statisticsLoading.value = true

  statisticsError.value = ''

  try {

    const response = await accessSessionApi.statistics()

    if (
      disposed ||
      version !== statisticsRequestVersion
    ) return

    if (
      !response?.data ||
      typeof response.data !== 'object'
    ) {

      throw new Error(
        'Invalid statistics response.'
      )

    }

    statistics.value = {

      ...statistics.value,

      ...response.data,

    }

    statisticsAvailable.value = true

  } catch (err) {

    if (
      disposed ||
      version !== statisticsRequestVersion
    ) return

    statisticsError.value =

      err?.message ||

      'Unable to load session statistics.'

  } finally {

    if (
      !disposed &&
      version === statisticsRequestVersion
    ) {

      statisticsLoading.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Load Employee Sessions
|--------------------------------------------------------------------------
*/

async function loadSessions() {

  const version = ++listRequestVersion

  loading.value = true

  error.value = ''

  selectedIds.value = []

  try {

    const params = {

      page: page.value,

      per_page: perPage.value,

    }

    if (search.value.trim()) {

      params.search = search.value.trim()

    }

    if (status.value) {

      params.status = status.value

    }

    if (authenticationMethod.value) {

      params.authentication_method =
        authenticationMethod.value

    }

    if (dateFrom.value) {

      params.date_from = dateFrom.value

    }

    if (dateTo.value) {

      params.date_to = dateTo.value

    }

    const response = await accessSessionApi.index(
      params
    )

    if (
      disposed ||
      version !== listRequestVersion
    ) return

    if (
      !Array.isArray(response?.data) ||
      !response?.meta
    ) {

      throw new Error(
        'Invalid session directory response.'
      )

    }

    sessions.value = response.data

    pagination.value = response.meta

    if (
      page.value >
      Number(pagination.value.last_page || 1)
    ) {

      page.value = Math.max(

        1,

        Number(pagination.value.last_page || 1)

      )

      await loadSessions()

    }

  } catch (err) {

    if (
      disposed ||
      version !== listRequestVersion
    ) return

    sessions.value = []

    pagination.value = {

      current_page: page.value,

      per_page: perPage.value,

      total: 0,

      last_page: 1,

    }

    error.value =

      err?.message ||

      'Unable to load employee sessions.'

  } finally {

    if (
      !disposed &&
      version === listRequestVersion
    ) {

      loading.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Refresh and Filtering
|--------------------------------------------------------------------------
*/

async function refresh() {

  await Promise.all([

    loadStatistics(),

    loadSessions(),

  ])

}

function applyFilters() {

  if (
    dateFrom.value &&
    dateTo.value &&
    dateFrom.value > dateTo.value
  ) {

    error.value =
      'The end date must not precede the start date.'

    return

  }

  page.value = 1

  loadSessions()

}

function resetFilters() {

  search.value = ''

  status.value = ''

  authenticationMethod.value = ''

  dateFrom.value = ''

  dateTo.value = ''

  page.value = 1

  loadSessions()

}

function changePage(nextPage) {

  if (
    loading.value ||
    nextPage < 1 ||
    nextPage > pagination.value.last_page
  ) return

  page.value = nextPage

  loadSessions()

}

function changePageSize() {

  page.value = 1

  loadSessions()

}

/*
|--------------------------------------------------------------------------
| Bulk Selection
|--------------------------------------------------------------------------
*/

function toggleSelection(session) {

  if (
    loading.value ||
    submitting.value ||
    session.revoked_at ||
    session.status === 'revoked'
  ) return

  if (selectedIds.value.includes(session.id)) {

    selectedIds.value = selectedIds.value.filter(

      id => id !== session.id

    )

  } else {

    selectedIds.value = [

      ...selectedIds.value,

      session.id,

    ]

  }

}

function toggleAll() {

  if (loading.value || submitting.value) return

  selectedIds.value = allSelected.value

    ? []

    : selectableSessions.value.map(

        session => session.id

      )

}

/*
|--------------------------------------------------------------------------
| Session Details
|--------------------------------------------------------------------------
*/

async function openDetails(session) {

  const version = ++detailsRequestVersion

  selectedSession.value = null

  detailsOpen.value = true

  detailsLoading.value = true

  detailsError.value = ''

  try {

    const response = await accessSessionApi.show(
      session.id
    )

    if (
      disposed ||
      version !== detailsRequestVersion
    ) return

    if (!response?.data?.id) {

      throw new Error(
        'Invalid session details response.'
      )

    }

    selectedSession.value = response.data

  } catch (err) {

    if (
      disposed ||
      version !== detailsRequestVersion
    ) return

    detailsError.value =

      err?.message ||

      'Unable to retrieve session details.'

  } finally {

    if (
      !disposed &&
      version === detailsRequestVersion
    ) {

      detailsLoading.value = false

    }

  }

}

function closeDetails() {

  detailsRequestVersion++

  detailsOpen.value = false

  detailsLoading.value = false

  detailsError.value = ''

  selectedSession.value = null

}

/*
|--------------------------------------------------------------------------
| Revocation Confirmation
|--------------------------------------------------------------------------
*/

function openRevoke(mode, target = null) {

  if (submitting.value || loading.value) return

  if (
    mode === 'bulk' &&
    selectedIds.value.length === 0
  ) return

  if (
    mode === 'individual' &&
    (
      !target?.id ||
      target.revoked_at ||
      target.status === 'revoked'
    )
  ) return

  if (
    mode === 'employee' &&
    !target?.user_id
  ) return

  revokeMode.value = mode

  revokeTarget.value = mode === 'bulk'

    ? [...selectedIds.value]

    : { ...target }

  reason.value = ''

  confirmed.value = false

  revokeError.value = ''

  uncertainOutcome.value = false

  success.value = ''

  closeDetails()

  revokeOpen.value = true

}

function closeRevoke() {

  if (submitting.value) return

  revokeOpen.value = false

  revokeTarget.value = null

  reason.value = ''

  confirmed.value = false

  revokeError.value = ''

  uncertainOutcome.value = false

}

const revokeTitle = computed(() => {

  if (revokeMode.value === 'bulk') {

    return 'Revoke Selected Sessions'

  }

  if (revokeMode.value === 'employee') {

    return 'Revoke All Employee Sessions'

  }

  return 'Revoke Employee Session'

})

const revokeDescription = computed(() => {

  if (revokeMode.value === 'bulk') {

    return `You are revoking ${
      revokeTarget.value?.length || 0
    } selected employee sessions.`

  }

  const name =

    revokeTarget.value?.employee?.name ||

    'this employee'

  if (revokeMode.value === 'employee') {

    return `All existing unrevoked sessions belonging to ${name} will be revoked.`

  }

  return `The selected session belonging to ${name} will be revoked.`

})

/*
|--------------------------------------------------------------------------
| Submit Administrative Revocation
|--------------------------------------------------------------------------
*/

async function submitRevocation() {

  if (!canRevoke.value) return

  submitting.value = true

  revokeError.value = ''

  const administrativeReason = reason.value.trim()

  try {

    let response

    if (revokeMode.value === 'bulk') {

      response = await accessSessionApi.bulkRevoke({

        session_ids: revokeTarget.value,

        reason: administrativeReason,

      })

    } else if (revokeMode.value === 'employee') {

      response = await accessSessionApi
        .revokeEmployeeSessions(

          revokeTarget.value.user_id,

          {
            reason: administrativeReason,
          }

        )

    } else {

      response = await accessSessionApi.revoke(

        revokeTarget.value.id,

        {
          reason: administrativeReason,
        }

      )

    }

    if (disposed) return

    if (!response?.data) {

      throw new Error(
        'The revocation response could not be verified.'
      )

    }

    const result = response.data

    if (revokeMode.value === 'individual') {

      success.value = result.revoked

        ? 'The employee session has been revoked.'

        : 'The employee session was already revoked.'

    } else {

      success.value =

        `${Number(result.revoked || 0)} session(s) revoked successfully.`

    }

    selectedIds.value = []

    submitting.value = false

    closeRevoke()

    await refresh()

  } catch (err) {

    if (disposed) return

    if (isUncertainError(err)) {

      uncertainOutcome.value = true

      revokeError.value =

        'The operation outcome could not be confirmed. Close this window and refresh the session directory before attempting another revocation.'

    } else {

      revokeError.value =

        err?.message ||

        'Unable to revoke the selected sessions.'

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

function handleEscape(event) {

  if (event.key !== 'Escape') return

  if (revokeOpen.value) {

    closeRevoke()

  } else if (detailsOpen.value) {

    closeDetails()

  }

}

onMounted(() => {

  refresh()

  window.addEventListener(
    'keydown',
    handleEscape
  )

})

onBeforeUnmount(() => {

  disposed = true

  listRequestVersion++

  statisticsRequestVersion++

  detailsRequestVersion++

  window.removeEventListener(
    'keydown',
    handleEscape
  )

})

</script>

<template>

  <section class="sessions-page">

    <!-- Page Heading -->

    <header class="page-heading">

      <div>

        <span class="eyebrow">

          IVISION ACCESS SECURITY

        </span>

        <h2>Sessions Management</h2>

        <p>

          Monitor, investigate and control employee
          authentication sessions across the platform.

        </p>

      </div>

      <button
        type="button"
        class="button secondary"
        :disabled="
          loading ||
          statisticsLoading ||
          submitting
        "
        @click="refresh"
      >

        <RefreshCw
          :size="17"
          :class="{
            spinning: loading || statisticsLoading
          }"
        />

        Refresh

      </button>

    </header>

    <!-- Notifications -->

    <div
      v-if="success"
      class="notification success-notification"
      role="status"
    >

      <CheckCircle2 :size="20" />

      <span>{{ success }}</span>

      <button
        type="button"
        class="icon-button"
        aria-label="Dismiss notification"
        @click="success = ''"
      >

        <X :size="17" />

      </button>

    </div>

    <div
      v-if="error"
      class="notification error-notification"
      role="alert"
    >

      <AlertCircle :size="20" />

      <span>{{ error }}</span>

    </div>

    <div
      v-if="statisticsError"
      class="notification warning-notification"
      role="alert"
    >

      <AlertTriangle :size="20" />

      <span>

        {{ statisticsError }}

        Previously displayed statistics may be outdated.

      </span>

    </div>

    <!-- Statistics -->

    <div class="statistics-grid">

      <article
        v-for="card in summaryCards"
        :key="card.label"
        class="statistic-card"
      >

        <div class="statistic-heading">

          <span>{{ card.label }}</span>

          <div
            class="statistic-icon"
            :class="card.colour"
          >

            <component
              :is="card.icon"
              :size="21"
            />

          </div>

        </div>

        <strong class="statistic-value">

          {{
            statisticsLoading ||
            !statisticsAvailable

              ? '—'

              : formatNumber(card.value)
          }}

        </strong>

        <p>{{ card.description }}</p>

      </article>

    </div>

    <!-- Session Directory -->

    <section class="directory-panel">

      <header class="panel-heading">

        <div>

          <h3>Employee Session Directory</h3>

          <p>

            Review authentication activity and
            manage existing employee sessions.

          </p>

        </div>

        <button
          v-if="selectedIds.length"
          type="button"
          class="button danger"
          :disabled="loading || submitting"
          @click="openRevoke('bulk')"
        >

          <ShieldOff :size="17" />

          Revoke Selected
          ({{ selectedIds.length }})

        </button>

      </header>

      <!-- Filters -->

      <form
        class="filter-section"
        @submit.prevent="applyFilters"
      >

        <div class="filter-grid">

          <div class="filter-field search-field">

            <label for="session-search">

              Search Sessions

            </label>

            <div class="search-input">

              <Search :size="17" />

              <input
                id="session-search"
                v-model="search"
                type="search"
                maxlength="150"
                placeholder="Employee, email, reference or IP"
              />

            </div>

          </div>

          <div class="filter-field">

            <label for="session-status">

              Session Status

            </label>

            <select
              id="session-status"
              v-model="status"
            >

              <option value="">

                All Statuses

              </option>

              <option value="active">Active</option>

              <option value="expired">Expired</option>

              <option value="inactive">Inactive</option>

              <option value="revoked">Revoked</option>

            </select>

          </div>

          <div class="filter-field">

            <label for="authentication-method">

              Authentication Method

            </label>

            <select
              id="authentication-method"
              v-model="authenticationMethod"
            >

              <option value="">

                All Methods

              </option>

              <option value="password_totp">

                Password + Authenticator

              </option>

              <option value="password_recovery">

                Password + Recovery Code

              </option>

            </select>

          </div>

          <div class="filter-field">

            <label for="session-date-from">

              Authenticated From

            </label>

            <input
              id="session-date-from"
              v-model="dateFrom"
              type="date"
            />

          </div>

          <div class="filter-field">

            <label for="session-date-to">

              Authenticated To

            </label>

            <input
              id="session-date-to"
              v-model="dateTo"
              type="date"
              :min="dateFrom || undefined"
            />

          </div>

        </div>

        <div class="filter-actions">

          <button
            type="submit"
            class="button primary"
            :disabled="loading"
          >

            <Search :size="16" />

            Apply Filters

          </button>

          <button
            type="button"
            class="button secondary"
            :disabled="loading"
            @click="resetFilters"
          >

            Reset Filters

          </button>

        </div>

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

        <h3>Loading sessions</h3>

        <p>Retrieving employee authentication records.</p>

      </div>

      <!-- Empty or Failed State -->

      <div
        v-else-if="!sessions.length"
        class="empty-state"
      >

        <Monitor :size="38" />

        <h3>

          {{
            error
              ? 'Session directory unavailable'
              : 'No sessions found'
          }}

        </h3>

        <p>

          {{
            error

              ? 'Refresh the directory to try again.'

              : 'No employee sessions match the selected filters.'
          }}

        </p>

        <button
          type="button"
          class="button secondary"
          @click="error ? refresh() : resetFilters()"
        >

          {{ error ? 'Try Again' : 'Reset Filters' }}

        </button>

      </div>

      <!-- Session Table -->

      <div
        v-else
        class="table-wrapper"
      >

        <table class="sessions-table">

          <thead>

            <tr>

              <th class="checkbox-column">

                <input
                  type="checkbox"
                  :checked="allSelected"
                  :disabled="
                    !selectableSessions.length ||
                    submitting
                  "
                  aria-label="Select all revocable sessions on this page"
                  @change="toggleAll"
                />

              </th>

              <th>Employee</th>

              <th>Session Status</th>

              <th>Authentication</th>

              <th>IP Address</th>

              <th>Last Activity</th>

              <th>Expires At</th>

              <th>Actions</th>

            </tr>

          </thead>

          <tbody>

            <tr
              v-for="session in sessions"
              :key="session.id"
            >

              <td>

                <input
                  type="checkbox"
                  :checked="
                    selectedIds.includes(session.id)
                  "
                  :disabled="
                    session.status === 'revoked' ||
                    !!session.revoked_at ||
                    submitting
                  "
                  :aria-label="
                    `Select session ${session.id}`
                  "
                  @change="toggleSelection(session)"
                />

              </td>

              <td>

                <div class="employee-cell">

                  <div class="employee-avatar">

                    {{
                      initials(session.employee?.name)
                    }}

                  </div>

                  <div>

                    <strong>

                      {{
                        session.employee?.name ||
                        'Unknown employee'
                      }}

                    </strong>

                    <span>

                      {{
                        session.employee?.email ||
                        'Email unavailable'
                      }}

                    </span>

                    <small>

                      {{
                        session.employee
                          ?.employee_reference ||
                        'Reference unavailable'
                      }}

                    </small>

                  </div>

                </div>

              </td>

              <td>

                <span
                  class="status-badge"
                  :class="statusClass(session.status)"
                >

                  <span class="status-dot"></span>

                  {{ formatStatus(session.status) }}

                </span>

              </td>

              <td>

                <div class="authentication-cell">

                  <span>

                    {{
                      formatMethod(
                        session.authentication_method
                      )
                    }}

                  </span>

                  <small
                    v-if="session.mfa_verified"
                    class="verified-label"
                  >

                    <ShieldCheck :size="14" />

                    MFA Verified

                  </small>

                  <small v-else>

                    MFA not recorded

                  </small>

                </div>

              </td>

              <td class="monospace">

                {{ session.ip_address || 'Unavailable' }}

              </td>

              <td>

                {{ formatDate(session.last_activity_at) }}

              </td>

              <td>

                {{ formatDate(session.expires_at) }}

              </td>

              <td>

                <div class="row-actions">

                  <button
                    type="button"
                    class="icon-button"
                    title="View session details"
                    :aria-label="
                      `View session ${session.id}`
                    "
                    @click="openDetails(session)"
                  >

                    <Eye :size="17" />

                  </button>

                  <button
                    v-if="
                      session.status !== 'revoked' &&
                      !session.revoked_at
                    "
                    type="button"
                    class="icon-button danger-icon"
                    title="Revoke session"
                    :aria-label="
                      `Revoke session ${session.id}`
                    "
                    @click="
                      openRevoke('individual', session)
                    "
                  >

                    <Ban :size="17" />

                  </button>

                </div>

              </td>

            </tr>

          </tbody>

        </table>

      </div>

      <!-- Pagination -->

      <footer class="pagination">

        <div class="pagination-summary">

          Showing {{ firstRecord }}

          to {{ lastRecord }}

          of {{ formatNumber(pagination.total) }}

          sessions

        </div>

        <div class="pagination-controls">

          <label for="session-page-size">

            Rows per page

          </label>

          <select
            id="session-page-size"
            v-model.number="perPage"
            :disabled="loading"
            @change="changePageSize"
          >

            <option :value="10">10</option>

            <option :value="20">20</option>

            <option :value="50">50</option>

            <option :value="100">100</option>

          </select>

          <button
            type="button"
            class="icon-button"
            aria-label="Previous page"
            :disabled="page <= 1 || loading"
            @click="changePage(page - 1)"
          >

            <ChevronLeft :size="18" />

          </button>

          <span>

            {{ page }} /

            {{ pagination.last_page }}

          </span>

          <button
            type="button"
            class="icon-button"
            aria-label="Next page"
            :disabled="
              page >= pagination.last_page ||
              loading
            "
            @click="changePage(page + 1)"
          >

            <ChevronRight :size="18" />

          </button>

        </div>

      </footer>

    </section>

    <!-- Security Information -->

    <div class="security-information">

      <ShieldCheck :size="24" />

      <div>

        <strong>Administrative Session Controls</strong>

        <p>

          Session revocation terminates the associated
          authentication access. Historical records are
          retained for security investigation and audit.

          Administrative revocations require a recorded reason.

        </p>

      </div>

    </div>

    <!-- Session Details Modal -->

    <Teleport to="body">

      <div
        v-if="detailsOpen"
        class="modal-backdrop"
        @click.self="closeDetails"
      >

        <section
          class="modal details-modal"
          role="dialog"
          aria-modal="true"
          aria-labelledby="session-details-title"
        >

          <header class="modal-header">

            <div>

              <h3 id="session-details-title">

                Employee Session Details

              </h3>

              <p>

                Authentication and session information.

              </p>

            </div>

            <button
              type="button"
              class="icon-button"
              aria-label="Close session details"
              @click="closeDetails"
            >

              <X :size="22" />

            </button>

          </header>

          <div
            v-if="detailsLoading"
            class="empty-state"
          >

            <LoaderCircle
              :size="30"
              class="spinning"
            />

            <p>Loading session details...</p>

          </div>

          <div
            v-else-if="detailsError"
            class="modal-body"
          >

            <div
              class="notification error-notification"
              role="alert"
            >

              <AlertCircle :size="20" />

              <span>{{ detailsError }}</span>

            </div>

          </div>

          <div
            v-else-if="selectedSession"
            class="modal-body"
          >

            <!-- Employee Identity -->

            <div class="details-section">

              <h4>

                <Users :size="18" />

                Employee Information

              </h4>

              <dl class="details-grid">

                <div>

                  <dt>Employee Name</dt>

                  <dd>

                    {{
                      selectedSession.employee?.name ||
                      'Unavailable'
                    }}

                  </dd>

                </div>

                <div>

                  <dt>Email Address</dt>

                  <dd>

                    {{
                      selectedSession.employee?.email ||
                      'Unavailable'
                    }}

                  </dd>

                </div>

                <div>

                  <dt>Employee Reference</dt>

                  <dd>

                    {{
                      selectedSession.employee
                        ?.employee_reference ||
                      'Unavailable'
                    }}

                  </dd>

                </div>

                <div>

                  <dt>Job Title</dt>

                  <dd>

                    {{
                      selectedSession.employee?.job_title ||
                      'Unavailable'
                    }}

                  </dd>

                </div>

              </dl>

            </div>

            <!-- Session Identity -->

            <div class="details-section">

              <h4>

                <LockKeyhole :size="18" />

                Authentication Information

              </h4>

              <dl class="details-grid">

                <div class="full-width">

                  <dt>Session Identifier</dt>

                  <dd class="monospace">

                    {{ selectedSession.session_uuid }}

                  </dd>

                </div>

                <div>

                  <dt>Session Status</dt>

                  <dd>

                    <span
                      class="status-badge"
                      :class="
                        statusClass(
                          selectedSession.status
                        )
                      "
                    >

                      {{
                        formatStatus(
                          selectedSession.status
                        )
                      }}

                    </span>

                  </dd>

                </div>

                <div>

                  <dt>Authentication Method</dt>

                  <dd>

                    {{
                      formatMethod(
                        selectedSession
                          .authentication_method
                      )
                    }}

                  </dd>

                </div>

                <div>

                  <dt>MFA Verified</dt>

                  <dd>

                    {{
                      selectedSession.mfa_verified
                        ? 'Yes'
                        : 'Not recorded'
                    }}

                  </dd>

                </div>

                <div>

                  <dt>MFA Verified At</dt>

                  <dd>

                    {{
                      formatDate(
                        selectedSession.mfa_verified_at
                      )
                    }}

                  </dd>

                </div>

              </dl>

            </div>

            <!-- Device Information -->

            <div class="details-section">

              <h4>

                <Monitor :size="18" />

                Device and Network Information

              </h4>

              <dl class="details-grid">

                <div>

                  <dt>IP Address</dt>

                  <dd class="monospace">

                    {{
                      selectedSession.ip_address ||
                      'Unavailable'
                    }}

                  </dd>

                </div>

                <div>

                  <dt>Device</dt>

                  <dd>

                    {{
                      selectedSession.device_name ||
                      'Not recorded'
                    }}

                  </dd>

                </div>

                <div>

                  <dt>Browser</dt>

                  <dd>

                    {{
                      selectedSession.browser ||
                      'Not recorded'
                    }}

                  </dd>

                </div>

                <div>

                  <dt>Operating System</dt>

                  <dd>

                    {{
                      selectedSession.operating_system ||
                      'Not recorded'
                    }}

                  </dd>

                </div>

                <div class="full-width">

                  <dt>User Agent</dt>

                  <dd class="user-agent">

                    {{
                      selectedSession.user_agent ||
                      'Not recorded'
                    }}

                  </dd>

                </div>

              </dl>

            </div>

            <!-- Session Timeline -->

            <div class="details-section">

              <h4>

                <CalendarDays :size="18" />

                Session Timeline

              </h4>

              <dl class="details-grid">

                <div>

                  <dt>Authenticated At</dt>

                  <dd>

                    {{
                      formatDate(
                        selectedSession.authenticated_at
                      )
                    }}

                  </dd>

                </div>

                <div>

                  <dt>Last Activity</dt>

                  <dd>

                    {{
                      formatDate(
                        selectedSession.last_activity_at
                      )
                    }}

                  </dd>

                </div>

                <div>

                  <dt>Expires At</dt>

                  <dd>

                    {{
                      formatDate(
                        selectedSession.expires_at
                      )
                    }}

                  </dd>

                </div>

                <div>

                  <dt>Revoked At</dt>

                  <dd>

                    {{
                      selectedSession.revoked_at

                        ? formatDate(
                            selectedSession.revoked_at
                          )

                        : 'Not revoked'
                    }}

                  </dd>

                </div>

                <template v-if="selectedSession.revoked_at">

                  <div>

                    <dt>Revoked By — User ID</dt>

                    <dd>

                      {{
                        selectedSession.revoked_by ||
                        'System or unavailable'
                      }}

                    </dd>

                  </div>

                  <div class="full-width">

                    <dt>Revocation Reason</dt>

                    <dd>

                      {{
                        selectedSession.revocation_reason ||
                        'Not recorded'
                      }}

                    </dd>

                  </div>

                </template>

              </dl>

            </div>

          </div>

          <footer class="modal-footer">

            <button
              type="button"
              class="button secondary"
              @click="closeDetails"
            >

              Close

            </button>

            <template v-if="selectedSession">

              <button
                type="button"
                class="button danger-outline"
                @click="
                  openRevoke(
                    'employee',
                    selectedSession
                  )
                "
              >

                Revoke All Employee Sessions

              </button>

              <button
                v-if="
                  selectedSession.status !== 'revoked' &&
                  !selectedSession.revoked_at
                "
                type="button"
                class="button danger"
                @click="
                  openRevoke(
                    'individual',
                    selectedSession
                  )
                "
              >

                <ShieldOff :size="16" />

                Revoke Session

              </button>

            </template>

          </footer>

        </section>

      </div>

    </Teleport>

    <!-- Revocation Confirmation Modal -->

    <Teleport to="body">

      <div
        v-if="revokeOpen"
        class="modal-backdrop"
        @click.self="closeRevoke"
      >

        <section
          class="modal revoke-modal"
          role="dialog"
          aria-modal="true"
          aria-labelledby="revoke-session-title"
        >

          <header class="modal-header">

            <div>

              <h3 id="revoke-session-title">

                {{ revokeTitle }}

              </h3>

              <p>Administrative security action</p>

            </div>

            <button
              type="button"
              class="icon-button"
              aria-label="Close confirmation"
              :disabled="submitting"
              @click="closeRevoke"
            >

              <X :size="22" />

            </button>

          </header>

          <form @submit.prevent="submitRevocation">

            <div class="modal-body">

              <div class="revocation-warning">

                <AlertTriangle :size="25" />

                <div>

                  <strong>

                    Confirm Session Revocation

                  </strong>

                  <p>{{ revokeDescription }}</p>

                  <p>

                    Affected active sessions will lose
                    access and require authentication again.

                    This action will be recorded in the
                    administrative audit history.

                  </p>

                </div>

              </div>

              <div
                v-if="revokeError"
                class="notification error-notification"
                role="alert"
              >

                <AlertCircle :size="20" />

                <span>{{ revokeError }}</span>

              </div>

              <div class="filter-field reason-field">

                <label for="revocation-reason">

                  Administrative Reason *

                </label>

                <textarea
                  id="revocation-reason"
                  v-model="reason"
                  rows="5"
                  minlength="5"
                  maxlength="500"
                  required
                  :disabled="
                    submitting || uncertainOutcome
                  "
                  placeholder="Explain why this session access must be revoked."
                ></textarea>

                <small>

                  {{ reason.length }} / 500 characters

                </small>

              </div>

              <label class="confirmation-checkbox">

                <input
                  v-model="confirmed"
                  type="checkbox"
                  :disabled="
                    submitting || uncertainOutcome
                  "
                  required
                />

                <span>

                  I understand the consequences and
                  confirm this administrative action.

                </span>

              </label>

            </div>

            <footer class="modal-footer">

              <button
                type="button"
                class="button secondary"
                :disabled="submitting"
                @click="closeRevoke"
              >

                {{ uncertainOutcome ? 'Close' : 'Cancel' }}

              </button>

              <button
                type="submit"
                class="button danger"
                :disabled="!canRevoke"
              >

                <LoaderCircle
                  v-if="submitting"
                  :size="17"
                  class="spinning"
                />

                <ShieldOff
                  v-else
                  :size="17"
                />

                {{
                  submitting

                    ? 'Revoking Sessions...'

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

.sessions-page {
  display: flex;
  flex-direction: column;
  gap: 24px;
  min-width: 0;
  color: #172033;
}

.page-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
}

.eyebrow {
  color: #64748b;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.4px;
}

.page-heading h2 {
  margin: 8px 0;
  font-size: 25px;
  font-weight: 700;
}

.page-heading p,
.panel-heading p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.7;
}

/* Buttons */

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
  transition: background .2s;
}

.button.primary {
  background: var(--platform-primary, #142033);
  color: #ffffff;
}

.button.secondary {
  background: #ffffff;
  border-color: #dce2e9;
  color: #334155;
}

.button.secondary:hover:not(:disabled) {
  background: #f8fafc;
}

.button.danger {
  background: #b91c1c;
  color: #ffffff;
}

.button.danger:hover:not(:disabled) {
  background: #991b1b;
}

.button.danger-outline {
  background: #ffffff;
  border-color: #fecaca;
  color: #b91c1c;
}

.button:disabled,
.icon-button:disabled {
  opacity: .5;
  cursor: not-allowed;
}

.icon-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 34px;
  height: 34px;
  padding: 5px;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  background: #ffffff;
  color: #475569;
  cursor: pointer;
}

.icon-button:hover:not(:disabled) {
  background: #f1f5f9;
}

.danger-icon {
  color: #b91c1c;
}

/* Statistics */

.statistics-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.statistic-card {
  padding: 20px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.statistic-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.statistic-heading > span {
  font-size: 13px;
  font-weight: 600;
  color: #475569;
}

.statistic-icon {
  display: grid;
  place-items: center;
  width: 40px;
  height: 40px;
  border-radius: 9px;
  flex-shrink: 0;
}

.statistic-icon.neutral {
  background: #eef2f7;
  color: #334155;
}

.statistic-icon.green {
  background: #ecfdf5;
  color: #047857;
}

.statistic-icon.slate {
  background: #f1f5f9;
  color: #64748b;
}

.statistic-icon.amber {
  background: #fffbeb;
  color: #b45309;
}

.statistic-icon.red {
  background: #fef2f2;
  color: #b91c1c;
}

.statistic-icon.blue {
  background: #eff6ff;
  color: #1d4ed8;
}

.statistic-value {
  display: block;
  margin-top: 12px;
  font-size: 30px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

.statistic-card p {
  margin: 8px 0 0;
  color: #64748b;
  font-size: 11px;
  line-height: 1.6;
}

/* Directory */

.directory-panel {
  min-width: 0;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.panel-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  padding: 22px;
}

.panel-heading h3 {
  margin: 0 0 7px;
  font-size: 17px;
}

/* Filters */

.filter-section {
  padding: 20px 22px;
  border-top: 1px solid #e2e8f0;
  border-bottom: 1px solid #e2e8f0;
  background: #f8fafc;
}

.filter-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.filter-field {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.filter-field label {
  color: #334155;
  font-size: 12px;
  font-weight: 600;
}

.filter-field input,
.filter-field select,
.filter-field textarea,
.pagination select {
  width: 100%;
  min-width: 0;
  box-sizing: border-box;
  padding: 11px 12px;
  border: 1px solid #dce2e9;
  border-radius: 6px;
  background: #ffffff;
  color: #334155;
  font-family: inherit;
  font-size: 12px;
}

.search-input {
  position: relative;
}

.search-input svg {
  position: absolute;
  top: 12px;
  left: 12px;
  color: #94a3b8;
  pointer-events: none;
}

.search-input input {
  padding-left: 38px;
}

.filter-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 18px;
}

/* Table */

.table-wrapper {
  width: 100%;
  overflow-x: auto;
}

.sessions-table {
  width: 100%;
  min-width: 1150px;
  border-collapse: collapse;
  text-align: left;
}

.sessions-table th {
  padding: 14px;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  color: #64748b;
  font-size: 11px;
  font-weight: 650;
  white-space: nowrap;
}

.sessions-table td {
  padding: 16px 14px;
  border-bottom: 1px solid #eef2f7;
  color: #475569;
  font-size: 12px;
  vertical-align: middle;
}

.sessions-table tbody tr:hover {
  background: #fafbfc;
}

.checkbox-column {
  width: 25px;
}

input[type="checkbox"] {
  width: 16px;
  height: 16px;
  accent-color: #142033;
  cursor: pointer;
}

.employee-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}

.employee-avatar {
  display: grid;
  place-items: center;
  width: 37px;
  height: 37px;
  flex-shrink: 0;
  border-radius: 50%;
  background: #eef2f7;
  color: #334155;
  font-size: 11px;
  font-weight: 700;
}

.employee-cell strong,
.employee-cell span,
.employee-cell small {
  display: block;
}

.employee-cell strong {
  color: #172033;
  font-size: 12px;
  font-weight: 650;
}

.employee-cell span {
  margin-top: 4px;
  color: #64748b;
  font-size: 11px;
}

.employee-cell small {
  margin-top: 5px;
  color: #94a3b8;
  font-size: 10px;
}

.authentication-cell {
  display: flex;
  flex-direction: column;
  gap: 7px;
}

.authentication-cell small {
  font-size: 10px;
}

.verified-label {
  display: flex;
  align-items: center;
  gap: 5px;
  color: #047857;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 9px;
  border-radius: 5px;
  font-size: 11px;
  font-weight: 600;
  white-space: nowrap;
}

.status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}

.status-active {
  background: #ecfdf5;
  color: #047857;
}

.status-expired,
.status-unknown {
  background: #f1f5f9;
  color: #64748b;
}

.status-inactive {
  background: #fffbeb;
  color: #b45309;
}

.status-revoked {
  background: #fef2f2;
  color: #b91c1c;
}

.monospace {
  font-family: monospace;
  overflow-wrap: anywhere;
}

.row-actions {
  display: flex;
  align-items: center;
  gap: 6px;
}

/* Pagination */

.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px 22px;
  color: #64748b;
  font-size: 12px;
}

.pagination-controls {
  display: flex;
  align-items: center;
  gap: 10px;
}

.pagination select {
  width: auto;
  padding: 8px;
}

/* Notifications */

.notification {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 14px 16px;
  border: 1px solid;
  border-radius: 8px;
  font-size: 13px;
  line-height: 1.6;
}

.notification > svg {
  flex-shrink: 0;
}

.notification > span {
  flex: 1;
}

.success-notification {
  background: #ecfdf5;
  border-color: #a7f3d0;
  color: #047857;
}

.error-notification {
  background: #fef2f2;
  border-color: #fecaca;
  color: #b91c1c;
}

.warning-notification {
  background: #fffbeb;
  border-color: #fde68a;
  color: #92400e;
}

/* Empty State */

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  min-height: 230px;
  padding: 35px 20px;
  color: #64748b;
  text-align: center;
}

.empty-state h3 {
  margin: 0;
  color: #334155;
  font-size: 16px;
}

.empty-state p {
  margin: 0;
  font-size: 13px;
}

/* Security Information */

.security-information {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 20px;
  border: 1px solid #dce5ef;
  border-radius: 9px;
  background: #f8fafc;
  color: #475569;
}

.security-information svg {
  flex-shrink: 0;
  color: #334155;
}

.security-information strong {
  font-size: 13px;
  color: #172033;
}

.security-information p {
  margin: 7px 0 0;
  font-size: 12px;
  line-height: 1.8;
}

/* Modal */

.modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background: rgba(15, 23, 42, .55);
  font-family: inherit;
}

.modal {
  width: 100%;
  max-height: 90dvh;
  overflow-y: auto;
  background: #ffffff;
  border-radius: 12px;
  color: #172033;
  box-shadow: 0 20px 60px rgba(15, 23, 42, .2);
}

.details-modal {
  max-width: 820px;
}

.revoke-modal {
  max-width: 580px;
}

.modal-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 15px;
  padding: 22px;
  border-bottom: 1px solid #e2e8f0;
}

.modal-header h3 {
  margin: 0 0 7px;
  font-size: 18px;
}

.modal-header p {
  margin: 0;
  color: #64748b;
  font-size: 12px;
}

.modal-body {
  display: flex;
  flex-direction: column;
  gap: 22px;
  padding: 22px;
}

.modal-footer {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 10px;
  padding: 18px 22px;
  border-top: 1px solid #e2e8f0;
  background: #f8fafc;
}

/* Session Details */

.details-section {
  padding: 18px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
}

.details-section h4 {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 18px;
  color: #334155;
  font-size: 13px;
}

.details-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
  margin: 0;
}

.details-grid > div {
  min-width: 0;
}

.details-grid dt {
  margin-bottom: 7px;
  color: #64748b;
  font-size: 11px;
}

.details-grid dd {
  margin: 0;
  color: #172033;
  font-size: 13px;
  line-height: 1.6;
  overflow-wrap: anywhere;
}

.full-width {
  grid-column: 1 / -1;
}

.user-agent {
  padding: 10px;
  border-radius: 5px;
  background: #f8fafc;
  font-family: monospace;
  font-size: 11px !important;
}

/* Revocation */

.revocation-warning {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 16px;
  border: 1px solid #fecaca;
  border-radius: 8px;
  background: #fef2f2;
  color: #991b1b;
}

.revocation-warning svg {
  flex-shrink: 0;
}

.revocation-warning strong {
  font-size: 13px;
}

.revocation-warning p {
  margin: 8px 0 0;
  font-size: 12px;
  line-height: 1.7;
}

.reason-field textarea {
  resize: vertical;
  min-height: 110px;
}

.reason-field small {
  color: #64748b;
  font-size: 11px;
  text-align: right;
}

.confirmation-checkbox {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  color: #475569;
  font-size: 12px;
  line-height: 1.7;
}

.confirmation-checkbox input {
  flex-shrink: 0;
}

/* Accessibility */

button:focus-visible,
input:focus-visible,
select:focus-visible,
textarea:focus-visible {
  outline: 2px solid #2563eb;
  outline-offset: 3px;
}

.spinning {
  animation: spin .8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

/* Responsive */

@media (max-width: 1100px) {

  .statistics-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filter-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

}

@media (max-width: 768px) {

  .page-heading,
  .panel-heading,
  .pagination {
    flex-wrap: wrap;
    align-items: flex-start;
  }

  .page-heading h2 {
    font-size: 21px;
  }

  .statistic-card {
    padding: 15px;
  }

  .statistic-value {
    font-size: 25px;
  }

  .filter-grid {
    grid-template-columns: 1fr;
  }

  .modal-backdrop {
    padding: 12px;
  }

  .modal-header,
  .modal-body,
  .modal-footer {
    padding: 16px;
  }

  .details-grid {
    grid-template-columns: 1fr;
  }

}

@media (max-width: 420px) {

  .statistics-grid {
    grid-template-columns: 1fr;
  }

  .pagination-controls {
    flex-wrap: wrap;
  }

}

@media (prefers-reduced-motion: reduce) {

  .spinning {
    animation: none;
  }

  .button {
    transition: none;
  }

}

</style>