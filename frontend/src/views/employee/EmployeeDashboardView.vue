<script setup>

import {
  ref,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import { useRouter } from 'vue-router'

import { useEmployeeAuthStore } from '@/stores/employeeAuth'

import {
  UserRound,
  Building2,
  BriefcaseBusiness,
  ShieldCheck,
  ShieldAlert,
  Fingerprint,
  Clock3,
  CalendarDays,
  Mail,
  BadgeCheck,
  Monitor,
  RefreshCw,
  LogOut,
  LockKeyhole,
  KeyRound,
  UsersRound,
  Info,
} from 'lucide-vue-next'

/*
|--------------------------------------------------------------------------
| IVISION Employee Dashboard
|--------------------------------------------------------------------------
*/

const router = useRouter()

const employeeAuth = useEmployeeAuthStore()

const now = ref(Date.now())
const validating = ref(false)
const signingOut = ref(false)
const validationError = ref('')
const lastValidatedAt = ref(null)

let timer = null
let disposed = false

/*
|--------------------------------------------------------------------------
| Employee Information
|--------------------------------------------------------------------------
*/

const employee = computed(() =>
  employeeAuth.employee || {}
)

const session = computed(() =>
  employeeAuth.session || {}
)

const employeeName = computed(() =>
  employee.value.name || 'Employee'
)

const firstName = computed(() =>
  employee.value.first_name ||
  employeeName.value.split(' ')[0]
)

const initials = computed(() =>
  employeeName.value
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map(name => name.charAt(0).toUpperCase())
    .join('')
)

const departmentName = computed(() => {

  const department = employee.value.department

  if (typeof department === 'string') {

    return department

  }

  return department?.name || 'Not assigned'

})

const activeAccount = computed(() =>
  employee.value.status === 'active'
)

/*
|--------------------------------------------------------------------------
| Formatting Helpers
|--------------------------------------------------------------------------
*/

function formatLabel(value) {

  if (!value) return 'Not available'

  return String(value)
    .replace(/[_-]/g, ' ')
    .replace(/\b\w/g, character =>
      character.toUpperCase()
    )

}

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

  }).format(date)

}

/*
|--------------------------------------------------------------------------
| Dashboard Greeting
|--------------------------------------------------------------------------
*/

const greeting = computed(() => {

  const hour = new Date(now.value).getHours()

  if (hour < 12) return 'Good morning'

  if (hour < 18) return 'Good afternoon'

  return 'Good evening'

})

const currentDate = computed(() =>

  new Intl.DateTimeFormat('en-GB', {

    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',

  }).format(new Date(now.value))

)

/*
|--------------------------------------------------------------------------
| Employee Session Monitoring
|--------------------------------------------------------------------------
*/

const remainingSeconds = computed(() => {

  const expiresAt = Date.parse(
    employeeAuth.expiresAt ||
    session.value.expires_at ||
    ''
  )

  if (!Number.isFinite(expiresAt)) {

    return 0

  }

  return Math.max(
    0,
    Math.ceil((expiresAt - now.value) / 1000)
  )

})

const sessionExpiring = computed(() =>
  remainingSeconds.value > 0 &&
  remainingSeconds.value <= 300
)

const remainingTime = computed(() => {

  const total = remainingSeconds.value

  return [

    Math.floor(total / 3600),

    Math.floor((total % 3600) / 60),

    total % 60,

  ].map(value =>
    String(value).padStart(2, '0')
  ).join(':')

})

const sessionMethod = computed(() => {

  const methods = {

    password_totp: 'Password and Authenticator',

    password_recovery: 'Password and Recovery Code',

  }

  return methods[
    session.value.authentication_method
  ] || 'Not available'

})

/*
|--------------------------------------------------------------------------
| Dashboard Summary
|--------------------------------------------------------------------------
*/

const summaryCards = computed(() => [

  {
    title: 'Account Status',
    value: formatLabel(employee.value.status),
    description: 'Employee account',
    icon: BadgeCheck,
    tone: activeAccount.value ? 'success' : 'warning',
  },

  {
    title: 'Department',
    value: departmentName.value,
    description: 'Primary department',
    icon: Building2,
    tone: 'neutral',
  },

  {
    title: 'MFA Status',
    value: employeeAuth.mfaVerified
      ? 'Verified'
      : 'Unverified',
    description: 'Identity verification',
    icon: Fingerprint,
    tone: employeeAuth.mfaVerified
      ? 'success'
      : 'warning',
  },

  {
    title: 'Session Remaining',
    value: remainingTime.value,
    description: 'Maximum session lifetime',
    icon: Clock3,
    tone: sessionExpiring.value
      ? 'warning'
      : 'neutral',
  },

])

/*
|--------------------------------------------------------------------------
| Employee Profile
|--------------------------------------------------------------------------
*/

const profileFields = computed(() => [

  {
    label: 'Full Name',
    value: employeeName.value,
    icon: UserRound,
  },

  {
    label: 'Employee Reference',
    value: employee.value.employee_reference
      || 'Not available',
    icon: BadgeCheck,
  },

  {
    label: 'Email Address',
    value: employee.value.email
      || 'Not available',
    icon: Mail,
  },

  {
    label: 'Job Title',
    value: employee.value.job_title
      || 'Not assigned',
    icon: BriefcaseBusiness,
  },

  {
    label: 'Department',
    value: departmentName.value,
    icon: Building2,
  },

  {
    label: 'Employment Type',
    value: formatLabel(employee.value.employment_type),
    icon: UsersRound,
  },

  {
    label: 'Account Type',
    value: employee.value.role === 'staff'
      ? 'Employee'
      : 'Not available',
    icon: UserRound,
  },

  {
    label: 'Account Status',
    value: formatLabel(employee.value.status),
    icon: ShieldCheck,
  },

])

/*
|--------------------------------------------------------------------------
| Session Details
|--------------------------------------------------------------------------
*/

const sessionFields = computed(() => [

  {
    label: 'Session Reference',
    value: session.value.id || 'Not available',
  },

  {
    label: 'Authentication Method',
    value: sessionMethod.value,
  },

  {
    label: 'Authenticated At',
    value: formatDate(session.value.authenticated_at),
  },

  {
    label: 'Last Recorded Activity',
    value: formatDate(session.value.last_activity_at),
  },

  {
    label: 'Session Expires At',
    value: formatDate(
      employeeAuth.expiresAt ||
      session.value.expires_at
    ),
  },

  {
    label: 'Last Session Validation',
    value: formatDate(lastValidatedAt.value),
  },

])

/*
|--------------------------------------------------------------------------
| Validate Employee Session
|--------------------------------------------------------------------------
*/

async function validateSession() {

  if (
    disposed ||
    validating.value ||
    signingOut.value
  ) return

  validating.value = true

  validationError.value = ''

  try {

    const valid = await employeeAuth.validateSession()

    if (disposed || signingOut.value) return

    if (valid) {

      lastValidatedAt.value = new Date().toISOString()

      return

    }

    if (!employeeAuth.token) {

      await router.replace({

        name: 'employee.login',

        query: {
          session: 'ended',
        },

      })

      return

    }

    validationError.value =
      'Your session could not be verified. Check your connection or sign in again.'

  } catch {

    if (!disposed) {

      validationError.value =
        'Unable to validate your employee session.'

    }

  } finally {

    validating.value = false

  }

}

/*
|--------------------------------------------------------------------------
| Secure Employee Logout
|--------------------------------------------------------------------------
*/

async function logout(reason = null) {

  if (disposed || signingOut.value) return

  signingOut.value = true

  try {

    const revoked = await employeeAuth.logout()

    await router.replace({

      name: 'employee.login',

      query: {

        ...(reason
          ? { session: reason }
          : {}),

        ...(!revoked
          ? { logout: 'unconfirmed' }
          : {}),

      },

    })

  } finally {

    signingOut.value = false

  }

}

/*
|--------------------------------------------------------------------------
| Session Expiration
|--------------------------------------------------------------------------
*/

function checkExpiration() {

  if (disposed || signingOut.value) return

  now.value = Date.now()

  if (remainingSeconds.value === 0) {

    void logout('expired')

  }

}

function handleVisibilityChange() {

  if (document.visibilityState === 'visible') {

    checkExpiration()

  }

}

/*
|--------------------------------------------------------------------------
| Dashboard Lifecycle
|--------------------------------------------------------------------------
*/

onMounted(async () => {

  now.value = Date.now()

  if (
    !employeeAuth.isAuthenticated ||
    remainingSeconds.value === 0
  ) {

    await logout('expired')

    return

  }

  timer = window.setInterval(
    checkExpiration,
    1000
  )

  document.addEventListener(
    'visibilitychange',
    handleVisibilityChange
  )

  await validateSession()

})

onBeforeUnmount(() => {

  disposed = true

  if (timer !== null) {

    window.clearInterval(timer)

  }

  document.removeEventListener(
    'visibilitychange',
    handleVisibilityChange
  )

})

</script>

<template>

  <section
    v-if="employeeAuth.isAuthenticated"
    class="employee-dashboard"
  >

    <!-- Dashboard Header -->

    <div class="dashboard-header">

      <div>

        <span class="eyebrow">
          IVISION EMPLOYEE WORKSPACE
        </span>

        <h1>Employee Dashboard</h1>

        <p>
          Manage your employee account and
          monitor your workspace security.
        </p>

      </div>

      <div class="date-display">

        <CalendarDays :size="17" />

        {{ currentDate }}

      </div>

    </div>

    <!-- Welcome Banner -->

    <div class="welcome-banner">

      <div class="welcome-content">

        <div class="employee-avatar">
          {{ initials }}
        </div>

        <div>

          <span class="welcome-label">
            INTERNAL WORKFORCE MANAGEMENT
          </span>

          <h2>
            {{ greeting }}, {{ firstName }}
          </h2>

          <p>

            {{ employee.job_title || 'IVISION Employee' }}

            ·

            {{ departmentName }}

          </p>

        </div>

      </div>

      <span
        v-if="activeAccount"
        class="welcome-status"
      >

        <BadgeCheck :size="17" />

        Active Employee

      </span>

    </div>

    <!-- Validation Error -->

    <div
      v-if="validationError"
      class="alert error-alert"
      role="alert"
    >

      <ShieldAlert :size="22" />

      <div>

        <strong>Session validation unsuccessful</strong>

        <p>{{ validationError }}</p>

      </div>

    </div>

    <!-- Expiration Warning -->

    <div
      v-if="sessionExpiring"
      class="alert warning-alert"
      role="alert"
    >

      <Clock3 :size="22" />

      <div>

        <strong>Session expiration approaching</strong>

        <p>

          Your maximum session lifetime ends in
          {{ remainingTime }}.

          You will need to sign in again.

        </p>

      </div>

    </div>

    <!-- Summary Cards -->

    <div class="summary-grid">

      <article
        v-for="card in summaryCards"
        :key="card.title"
        class="summary-card"
      >

        <div class="summary-heading">

          <span>{{ card.title }}</span>

          <div
            class="summary-icon"
            :class="card.tone"
          >

            <component
              :is="card.icon"
              :size="21"
            />

          </div>

        </div>

        <strong
          class="summary-value"
          :class="card.tone"
        >

          {{ card.value }}

        </strong>

        <p>{{ card.description }}</p>

      </article>

    </div>

    <!-- Employee Profile and Account Security -->

    <div class="content-grid">

      <article class="dashboard-panel">

        <div class="panel-heading">

          <UserRound :size="23" />

          <div>

            <h2>Employee Profile</h2>

            <p>Your registered employment information</p>

          </div>

        </div>

        <div class="profile-grid">

          <div
            v-for="field in profileFields"
            :key="field.label"
            class="profile-field"
          >

            <span class="field-label">

              <component
                :is="field.icon"
                :size="15"
              />

              {{ field.label }}

            </span>

            <strong>{{ field.value }}</strong>

          </div>

        </div>

        <div class="information-box">

          <Info :size="17" />

          <p>

            Contact your administrator if your
            employment information requires updating.

          </p>

        </div>

      </article>

      <!-- Account Security -->

      <article class="dashboard-panel">

        <div class="panel-heading">

          <ShieldCheck :size="23" />

          <div>

            <h2>Account Security</h2>

            <p>Authentication and access protection</p>

          </div>

        </div>

        <div class="security-list">

          <div class="security-item">

            <LockKeyhole :size="21" />

            <div class="security-description">

              <strong>Password Authentication</strong>

              <span>Employee sign-in credentials</span>

            </div>

            <span class="status success">
              Verified
            </span>

          </div>

          <div class="security-item">

            <Fingerprint :size="21" />

            <div class="security-description">

              <strong>Multi-Factor Authentication</strong>

              <span>Additional identity verification</span>

            </div>

            <span
              class="status"
              :class="
                employeeAuth.mfaVerified
                  ? 'success'
                  : 'warning'
              "
            >

              {{
                employeeAuth.mfaVerified
                  ? 'Verified'
                  : 'Unverified'
              }}

            </span>

          </div>

          <div class="security-item">

            <Monitor :size="21" />

            <div class="security-description">

              <strong>Employee Session</strong>

              <span>Server-side session validation</span>

            </div>

            <span
              class="status"
              :class="
                validating || validationError
                  ? 'warning'
                  : lastValidatedAt
                    ? 'success'
                    : 'neutral'
              "
            >

              {{
                validating
                  ? 'Checking'
                  : validationError
                    ? 'Unconfirmed'
                    : lastValidatedAt
                      ? 'Verified'
                      : 'Pending'
              }}

            </span>

          </div>

          <div class="security-item">

            <KeyRound :size="21" />

            <div class="security-description">

              <strong>Emergency Recovery</strong>

              <span>Alternative authentication method</span>

            </div>

            <span class="status neutral">
              Supported
            </span>

          </div>

        </div>

        <div class="information-box">

          <ShieldCheck :size="17" />

          <p>

            Never share your password, authenticator
            codes or recovery codes.

          </p>

        </div>

      </article>

    </div>

    <!-- Current Session -->

    <article class="dashboard-panel session-panel">

      <div class="session-heading">

        <div class="panel-heading">

          <Monitor :size="23" />

          <div>

            <h2>Current Employee Session</h2>

            <p>Monitor your authenticated session</p>

          </div>

        </div>

        <button
          type="button"
          class="button secondary-button"
          :disabled="validating || signingOut"
          @click="validateSession"
        >

          <RefreshCw
            :size="17"
            :class="{ spinning: validating }"
          />

          {{
            validating
              ? 'Validating...'
              : 'Validate Session'
          }}

        </button>

      </div>

      <div class="session-grid">

        <div
          v-for="field in sessionFields"
          :key="field.label"
          class="profile-field"
        >

          <span class="field-label">
            {{ field.label }}
          </span>

          <strong>{{ field.value }}</strong>

        </div>

      </div>

      <div class="session-footer">

        <div class="countdown">

          <Clock3 :size="24" />

          <div>

            <span>Maximum session time remaining</span>

            <strong
              :class="{ warning: sessionExpiring }"
            >

              {{ remainingTime }}

            </strong>

          </div>

        </div>

        <button
          type="button"
          class="button danger-button"
          :disabled="signingOut"
          @click="logout()"
        >

          <LogOut :size="17" />

          {{
            signingOut
              ? 'Signing out...'
              : 'End Current Session'
          }}

        </button>

      </div>

      <div class="information-box">

        <Info :size="17" />

        <p>

          Your session may end earlier because of
          inactivity, administrative revocation
          or account security changes.

        </p>

      </div>

    </article>

    <!-- Roles and Permissions -->

    <article class="dashboard-panel access-panel">

      <div class="panel-heading">

        <KeyRound :size="23" />

        <div>

          <h2>Roles and Permissions</h2>

          <p>Departmental access and responsibilities</p>

        </div>

      </div>

      <div class="access-information">

        <ShieldCheck :size="30" />

        <div>

          <h3>Permission-Based Workspace</h3>

          <p>

            Access to IVISION business modules is
            governed by assigned roles and permissions.

            Your assigned roles and permissions will
            appear here when the corresponding
            employee access endpoint is connected.

          </p>

          <span class="status neutral">

            Permission information not yet available

          </span>

        </div>

      </div>

    </article>

    <!-- Security Footer -->

    <div class="security-footer">

      <LockKeyhole :size="16" />

      IVISION internal employee workspace.
      Authorised access only.

    </div>

  </section>

</template>

<style scoped>

/*
|--------------------------------------------------------------------------
| Employee Dashboard
|--------------------------------------------------------------------------
*/

.employee-dashboard {
  width: 100%;
  min-width: 0;
  color: var(--platform-text, #111827);
}

.dashboard-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 20px;
  margin-bottom: 25px;
}

.eyebrow {
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.3px;
  color: #64748b;
}

.dashboard-header h1 {
  margin: 9px 0;
  font-size: 29px;
  font-weight: 750;
  letter-spacing: -.7px;
}

.dashboard-header p {
  margin: 0;
  font-size: 13px;
  line-height: 1.7;
  color: #64748b;
}

.date-display {
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 11px 14px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
  font-size: 12px;
  color: #475569;
}

/*
|--------------------------------------------------------------------------
| Welcome Banner
|--------------------------------------------------------------------------
*/

.welcome-banner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  padding: 30px;
  margin-bottom: 24px;
  border-radius: 12px;
  background: var(--platform-primary, #142033);
  color: var(--platform-button-text, #ffffff);
}

.welcome-content {
  display: flex;
  align-items: center;
  gap: 20px;
}

.employee-avatar {
  width: 72px;
  height: 72px;
  flex-shrink: 0;
  display: grid;
  place-items: center;
  border-radius: 13px;
  background: rgba(255, 255, 255, .12);
  border: 1px solid rgba(255, 255, 255, .2);
  font-size: 26px;
  font-weight: 700;
}

.welcome-label {
  font-size: 10px;
  letter-spacing: 1.2px;
  opacity: .75;
}

.welcome-banner h2 {
  margin: 9px 0;
  font-size: 25px;
  font-weight: 650;
}

.welcome-banner p {
  margin: 0;
  font-size: 13px;
  opacity: .85;
}

.welcome-status {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 13px;
  border: 1px solid rgba(255, 255, 255, .2);
  background: rgba(255, 255, 255, .1);
  border-radius: 6px;
  font-size: 12px;
  white-space: nowrap;
}

/*
|--------------------------------------------------------------------------
| Summary Cards
|--------------------------------------------------------------------------
*/

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 18px;
  margin-bottom: 24px;
}

.summary-card {
  min-width: 0;
  padding: 20px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.summary-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  margin-bottom: 17px;
}

.summary-heading > span {
  font-size: 12px;
  color: #64748b;
  font-weight: 550;
}

.summary-icon {
  width: 40px;
  height: 40px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: #f1f5f9;
  border-radius: 8px;
  color: #475569;
}

.summary-value {
  display: block;
  font-size: 22px;
  font-weight: 700;
  line-height: 1.4;
  overflow-wrap: anywhere;
  font-variant-numeric: tabular-nums;
}

.summary-card p {
  margin: 8px 0 0;
  color: #64748b;
  font-size: 11px;
}

/*
|--------------------------------------------------------------------------
| Dashboard Panels
|--------------------------------------------------------------------------
*/

.content-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 22px;
  margin-bottom: 24px;
}

.dashboard-panel {
  min-width: 0;
  padding: 24px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.panel-heading {
  display: flex;
  align-items: center;
  gap: 13px;
  padding-bottom: 20px;
  margin-bottom: 20px;
  border-bottom: 1px solid #e5e7eb;
}

.panel-heading > svg {
  flex-shrink: 0;
  color: #475569;
}

.panel-heading h2 {
  margin: 0;
  font-size: 16px;
  font-weight: 650;
}

.panel-heading p {
  margin: 6px 0 0;
  color: #64748b;
  font-size: 12px;
  line-height: 1.6;
}

/*
|--------------------------------------------------------------------------
| Employee Profile
|--------------------------------------------------------------------------
*/

.profile-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 23px 18px;
}

.profile-field {
  min-width: 0;
}

.field-label {
  display: flex;
  align-items: center;
  gap: 7px;
  margin-bottom: 9px;
  color: #64748b;
  font-size: 11px;
}

.profile-field strong {
  display: block;
  color: #1e293b;
  font-size: 13px;
  font-weight: 600;
  line-height: 1.6;
  overflow-wrap: anywhere;
}

/*
|--------------------------------------------------------------------------
| Account Security
|--------------------------------------------------------------------------
*/

.security-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px 0;
  border-bottom: 1px solid #f1f5f9;
}

.security-item:first-child {
  padding-top: 0;
}

.security-item:last-child {
  border-bottom: 0;
}

.security-item > svg {
  color: #475569;
  flex-shrink: 0;
}

.security-description {
  flex: 1;
  min-width: 0;
}

.security-description strong {
  display: block;
  font-size: 12px;
  font-weight: 650;
}

.security-description span {
  display: block;
  margin-top: 5px;
  font-size: 11px;
  color: #64748b;
  line-height: 1.6;
}

.status {
  display: inline-flex;
  align-items: center;
  padding: 5px 9px;
  border-radius: 5px;
  font-size: 10px;
  font-weight: 650;
}

.success {
  color: #15803d;
}

.warning {
  color: #b45309;
}

.status.success,
.summary-icon.success {
  background: #f0fdf4;
}

.status.warning,
.summary-icon.warning {
  background: #fffbeb;
}

.status.neutral {
  color: #475569;
  background: #f1f5f9;
}

/*
|--------------------------------------------------------------------------
| Current Session
|--------------------------------------------------------------------------
*/

.session-panel,
.access-panel {
  margin-bottom: 24px;
}

.session-heading {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 15px;
  padding-bottom: 20px;
  margin-bottom: 24px;
  border-bottom: 1px solid #e5e7eb;
}

.session-heading .panel-heading {
  padding: 0;
  margin: 0;
  border: 0;
}

.session-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 25px;
}

.session-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  padding-top: 22px;
  margin-top: 25px;
  border-top: 1px solid #e5e7eb;
}

.countdown {
  display: flex;
  align-items: center;
  gap: 12px;
  color: #475569;
}

.countdown span {
  display: block;
  margin-bottom: 5px;
  font-size: 11px;
}

.countdown strong {
  display: block;
  font-size: 25px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

/*
|--------------------------------------------------------------------------
| Buttons
|--------------------------------------------------------------------------
*/

.button {
  display: inline-flex;
  justify-content: center;
  align-items: center;
  gap: 8px;
  padding: 11px 15px;
  border: 1px solid;
  border-radius: 7px;
  font-family: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.secondary-button {
  background: #ffffff;
  border-color: #dbe1e8;
  color: #334155;
}

.secondary-button:hover:not(:disabled) {
  background: #f8fafc;
}

.danger-button {
  background: #ffffff;
  border-color: #fecaca;
  color: #b91c1c;
}

.danger-button:hover:not(:disabled) {
  background: #fef2f2;
}

.button:disabled {
  opacity: .5;
  cursor: not-allowed;
}

.button:focus-visible {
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

/*
|--------------------------------------------------------------------------
| Information and Alerts
|--------------------------------------------------------------------------
*/

.information-box {
  display: flex;
  align-items: flex-start;
  gap: 9px;
  padding: 13px;
  margin-top: 22px;
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  border-radius: 7px;
  color: #64748b;
}

.information-box svg,
.alert svg {
  flex-shrink: 0;
}

.information-box p {
  margin: 0;
  font-size: 11px;
  line-height: 1.7;
}

.alert {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 17px;
  margin-bottom: 22px;
  border: 1px solid;
  border-radius: 8px;
}

.alert strong {
  font-size: 13px;
}

.alert p {
  margin: 6px 0 0;
  font-size: 12px;
  line-height: 1.7;
}

.error-alert {
  background: #fff1f2;
  border-color: #fecdd3;
  color: #9f1239;
}

.warning-alert {
  background: #fffbeb;
  border-color: #fde68a;
  color: #92400e;
}

/*
|--------------------------------------------------------------------------
| Roles and Permissions
|--------------------------------------------------------------------------
*/

.access-information {
  display: flex;
  align-items: flex-start;
  gap: 18px;
  padding: 20px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
}

.access-information > svg {
  flex-shrink: 0;
  color: #475569;
}

.access-information h3 {
  margin: 0;
  font-size: 14px;
  font-weight: 650;
}

.access-information p {
  margin: 8px 0 13px;
  font-size: 12px;
  line-height: 1.8;
  color: #64748b;
}

.security-footer {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 8px;
  padding: 12px;
  font-size: 11px;
  color: #64748b;
  text-align: center;
}

/*
|--------------------------------------------------------------------------
| Responsive Design
|--------------------------------------------------------------------------
*/

@media (max-width: 1300px) {

  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

}

@media (max-width: 1100px) {

  .content-grid {
    grid-template-columns: 1fr;
  }

  .session-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

}

@media (max-width: 768px) {

  .dashboard-header,
  .welcome-banner,
  .session-heading,
  .session-footer {
    flex-direction: column;
    align-items: stretch;
  }

  .dashboard-header h1 {
    font-size: 25px;
  }

  .welcome-banner {
    padding: 22px;
  }

  .welcome-banner h2 {
    font-size: 20px;
  }

  .employee-avatar {
    width: 56px;
    height: 56px;
    font-size: 20px;
  }

  .welcome-status {
    align-self: flex-start;
  }

  .summary-grid {
    gap: 12px;
  }

  .summary-card {
    padding: 15px;
  }

  .summary-value {
    font-size: 19px;
  }

  .dashboard-panel {
    padding: 18px;
  }

}

@media (max-width: 480px) {

  .summary-grid,
  .profile-grid,
  .session-grid {
    grid-template-columns: 1fr;
  }

  .security-item {
    flex-wrap: wrap;
  }

  .access-information {
    flex-direction: column;
  }

}

@media (prefers-reduced-motion: reduce) {

  .spinning {
    animation: none;
  }

}

</style>