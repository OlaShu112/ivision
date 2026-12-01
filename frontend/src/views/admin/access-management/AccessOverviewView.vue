<script setup>
import {
  ref,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import { useRouter } from 'vue-router'

import {
  Users,
  UserCheck,
  UserPlus,
  UserX,
  ShieldCheck,
  ShieldAlert,
  Building2,
  Mail,
  Monitor,
  ClipboardCheck,
  History,
  KeyRound,
  LockKeyhole,
  RefreshCw,
  ArrowUpRight,
  AlertTriangle,
  LoaderCircle,
  Activity,
  CheckCircle2,
  Clock,
} from 'lucide-vue-next'

import {
  accessOverviewApi,
} from '@/api/accessManagement'

const router = useRouter()

const overview = ref(null)
const loading = ref(false)
const error = ref('')

let requestVersion = 0

/*
|--------------------------------------------------------------------------
| Dashboard Statistics
|--------------------------------------------------------------------------
*/

const statistics = computed(() => {

  const data = overview.value

  return [

    {
      label: 'Total Employees',
      value: data?.employees?.total,
      description: 'Registered platform employees',
      icon: Users,
      colour: 'blue',
    },

    {
      label: 'Active Employees',
      value: data?.employees?.active,
      description: 'Active employment records',
      icon: UserCheck,
      colour: 'green',
    },

    {
      label: 'Pending Onboarding',
      value: data?.employees?.invited,
      description: 'Employees awaiting onboarding',
      icon: UserPlus,
      colour: 'amber',
    },

    {
      label: 'Suspended Employees',
      value: data?.employees?.suspended,
      description: 'Restricted employee accounts',
      icon: UserX,
      colour: 'red',
    },

    {
      label: 'Administrative Roles',
      value: data?.roles?.total,
      description: 'All registered platform roles',
      icon: ShieldCheck,
      colour: 'purple',
    },

    {
      label: 'Active Departments',
      value: data?.departments?.active,
      description: 'Organisational departments',
      icon: Building2,
      colour: 'blue',
    },

    {
      label: 'Registered Permissions',
      value: data?.permissions?.total_permissions,
      description: 'Platform permission catalogue',
      icon: KeyRound,
      colour: 'purple',
    },

    {
      label: 'Pending Invitations',
      value: data?.invitations?.pending,
      description: 'Unexpired employee invitations',
      icon: Mail,
      colour: 'amber',
    },

    {
      label: 'Active Sessions',
      value: data?.sessions?.active,
      description: data?.sessions?.available
        ? 'Tracked authentication sessions'
        : 'Session tracking not implemented',
      icon: Monitor,
      colour: 'blue',
    },

    {
      label: 'Pending Access Reviews',
      value: data?.reviews?.pending,
      description: 'Administrative access reviews',
      icon: ClipboardCheck,
      colour: 'amber',
    },

    {
      label: 'Access Audit Records',
      value: data?.audit?.total,
      description: 'Employee access audit records',
      icon: History,
      colour: 'green',
    },

    {
      label: 'Protected Roles',
      value: data?.roles?.protected,
      description: 'Protected administrative roles',
      icon: LockKeyhole,
      colour: 'purple',
    },

  ]
})

/*
|--------------------------------------------------------------------------
| Security Configuration
|--------------------------------------------------------------------------
*/

const securityControls = computed(() => {

  const security = overview.value?.security

  if (!security) return []

  return [

    {
      label: 'Access Management',
      description: 'Platform identity management configuration',
      status: security.access_management_enabled
        ? 'Enabled'
        : 'Disabled',
      tone: security.access_management_enabled
        ? 'green'
        : 'amber',
    },

    {
      label: 'Employee Authentication',
      description: 'Employee access feature flag',
      status: security.staff_access_enabled
        ? 'Enabled in configuration'
        : 'Restricted',
      tone: 'amber',
    },

    {
      label: 'Employee Provisioning',
      description: 'Creation of employee identities',
      status: security.staff_provisioning_enabled
        ? 'Enabled in configuration'
        : 'Restricted',
      tone: 'amber',
    },

    {
      label: 'Multi-factor Authentication Policy',
      description: 'Configured MFA requirement',
      status: security.mfa_policy_required
        ? 'Required by policy'
        : 'Not required',
      tone: 'amber',
    },

    {
      label: 'MFA Enforcement',
      description: 'Verified authentication enforcement',
      status: security.mfa_enforcement_verified
        ? 'Verified'
        : 'Not verified',
      tone: security.mfa_enforcement_verified
        ? 'green'
        : 'amber',
    },

    {
      label: 'Permission Enforcement',
      description: 'Platform-wide authorisation verification',
      status: security.permission_enforcement_verified
        ? 'Verified'
        : 'Pending verification',
      tone: security.permission_enforcement_verified
        ? 'green'
        : 'amber',
    },

    {
      label: 'Access Audit Storage',
      description: 'Administrative audit database availability',
      status: security.audit_storage_available
        ? 'Available'
        : 'Unavailable',
      tone: security.audit_storage_available
        ? 'green'
        : 'red',
    },

  ]
})

/*
|--------------------------------------------------------------------------
| Administrative Shortcuts
|--------------------------------------------------------------------------
*/

const quickActions = [

  {
    label: 'Manage Employees',
    description: 'Employee directory and role assignments',
    icon: Users,
    route: 'admin.access.users',
  },

  {
    label: 'Create New Role',
    description: 'Define an administrative role',
    icon: ShieldCheck,
    route: 'admin.access.roles.create',
  },

  {
    label: 'Manage Roles',
    description: 'Review existing administrative roles',
    icon: KeyRound,
    route: 'admin.access.roles',
  },

  {
    label: 'Manage Departments',
    description: 'Organisational structure',
    icon: Building2,
    route: 'admin.access.departments',
  },

]

/*
|--------------------------------------------------------------------------
| Permission Statistics
|--------------------------------------------------------------------------
*/

const permissionCoverage = computed(() => {

  const total = Number(
    overview.value?.permissions?.total_permissions || 0
  )

  const verified = Number(
    overview.value?.permissions?.verified_permissions || 0
  )

  if (total <= 0) return 0

  return Math.min(
    100,
    Math.max(
      0,
      Math.round((verified / total) * 100)
    )
  )
})

/*
|--------------------------------------------------------------------------
| Load Dashboard
|--------------------------------------------------------------------------
*/

async function loadOverview() {

  const version = ++requestVersion

  loading.value = true
  error.value = ''
  overview.value = null

  try {

    const response = await accessOverviewApi.overview()

    if (version !== requestVersion) return

    const data = response?.data

    if (
      !data ||
      !data.employees ||
      !data.roles ||
      !data.departments ||
      !data.permissions ||
      !data.invitations ||
      !data.reviews ||
      !data.sessions ||
      !data.audit ||
      !data.security ||
      !Array.isArray(data.recent_activity)
    ) {

      throw new Error(
        'The Access Overview API returned an invalid response.'
      )

    }

    overview.value = data

  } catch (exception) {

    if (version !== requestVersion) return

    overview.value = null

    error.value =
      exception?.message ||
      'Unable to retrieve Access Management statistics.'

  } finally {

    if (version === requestVersion) {

      loading.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Navigation
|--------------------------------------------------------------------------
*/

async function navigateTo(routeName) {

  if (!router.hasRoute(routeName)) {

    error.value =
      'This administration page is not yet available.'

    return

  }

  try {

    await router.push({
      name: routeName,
    })

  } catch (exception) {

    error.value =
      exception?.message ||
      'Unable to open the administration page.'

  }

}

/*
|--------------------------------------------------------------------------
| Formatting
|--------------------------------------------------------------------------
*/

function formatNumber(value) {

  if (value === null || value === undefined) {

    return '—'

  }

  const number = Number(value)

  if (!Number.isFinite(number)) {

    return '—'

  }

  return new Intl.NumberFormat('en-GB').format(number)

}

function formatDate(value) {

  if (!value) return '—'

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {

    return String(value)

  }

  return new Intl.DateTimeFormat('en-GB', {

    dateStyle: 'medium',

    timeStyle: 'short',

  }).format(date)

}

function formatAction(action) {

  if (!action) return 'Administrative event'

  return String(action)
    .replace(/[._-]/g, ' ')
    .replace(/\b\w/g, character =>
      character.toUpperCase()
    )

}

/*
|--------------------------------------------------------------------------
| Component Lifecycle
|--------------------------------------------------------------------------
*/

onMounted(loadOverview)

onBeforeUnmount(() => {

  requestVersion++

})
</script>

<template>
  <section class="access-overview">

    <!-- Dashboard Header -->

    <header class="overview-header panel">

      <div>

        <div class="eyebrow">

          <ShieldCheck :size="15" />

          IVISION SECURITY

        </div>

        <h2>Access Overview</h2>

        <p>
          Monitor platform identities, administrative roles,
          permissions and organisational security.
        </p>

        <div
          v-if="overview?.generated_at"
          class="last-updated"
        >

          <Clock :size="13" />

          Last updated:
          {{ formatDate(overview.generated_at) }}

        </div>

      </div>

      <button
        class="refresh-button"
        :disabled="loading"
        @click="loadOverview"
      >

        <RefreshCw
          :size="16"
          :class="{ spinning: loading }"
        />

        Refresh Dashboard

      </button>

    </header>

    <!-- Error State -->

    <div
      v-if="error"
      class="error-panel"
      role="alert"
    >

      <AlertTriangle :size="21" />

      <div>

        <strong>Unable to load dashboard</strong>

        <p>{{ error }}</p>

      </div>

      <button
        :disabled="loading"
        @click="loadOverview"
      >

        Try Again

      </button>

    </div>

    <!-- Loading State -->

    <section
      v-if="loading"
      class="panel loading-panel"
      role="status"
    >

      <LoaderCircle
        :size="32"
        class="spinning"
      />

      <h3>Loading Access Overview</h3>

      <p>
        Retrieving platform security statistics.
      </p>

    </section>

    <template v-else-if="overview">

      <!-- Security Restriction Notice -->

     <!--
<div
  v-if="
    !overview.security.staff_access_enabled ||
    !overview.security.staff_provisioning_enabled
  "
  class="security-notice"
>
  <LockKeyhole :size="23" />

  <div>
    <strong>
      Employee access restrictions are in place
    </strong>

    <p>
      One or more employee access features remain
      disabled while secure onboarding, authentication
      and permission enforcement are being completed.
    </p>
  </div>
</div>
-->
      <!-- Dashboard Statistics -->

      <div class="statistics-grid">

        <article
          v-for="statistic in statistics"
          :key="statistic.label"
          class="statistic-card panel"
        >

          <div class="statistic-heading">

            <span>{{ statistic.label }}</span>

            <div
              class="statistic-icon"
              :class="statistic.colour"
            >

              <component
                :is="statistic.icon"
                :size="20"
              />

            </div>

          </div>

          <strong class="statistic-value">

            {{ formatNumber(statistic.value) }}

          </strong>

          <p>{{ statistic.description }}</p>

        </article>

      </div>

      <!-- Security and Permissions -->

      <div class="dashboard-grid">

        <section class="panel">

          <div class="section-heading">

            <div>

              <h3>Security Configuration</h3>

              <p>
                Current configuration and verification status.
              </p>

            </div>

            <ShieldCheck :size="22" />

          </div>

          <div
            v-for="control in securityControls"
            :key="control.label"
            class="security-row"
          >

            <div>

              <strong>{{ control.label }}</strong>

              <p>{{ control.description }}</p>

            </div>

            <span
              class="status-badge"
              :class="control.tone"
            >

              {{ control.status }}

            </span>

          </div>

        </section>

        <section class="panel">

          <div class="section-heading">

            <div>

              <h3>Permission Governance</h3>

              <p>
                Permission registry and enforcement readiness.
              </p>

            </div>

            <KeyRound :size="22" />

          </div>

          <div class="coverage-heading">

            <span>Registry verification</span>

            <strong>{{ permissionCoverage }}%</strong>

          </div>

          <div
            class="progress-track"
            role="progressbar"
            aria-label="Permission registry verification"
            :aria-valuenow="permissionCoverage"
            aria-valuemin="0"
            aria-valuemax="100"
          >

            <div
              class="progress-value"
              :style="{
                width: `${permissionCoverage}%`
              }"
            />

          </div>

          <div class="permission-summary">

            <div>

              <span>Registered permissions</span>

              <strong>
                {{
                  formatNumber(
                    overview.permissions.total_permissions
                  )
                }}
              </strong>

            </div>

            <div>

              <span>Verified permissions</span>

              <strong>
                {{
                  formatNumber(
                    overview.permissions.verified_permissions
                  )
                }}
              </strong>

            </div>

            <div>

              <span>Assignable permissions</span>

              <strong>
                {{
                  formatNumber(
                    overview.permissions.assignable_permissions
                  )
                }}
              </strong>

            </div>

            <div>

              <span>Protected permissions</span>

              <strong>
                {{
                  formatNumber(
                    overview.permissions.protected_permissions
                  )
                }}
              </strong>

            </div>

            <div>

              <span>Sensitive permissions</span>

              <strong>
                {{
                  formatNumber(
                    overview.permissions.sensitive_permissions
                  )
                }}
              </strong>

            </div>

            <div>

              <span>Pending verification</span>

              <strong>
                {{
                  formatNumber(
                    overview.permissions.pending_permissions
                  )
                }}
              </strong>

            </div>

          </div>

          <div class="information-notice">

            <ShieldAlert :size="19" />

            <p>
              Registry verification is not equivalent to
              platform-wide security testing. Unverified
              permissions must not be granted to employees.
            </p>

          </div>

        </section>

      </div>

      <!-- Role Distribution -->

      <div class="dashboard-grid">

        <section class="panel">

          <div class="section-heading">

            <div>

              <h3>Administrative Role Distribution</h3>

              <p>
                Current role lifecycle statistics.
              </p>

            </div>

            <ShieldCheck :size="22" />

          </div>

          <div
            v-for="item in [
              {
                label: 'Active Roles',
                value: overview.roles.active,
                colour: 'green'
              },
              {
                label: 'Draft Roles',
                value: overview.roles.draft,
                colour: 'amber'
              },
              {
                label: 'Inactive Roles',
                value: overview.roles.inactive,
                colour: 'neutral'
              },
              {
                label: 'Archived Roles',
                value: overview.roles.archived,
                colour: 'red'
              }
            ]"
            :key="item.label"
            class="distribution-row"
          >

            <div>

              <span
                class="distribution-dot"
                :class="item.colour"
              />

              {{ item.label }}

            </div>

            <strong>
              {{ formatNumber(item.value) }}
            </strong>

          </div>

          <button
            class="text-button"
            @click="navigateTo('admin.access.roles')"
          >

            View Role Management

            <ArrowUpRight :size="15" />

          </button>

        </section>

        <!-- Access Reviews -->

        <section class="panel">

          <div class="section-heading">

            <div>

              <h3>Access Review Monitoring</h3>

              <p>
                Administrative access review records.
              </p>

            </div>

            <ClipboardCheck :size="22" />

          </div>

          <div class="review-grid">

            <article>

              <Clock :size="22" />

              <strong>
                {{ formatNumber(overview.reviews.pending) }}
              </strong>

              <span>Pending</span>

            </article>

            <article>

              <CheckCircle2 :size="22" />

              <strong>
                {{ formatNumber(overview.reviews.completed) }}
              </strong>

              <span>Completed</span>

            </article>

            <article>

              <AlertTriangle :size="22" />

              <strong>
                {{ formatNumber(overview.reviews.overdue) }}
              </strong>

              <span>Overdue</span>

            </article>

          </div>

          <p class="muted-note">
            Review creation and completion workflows
            are not yet implemented.
          </p>

        </section>

      </div>

      <!-- Recent Activity -->

      <section class="panel">

        <div class="section-heading">

          <div>

            <h3>Recent Administrative Activity</h3>

            <p>
              Latest recorded role history and access audit events.
            </p>

          </div>

          <Activity :size="22" />

        </div>

        <div
          v-if="!overview.recent_activity.length"
          class="empty-state"
        >

          <History :size="35" />

          <h3>No recorded activity</h3>

          <p>
            Recorded administrative changes will appear here.
          </p>

        </div>

        <div
          v-else
          class="table-wrapper"
        >

          <table>

            <thead>

              <tr>

                <th>Activity</th>

                <th>Subject</th>

                <th>Administrator</th>

                <th>Date and Time</th>

              </tr>

            </thead>

            <tbody>

              <tr
                v-for="event in overview.recent_activity"
                :key="event.id"
              >

                <td>

                  <div class="activity-name">

                    <div class="activity-icon">

                      <Activity :size="15" />

                    </div>

                    <strong>
                      {{ formatAction(event.action) }}
                    </strong>

                  </div>

                </td>

                <td class="subject-name">

                  {{ event.subject_type }}

                  #{{ event.subject_id }}

                </td>

                <td>

                  {{
                    event.administrator_name ||
                    `Administrator #${event.administrator_id}`
                  }}

                </td>

                <td>

                  {{ formatDate(event.created_at) }}

                </td>

              </tr>

            </tbody>

          </table>

        </div>

      </section>

      <!-- Quick Actions -->

      <section class="panel">

        <div class="section-heading">

          <div>

            <h3>Quick Actions</h3>

            <p>
              Access available administrative functions.
            </p>

          </div>

        </div>

        <div class="quick-actions-grid">

          <button
            v-for="action in quickActions"
            :key="action.route"
            class="quick-action"
            :disabled="!router.hasRoute(action.route)"
            @click="navigateTo(action.route)"
          >

            <div class="quick-action-icon">

              <component
                :is="action.icon"
                :size="21"
              />

            </div>

            <div class="quick-action-content">

              <strong>{{ action.label }}</strong>

              <span>{{ action.description }}</span>

            </div>

            <ArrowUpRight :size="16" />

          </button>

        </div>

      </section>

    </template>

  </section>
</template>

<style scoped>
.access-overview {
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

.overview-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  flex-wrap: wrap;
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 7px;
  color: #64748b;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.4px;
}

h2 {
  font-size: 27px;
  font-weight: 700;
  margin: 10px 0;
  letter-spacing: -0.7px;
}

h3 {
  font-size: 16px;
  margin: 0 0 6px;
  font-weight: 650;
}

p {
  font-size: 13px;
  line-height: 1.6;
  color: #64748b;
  margin: 5px 0;
}

.last-updated {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 14px;
  font-size: 11px;
  color: #64748b;
}

button {
  cursor: pointer;
  font: inherit;
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.refresh-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  background: #111827;
  color: #ffffff;
  border: 1px solid #111827;
  border-radius: 7px;
  padding: 11px 16px;
  font-size: 12px;
  font-weight: 600;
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
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  font-size: 12px;
  font-weight: 600;
  color: #64748b;
}

.statistic-icon {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.statistic-icon.blue {
  background: #eff6ff;
  color: #2563eb;
}

.statistic-icon.green {
  background: #ecfdf5;
  color: #059669;
}

.statistic-icon.amber {
  background: #fffbeb;
  color: #d97706;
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
  font-size: 30px;
  font-weight: 700;
  margin: 16px 0 6px;
  letter-spacing: -0.8px;
}

.statistic-card p {
  font-size: 11px;
}

.dashboard-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
}

.section-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 15px;
  padding-bottom: 18px;
  margin-bottom: 8px;
  border-bottom: 1px solid #e2e8f0;
}

.section-heading > svg {
  color: #64748b;
  flex-shrink: 0;
}

.security-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 14px;
  padding: 14px 0;
  border-bottom: 1px solid #f1f5f9;
}

.security-row:last-child {
  border-bottom: none;
}

.security-row strong {
  font-size: 12px;
  font-weight: 600;
}

.security-row p {
  font-size: 11px;
}

.status-badge {
  padding: 5px 9px;
  border-radius: 5px;
  font-size: 10px;
  font-weight: 600;
  text-align: center;
}

.status-badge.green {
  background: #dcfce7;
  color: #166534;
}

.status-badge.amber {
  background: #fef3c7;
  color: #92400e;
}

.status-badge.red {
  background: #fee2e2;
  color: #991b1b;
}

.coverage-heading {
  display: flex;
  justify-content: space-between;
  font-size: 13px;
  margin-top: 20px;
}

.progress-track {
  height: 8px;
  background: #e2e8f0;
  border-radius: 10px;
  overflow: hidden;
  margin: 12px 0 20px;
}

.progress-value {
  height: 100%;
  background: #2563eb;
  border-radius: 10px;
  transition: width 0.3s ease;
}

.permission-summary {
  display: flex;
  flex-direction: column;
}

.permission-summary > div {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 15px;
  padding: 13px 0;
  border-bottom: 1px solid #f1f5f9;
  font-size: 12px;
}

.permission-summary span {
  color: #64748b;
}

.information-notice,
.security-notice,
.error-panel {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 17px;
  border-radius: 9px;
}

.information-notice {
  margin-top: 20px;
  background: #f8fafc;
  color: #475569;
}

.information-notice p {
  font-size: 12px;
  margin: 0;
}

.security-notice {
  background: #fffbeb;
  border: 1px solid #fde68a;
  color: #92400e;
}

.security-notice strong {
  font-size: 13px;
}

.security-notice p {
  color: #92400e;
  font-size: 12px;
}

.information-notice svg,
.security-notice svg,
.error-panel svg {
  flex-shrink: 0;
}

.distribution-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 0;
  border-bottom: 1px solid #f1f5f9;
  font-size: 13px;
}

.distribution-row > div {
  display: flex;
  align-items: center;
  gap: 10px;
}

.distribution-dot {
  width: 9px;
  height: 9px;
  border-radius: 50%;
}

.distribution-dot.green {
  background: #16a34a;
}

.distribution-dot.amber {
  background: #d97706;
}

.distribution-dot.neutral {
  background: #94a3b8;
}

.distribution-dot.red {
  background: #dc2626;
}

.text-button {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin-top: 18px;
  border: 0;
  padding: 0;
  background: transparent;
  color: #2563eb;
  font-size: 12px;
  font-weight: 600;
}

.review-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
  margin-top: 20px;
}

.review-grid article {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  padding: 20px 10px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
}

.review-grid article svg {
  color: #64748b;
}

.review-grid strong {
  font-size: 25px;
}

.review-grid span {
  font-size: 11px;
  color: #64748b;
}

.muted-note {
  margin-top: 20px;
  font-size: 12px;
}

.table-wrapper {
  overflow-x: auto;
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
  font-weight: 600;
}

.activity-name {
  display: flex;
  align-items: center;
  gap: 10px;
}

.activity-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  background: #f1f5f9;
  border-radius: 7px;
  color: #475569;
}

.subject-name {
  text-transform: capitalize;
}

.quick-actions-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
  margin-top: 20px;
}

.quick-action {
  display: flex;
  align-items: center;
  gap: 13px;
  padding: 17px;
  text-align: left;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  color: #172033;
  transition: background 0.2s;
}

.quick-action:hover:not(:disabled) {
  background: #f8fafc;
  border-color: #94a3b8;
}

.quick-action-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 42px;
  height: 42px;
  flex-shrink: 0;
  background: #f1f5f9;
  border-radius: 8px;
}

.quick-action-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.quick-action-content strong {
  font-size: 12px;
}

.quick-action-content span {
  font-size: 11px;
  color: #64748b;
}

.empty-state,
.loading-panel {
  text-align: center;
  padding: 55px 20px;
  color: #64748b;
}

.empty-state h3,
.loading-panel h3 {
  margin-top: 14px;
}

.error-panel {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
}

.error-panel > div {
  flex: 1;
}

.error-panel p {
  color: #991b1b;
}

.error-panel button {
  padding: 8px 12px;
  background: #ffffff;
  border: 1px solid #fecaca;
  border-radius: 6px;
  color: #991b1b;
  font-size: 12px;
}

.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 1200px) {
  .statistics-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 950px) {
  .statistics-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .dashboard-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) {
  .statistics-grid,
  .quick-actions-grid {
    grid-template-columns: 1fr;
  }

  .panel {
    padding: 17px;
  }

  .security-row {
    align-items: flex-start;
  }

  .review-grid {
    gap: 6px;
  }

  .review-grid article {
    padding: 15px 5px;
  }
}
</style>