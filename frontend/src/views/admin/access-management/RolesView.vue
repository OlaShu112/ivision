<script setup>

import {
  ref,
  reactive,
  onMounted,
} from 'vue'

import {
  useRouter,
  isNavigationFailure,
  NavigationFailureType,
} from 'vue-router'

import {
  Plus,
  Search,
  ShieldCheck,
  RefreshCw,
  ChevronLeft,
  ChevronRight,
  AlertTriangle,
  LoaderCircle,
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
| Vue Router
|--------------------------------------------------------------------------
*/

const router = useRouter()

/*
|--------------------------------------------------------------------------
| Role Management State
|--------------------------------------------------------------------------
*/

const roles = ref([])

const loading = ref(false)

const error = ref('')

const actionError = ref('')

const filters = reactive({

  search: '',

  status: '',

  type: '',

  page: 1,

  per_page: 25,

})

const pagination = reactive({

  current_page: 1,

  last_page: 1,

  total: 0,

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

  onSuccess: async () => {

    const refreshed = await loadRoles(
      pagination.current_page
    )

    if (!refreshed) {

      throw new Error(
        'Unable to refresh the role list.'
      )

    }

  },

})

/*
|--------------------------------------------------------------------------
| Build Role Search Parameters
|--------------------------------------------------------------------------
*/

function buildSearchParameters(page) {

  const params = {

    page,

    per_page: filters.per_page,

  }

  if (filters.search.trim()) {

    params.search = filters.search.trim()

  }

  if (filters.status) {

    params.status = filters.status

  }

  if (filters.type) {

    params.type = filters.type

  }

  return params

}

/*
|--------------------------------------------------------------------------
| Apply Pagination Metadata
|--------------------------------------------------------------------------
*/

function applyPagination(meta = {}) {

  pagination.current_page = Math.max(
    1,
    Number(meta.current_page) || 1
  )

  pagination.last_page = Math.max(
    1,
    Number(meta.last_page) || 1
  )

  pagination.total = Math.max(
    0,
    Number(meta.total) || 0
  )

  filters.page = pagination.current_page

}

/*
|--------------------------------------------------------------------------
| Load Platform Roles
|--------------------------------------------------------------------------
*/

async function loadRoles(page = 1) {

  if (loading.value) {

    return false

  }

  loading.value = true

  error.value = ''

  actionError.value = ''

  const requestedPage = Math.max(
    1,
    Number(page) || 1
  )

  filters.page = requestedPage

  try {

    const params = buildSearchParameters(
      requestedPage
    )

    let response = await accessRoleApi.index(
      params
    )

    if (!Array.isArray(response?.data)) {

      throw new Error(
        'The server returned an invalid role list.'
      )

    }

    /*
    |--------------------------------------------------------------------------
    | Pagination Recovery
    |--------------------------------------------------------------------------
    |
    | A lifecycle operation may cause a role to disappear from the
    | current filtered results. If the current page no longer exists,
    | retrieve the last available page.
    |
    */

    const lastPage = Math.max(
      1,
      Number(response.meta?.last_page) || 1
    )

    if (requestedPage > lastPage) {

      response = await accessRoleApi.index({

        ...params,

        page: lastPage,

      })

      if (!Array.isArray(response?.data)) {

        throw new Error(
          'Unable to retrieve the available role page.'
        )

      }

    }

    roles.value = response.data

    applyPagination(
      response.meta || {}
    )

    return true

  } catch (exception) {

    roles.value = []

    applyPagination()

    error.value = exception?.message
      || 'Unable to load platform roles.'

    return false

  } finally {

    loading.value = false

  }

}

/*
|--------------------------------------------------------------------------
| Submit Role Search
|--------------------------------------------------------------------------
*/

async function submitSearch() {

  if (
    loading.value
    || lifecycleBusy.value
  ) {

    return

  }

  clearMessages()

  await loadRoles(1)

}

/*
|--------------------------------------------------------------------------
| Reset Role Filters
|--------------------------------------------------------------------------
*/

async function resetFilters() {

  if (
    loading.value
    || lifecycleBusy.value
  ) {

    return

  }

  filters.search = ''

  filters.status = ''

  filters.type = ''

  filters.page = 1

  clearMessages()

  await loadRoles(1)

}

/*
|--------------------------------------------------------------------------
| Refresh Platform Roles
|--------------------------------------------------------------------------
*/

async function refreshRoles() {

  if (
    loading.value
    || lifecycleBusy.value
  ) {

    return

  }

  await loadRoles(
    pagination.current_page
  )

}

/*
|--------------------------------------------------------------------------
| Format Dates
|--------------------------------------------------------------------------
*/

function formatDate(value) {

  if (!value) {

    return '—'

  }

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {

    return '—'

  }

  return new Intl.DateTimeFormat('en-GB', {

    day: '2-digit',

    month: 'short',

    year: 'numeric',

  }).format(date)

}

/*
|--------------------------------------------------------------------------
| Role Protection
|--------------------------------------------------------------------------
*/

function isProtectedRole(role) {

  return Boolean(

    role?.is_system

    || role?.is_protected

  )

}

function isEditableRole(role) {

  return Boolean(

    role

    && !isProtectedRole(role)

    && ['draft', 'active', 'inactive'].includes(
      role.status
    )

  )

}

/*
|--------------------------------------------------------------------------
| Navigate to Role Management Pages
|--------------------------------------------------------------------------
*/

async function navigateToRolePage(path) {

  actionError.value = ''

  try {

    const destination = router.resolve(path)

    /*
    |--------------------------------------------------------------------------
    | Validate Registered Route
    |--------------------------------------------------------------------------
    |
    | Prevent navigation to missing pages or catch-all routes.
    |
    */

    const matchedRoute = destination.matched.some(
      record => {

        const routePath = record.path

        return (

          routePath.startsWith(
            '/admin/access/roles/'
          )

          && !routePath.includes('pathMatch')

          && !routePath.includes('(.*)')

        )

      }
    )

    if (!matchedRoute) {

      actionError.value =
        'This Role Management page has not been registered yet.'

      return false

    }

    const failure = await router.push(path)

    if (

      failure

      && !isNavigationFailure(
        failure,
        NavigationFailureType.duplicated
      )

    ) {

      actionError.value =
        'Navigation to the requested role page was not completed.'

      return false

    }

    return true

  } catch (exception) {

    actionError.value = exception?.message
      || 'Unable to open the requested role page.'

    return false

  }

}

/*
|--------------------------------------------------------------------------
| Create New Role
|--------------------------------------------------------------------------
*/

async function createRole() {

  if (
    loading.value
    || lifecycleBusy.value
    || confirmationOpen.value
    || impactOpen.value
  ) {

    return

  }

  await navigateToRolePage(
    '/admin/access/roles/create'
  )

}

/*
|--------------------------------------------------------------------------
| Role Action Handlers
|--------------------------------------------------------------------------
|
| RoleActionMenu emits:
|
| {
|   action: action.key,
|   role: props.role
| }
|
| Navigation actions open dedicated administration pages.
| Lifecycle actions open the confirmation modal.
| Impact assessment opens the read-only impact modal.
|
*/

async function handleRoleAction({
  action,
  role,
} = {}) {

  if (

    lifecycleBusy.value

    || loading.value

    || confirmationOpen.value

    || impactOpen.value

    || !role?.id

    || !action

  ) {

    return

  }

  actionError.value = ''

  const roleId = encodeURIComponent(
    role.id
  )

  const basePath =
    `/admin/access/roles/${roleId}`

  /*
  |--------------------------------------------------------------------------
  | Role Navigation Actions
  |--------------------------------------------------------------------------
  */

  const destinations = {

    view: basePath,

    edit: `${basePath}/edit`,

    permissions: `${basePath}/permissions`,

    users: `${basePath}/users`,

    history: `${basePath}/history`,

  }

  if (

    Object.prototype.hasOwnProperty.call(
      destinations,
      action
    )

  ) {

    if (

      action === 'edit'

      && !isEditableRole(role)

    ) {

      actionError.value =
        'Protected or archived roles cannot be edited.'

      return

    }

    await navigateToRolePage(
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

    handlePermissionImpact(role)

    return

  }

  /*
  |--------------------------------------------------------------------------
  | Role Lifecycle Operations
  |--------------------------------------------------------------------------
  */

  const lifecycleActions = [

    'activate',

    'deactivate',

    'archive',

    'duplicate',

  ]

  if (lifecycleActions.includes(action)) {

    if (!isEditableRole(role)) {

      actionError.value =
        'Protected or archived roles cannot be modified.'

      return

    }

    /*
    |--------------------------------------------------------------------------
    | Open Confirmation
    |--------------------------------------------------------------------------
    |
    | The composable expects the action first and the role second.
    |
    */

    const opened = openConfirmation(
      action,
      role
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
| Open Permission Impact Assessment
|--------------------------------------------------------------------------
*/

function handlePermissionImpact(role) {

  if (

    lifecycleBusy.value

    || loading.value

    || confirmationOpen.value

    || impactOpen.value

    || !role?.id

  ) {

    return

  }

  actionError.value = ''

  openImpact(role)

}

/*
|--------------------------------------------------------------------------
| Execute Confirmed Lifecycle Operation
|--------------------------------------------------------------------------
*/

async function handleLifecycleConfirmation(payload) {

  if (

    lifecycleBusy.value

    || !confirmationOpen.value

  ) {

    return

  }

  actionError.value = ''

  await executeAction(payload)

}

/*
|--------------------------------------------------------------------------
| Pagination
|--------------------------------------------------------------------------
*/

async function previousPage() {

  if (

    loading.value

    || lifecycleBusy.value

    || pagination.current_page <= 1

  ) {

    return

  }

  await loadRoles(
    pagination.current_page - 1
  )

}

async function nextPage() {

  if (

    loading.value

    || lifecycleBusy.value

    || pagination.current_page >= pagination.last_page

  ) {

    return

  }

  await loadRoles(
    pagination.current_page + 1
  )

}

/*
|--------------------------------------------------------------------------
| Dismiss Administrative Messages
|--------------------------------------------------------------------------
*/

function dismissActionError() {

  actionError.value = ''

}

function dismissSuccessMessage() {

  clearMessages()

}

/*
|--------------------------------------------------------------------------
| Initialise Role Management
|--------------------------------------------------------------------------
*/

onMounted(() => {

  loadRoles()

})

</script>

<template>

  <section class="roles-page">

    <!--
    |--------------------------------------------------------------------------
    | Page Heading
    |--------------------------------------------------------------------------
    -->

    <header class="page-heading">

      <div>

        <div class="page-eyebrow">

          <ShieldCheck
            :size="15"
            aria-hidden="true"
          />

          Access Management

        </div>

        <h2>Role Management</h2>

        <p>
          Create and manage administrative roles
          and employee permissions.
        </p>

      </div>

      <button
        type="button"
        class="primary-button"
        :disabled="
          loading
          || lifecycleBusy
          || confirmationOpen
          || impactOpen
        "
        @click="createRole"
      >

        <Plus
          :size="18"
          aria-hidden="true"
        />

        Create Role

      </button>

    </header>

    <!--
    |--------------------------------------------------------------------------
    | Role Lifecycle Success Message
    |--------------------------------------------------------------------------
    -->

    <div
      v-if="lifecycleSuccess"
      class="role-success-message"
      role="status"
      aria-live="polite"
    >

      <ShieldCheck
        :size="20"
        aria-hidden="true"
      />

      <span class="message-content">

        {{ lifecycleSuccess }}

      </span>

      <button
        type="button"
        class="message-dismiss-button"
        aria-label="Dismiss success message"
        :disabled="lifecycleBusy"
        @click="dismissSuccessMessage"
      >

        <X
          :size="17"
          aria-hidden="true"
        />

      </button>

    </div>

    <!--
    |--------------------------------------------------------------------------
    | Role Action Error Message
    |--------------------------------------------------------------------------
    -->

    <div
      v-if="actionError"
      class="role-action-error"
      role="alert"
      aria-live="assertive"
    >

      <AlertTriangle
        :size="20"
        aria-hidden="true"
      />

      <span class="message-content">

        {{ actionError }}

      </span>

      <button
        type="button"
        class="message-dismiss-button"
        aria-label="Dismiss role action error"
        @click="dismissActionError"
      >

        <X
          :size="17"
          aria-hidden="true"
        />

      </button>

    </div>

    <!--
    |--------------------------------------------------------------------------
    | Role Summary
    |--------------------------------------------------------------------------
    -->

    <div class="summary-grid">

      <article class="summary-card">

        <div class="summary-heading">

          <span>Total Roles</span>

          <ShieldCheck
            :size="18"
            aria-hidden="true"
          />

        </div>

        <strong>

          {{
            loading || error
              ? '—'
              : pagination.total
          }}

        </strong>

        <small>
          Matching current filters
        </small>

      </article>

      <article class="summary-card">

        <div class="summary-heading">

          <span>Roles on this page</span>

          <ShieldCheck
            :size="18"
            aria-hidden="true"
          />

        </div>

        <strong>

          {{
            loading || error
              ? '—'
              : roles.length
          }}

        </strong>

        <small>
          Current page results
        </small>

      </article>

      <article class="summary-card">

        <div class="summary-heading">

          <span>Active roles on this page</span>

          <ShieldCheck
            :size="18"
            aria-hidden="true"
          />

        </div>

        <strong>

          {{
            loading || error
              ? '—'
              : roles.filter(
                  role => role.status === 'active'
                ).length
          }}

        </strong>

        <small>
          Roles currently marked as active
        </small>

      </article>

    </div>

    <!--
    |--------------------------------------------------------------------------
    | Role Management Table
    |--------------------------------------------------------------------------
    -->

    <div
      class="table-card"
      :aria-busy="loading || lifecycleBusy"
    >

      <div class="table-card-heading">

        <div>

          <h3>Platform Roles</h3>

          <p>
            Manage role configurations, permissions
            and administrative access.
          </p>

        </div>

      </div>

      <!--
      |--------------------------------------------------------------------------
      | Role Search and Filters
      |--------------------------------------------------------------------------
      -->

      <form
        class="filters"
        @submit.prevent="submitSearch"
      >

        <div class="search-field">

          <Search
            :size="17"
            aria-hidden="true"
          />

          <input
            v-model="filters.search"
            type="search"
            placeholder="Search roles..."
            aria-label="Search roles"
            maxlength="150"
            :disabled="loading || lifecycleBusy"
          />

        </div>

        <select
          v-model="filters.status"
          aria-label="Role status"
          :disabled="loading || lifecycleBusy"
        >

          <option value="">
            All statuses
          </option>

          <option value="draft">
            Draft
          </option>

          <option value="active">
            Active
          </option>

          <option value="inactive">
            Inactive
          </option>

          <option value="archived">
            Archived
          </option>

        </select>

        <select
          v-model="filters.type"
          aria-label="Role type"
          :disabled="loading || lifecycleBusy"
        >

          <option value="">
            All role types
          </option>

          <option value="system">
            System
          </option>

          <option value="custom">
            Custom
          </option>

        </select>

        <button
          type="submit"
          class="filter-search-button"
          :disabled="loading || lifecycleBusy"
        >

          <Search
            :size="15"
            aria-hidden="true"
          />

          Search

        </button>

        <button
          type="button"
          :disabled="loading || lifecycleBusy"
          @click="resetFilters"
        >

          Reset

        </button>

        <button
          type="button"
          class="refresh-button"
          :disabled="loading || lifecycleBusy"
          aria-label="Refresh roles"
          title="Refresh roles"
          @click="refreshRoles"
        >

          <RefreshCw
            :size="17"
            :class="{
              'loading-spinner': loading,
            }"
            aria-hidden="true"
          />

        </button>

      </form>

      <!--
      |--------------------------------------------------------------------------
      | API Error State
      |--------------------------------------------------------------------------
      -->

      <div
        v-if="error"
        class="error-message"
        role="alert"
      >

        <AlertTriangle
          :size="22"
          aria-hidden="true"
        />

        <div class="error-message-content">

          <strong>
            Unable to load roles
          </strong>

          <p>{{ error }}</p>

          <button
            type="button"
            class="retry-button"
            :disabled="loading || lifecycleBusy"
            @click="refreshRoles"
          >

            <RefreshCw
              :size="15"
              aria-hidden="true"
            />

            Try Again

          </button>

        </div>

      </div>

      <!--
      |--------------------------------------------------------------------------
      | Loading State
      |--------------------------------------------------------------------------
      -->

      <div
        v-else-if="loading"
        class="empty-state"
        role="status"
        aria-live="polite"
      >

        <LoaderCircle
          :size="35"
          class="loading-spinner"
          aria-hidden="true"
        />

        <h3>Loading platform roles</h3>

        <p>
          Retrieving role configurations
          and permissions.
        </p>

      </div>

      <!--
      |--------------------------------------------------------------------------
      | Empty State
      |--------------------------------------------------------------------------
      -->

      <div
        v-else-if="!roles.length"
        class="empty-state"
      >

        <div class="empty-state-icon">

          <ShieldCheck
            :size="40"
            aria-hidden="true"
          />

        </div>

        <h3>No roles found</h3>

        <p>
          Create a new role or adjust your
          search filters.
        </p>

        <button
          type="button"
          class="primary-button"
          :disabled="lifecycleBusy"
          @click="createRole"
        >

          <Plus
            :size="17"
            aria-hidden="true"
          />

          Create New Role

        </button>

      </div>

      <!--
      |--------------------------------------------------------------------------
      | Roles Table
      |--------------------------------------------------------------------------
      -->

      <div
        v-else
        class="table-wrapper"
      >

        <table aria-label="Platform administrative roles">

          <thead>

            <tr>

              <th scope="col">
                Role Name
              </th>

              <th scope="col">
                Department
              </th>

              <th scope="col">
                Type
              </th>

              <th scope="col">
                Permissions
              </th>

              <th scope="col">
                Assigned Users
              </th>

              <th scope="col">
                Status
              </th>

              <th scope="col">
                Created
              </th>

              <th
                scope="col"
                class="actions-heading"
              >
                Actions
              </th>

            </tr>

          </thead>

          <tbody>

            <tr
              v-for="role in roles"
              :key="role.id"
            >

              <!-- Role Name -->

              <td>

                <button
                  type="button"
                  class="role-name-button"
                  :disabled="
                    loading
                    || lifecycleBusy
                    || confirmationOpen
                    || impactOpen
                  "
                  @click="
                    handleRoleAction({
                      action: 'view',
                      role,
                    })
                  "
                >

                  {{ role.name }}

                </button>

                <small>

                  {{
                    role.description
                      || 'No description provided'
                  }}

                </small>

              </td>

              <!-- Department -->

              <td>

                {{
                  role.department?.name
                    || 'Platform'
                }}

              </td>

              <!-- Role Type -->

              <td>

                <span
                  class="role-type"
                  :class="{
                    'role-type-system':
                      role.is_system,
                  }"
                >

                  <ShieldCheck
                    v-if="role.is_system"
                    :size="13"
                    aria-hidden="true"
                  />

                  {{
                    role.is_system
                      ? 'System'
                      : 'Custom'
                  }}

                </span>

              </td>

              <!-- Permission Count -->

              <td>

                <span class="numeric-value">

                  {{ role.permission_count ?? '—' }}

                </span>

              </td>

              <!-- Assigned Users -->

              <td>

                <span class="numeric-value">

                  {{ role.assigned_users_count ?? '—' }}

                </span>

              </td>

              <!-- Role Status Badge -->

              <td>

                <RoleStatusBadge
                  :status="role.status"
                  :is-system="Boolean(role.is_system)"
                  :is-protected="Boolean(role.is_protected)"
                />

              </td>

              <!-- Creation Date -->

              <td>

                {{ formatDate(role.created_at) }}

              </td>

              <!-- Role Lifecycle Actions -->

              <td class="role-actions-cell">

                <RoleActionMenu
                  :role="role"
                  :disabled="
                    loading
                    || lifecycleBusy
                    || confirmationOpen
                    || impactOpen
                  "
                  @action="handleRoleAction"
                />

              </td>

            </tr>

          </tbody>

        </table>

      </div>

      <!--
      |--------------------------------------------------------------------------
      | Pagination
      |--------------------------------------------------------------------------
      -->

      <footer
        v-if="
          !loading
          && !error
          && pagination.total
        "
        class="pagination"
      >

        <span>

          {{ pagination.total }}

          {{
            pagination.total === 1
              ? 'role'
              : 'roles'
          }}

        </span>

        <div class="pagination-actions">

          <button
            type="button"
            aria-label="Previous page"
            :disabled="
              loading
              || lifecycleBusy
              || pagination.current_page <= 1
            "
            @click="previousPage"
          >

            <ChevronLeft
              :size="17"
              aria-hidden="true"
            />

          </button>

          <span>

            Page {{ pagination.current_page }}

            of {{ pagination.last_page }}

          </span>

          <button
            type="button"
            aria-label="Next page"
            :disabled="
              loading
              || lifecycleBusy
              || pagination.current_page >= pagination.last_page
            "
            @click="nextPage"
          >

            <ChevronRight
              :size="17"
              aria-hidden="true"
            />

          </button>

        </div>

      </footer>

    </div>

    <!--
    |--------------------------------------------------------------------------
    | Role Confirmation Modal
    |--------------------------------------------------------------------------
    |
    | Handles confirmation of sensitive role lifecycle operations.
    |
    -->

    <RoleConfirmationModal
      :open="confirmationOpen"
      :role="selectedRole"
      :action="selectedAction"
      :busy="lifecycleBusy"
      :error="lifecycleError"
      @close="closeConfirmation"
      @confirm="handleLifecycleConfirmation"
    />

    <!--
    |--------------------------------------------------------------------------
    | Permission Impact Modal
    |--------------------------------------------------------------------------
    |
    | Displays the impact of role and permission changes.
    |
    -->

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
| Role Management Page
|--------------------------------------------------------------------------
*/

.roles-page {
  display: flex;
  flex-direction: column;
  gap: 24px;
  min-width: 0;
}

/*
|--------------------------------------------------------------------------
| Page Heading
|--------------------------------------------------------------------------
*/

.page-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
}

.page-eyebrow {
  display: flex;
  align-items: center;
  gap: 7px;
  margin-bottom: 12px;
  color: #64748b;
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.page-heading h2 {
  margin: 0 0 8px;
  color: #111827;
  font-size: 22px;
  font-weight: 650;
  letter-spacing: -0.025em;
}

.page-heading p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.7;
}

/*
|--------------------------------------------------------------------------
| Primary Buttons
|--------------------------------------------------------------------------
*/

.primary-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 42px;
  padding: 12px 18px;
  border: 1px solid #111827;
  border-radius: 7px;
  background: #111827;
  color: #ffffff;
  font-family: inherit;
  text-decoration: none;
  font-size: 13px;
  font-weight: 600;
  white-space: nowrap;
  cursor: pointer;
  transition:
    background 0.15s ease,
    border-color 0.15s ease;
}

.primary-button:hover:not(:disabled) {
  border-color: #334155;
  background: #334155;
}

.primary-button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/*
|--------------------------------------------------------------------------
| Role Summary
|--------------------------------------------------------------------------
*/

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18px;
}

.summary-card {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 22px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #ffffff;
  min-width: 0;
}

.summary-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.summary-heading svg {
  flex-shrink: 0;
  color: #94a3b8;
}

.summary-card span {
  font-size: 13px;
  color: #475569;
}

.summary-card strong {
  color: #111827;
  font-size: 30px;
  font-weight: 650;
  letter-spacing: -0.035em;
  font-variant-numeric: tabular-nums;
}

.summary-card small {
  font-size: 11px;
  color: #64748b;
  line-height: 1.6;
}

/*
|--------------------------------------------------------------------------
| Role Management Table Card
|--------------------------------------------------------------------------
*/

.table-card {
  min-width: 0;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #ffffff;
  overflow: hidden;
}

.table-card-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 22px 20px 0;
}

.table-card-heading h3 {
  margin: 0 0 7px;
  color: #111827;
  font-size: 16px;
  font-weight: 650;
}

.table-card-heading p {
  margin: 0;
  color: #64748b;
  font-size: 12px;
  line-height: 1.6;
}

/*
|--------------------------------------------------------------------------
| Search and Filters
|--------------------------------------------------------------------------
*/

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  padding: 20px;
}

.search-field {
  display: flex;
  align-items: center;
  gap: 10px;
  flex: 1;
  min-width: 180px;
  padding: 0 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #64748b;
}

.search-field svg {
  flex-shrink: 0;
}

.search-field input {
  width: 100%;
  min-width: 0;
  min-height: 40px;
  border: none;
  background: transparent;
  color: #111827;
  font: inherit;
  font-size: 13px;
  outline: none;
}

.search-field input::placeholder {
  color: #94a3b8;
}

.search-field input:disabled {
  cursor: not-allowed;
}

.filters select,
.filters button,
.pagination-actions button {
  min-height: 40px;
  padding: 8px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #334155;
  font: inherit;
  font-size: 12px;
}

.filters button,
.pagination-actions button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  cursor: pointer;
}

.filters button:hover:not(:disabled),
.pagination-actions button:hover:not(:disabled) {
  background: #f8fafc;
  border-color: #94a3b8;
}

.filters .filter-search-button {
  border-color: #111827;
  background: #111827;
  color: #ffffff;
}

.filters .filter-search-button:hover:not(:disabled) {
  border-color: #334155;
  background: #334155;
}

.filters .refresh-button {
  min-width: 42px;
}

button:disabled,
select:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/*
|--------------------------------------------------------------------------
| Table Layout
|--------------------------------------------------------------------------
*/

.table-wrapper {
  overflow-x: auto;
  min-width: 0;
}

table {
  width: 100%;
  border-collapse: collapse;
  white-space: nowrap;
  font-size: 13px;
}

th {
  padding: 15px 18px;
  border-top: 1px solid #e2e8f0;
  border-bottom: 1px solid #e2e8f0;
  text-align: left;
  background: #f8fafc;
  color: #475569;
  font-size: 12px;
  font-weight: 600;
}

td {
  padding: 18px;
  border-bottom: 1px solid #f1f5f9;
  color: #334155;
  vertical-align: middle;
}

tbody tr:last-child td {
  border-bottom: none;
}

tbody tr:hover {
  background: #fafbfc;
}

td small {
  display: block;
  margin-top: 6px;
  color: #64748b;
  max-width: 260px;
  white-space: normal;
  font-size: 11px;
  line-height: 1.6;
}

/*
|--------------------------------------------------------------------------
| Role Name
|--------------------------------------------------------------------------
*/

.role-name-button {
  display: inline-block;
  max-width: 260px;
  padding: 0;
  border: none;
  border-radius: 3px;
  background: transparent;
  color: #111827;
  font-family: inherit;
  font-size: 13px;
  font-weight: 650;
  text-align: left;
  white-space: normal;
  overflow-wrap: anywhere;
  cursor: pointer;
}

.role-name-button:hover:not(:disabled) {
  color: #315fc5;
  text-decoration: underline;
  text-underline-offset: 3px;
}

/*
|--------------------------------------------------------------------------
| Role Type
|--------------------------------------------------------------------------
*/

.role-type {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 5px 9px;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  background: #f8fafc;
  color: #475569;
  font-size: 11px;
  font-weight: 550;
}

.role-type-system {
  border-color: #dbeafe;
  background: #eff6ff;
  color: #1e40af;
}

.numeric-value {
  font-weight: 550;
  font-variant-numeric: tabular-nums;
}

/*
|--------------------------------------------------------------------------
| Existing Status Styles
|--------------------------------------------------------------------------
*/

.status {
  display: inline-flex;
  padding: 5px 10px;
  border-radius: 20px;
  font-size: 11px;
  text-transform: capitalize;
  background: #f1f5f9;
  color: #475569;
}

.status-active {
  background: #dcfce7;
  color: #166534;
}

.status-draft {
  background: #fef3c7;
  color: #92400e;
}

.status-archived {
  background: #e2e8f0;
  color: #475569;
}

.status-inactive {
  background: #f1f5f9;
  color: #475569;
}

/*
|--------------------------------------------------------------------------
| Empty State
|--------------------------------------------------------------------------
*/

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 15px;
  padding: 60px 20px;
  text-align: center;
  color: #64748b;
}

.empty-state-icon {
  display: grid;
  place-items: center;
  width: 76px;
  height: 76px;
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  background: #f8fafc;
  color: #64748b;
}

.empty-state h3,
.empty-state p {
  margin: 0;
}

.empty-state h3 {
  color: #334155;
  font-size: 16px;
  font-weight: 600;
}

.empty-state p {
  max-width: 380px;
  font-size: 13px;
  line-height: 1.7;
}

.empty-state .primary-button {
  margin-top: 5px;
}

/*
|--------------------------------------------------------------------------
| API Error Messages
|--------------------------------------------------------------------------
*/

.error-message {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 18px;
  margin: 15px;
  border: 1px solid #fecaca;
  border-radius: 7px;
  background: #fef2f2;
  color: #991b1b;
}

.error-message > svg {
  flex-shrink: 0;
}

.error-message-content {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 10px;
  min-width: 0;
}

.error-message-content strong {
  font-size: 13px;
  font-weight: 650;
}

.error-message-content p {
  margin: 0;
  font-size: 12px;
  line-height: 1.7;
  overflow-wrap: anywhere;
}

.retry-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  padding: 8px 12px;
  border: 1px solid #fecaca;
  border-radius: 6px;
  background: #ffffff;
  color: #991b1b;
  font-family: inherit;
  font-size: 12px;
  font-weight: 550;
  cursor: pointer;
}

.retry-button:hover:not(:disabled) {
  background: #fee2e2;
}

/*
|--------------------------------------------------------------------------
| Pagination
|--------------------------------------------------------------------------
*/

.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 18px;
  border-top: 1px solid #e2e8f0;
  font-size: 12px;
  color: #64748b;
}

.pagination-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.pagination-actions button {
  min-width: 36px;
  min-height: 36px;
  padding: 7px;
}

.pagination-actions span {
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

/*
|--------------------------------------------------------------------------
| Role Lifecycle Success Message
|--------------------------------------------------------------------------
*/

.role-success-message {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px 18px;
  border: 1px solid #bbf7d0;
  border-radius: 8px;
  background: #f0fdf4;
  color: #166534;
  font-size: 13px;
  font-weight: 500;
  line-height: 1.6;
}

.role-success-message svg {
  flex-shrink: 0;
}

/*
|--------------------------------------------------------------------------
| Role Action Error Message
|--------------------------------------------------------------------------
*/

.role-action-error {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px 18px;
  border: 1px solid #fecaca;
  border-radius: 8px;
  background: #fef2f2;
  color: #991b1b;
  font-size: 13px;
  font-weight: 500;
  line-height: 1.6;
}

.role-action-error svg {
  flex-shrink: 0;
}

/*
|--------------------------------------------------------------------------
| Administrative Message Controls
|--------------------------------------------------------------------------
*/

.message-content {
  flex: 1;
  min-width: 0;
  overflow-wrap: anywhere;
}

.message-dismiss-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  width: 30px;
  height: 30px;
  padding: 5px;
  border: none;
  border-radius: 5px;
  background: transparent;
  color: inherit;
  cursor: pointer;
}

.message-dismiss-button:hover:not(:disabled) {
  background: rgb(0 0 0 / 5%);
}

/*
|--------------------------------------------------------------------------
| Role Actions
|--------------------------------------------------------------------------
*/

.actions-heading {
  text-align: right;
}

.role-actions-cell {
  min-width: 100px;
  text-align: right;
  vertical-align: middle;
}

/*
|--------------------------------------------------------------------------
| Loading Animation
|--------------------------------------------------------------------------
*/

.loading-spinner {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {

  from {
    transform: rotate(0deg);
  }

  to {
    transform: rotate(360deg);
  }

}

/*
|--------------------------------------------------------------------------
| Accessibility
|--------------------------------------------------------------------------
*/

button:focus-visible,
select:focus-visible,
.primary-button:focus-visible {
  outline: 2px solid #315fc5;
  outline-offset: 3px;
}

.search-field:focus-within {
  border-color: #315fc5;
  box-shadow: 0 0 0 2px rgba(49, 95, 197, 0.12);
}

/*
|--------------------------------------------------------------------------
| Responsive Layout
|--------------------------------------------------------------------------
*/

@media (max-width: 1024px) {

  .summary-grid {
    gap: 12px;
  }

  .summary-card {
    padding: 18px;
  }

  .summary-card strong {
    font-size: 27px;
  }

}

@media (max-width: 768px) {

  .summary-grid {
    grid-template-columns: 1fr;
  }

  .page-heading {
    align-items: flex-start;
    flex-direction: column;
  }

  .pagination {
    flex-wrap: wrap;
    gap: 16px;
  }

  .role-success-message,
  .role-action-error {
    align-items: flex-start;
  }

  .table-card-heading {
    padding: 18px 15px 0;
  }

}

@media (max-width: 480px) {

  .roles-page {
    gap: 18px;
  }

  .filters {
    padding: 15px;
  }

  .search-field {
    flex-basis: 100%;
  }

  .filters select {
    flex: 1;
    min-width: 120px;
  }

  .pagination-actions {
    gap: 8px;
  }

  .summary-card {
    padding: 18px;
  }

  .page-heading .primary-button {
    width: 100%;
  }

  .empty-state {
    padding: 40px 15px;
  }

  .role-success-message,
  .role-action-error {
    padding: 12px;
  }

}

/*
|--------------------------------------------------------------------------
| Reduced Motion
|--------------------------------------------------------------------------
*/

@media (prefers-reduced-motion: reduce) {

  .loading-spinner {
    animation: none;
  }

  .primary-button {
    transition: none;
  }

}

</style>