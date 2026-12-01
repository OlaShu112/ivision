<script setup>

import {
  ref,
  computed,
  watch,
  onBeforeUnmount,
} from 'vue'

import {
  useRoute,
  useRouter,
} from 'vue-router'

import {
  ArrowLeft,
  ArrowRight,
  ShieldCheck,
  ShieldAlert,
  Users,
  KeyRound,
  History,
  Pencil,
  RefreshCw,
  Building2,
  CalendarDays,
  AlertTriangle,
  LoaderCircle,
  LockKeyhole,
  Layers,
  Info,
  X,
} from 'lucide-vue-next'

import {
  accessRoleApi,
} from '@/api/accessManagement'

import RoleStatusBadge from '@/components/admin/access-management/RoleStatusBadge.vue'

import RoleActionMenu from '@/components/admin/access-management/RoleActionMenu.vue'

import RoleConfirmationModal from '@/components/admin/access-management/RoleConfirmationModal.vue'

import PermissionImpactModal from '@/components/admin/access-management/PermissionImpactModal.vue'

import {
  useRoleLifecycle,
} from '@/composables/useRoleLifecycle'

/*
|--------------------------------------------------------------------------
| Router
|--------------------------------------------------------------------------
*/

const route = useRoute()

const router = useRouter()

/*
|--------------------------------------------------------------------------
| Page State
|--------------------------------------------------------------------------
*/

const role = ref(null)

const loading = ref(false)

const error = ref('')

const actionError = ref('')

let requestVersion = 0

/*
|--------------------------------------------------------------------------
| Role Identifier
|--------------------------------------------------------------------------
*/

const roleId = computed(() => {

  return String(route.params.id ?? '')

})

/*
|--------------------------------------------------------------------------
| Role Protection
|--------------------------------------------------------------------------
*/

const protectedRole = computed(() => {

  return Boolean(

    role.value?.is_system

    || role.value?.is_protected

  )

})

const editableRole = computed(() => {

  return Boolean(

    role.value

    && !protectedRole.value

    && ['draft', 'active', 'inactive'].includes(
      role.value.status
    )

  )

})

/*
|--------------------------------------------------------------------------
| Role Permissions
|--------------------------------------------------------------------------
*/

const rolePermissions = computed(() => {

  if (!Array.isArray(role.value?.permissions)) {

    return []

  }

  return [

    ...new Set(

      role.value.permissions

        .map(permission => {

          if (typeof permission === 'string') {

            return permission

          }

          return permission?.permission

        })

        .filter(permission => {

          return (

            typeof permission === 'string'

            && permission.length > 0

          )

        })

    ),

  ].sort()

})

const permissionPreview = computed(() => {

  return rolePermissions.value.slice(0, 12)

})

const remainingPermissions = computed(() => {

  return Math.max(

    0,

    rolePermissions.value.length
      - permissionPreview.value.length

  )

})

/*
|--------------------------------------------------------------------------
| Role Lifecycle Management
|--------------------------------------------------------------------------
*/

const {
  selectedRole,
  selectedAction,
  confirmationOpen,
  impactOpen,
  busy: lifecycleBusy,
  error: lifecycleError,
  successMessage: lifecycleSuccess,
  openConfirmation,
  closeConfirmation,
  openImpact,
  closeImpact,
  executeAction,
  clearMessages,
} = useRoleLifecycle({

  onSuccess: async (updatedRole, action) => {

    /*
    |--------------------------------------------------------------------------
    | Duplicate Role
    |--------------------------------------------------------------------------
    |
    | A duplicated role has a new identifier.
    | Open the newly created role when possible.
    |
    */

    if (

      action === 'duplicate'

      && updatedRole?.id

    ) {

      const navigated = await navigateTo(

        `/admin/access/roles/${encodeURIComponent(updatedRole.id)}`

      )

      if (!navigated) {

        throw new Error(
          'The new role was created but could not be opened.'
        )

      }

      return

    }

    /*
    |--------------------------------------------------------------------------
    | Refresh Existing Role
    |--------------------------------------------------------------------------
    */

    const refreshed = await loadRole()

    if (!refreshed) {

      throw new Error(
        'Unable to refresh the role details.'
      )

    }

  },

})

/*
|--------------------------------------------------------------------------
| Page Interaction State
|--------------------------------------------------------------------------
*/

const interactionDisabled = computed(() => {

  return Boolean(

    loading.value

    || lifecycleBusy.value

    || confirmationOpen.value

    || impactOpen.value

  )

})

/*
|--------------------------------------------------------------------------
| Role Navigation
|--------------------------------------------------------------------------
*/

const basePath = computed(() => {

  return `/admin/access/roles/${encodeURIComponent(roleId.value)}`

})

const navigationItems = computed(() => [

  {

    label: 'Overview',

    path: basePath.value,

    icon: Info,

    active: true,

  },

  {

    label: 'Permissions',

    path: `${basePath.value}/permissions`,

    icon: KeyRound,

    active: false,

  },

  {

    label: 'Assigned Users',

    path: `${basePath.value}/users`,

    icon: Users,

    active: false,

  },

  {

    label: 'History',

    path: `${basePath.value}/history`,

    icon: History,

    active: false,

  },

])

/*
|--------------------------------------------------------------------------
| Load Role Details
|--------------------------------------------------------------------------
*/

async function loadRole() {

  const currentRequest = ++requestVersion

  const requestedId = roleId.value

  error.value = ''

  actionError.value = ''

  role.value = null

  if (!/^[1-9]\d*$/.test(requestedId)) {

    error.value = 'Invalid role identifier.'

    loading.value = false

    return false

  }

  loading.value = true

  try {

    const response = await accessRoleApi.show(
      requestedId
    )

    if (currentRequest !== requestVersion) {

      return false

    }

    const data = response?.data

    if (

      !data

      || typeof data !== 'object'

      || Array.isArray(data)

      || String(data.id) !== requestedId

    ) {

      throw new Error(
        'The server returned invalid role information.'
      )

    }

    role.value = data

    return true

  } catch (exception) {

    if (currentRequest === requestVersion) {

      role.value = null

      error.value = exception?.message
        || 'Unable to retrieve role details.'

    }

    return false

  } finally {

    if (currentRequest === requestVersion) {

      loading.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Refresh Role Details
|--------------------------------------------------------------------------
*/

async function refreshRole() {

  if (interactionDisabled.value) {

    return

  }

  await loadRole()

}

/*
|--------------------------------------------------------------------------
| Navigation Handler
|--------------------------------------------------------------------------
*/

async function navigateTo(path) {

  actionError.value = ''

  try {

    const destination = router.resolve(path)

    const matched = destination.matched.some(
      record => {

        return (

          (

            record.path === '/admin/access/roles'

            || record.path.startsWith(
              '/admin/access/roles/'
            )

          )

          && !record.path.includes('pathMatch')

          && !record.path.includes('(.*)')

        )

      }
    )

    if (!matched) {

      actionError.value =
        'The requested Role Management page has not been registered yet.'

      return false

    }

    if (destination.fullPath === route.fullPath) {

      return true

    }

    const failure = await router.push(path)

    if (failure) {

      actionError.value =
        'Navigation to the requested page was not completed.'

      return false

    }

    return true

  } catch (exception) {

    actionError.value = exception?.message
      || 'Unable to open the requested page.'

    return false

  }

}

/*
|--------------------------------------------------------------------------
| Return to Role Management
|--------------------------------------------------------------------------
*/

async function returnToRoles() {

  if (interactionDisabled.value) {

    return

  }

  await navigateTo(
    '/admin/access/roles'
  )

}

/*
|--------------------------------------------------------------------------
| Edit Role
|--------------------------------------------------------------------------
*/

async function editRole() {

  if (

    interactionDisabled.value

    || !editableRole.value

  ) {

    return

  }

  await navigateTo(
    `${basePath.value}/edit`
  )

}

/*
|--------------------------------------------------------------------------
| Handle Role Actions
|--------------------------------------------------------------------------
*/

async function handleRoleAction({
  action,
  role: actionRole,
} = {}) {

  if (

    interactionDisabled.value

    || !role.value

    || !actionRole

    || String(actionRole.id) !== roleId.value

    || !action

  ) {

    return

  }

  actionError.value = ''

  /*
  |--------------------------------------------------------------------------
  | Navigation Actions
  |--------------------------------------------------------------------------
  */

  const destinations = {

    view: basePath.value,

    edit: `${basePath.value}/edit`,

    permissions: `${basePath.value}/permissions`,

    users: `${basePath.value}/users`,

    history: `${basePath.value}/history`,

  }

  if (

    Object.prototype.hasOwnProperty.call(
      destinations,
      action
    )

  ) {

    if (

      action === 'edit'

      && !editableRole.value

    ) {

      actionError.value =
        'Protected or archived roles cannot be edited.'

      return

    }

    await navigateTo(
      destinations[action]
    )

    return

  }

  /*
  |--------------------------------------------------------------------------
  | Permission Impact Assessment
  |--------------------------------------------------------------------------
  */

  if (action === 'impact') {

    openImpact(role.value)

    return

  }

  /*
  |--------------------------------------------------------------------------
  | Lifecycle Operations
  |--------------------------------------------------------------------------
  */

  const lifecycleActions = [

    'activate',

    'deactivate',

    'archive',

    'duplicate',

  ]

  if (lifecycleActions.includes(action)) {

    if (!editableRole.value) {

      actionError.value =
        'Protected or archived roles cannot be modified.'

      return

    }

    const opened = openConfirmation(

      action,

      role.value

    )

    if (!opened) {

      actionError.value =
        'This operation is unavailable for the current role status.'

    }

    return

  }

  actionError.value =
    'The requested role action is not supported.'

}

/*
|--------------------------------------------------------------------------
| Permission Impact
|--------------------------------------------------------------------------
*/

function showPermissionImpact() {

  if (

    interactionDisabled.value

    || !role.value

  ) {

    return

  }

  openImpact(role.value)

}

/*
|--------------------------------------------------------------------------
| Format Dates
|--------------------------------------------------------------------------
*/

function formatDate(value, includeTime = false) {

  if (!value) {

    return '—'

  }

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {

    return '—'

  }

  const options = {

    day: '2-digit',

    month: 'short',

    year: 'numeric',

  }

  if (includeTime) {

    options.hour = '2-digit'

    options.minute = '2-digit'

  }

  return new Intl.DateTimeFormat(

    'en-GB',

    options

  ).format(date)

}

/*
|--------------------------------------------------------------------------
| Format Permission Names
|--------------------------------------------------------------------------
*/

function formatPermission(permission) {

  return permission

    .replace(/[._-]+/g, ' ')

    .replace(/\b\w/g, character => {

      return character.toUpperCase()

    })

}

/*
|--------------------------------------------------------------------------
| Format Role Status
|--------------------------------------------------------------------------
*/

function formatStatus(status) {

  if (!status) {

    return 'Unknown'

  }

  return status.charAt(0).toUpperCase()
    + status.slice(1)

}

/*
|--------------------------------------------------------------------------
| Watch Role Identifier
|--------------------------------------------------------------------------
|
| Vue Router may reuse this component when navigating between roles.
| Reload the role whenever its identifier changes.
|
*/

watch(

  roleId,

  () => {

    closeConfirmation()

    closeImpact()

    clearMessages()

    loadRole()

  },

  {

    immediate: true,

  }

)

/*
|--------------------------------------------------------------------------
| Component Cleanup
|--------------------------------------------------------------------------
*/

onBeforeUnmount(() => {

  requestVersion++

})

</script>

<template>

  <section class="role-details-page">

    <!-- Breadcrumb Navigation -->

    <nav
      class="breadcrumb"
      aria-label="Breadcrumb"
    >

      <button
        type="button"
        :disabled="interactionDisabled"
        @click="returnToRoles"
      >

        <ArrowLeft :size="16" />

        Role Management

      </button>

      <span class="breadcrumb-divider">
        /
      </span>

      <span aria-current="page">

        {{ role?.name || 'Role Details' }}

      </span>

    </nav>

    <!-- Success Message -->

    <div
      v-if="lifecycleSuccess"
      class="message-panel success-message"
      role="status"
      aria-live="polite"
    >

      <ShieldCheck :size="20" />

      <span>{{ lifecycleSuccess }}</span>

      <button
        type="button"
        class="dismiss-button"
        aria-label="Dismiss success message"
        :disabled="lifecycleBusy"
        @click="clearMessages"
      >

        <X :size="17" />

      </button>

    </div>

    <!-- Action Error -->

    <div
      v-if="actionError"
      class="message-panel error-message"
      role="alert"
    >

      <AlertTriangle :size="20" />

      <span>{{ actionError }}</span>

      <button
        type="button"
        class="dismiss-button"
        aria-label="Dismiss error"
        @click="actionError = ''"
      >

        <X :size="17" />

      </button>

    </div>

    <!-- Loading State -->

    <div
      v-if="loading"
      class="state-card"
      role="status"
      aria-live="polite"
    >

      <LoaderCircle
        :size="38"
        class="spinner"
      />

      <h3>Loading role details</h3>

      <p>
        Retrieving role information and permissions.
      </p>

    </div>

    <!-- API Error State -->

    <div
      v-else-if="error"
      class="state-card"
      role="alert"
    >

      <AlertTriangle
        :size="38"
        class="error-icon"
      />

      <h3>Unable to load role</h3>

      <p>{{ error }}</p>

      <div class="state-actions">

        <button
          type="button"
          class="secondary-button"
          @click="returnToRoles"
        >

          <ArrowLeft :size="16" />

          Back to Roles

        </button>

        <button
          type="button"
          class="primary-button"
          @click="refreshRole"
        >

          <RefreshCw :size="16" />

          Try Again

        </button>

      </div>

    </div>

    <!-- Role Details -->

    <template v-else-if="role">

      <!-- Role Header -->

      <header class="role-header">

        <div class="role-identity">

          <div class="role-icon">

            <ShieldCheck :size="32" />

          </div>

          <div class="role-heading">

            <span class="eyebrow">

              Platform Administration

            </span>

            <h1>{{ role.name }}</h1>

            <p>

              {{
                role.department?.name
                  || 'Platform Administration'
              }}

              <span class="separator">·</span>

              {{
                role.is_system
                  ? 'System Role'
                  : 'Custom Role'
              }}

            </p>

            <div class="role-badges">

              <RoleStatusBadge
                :status="role.status"
                :is-system="Boolean(role.is_system)"
                :is-protected="Boolean(role.is_protected)"
              />

              <span class="version-badge">

                Version {{ role.version ?? '—' }}

              </span>

            </div>

          </div>

        </div>

        <div class="header-actions">

          <button
            type="button"
            class="secondary-button"
            :disabled="interactionDisabled"
            aria-label="Refresh role details"
            @click="refreshRole"
          >

            <RefreshCw :size="17" />

            Refresh

          </button>

          <button
            v-if="editableRole"
            type="button"
            class="primary-button"
            :disabled="interactionDisabled"
            @click="editRole"
          >

            <Pencil :size="16" />

            Edit Role

          </button>

          <RoleActionMenu
            :role="role"
            :disabled="interactionDisabled"
            @action="handleRoleAction"
          />

        </div>

      </header>

      <!-- Protected Role Warning -->

      <div
        v-if="protectedRole"
        class="protection-panel"
      >

        <LockKeyhole :size="22" />

        <div>

          <h3>Protected administrative role</h3>

          <p>

            This role is protected against ordinary
            modification, deactivation and archival.

            Its information remains available for
            authorised administrative inspection.

          </p>

        </div>

      </div>

      <!-- Archived Role Warning -->

      <div
        v-if="role.status === 'archived'"
        class="archive-panel"
      >

        <Info :size="22" />

        <div>

          <h3>Archived role</h3>

          <p>

            This role is retained for historical and
            administrative reference. It cannot be
            modified through ordinary role operations.

          </p>

        </div>

      </div>

      <!-- Role Statistics -->

      <div class="statistics-grid">

        <article class="statistic-card">

          <div class="statistic-heading">

            <span>Role Permissions</span>

            <KeyRound :size="19" />

          </div>

          <strong>

            {{ role.permission_count ?? '—' }}

          </strong>

          <small>

            Permissions associated with this role

          </small>

          <button
            type="button"
            class="text-button"
            :disabled="interactionDisabled"
            @click="
              navigateTo(`${basePath}/permissions`)
            "
          >

            View Permissions

            <ArrowRight :size="14" />

          </button>

        </article>

        <article class="statistic-card">

          <div class="statistic-heading">

            <span>Assigned Users</span>

            <Users :size="19" />

          </div>

          <strong>

            {{ role.assigned_users_count ?? '—' }}

          </strong>

          <small>

            Current role assignments reported by the API

          </small>

          <button
            type="button"
            class="text-button"
            :disabled="interactionDisabled"
            @click="
              navigateTo(`${basePath}/users`)
            "
          >

            View Assigned Users

            <ArrowRight :size="14" />

          </button>

        </article>

        <article class="statistic-card">

          <div class="statistic-heading">

            <span>Role Version</span>

            <History :size="19" />

          </div>

          <strong>

            {{ role.version ?? '—' }}

          </strong>

          <small>

            Current configuration version

          </small>

          <button
            type="button"
            class="text-button"
            :disabled="interactionDisabled"
            @click="
              navigateTo(`${basePath}/history`)
            "
          >

            View Role History

            <ArrowRight :size="14" />

          </button>

        </article>

      </div>

      <!-- Role Navigation -->

      <nav
        class="role-navigation"
        aria-label="Role management sections"
      >

        <button
          v-for="item in navigationItems"
          :key="item.label"
          type="button"
          class="navigation-button"
          :class="{
            'navigation-active': item.active,
          }"
          :aria-current="
            item.active ? 'page' : undefined
          "
          :disabled="interactionDisabled"
          @click="navigateTo(item.path)"
        >

          <component
            :is="item.icon"
            :size="17"
          />

          {{ item.label }}

        </button>

      </nav>

      <!-- Main Content -->

      <div class="details-grid">

        <!-- Role Information -->

        <article class="details-card">

          <header class="card-heading">

            <div>

              <h2>Role Information</h2>

              <p>

                Administrative role configuration
                and organisational information.

              </p>

            </div>

            <Info :size="20" />

          </header>

          <dl class="information-list">

            <div class="information-row">

              <dt>Role Name</dt>

              <dd>{{ role.name }}</dd>

            </div>

            <div class="information-row">

              <dt>Role Identifier</dt>

              <dd>{{ role.id }}</dd>

            </div>

            <div class="information-row">

              <dt>Role Slug</dt>

              <dd>{{ role.slug || '—' }}</dd>

            </div>

            <div class="information-row">

              <dt>Organisation</dt>

              <dd>IVISION Platform Administration</dd>

            </div>

            <div class="information-row">

              <dt>Department</dt>

              <dd>

                <Building2 :size="15" />

                {{
                  role.department?.name
                    || 'Platform Administration'
                }}

              </dd>

            </div>

            <div class="information-row">

              <dt>Scope</dt>

              <dd class="capitalise">

                {{ role.scope || '—' }}

              </dd>

            </div>

            <div class="information-row">

              <dt>Role Type</dt>

              <dd>

                {{
                  role.is_system
                    ? 'System'
                    : 'Custom'
                }}

              </dd>

            </div>

            <div class="information-row">

              <dt>Status</dt>

              <dd>

                {{ formatStatus(role.status) }}

              </dd>

            </div>

            <div class="information-row">

              <dt>Protection</dt>

              <dd>

                <LockKeyhole
                  v-if="protectedRole"
                  :size="15"
                />

                {{
                  protectedRole
                    ? 'Protected'
                    : 'Standard Role'
                }}

              </dd>

            </div>

            <div class="information-row">

              <dt>Version</dt>

              <dd>{{ role.version ?? '—' }}</dd>

            </div>

          </dl>

          <div class="description-section">

            <h3>Role Description</h3>

            <p>

              {{
                role.description
                  || 'No description has been provided for this role.'
              }}

            </p>

          </div>

        </article>

        <!-- Administrative Information -->

        <div class="side-column">

          <article class="details-card">

            <header class="card-heading">

              <div>

                <h2>Administrative Information</h2>

                <p>

                  Creation and modification records.

                </p>

              </div>

              <CalendarDays :size="20" />

            </header>

            <dl class="information-list">

              <div class="information-row">

                <dt>Created</dt>

                <dd>

                  {{ formatDate(role.created_at, true) }}

                </dd>

              </div>

              <div class="information-row">

                <dt>Last Updated</dt>

                <dd>

                  {{ formatDate(role.updated_at, true) }}

                </dd>

              </div>

              <div class="information-row">

                <dt>Created By</dt>

                <dd>

                  {{
                    role.created_by
                      ? `Administrator #${role.created_by}`
                      : '—'
                  }}

                </dd>

              </div>

              <div class="information-row">

                <dt>Last Updated By</dt>

                <dd>

                  {{
                    role.updated_by
                      ? `Administrator #${role.updated_by}`
                      : '—'
                  }}

                </dd>

              </div>

              <div
                v-if="role.activated_at"
                class="information-row"
              >

                <dt>Activated</dt>

                <dd>

                  {{ formatDate(role.activated_at, true) }}

                </dd>

              </div>

              <div
                v-if="role.archived_at"
                class="information-row"
              >

                <dt>Archived</dt>

                <dd>

                  {{ formatDate(role.archived_at, true) }}

                </dd>

              </div>

            </dl>

          </article>

          <!-- Permission Impact Card -->

          <article class="details-card">

            <header class="card-heading">

              <div>

                <h2>Permission Impact</h2>

                <p>

                  Assess the potential consequences
                  of changing this role.

                </p>

              </div>

              <ShieldAlert :size="20" />

            </header>

            <div class="impact-content">

              <div class="impact-notice">

                <AlertTriangle :size="19" />

                <p>

                  Changes to role permissions or status
                  may affect employees assigned to
                  this role.

                </p>

              </div>

              <button
                type="button"
                class="secondary-button full-width"
                :disabled="interactionDisabled"
                @click="showPermissionImpact"
              >

                <ShieldAlert :size="17" />

                Assess Permission Impact

              </button>

            </div>

          </article>

        </div>

      </div>

      <!-- Permission Preview -->

      <article class="details-card">

        <header class="card-heading">

          <div>

            <h2>Permission Overview</h2>

            <p>

              Preview permissions associated with
              the current role configuration.

            </p>

          </div>

          <KeyRound :size="20" />

        </header>

        <div
          v-if="permissionPreview.length"
          class="permission-grid"
        >

          <div
            v-for="permission in permissionPreview"
            :key="permission"
            class="permission-item"
          >

            <div class="permission-icon">

              <KeyRound :size="17" />

            </div>

            <div class="permission-information">

              <strong>

                {{ formatPermission(permission) }}

              </strong>

              <small>{{ permission }}</small>

            </div>

          </div>

        </div>

        <div
          v-else
          class="permission-empty"
        >

          <Layers :size="30" />

          <h3>

            No permissions returned

          </h3>

          <p>

            Open the dedicated Permissions page
            to inspect the complete role configuration.

          </p>

        </div>

        <footer class="card-footer">

          <span>

            {{
              remainingPermissions
                ? `${remainingPermissions} additional permissions`
                : `${permissionPreview.length} permissions displayed`
            }}

          </span>

          <button
            type="button"
            class="secondary-button"
            :disabled="interactionDisabled"
            @click="
              navigateTo(`${basePath}/permissions`)
            "
          >

            {{
              editableRole
                ? 'Manage Permissions'
                : 'View Permissions'
            }}

            <ArrowRight :size="16" />

          </button>

        </footer>

      </article>

      <!-- Security Information -->

      <div class="security-notice">

        <ShieldCheck :size="21" />

        <div>

          <strong>

            Administrative access control

          </strong>

          <p>

            Role changes are subject to backend
            authorisation, role protection rules,
            version validation and audit requirements.

            A role marked as active does not by itself
            guarantee that employee access is enabled.

          </p>

        </div>

      </div>

    </template>

    <!-- Role Confirmation Modal -->

    <RoleConfirmationModal
      :open="confirmationOpen"
      :role="selectedRole"
      :action="selectedAction"
      :busy="lifecycleBusy"
      :error="lifecycleError"
      @close="closeConfirmation"
      @confirm="executeAction"
    />

    <!-- Permission Impact Modal -->

    <PermissionImpactModal
      :open="impactOpen"
      :role="selectedRole"
      @close="closeImpact"
    />

  </section>

</template>

<style scoped>

/*
|--------------------------------------------------------------------------
| Page Layout
|--------------------------------------------------------------------------
*/

.role-details-page {
  display: flex;
  flex-direction: column;
  gap: 24px;
  min-width: 0;
  color: #172033;
}

/*
|--------------------------------------------------------------------------
| Breadcrumb
|--------------------------------------------------------------------------
*/

.breadcrumb {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  font-size: 12px;
  color: #64748b;
}

.breadcrumb button {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 0;
  border: none;
  background: transparent;
  color: #475569;
  font: inherit;
  cursor: pointer;
}

.breadcrumb button:hover:not(:disabled) {
  color: #111827;
}

.breadcrumb-divider {
  color: #cbd5e1;
}

/*
|--------------------------------------------------------------------------
| Role Header
|--------------------------------------------------------------------------
*/

.role-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 24px;
  padding: 25px;
  border: 1px solid #e2e8f0;
  border-radius: 11px;
  background: #ffffff;
}

.role-identity {
  display: flex;
  align-items: flex-start;
  gap: 18px;
  min-width: 0;
}

.role-icon {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  width: 70px;
  height: 70px;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  background: #f8fafc;
  color: #334155;
}

.role-heading {
  min-width: 0;
}

.eyebrow {
  display: block;
  margin-bottom: 7px;
  color: #64748b;
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.role-heading h1 {
  margin: 0 0 9px;
  color: #111827;
  font-size: 26px;
  font-weight: 650;
  letter-spacing: -0.035em;
  overflow-wrap: anywhere;
}

.role-heading p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.7;
}

.separator {
  margin: 0 5px;
}

.role-badges {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 9px;
  margin-top: 13px;
}

.version-badge {
  display: inline-flex;
  align-items: center;
  padding: 5px 9px;
  border: 1px solid #e2e8f0;
  border-radius: 5px;
  background: #f8fafc;
  color: #475569;
  font-size: 11px;
}

.header-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 9px;
}

/*
|--------------------------------------------------------------------------
| Buttons
|--------------------------------------------------------------------------
*/

.primary-button,
.secondary-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 40px;
  padding: 10px 15px;
  border-radius: 7px;
  font-family: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.primary-button {
  border: 1px solid #111827;
  background: #111827;
  color: #ffffff;
}

.primary-button:hover:not(:disabled) {
  background: #334155;
  border-color: #334155;
}

.secondary-button {
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #334155;
}

.secondary-button:hover:not(:disabled) {
  background: #f8fafc;
  border-color: #94a3b8;
}

.text-button {
  display: inline-flex;
  align-items: center;
  align-self: flex-start;
  gap: 7px;
  padding: 0;
  border: none;
  background: transparent;
  color: #334155;
  font-family: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.text-button:hover:not(:disabled) {
  color: #315fc5;
}

.full-width {
  width: 100%;
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/*
|--------------------------------------------------------------------------
| Statistics
|--------------------------------------------------------------------------
*/

.statistics-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18px;
}

.statistic-card {
  display: flex;
  flex-direction: column;
  gap: 13px;
  min-width: 0;
  padding: 22px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #ffffff;
}

.statistic-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  color: #64748b;
  font-size: 13px;
}

.statistic-heading svg {
  flex-shrink: 0;
}

.statistic-card > strong {
  color: #111827;
  font-size: 32px;
  font-weight: 650;
  letter-spacing: -0.04em;
  font-variant-numeric: tabular-nums;
}

.statistic-card small {
  color: #64748b;
  font-size: 11px;
  line-height: 1.6;
}

.statistic-card .text-button {
  margin-top: auto;
  padding-top: 7px;
}

/*
|--------------------------------------------------------------------------
| Navigation
|--------------------------------------------------------------------------
*/

.role-navigation {
  display: flex;
  gap: 8px;
  padding: 0 12px;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  background: #ffffff;
  overflow-x: auto;
}

.navigation-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  gap: 8px;
  padding: 16px 15px;
  border: none;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: #64748b;
  font-family: inherit;
  font-size: 13px;
  font-weight: 550;
  white-space: nowrap;
  cursor: pointer;
}

.navigation-button:hover:not(:disabled) {
  color: #111827;
}

.navigation-active {
  border-bottom-color: #111827;
  color: #111827;
  font-weight: 650;
}

/*
|--------------------------------------------------------------------------
| Details Layout
|--------------------------------------------------------------------------
*/

.details-grid {
  display: grid;
  grid-template-columns:
    minmax(0, 1.35fr)
    minmax(0, 1fr);
  align-items: start;
  gap: 20px;
}

.side-column {
  display: flex;
  flex-direction: column;
  gap: 20px;
  min-width: 0;
}

.details-card {
  min-width: 0;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #ffffff;
}

.card-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 15px;
  padding: 20px;
  border-bottom: 1px solid #e2e8f0;
}

.card-heading > svg {
  flex-shrink: 0;
  color: #64748b;
}

.card-heading h2 {
  margin: 0 0 7px;
  color: #111827;
  font-size: 16px;
  font-weight: 650;
}

.card-heading p {
  margin: 0;
  color: #64748b;
  font-size: 12px;
  line-height: 1.7;
}

/*
|--------------------------------------------------------------------------
| Information Rows
|--------------------------------------------------------------------------
*/

.information-list {
  margin: 0;
  padding: 0 20px;
}

.information-row {
  display: grid;
  grid-template-columns:
    minmax(0, 0.8fr)
    minmax(0, 1.2fr);
  align-items: start;
  gap: 15px;
  padding: 16px 0;
}

.information-row + .information-row {
  border-top: 1px solid #f1f5f9;
}

.information-row dt {
  color: #64748b;
  font-size: 12px;
  line-height: 1.6;
}

.information-row dd {
  display: flex;
  align-items: center;
  gap: 7px;
  margin: 0;
  color: #334155;
  font-size: 12px;
  font-weight: 550;
  line-height: 1.6;
  overflow-wrap: anywhere;
}

.information-row dd svg {
  flex-shrink: 0;
}

.capitalise {
  text-transform: capitalize;
}

/*
|--------------------------------------------------------------------------
| Role Description
|--------------------------------------------------------------------------
*/

.description-section {
  padding: 20px;
  border-top: 1px solid #e2e8f0;
}

.description-section h3 {
  margin: 0 0 10px;
  color: #334155;
  font-size: 13px;
  font-weight: 650;
}

.description-section p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.8;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

/*
|--------------------------------------------------------------------------
| Permission Impact
|--------------------------------------------------------------------------
*/

.impact-content {
  display: flex;
  flex-direction: column;
  gap: 15px;
  padding: 20px;
}

.impact-notice {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 14px;
  border: 1px solid #fde68a;
  border-radius: 7px;
  background: #fffbeb;
  color: #92400e;
}

.impact-notice svg {
  flex-shrink: 0;
}

.impact-notice p {
  margin: 0;
  font-size: 12px;
  line-height: 1.7;
}

/*
|--------------------------------------------------------------------------
| Permission Overview
|--------------------------------------------------------------------------
*/

.permission-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
  padding: 20px;
}

.permission-item {
  display: flex;
  align-items: center;
  gap: 11px;
  min-width: 0;
  padding: 13px;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
}

.permission-icon {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  width: 34px;
  height: 34px;
  border-radius: 7px;
  background: #f1f5f9;
  color: #475569;
}

.permission-information {
  display: flex;
  flex-direction: column;
  gap: 5px;
  min-width: 0;
}

.permission-information strong {
  color: #334155;
  font-size: 12px;
  font-weight: 600;
  overflow-wrap: anywhere;
}

.permission-information small {
  color: #64748b;
  font-size: 10px;
  overflow-wrap: anywhere;
}

.permission-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  padding: 40px 20px;
  text-align: center;
  color: #64748b;
}

.permission-empty h3 {
  margin: 0;
  color: #334155;
  font-size: 14px;
}

.permission-empty p {
  max-width: 380px;
  margin: 0;
  font-size: 12px;
  line-height: 1.7;
}

.card-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 15px;
  padding: 16px 20px;
  border-top: 1px solid #e2e8f0;
}

.card-footer > span {
  color: #64748b;
  font-size: 12px;
}

/*
|--------------------------------------------------------------------------
| Protected and Archived Roles
|--------------------------------------------------------------------------
*/

.protection-panel,
.archive-panel,
.security-notice {
  display: flex;
  align-items: flex-start;
  gap: 13px;
  padding: 18px;
  border-radius: 8px;
}

.protection-panel {
  border: 1px solid #bfdbfe;
  background: #eff6ff;
  color: #1e40af;
}

.archive-panel {
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  color: #475569;
}

.security-notice {
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  color: #475569;
}

.protection-panel svg,
.archive-panel svg,
.security-notice svg {
  flex-shrink: 0;
}

.protection-panel h3,
.archive-panel h3,
.security-notice strong {
  display: block;
  margin: 0 0 7px;
  font-size: 13px;
  font-weight: 650;
}

.protection-panel p,
.archive-panel p,
.security-notice p {
  margin: 0;
  font-size: 12px;
  line-height: 1.8;
}

/*
|--------------------------------------------------------------------------
| Messages
|--------------------------------------------------------------------------
*/

.message-panel {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 15px 18px;
  border-radius: 8px;
  font-size: 13px;
  line-height: 1.7;
}

.message-panel > svg {
  flex-shrink: 0;
}

.message-panel > span {
  flex: 1;
  min-width: 0;
  overflow-wrap: anywhere;
}

.success-message {
  border: 1px solid #bbf7d0;
  background: #f0fdf4;
  color: #166534;
}

.error-message {
  border: 1px solid #fecaca;
  background: #fef2f2;
  color: #991b1b;
}

.dismiss-button {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  width: 28px;
  height: 28px;
  padding: 4px;
  border: none;
  border-radius: 5px;
  background: transparent;
  color: inherit;
  cursor: pointer;
}

.dismiss-button:hover:not(:disabled) {
  background: rgb(0 0 0 / 5%);
}

/*
|--------------------------------------------------------------------------
| Loading and Error States
|--------------------------------------------------------------------------
*/

.state-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 15px;
  min-height: 280px;
  padding: 50px 20px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #ffffff;
  color: #64748b;
  text-align: center;
}

.state-card h3 {
  margin: 0;
  color: #334155;
  font-size: 17px;
  font-weight: 650;
}

.state-card p {
  max-width: 450px;
  margin: 0;
  font-size: 13px;
  line-height: 1.7;
  overflow-wrap: anywhere;
}

.state-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 10px;
  margin-top: 5px;
}

.error-icon {
  color: #b91c1c;
}

.spinner {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {

  to {
    transform: rotate(360deg);
  }

}

/*
|--------------------------------------------------------------------------
| Accessibility
|--------------------------------------------------------------------------
*/

button:focus-visible {
  outline: 2px solid #315fc5;
  outline-offset: 3px;
}

/*
|--------------------------------------------------------------------------
| Responsive Layout
|--------------------------------------------------------------------------
*/

@media (max-width: 1200px) {

  .permission-grid {
    grid-template-columns:
      repeat(2, minmax(0, 1fr));
  }

}

@media (max-width: 1024px) {

  .details-grid {
    grid-template-columns: 1fr;
  }

  .statistics-grid {
    gap: 12px;
  }

  .statistic-card {
    padding: 18px;
  }

}

@media (max-width: 768px) {

  .role-header {
    padding: 20px;
  }

  .statistics-grid {
    grid-template-columns: 1fr;
  }

  .role-heading h1 {
    font-size: 22px;
  }

  .header-actions {
    width: 100%;
  }

  .role-navigation {
    padding: 0 5px;
  }

  .navigation-button {
    padding: 14px 12px;
    font-size: 12px;
  }

}

@media (max-width: 480px) {

  .role-details-page {
    gap: 18px;
  }

  .role-header {
    padding: 16px;
  }

  .role-icon {
    width: 48px;
    height: 48px;
    border-radius: 9px;
  }

  .role-icon svg {
    width: 25px;
    height: 25px;
  }

  .role-identity {
    gap: 12px;
  }

  .permission-grid {
    grid-template-columns: 1fr;
    padding: 15px;
  }

  .information-row {
    grid-template-columns: 1fr;
    gap: 6px;
  }

  .card-heading,
  .description-section,
  .impact-content {
    padding: 15px;
  }

  .information-list {
    padding: 0 15px;
  }

  .card-footer {
    align-items: flex-start;
    flex-direction: column;
  }

  .message-panel {
    align-items: flex-start;
  }

}

@media (prefers-reduced-motion: reduce) {

  .spinner {
    animation: none;
  }

}

</style>