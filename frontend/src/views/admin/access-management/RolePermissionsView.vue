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
  onBeforeRouteLeave,
  onBeforeRouteUpdate,
} from 'vue-router'

import {
  ArrowLeft,
  ShieldCheck,
  ShieldAlert,
  KeyRound,
  Users,
  LockKeyhole,
  AlertTriangle,
  RefreshCw,
  Save,
  Plus,
  Minus,
  History,
  Info,
  LoaderCircle,
  X,
} from 'lucide-vue-next'

import {
  accessRoleApi,
  accessPermissionApi,
} from '@/api/accessManagement'

import PermissionSelector from '@/components/admin/access-management/PermissionSelector.vue'

import RoleStatusBadge from '@/components/admin/access-management/RoleStatusBadge.vue'

/*
|--------------------------------------------------------------------------
| Router
|--------------------------------------------------------------------------
*/

const route = useRoute()

const router = useRouter()

const roleId = computed(() => {

  return String(route.params.id ?? '')

})

const basePath = computed(() => {

  return `/admin/access/roles/${encodeURIComponent(roleId.value)}`

})

/*
|--------------------------------------------------------------------------
| Page State
|--------------------------------------------------------------------------
*/

const role = ref(null)

const permissionGroups = ref([])

const registryMeta = ref({})

const impact = ref(null)

const originalPermissions = ref([])

const selectedPermissions = ref([])

const originalVersion = ref(null)

const reason = ref('')

const confirmed = ref(false)

const sensitiveConfirmed = ref(false)

const loading = ref(false)

const saving = ref(false)

const error = ref('')

const submitError = ref('')

const successMessage = ref('')

const validationErrors = ref({})

const versionConflict = ref(false)

let requestVersion = 0

/*
|--------------------------------------------------------------------------
| Role Protection
|--------------------------------------------------------------------------
*/

const protectedRole = computed(() => {

  return Boolean(

    role.value?.is_system

    || role.value?.is_protected

    || role.value?.slug === 'super-administrator'

  )

})

const archivedRole = computed(() => {

  return role.value?.status === 'archived'

})

const editableRole = computed(() => {

  return Boolean(

    role.value

    && role.value.scope === 'platform'

    && !protectedRole.value

    && !archivedRole.value

    && ['draft', 'active', 'inactive'].includes(
      role.value.status
    )

  )

})

const formDisabled = computed(() => {

  return Boolean(

    loading.value

    || saving.value

    || versionConflict.value

    || !editableRole.value

  )

})

/*
|--------------------------------------------------------------------------
| Permission Normalisation
|--------------------------------------------------------------------------
*/

function normalisePermissions(values) {

  if (!Array.isArray(values)) {

    return []

  }

  return [...new Set(

    values.filter(value => {

      return (

        typeof value === 'string'

        && value.length > 0

      )

    })

  )].sort()

}

/*
|--------------------------------------------------------------------------
| Permission Registry
|--------------------------------------------------------------------------
*/

const allPermissions = computed(() => {

  return permissionGroups.value.flatMap(group => {

    return Array.isArray(group.permissions)

      ? group.permissions

      : []

  })

})

const permissionMap = computed(() => {

  return new Map(

    allPermissions.value.map(permission => [

      permission.key,

      permission,

    ])

  )

})

const assignableKeys = computed(() => {

  return new Set(

    allPermissions.value

      .filter(permission => {

        return (

          permission.verified === true

          && permission.assignable === true

          && permission.protected !== true

        )

      })

      .map(permission => permission.key)

  )

})

const totalRegisteredPermissions = computed(() => {

  return allPermissions.value.length

})

const totalAssignablePermissions = computed(() => {

  return assignableKeys.value.size

})

/*
|--------------------------------------------------------------------------
| Permission Labels
|--------------------------------------------------------------------------
*/

function permissionLabel(key) {

  return permissionMap.value.get(key)?.label || key

}

function isSensitive(key) {

  return permissionMap.value.get(key)?.sensitive === true

}

/*
|--------------------------------------------------------------------------
| Permission Comparison
|--------------------------------------------------------------------------
*/

const originalSet = computed(() => {

  return new Set(originalPermissions.value)

})

const selectedSet = computed(() => {

  return new Set(selectedPermissions.value)

})

const addedPermissions = computed(() => {

  return selectedPermissions.value.filter(key => {

    return !originalSet.value.has(key)

  })

})

const removedPermissions = computed(() => {

  return originalPermissions.value.filter(key => {

    return !selectedSet.value.has(key)

  })

})

const unchangedPermissions = computed(() => {

  return selectedPermissions.value.filter(key => {

    return originalSet.value.has(key)

  })

})

const hasChanges = computed(() => {

  return Boolean(

    addedPermissions.value.length

    || removedPermissions.value.length

  )

})

/*
|--------------------------------------------------------------------------
| Sensitive Permission Changes
|--------------------------------------------------------------------------
*/

const sensitiveAdditions = computed(() => {

  return addedPermissions.value.filter(isSensitive)

})

const sensitiveRemovals = computed(() => {

  return removedPermissions.value.filter(isSensitive)

})

const hasSensitiveChanges = computed(() => {

  return Boolean(

    sensitiveAdditions.value.length

    || sensitiveRemovals.value.length

  )

})

/*
|--------------------------------------------------------------------------
| Unavailable Existing Permissions
|--------------------------------------------------------------------------
|
| Existing permissions may no longer be registered,
| verified or assignable.
|
| Never remove them silently.
|
| They must be explicitly reviewed and removed before
| submitting a replacement permission configuration.
|
*/

const unavailablePermissions = computed(() => {

  return selectedPermissions.value.filter(key => {

    return !assignableKeys.value.has(key)

  })

})

function unavailableReason(key) {

  const permission = permissionMap.value.get(key)

  if (!permission) {

    return 'Not registered in the current permission catalogue.'

  }

  if (permission.protected === true) {

    return 'Protected administrative permission.'

  }

  if (permission.verified !== true) {

    return 'Backend enforcement has not been verified.'

  }

  return 'This permission is not currently assignable.'

}

/*
|--------------------------------------------------------------------------
| Active Role Validation
|--------------------------------------------------------------------------
|
| The interface deliberately prevents an active role
| from being saved with zero permissions.
|
| This is an additional frontend safeguard.
| Equivalent backend enforcement is still required.
|
*/

const emptyActiveRole = computed(() => {

  return (

    role.value?.status === 'active'

    && selectedPermissions.value.length === 0

  )

})

/*
|--------------------------------------------------------------------------
| Unsaved Input
|--------------------------------------------------------------------------
*/

const hasUnsavedInput = computed(() => {

  return Boolean(

    hasChanges.value

    || reason.value.trim().length

    || confirmed.value

    || sensitiveConfirmed.value

  )

})

/*
|--------------------------------------------------------------------------
| Submission Eligibility
|--------------------------------------------------------------------------
*/

const canSubmit = computed(() => {

  return Boolean(

    !formDisabled.value

    && hasChanges.value

    && unavailablePermissions.value.length === 0

    && !emptyActiveRole.value

    && selectedPermissions.value.length <= 500

    && Number.isSafeInteger(originalVersion.value)

    && originalVersion.value >= 1

    && reason.value.trim().length >= 5

    && reason.value.trim().length <= 500

    && confirmed.value

    && (

      !hasSensitiveChanges.value

      || sensitiveConfirmed.value

    )

  )

})

/*
|--------------------------------------------------------------------------
| Reset Messages
|--------------------------------------------------------------------------
*/

function clearMessages() {

  submitError.value = ''

  successMessage.value = ''

  validationErrors.value = {}

}

/*
|--------------------------------------------------------------------------
| Validate Server Permission Data
|--------------------------------------------------------------------------
*/

function validatePermissionKeys(values) {

  if (

    !Array.isArray(values)

    || values.some(value => {

      return (

        typeof value !== 'string'

        || !value.length

      )

    })

  ) {

    throw new Error(

      'The server returned an invalid permission configuration.'

    )

  }

  return normalisePermissions(values)

}

function validateRegistry(groups) {

  if (!Array.isArray(groups)) {

    throw new Error(

      'The server returned an invalid permission registry.'

    )

  }

  const keys = new Set()

  for (const group of groups) {

    if (

      !group

      || !Array.isArray(group.permissions)

    ) {

      throw new Error(

        'The permission registry contains an invalid group.'

      )

    }

    for (const permission of group.permissions) {

      if (

        !permission

        || typeof permission.key !== 'string'

        || !permission.key.length

        || keys.has(permission.key)

      ) {

        throw new Error(

          'The permission registry contains invalid or duplicate keys.'

        )

      }

      keys.add(permission.key)

    }

  }

  return groups

}

/*
|--------------------------------------------------------------------------
| Load Role, Registry and Impact
|--------------------------------------------------------------------------
*/

async function loadPage({

  preserveSuccess = false,

  allowWhileSaving = false,

} = {}) {

  if (saving.value && !allowWhileSaving) {

    return false

  }

  const currentRequest = ++requestVersion

  const requestedId = roleId.value

  loading.value = true

  error.value = ''

  submitError.value = ''

  validationErrors.value = {}

  versionConflict.value = false

  if (!preserveSuccess) {

    successMessage.value = ''

  }

  role.value = null

  permissionGroups.value = []

  registryMeta.value = {}

  impact.value = null

  originalPermissions.value = []

  selectedPermissions.value = []

  originalVersion.value = null

  reason.value = ''

  confirmed.value = false

  sensitiveConfirmed.value = false

  if (!/^[1-9]\d*$/.test(requestedId)) {

    error.value = 'Invalid role identifier.'

    loading.value = false

    return false

  }

  try {

    const [

      roleResponse,

      registryResponse,

      permissionsResponse,

      impactResponse,

    ] = await Promise.all([

      accessRoleApi.show(requestedId),

      accessPermissionApi.index(),

      accessRoleApi.permissions(requestedId),

      accessRoleApi.impact(requestedId),

    ])

    if (currentRequest !== requestVersion) {

      return false

    }

    const roleData = roleResponse?.data

    const permissionData = permissionsResponse?.data

    const impactData = impactResponse?.data

    const groups = validateRegistry(

      registryResponse?.data

    )

    if (

      !roleData

      || String(roleData.id) !== requestedId

      || roleData.scope !== 'platform'

      || typeof roleData.name !== 'string'

      || !Number.isSafeInteger(Number(roleData.version))

      || Number(roleData.version) < 1

    ) {

      throw new Error(

        'The server returned invalid role information.'

      )

    }

    if (

      !permissionData

      || String(permissionData.role_id) !== requestedId

    ) {

      throw new Error(

        'The permission response does not match the selected role.'

      )

    }

    if (

      !impactData

      || String(impactData.role_id) !== requestedId

      || !Number.isSafeInteger(
        Number(impactData.affected_users)
      )

      || Number(impactData.affected_users) < 0

    ) {

      throw new Error(

        'The server returned invalid role impact information.'

      )

    }

    const version = Number(roleData.version)

    /*
    |--------------------------------------------------------------------------
    | Consistent Role Snapshot
    |--------------------------------------------------------------------------
    */

    if (

      Number(permissionData.version) !== version

      || Number(impactData.version) !== version

    ) {

      throw new Error(

        'The role changed while its information was being loaded. '

        + 'Reload the page before continuing.'

      )

    }

    const keys = validatePermissionKeys(

      permissionData.permissions

    )

    if (

      Number(impactData.permission_count) !== keys.length

    ) {

      throw new Error(

        'The role permission information is inconsistent. Reload the role.'

      )

    }

    role.value = roleData

    permissionGroups.value = groups

    registryMeta.value = registryResponse?.meta || {}

    impact.value = impactData

    originalVersion.value = version

    originalPermissions.value = [...keys]

    selectedPermissions.value = [...keys]

    return true

  } catch (exception) {

    if (currentRequest === requestVersion) {

      error.value = exception?.message

        || 'Unable to retrieve role permissions.'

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
| Update Permission Selection
|--------------------------------------------------------------------------
|
| The selector may only grant verified, assignable
| permissions.
|
| Existing unavailable permissions are preserved
| until explicitly removed through their own controls.
|
*/

function updateSelection(values) {

  if (formDisabled.value) {

    return

  }

  const requested = normalisePermissions(values)

  const available = requested.filter(key => {

    return assignableKeys.value.has(key)

  })

  const retainedUnavailable =

    selectedPermissions.value.filter(key => {

      return !assignableKeys.value.has(key)

    })

  selectedPermissions.value = normalisePermissions([

    ...available,

    ...retainedUnavailable,

  ])

  clearMessages()

}

/*
|--------------------------------------------------------------------------
| Explicitly Remove Unavailable Permission
|--------------------------------------------------------------------------
*/

function removeUnavailablePermission(key) {

  if (

    formDisabled.value

    || !unavailablePermissions.value.includes(key)

  ) {

    return

  }

  const approved = window.confirm(

    `Remove the unavailable permission "${key}"? `

    + 'This removal will only take effect after saving.'

  )

  if (!approved) {

    return

  }

  selectedPermissions.value =

    selectedPermissions.value.filter(value => {

      return value !== key

    })

  clearMessages()

}

/*
|--------------------------------------------------------------------------
| Reset Confirmation When Selection Changes
|--------------------------------------------------------------------------
*/

watch(

  selectedPermissions,

  () => {

    confirmed.value = false

    sensitiveConfirmed.value = false

  },

  {

    flush: 'sync',

  }

)

/*
|--------------------------------------------------------------------------
| Field Errors
|--------------------------------------------------------------------------
*/

function fieldError(field) {

  const value = validationErrors.value[field]

  if (Array.isArray(value)) {

    return value[0] || ''

  }

  return typeof value === 'string'

    ? value

    : ''

}

const permissionValidationErrors = computed(() => {

  return Object.entries(validationErrors.value)

    .filter(([key]) => {

      return (

        key === 'permissions'

        || key.startsWith('permissions.')

      )

    })

    .flatMap(([, value]) => {

      return Array.isArray(value)

        ? value

        : [value]

    })

    .filter(value => typeof value === 'string')

})

/*
|--------------------------------------------------------------------------
| Validate Permission Update
|--------------------------------------------------------------------------
*/

function validateForm() {

  const errors = {}

  if (!editableRole.value) {

    errors.role = [

      'This role cannot be modified.',

    ]

  }

  if (!hasChanges.value) {

    errors.permissions = [

      'No permission changes have been made.',

    ]

  }

  if (unavailablePermissions.value.length) {

    errors.permissions = [

      'Review and remove unavailable permissions before saving.',

    ]

  }

  if (emptyActiveRole.value) {

    errors.permissions = [

      'An active role must retain at least one permission.',

    ]

  }

  if (selectedPermissions.value.length > 500) {

    errors.permissions = [

      'The role cannot contain more than 500 permissions.',

    ]

  }

  if (

    !Number.isSafeInteger(originalVersion.value)

    || originalVersion.value < 1

  ) {

    errors.version = [

      'The role version is invalid. Reload the role.',

    ]

  }

  if (

    reason.value.trim().length < 5

    || reason.value.trim().length > 500

  ) {

    errors.reason = [

      'Provide a change reason between 5 and 500 characters.',

    ]

  }

  if (!confirmed.value) {

    errors.confirmed = [

      'Administrative confirmation is required.',

    ]

  }

  if (

    hasSensitiveChanges.value

    && !sensitiveConfirmed.value

  ) {

    errors.sensitive = [

      'Confirm the sensitive permission changes.',

    ]

  }

  validationErrors.value = errors

  return Object.keys(errors).length === 0

}

/*
|--------------------------------------------------------------------------
| Save Permission Configuration
|--------------------------------------------------------------------------
*/

async function savePermissions() {

  if (formDisabled.value) {

    return

  }

  clearMessages()

  if (!validateForm()) {

    submitError.value =

      'Review the permission configuration before saving.'

    return

  }

  saving.value = true

  const currentRequest = requestVersion

  const requestedId = roleId.value

  const payload = {

    permissions: normalisePermissions(

      selectedPermissions.value

    ),

    version: originalVersion.value,

    reason: reason.value.trim(),

    confirmed: true,

  }

  try {

    const response = await accessRoleApi.updatePermissions(

      requestedId,

      payload

    )

    if (currentRequest !== requestVersion) {

      return

    }

    const updatedRole = response?.data

    if (

      !updatedRole

      || String(updatedRole.id) !== requestedId

      || updatedRole.scope !== 'platform'

      || !Number.isSafeInteger(Number(updatedRole.version))

      || Number(updatedRole.version) <= payload.version

    ) {

      versionConflict.value = true

      submitError.value =

        'The server returned an unexpected response. '

        + 'The changes may have been saved. Reload the role '

        + 'before attempting another update.'

      return

    }

    const message = response?.message

      || 'Role permissions updated successfully.'

    successMessage.value = message

    /*
    |--------------------------------------------------------------------------
    | Refresh Authoritative Server State
    |--------------------------------------------------------------------------
    |
    | Retrieve the latest role, permission registry,
    | permission configuration and impact information.
    |
    | Do not assume that the submitted values represent
    | the final authoritative server state.
    |
    */

    const refreshed = await loadPage({

      preserveSuccess: true,

      allowWhileSaving: true,

    })

    if (!refreshed) {

      successMessage.value = message

        + ' The latest configuration could not be retrieved. '

        + 'Reload the page before continuing.'

      versionConflict.value = true

      return

    }

    successMessage.value = message

  } catch (exception) {

    if (currentRequest !== requestVersion) {

      return

    }

    const status = Number(

      exception?.status

      ?? exception?.statusCode

      ?? exception?.response?.status

      ?? 0

    )

    const serverErrors =

      exception?.errors

      ?? exception?.data?.errors

      ?? exception?.response?.data?.errors

    if (

      serverErrors

      && typeof serverErrors === 'object'

      && !Array.isArray(serverErrors)

    ) {

      validationErrors.value = serverErrors

    }

    if (status === 409) {

      versionConflict.value = true

      submitError.value =

        'This role has changed or its current state prevents '

        + 'the update. Reload the latest configuration.'

      return

    }

    if (status === 401 || status === 403) {

      versionConflict.value = true

      submitError.value =

        'You are not authorised to perform this permission update. '

        + 'Verify your administrative session and permissions.'

      return

    }

    if (

      status === 422

      || Object.keys(validationErrors.value).length

    ) {

      submitError.value = exception?.message

        || 'The server rejected the permission configuration.'

      return

    }

    /*
    |--------------------------------------------------------------------------
    | Uncertain Request Outcome
    |--------------------------------------------------------------------------
    */

    versionConflict.value = true

    submitError.value = exception?.message

      || 'The update could not be confirmed. Reload the role.'

  } finally {

    saving.value = false

  }

}

/*
|--------------------------------------------------------------------------
| Reload Role
|--------------------------------------------------------------------------
*/

async function reloadPage() {

  if (loading.value || saving.value) {

    return

  }

  if (hasUnsavedInput.value) {

    const approved = window.confirm(

      'Reloading will discard unsaved permission changes. Continue?'

    )

    if (!approved) {

      return

    }

  }

  await loadPage()

}

/*
|--------------------------------------------------------------------------
| Reset Selection
|--------------------------------------------------------------------------
*/

function resetSelection() {

  if (formDisabled.value) {

    return

  }

  if (hasUnsavedInput.value) {

    const approved = window.confirm(

      'Discard all proposed permission changes?'

    )

    if (!approved) {

      return

    }

  }

  selectedPermissions.value = [

    ...originalPermissions.value,

  ]

  reason.value = ''

  confirmed.value = false

  sensitiveConfirmed.value = false

  clearMessages()

}

/*
|--------------------------------------------------------------------------
| Navigation
|--------------------------------------------------------------------------
*/

function navigateBack() {

  if (saving.value) {

    return

  }

  router.push(basePath.value)

}

function navigateToRoles() {

  if (saving.value) {

    return

  }

  router.push({

    name: 'admin.access.roles',

  })

}

/*
|--------------------------------------------------------------------------
| Unsaved Changes Protection
|--------------------------------------------------------------------------
*/

function confirmNavigation() {

  if (saving.value) {

    return false

  }

  if (!hasUnsavedInput.value) {

    return true

  }

  return window.confirm(

    'You have unsaved permission changes. Leave without saving?'

  )

}

onBeforeRouteLeave(() => {

  return confirmNavigation()

})

onBeforeRouteUpdate((to, from) => {

  if (

    String(to.params.id) !== String(from.params.id)

  ) {

    return confirmNavigation()

  }

  return true

})

function handleBeforeUnload(event) {

  if (

    hasUnsavedInput.value

    || saving.value

  ) {

    event.preventDefault()

    event.returnValue = ''

  }

}

watch(

  () => hasUnsavedInput.value || saving.value,

  shouldProtect => {

    if (shouldProtect) {

      window.addEventListener(

        'beforeunload',

        handleBeforeUnload

      )

    } else {

      window.removeEventListener(

        'beforeunload',

        handleBeforeUnload

      )

    }

  },

  {

    immediate: true,

  }

)

/*
|--------------------------------------------------------------------------
| Load Page When Role Changes
|--------------------------------------------------------------------------
*/

watch(

  roleId,

  () => {

    loadPage()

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

  window.removeEventListener(

    'beforeunload',

    handleBeforeUnload

  )

})

</script>

<template>

  <section class="role-permissions-page">

    <!-- Breadcrumb -->

    <nav
      class="breadcrumb"
      aria-label="Breadcrumb"
    >

      <button
        type="button"
        :disabled="saving"
        @click="navigateToRoles"
      >

        <ArrowLeft :size="15" />

        Role Management

      </button>

      <span>/</span>

      <button
        type="button"
        :disabled="saving"
        @click="navigateBack"
      >

        {{ role?.name || 'Role Details' }}

      </button>

      <span>/</span>

      <span aria-current="page">

        Manage Permissions

      </span>

    </nav>

    <!-- Page Header -->

    <header class="page-header">

      <div class="page-identity">

        <div class="page-icon">

          <KeyRound :size="28" />

        </div>

        <div>

          <span class="eyebrow">

            IVISION Access Management

          </span>

          <h1>Manage Role Permissions</h1>

          <p>

            Configure administrative permissions
            and review the impact of access changes.

          </p>

        </div>

      </div>

      <div class="header-actions">

        <button
          type="button"
          class="secondary-button"
          :disabled="loading || saving"
          @click="reloadPage"
        >

          <RefreshCw :size="16" />

          Refresh

        </button>

        <button
          type="button"
          class="secondary-button"
          :disabled="saving"
          @click="navigateBack"
        >

          <ArrowLeft :size="16" />

          Back to Role

        </button>

      </div>

    </header>

    <!-- Success Message -->

    <div
      v-if="successMessage"
      class="message-panel success-panel"
      role="status"
      aria-live="polite"
    >

      <ShieldCheck :size="21" />

      <div class="message-content">

        <strong>Permission update</strong>

        <p>{{ successMessage }}</p>

      </div>

      <button
        type="button"
        class="icon-button"
        aria-label="Dismiss message"
        @click="successMessage = ''"
      >

        <X :size="18" />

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
        :size="36"
        class="spinner"
      />

      <h3>Loading role permissions</h3>

      <p>

        Retrieving the permission registry,
        current role and impact information.

      </p>

    </div>

    <!-- Loading Error -->

    <div
      v-else-if="error"
      class="state-card"
      role="alert"
    >

      <AlertTriangle
        :size="36"
        class="error-icon"
      />

      <h3>Unable to load permissions</h3>

      <p>{{ error }}</p>

      <button
        type="button"
        class="secondary-button"
        :disabled="saving"
        @click="reloadPage"
      >

        <RefreshCw :size="16" />

        Try Again

      </button>

    </div>

    <template v-else-if="role">

      <!-- Role Identity -->

      <article class="role-identity-card">

        <div class="role-identity">

          <div class="role-icon">

            <ShieldCheck :size="26" />

          </div>

          <div>

            <h2>{{ role.name }}</h2>

            <p>

              IVISION Platform Administration

              <span>·</span>

              {{ role.department?.name || 'No department assigned' }}

            </p>

          </div>

        </div>

        <div class="role-metadata">

          <RoleStatusBadge
            :status="role.status"
            :is-system="Boolean(role.is_system)"
            :is-protected="protectedRole"
          />

          <span class="version-label">

            Version {{ originalVersion }}

          </span>

        </div>

      </article>

      <!-- Protected Role -->

      <div
        v-if="protectedRole"
        class="message-panel protection-panel"
      >

        <LockKeyhole :size="22" />

        <div class="message-content">

          <strong>Protected administrative role</strong>

          <p>

            This role is protected against ordinary
            permission modifications. Its configuration
            is available for review only.

          </p>

        </div>

      </div>

      <!-- Archived Role -->

      <div
        v-else-if="archivedRole"
        class="message-panel warning-panel"
      >

        <Info :size="22" />

        <div class="message-content">

          <strong>Archived role</strong>

          <p>

            Archived role permissions are retained
            for administrative and historical reference.

          </p>

        </div>

      </div>

      <!-- Unsupported Role -->

      <div
        v-else-if="!editableRole"
        class="message-panel warning-panel"
      >

        <ShieldAlert :size="22" />

        <div class="message-content">

          <strong>Read-only configuration</strong>

          <p>

            The current role state does not permit
            permission modifications.

          </p>

        </div>

      </div>

      <!-- Staff Access Status -->

      <div
        v-if="registryMeta.staff_access_enabled !== true"
        class="message-panel neutral-panel"
      >

        <Info :size="21" />

        <div class="message-content">

          <strong>Staff access is not enabled</strong>

          <p>

            Permission configurations can be prepared
            and maintained, but they do not currently
            enable employee access through the new
            Access Management permission resolver.

          </p>

        </div>

      </div>

      <!-- Submission Error -->

      <div
        v-if="submitError"
        class="message-panel error-panel"
        role="alert"
      >

        <AlertTriangle :size="21" />

        <div class="message-content">

          <strong>Permission update requires attention</strong>

          <p>{{ submitError }}</p>

          <p v-if="fieldError('version')">

            {{ fieldError('version') }}

          </p>

          <p v-if="fieldError('role')">

            {{ fieldError('role') }}

          </p>

        </div>

      </div>

      <!-- Version Conflict -->

      <div
        v-if="versionConflict"
        class="message-panel warning-panel"
        role="alert"
      >

        <History :size="21" />

        <div class="message-content">

          <strong>Reload required</strong>

          <p>

            Retrieve the latest role configuration
            before submitting further changes.

          </p>

        </div>

        <button
          type="button"
          class="secondary-button"
          :disabled="saving || loading"
          @click="reloadPage"
        >

          <RefreshCw :size="16" />

          Reload Role

        </button>

      </div>

      <!-- Permission Statistics -->

      <div class="statistics-grid">

        <article class="stat-card">

          <div class="stat-heading">

            <span>Current Permissions</span>

            <KeyRound :size="19" />

          </div>

          <strong>

            {{ originalPermissions.length }}

          </strong>

          <small>Existing role configuration</small>

        </article>

        <article class="stat-card">

          <div class="stat-heading">

            <span>Proposed Permissions</span>

            <ShieldCheck :size="19" />

          </div>

          <strong>

            {{ selectedPermissions.length }}

          </strong>

          <small>Selected permission configuration</small>

        </article>

        <article class="stat-card">

          <div class="stat-heading">

            <span>Permissions to Grant</span>

            <Plus :size="19" />

          </div>

          <strong class="positive-text">

            {{ addedPermissions.length }}

          </strong>

          <small>New permission associations</small>

        </article>

        <article class="stat-card">

          <div class="stat-heading">

            <span>Permissions to Revoke</span>

            <Minus :size="19" />

          </div>

          <strong class="negative-text">

            {{ removedPermissions.length }}

          </strong>

          <small>Permission associations to remove</small>

        </article>

      </div>

      <!-- Role Impact -->

      <article class="impact-card">

        <div class="impact-icon">

          <Users :size="25" />

        </div>

        <div class="impact-content">

          <h3>Potential Assignment Impact</h3>

          <p>

            The current role configuration has

            <strong>

              {{ impact?.affected_users ?? '—' }}

            </strong>

            distinct users with current, unrevoked
            and unexpired role assignments.

          </p>

          <small>

            This is an assignment-based estimate,
            not a calculation of effective employee
            access. Other assigned roles may provide
            overlapping permissions.

          </small>

        </div>

      </article>

      <!-- Permission Form -->

      <form
        class="permission-form"
        @submit.prevent="savePermissions"
      >

        <!-- Unavailable Permissions -->

        <article
          v-if="unavailablePermissions.length"
          class="form-card unavailable-card"
        >

          <header class="card-heading">

            <div>

              <h2>Unavailable Existing Permissions</h2>

              <p>

                These existing permissions require
                explicit administrative review.

              </p>

            </div>

            <AlertTriangle :size="22" />

          </header>

          <div class="card-body">

            <div class="inline-warning">

              <ShieldAlert :size="20" />

              <p>

                The backend does not currently permit
                these permissions in a replacement
                configuration. They will not be removed
                automatically.

              </p>

            </div>

            <div
              v-for="key in unavailablePermissions"
              :key="key"
              class="unavailable-item"
            >

              <LockKeyhole :size="19" />

              <div class="permission-information">

                <strong>

                  {{ permissionLabel(key) }}

                </strong>

                <code>{{ key }}</code>

                <small>

                  {{ unavailableReason(key) }}

                </small>

              </div>

              <button
                type="button"
                class="danger-outline-button"
                :disabled="formDisabled"
                @click="removeUnavailablePermission(key)"
              >

                <Minus :size="15" />

                Remove

              </button>

            </div>

          </div>

        </article>

        <!-- Permission Registry -->

        <article class="form-card">

          <header class="card-heading">

            <div>

              <h2>Administrative Permissions</h2>

              <p>

                Select the permissions that should
                be associated with this role.

              </p>

            </div>

            <KeyRound :size="22" />

          </header>

          <div class="card-body">

            <div class="registry-summary">

              <div>

                <strong>

                  {{ permissionGroups.length }}

                </strong>

                <small>Permission groups</small>

              </div>

              <div>

                <strong>

                  {{ totalRegisteredPermissions }}

                </strong>

                <small>Registered permissions</small>

              </div>

              <div>

                <strong>

                  {{ totalAssignablePermissions }}

                </strong>

                <small>Assignable permissions</small>

              </div>

              <div>

                <strong>

                  {{
                    totalRegisteredPermissions
                      - totalAssignablePermissions
                  }}

                </strong>

                <small>Restricted or unavailable</small>

              </div>

            </div>

            <PermissionSelector
              :groups="permissionGroups"
              :model-value="selectedPermissions"
              :disabled="formDisabled"
              :loading="loading"
              @update:model-value="updateSelection"
            />

            <div
              v-if="permissionValidationErrors.length"
              class="validation-panel"
              role="alert"
            >

              <p
                v-for="(message, index) in permissionValidationErrors"
                :key="index"
              >

                {{ message }}

              </p>

            </div>

            <div
              v-if="emptyActiveRole"
              class="inline-warning"
            >

              <AlertTriangle :size="20" />

              <p>

                An active role must retain at least
                one permission in this interface.

                If you intend to stop the role from
                providing access, use the dedicated
                role deactivation operation.

              </p>

            </div>

          </div>

        </article>

        <!-- Change Summary -->

        <article
          v-if="hasChanges"
          class="form-card"
        >

          <header class="card-heading">

            <div>

              <h2>Permission Change Summary</h2>

              <p>

                Review all proposed grants and
                revocations before saving.

              </p>

            </div>

            <History :size="22" />

          </header>

          <div class="card-body">

            <div class="change-summary-grid">

              <!-- Grants -->

              <div class="change-section">

                <div class="change-heading grant-heading">

                  <Plus :size="18" />

                  <strong>

                    Permissions to Grant

                  </strong>

                  <span>

                    {{ addedPermissions.length }}

                  </span>

                </div>

                <div
                  v-if="!addedPermissions.length"
                  class="empty-change"
                >

                  No additional permissions.

                </div>

                <div
                  v-for="key in addedPermissions"
                  :key="key"
                  class="change-permission"
                >

                  <Plus
                    :size="16"
                    class="positive-text"
                  />

                  <div class="permission-information">

                    <strong>

                      {{ permissionLabel(key) }}

                    </strong>

                    <code>{{ key }}</code>

                    <span
                      v-if="isSensitive(key)"
                      class="sensitive-label"
                    >

                      Sensitive permission

                    </span>

                  </div>

                </div>

              </div>

              <!-- Revocations -->

              <div class="change-section">

                <div class="change-heading revoke-heading">

                  <Minus :size="18" />

                  <strong>

                    Permissions to Revoke

                  </strong>

                  <span>

                    {{ removedPermissions.length }}

                  </span>

                </div>

                <div
                  v-if="!removedPermissions.length"
                  class="empty-change"
                >

                  No permissions to revoke.

                </div>

                <div
                  v-for="key in removedPermissions"
                  :key="key"
                  class="change-permission"
                >

                  <Minus
                    :size="16"
                    class="negative-text"
                  />

                  <div class="permission-information">

                    <strong>

                      {{ permissionLabel(key) }}

                    </strong>

                    <code>{{ key }}</code>

                    <span
                      v-if="isSensitive(key)"
                      class="sensitive-label"
                    >

                      Sensitive permission

                    </span>

                  </div>

                </div>

              </div>

            </div>

            <div class="unchanged-summary">

              <ShieldCheck :size="18" />

              <span>

                {{ unchangedPermissions.length }}

                existing permissions will remain unchanged.

              </span>

            </div>

          </div>

        </article>

        <!-- Sensitive Permission Warning -->

        <article
          v-if="hasSensitiveChanges"
          class="form-card sensitive-card"
        >

          <header class="card-heading">

            <div>

              <h2>Sensitive Permission Review</h2>

              <p>

                Additional acknowledgement is
                required for sensitive changes.

              </p>

            </div>

            <ShieldAlert :size="22" />

          </header>

          <div class="card-body">

            <div class="sensitive-statistics">

              <div>

                <strong>

                  {{ sensitiveAdditions.length }}

                </strong>

                <small>Sensitive grants</small>

              </div>

              <div>

                <strong>

                  {{ sensitiveRemovals.length }}

                </strong>

                <small>Sensitive revocations</small>

              </div>

            </div>

            <p class="supporting-text">

              Sensitive permissions may relate to
              financial operations, administrative
              security, confidential information or
              other high-impact functionality.

              Review the business justification
              and apply the principle of least privilege.

            </p>

            <label class="confirmation-box">

              <input
                v-model="sensitiveConfirmed"
                type="checkbox"
                :disabled="formDisabled"
              />

              <div>

                <strong>

                  Confirm sensitive permission changes

                </strong>

                <p>

                  I have reviewed the sensitive
                  permission changes and confirm
                  that they are necessary and authorised.

                </p>

              </div>

            </label>

            <small
              v-if="fieldError('sensitive')"
              class="field-error"
            >

              {{ fieldError('sensitive') }}

            </small>

          </div>

        </article>

        <!-- Administrative Change Record -->

        <article class="form-card">

          <header class="card-heading">

            <div>

              <h2>Administrative Change Record</h2>

              <p>

                Document the reason for granting
                or revoking role permissions.

              </p>

            </div>

            <History :size="22" />

          </header>

          <div class="card-body">

            <div class="form-group">

              <label for="permission-change-reason">

                Reason for Permission Changes

                <span class="required">*</span>

              </label>

              <textarea
                id="permission-change-reason"
                v-model="reason"
                rows="5"
                minlength="5"
                maxlength="500"
                required
                :disabled="formDisabled"
                :aria-invalid="Boolean(fieldError('reason'))"
                placeholder="Explain the business justification for these permission changes."
              />

              <div class="field-footer">

                <span
                  v-if="fieldError('reason')"
                  class="field-error"
                >

                  {{ fieldError('reason') }}

                </span>

                <span v-else>

                  The change reason will be included
                  in the administrative role history.

                </span>

                <span>

                  {{ reason.length }}/500

                </span>

              </div>

            </div>

            <label class="confirmation-box">

              <input
                v-model="confirmed"
                type="checkbox"
                required
                :disabled="formDisabled"
              />

              <div>

                <strong>

                  Confirm administrative permission changes

                </strong>

                <p>

                  I confirm that the proposed grants
                  and revocations are authorised,
                  appropriate for the role and
                  supported by a valid business reason.

                  I understand that these changes
                  will be recorded in the role history.

                </p>

              </div>

            </label>

            <small
              v-if="fieldError('confirmed')"
              class="field-error"
            >

              {{ fieldError('confirmed') }}

            </small>

          </div>

        </article>

        <!-- Security Information -->

        <div class="security-notice">

          <ShieldCheck :size="23" />

          <div>

            <strong>Administrative Security</strong>

            <p>

              Permission changes are subject to
              server-side authorisation, role protection,
              permission registry validation and
              optimistic concurrency controls.

              Frontend permission selection is not
              a substitute for backend enforcement.

            </p>

          </div>

        </div>

        <!-- Form Actions -->

        <footer class="form-actions">

          <div class="action-information">

            <span
              v-if="hasChanges"
              class="unsaved-indicator"
            >

              <span class="status-dot" />

              Unsaved permission changes

            </span>

            <span v-else>

              No pending permission changes

            </span>

          </div>

          <div class="action-buttons">

            <button
              type="button"
              class="secondary-button"
              :disabled="saving || loading"
              @click="navigateBack"
            >

              Cancel

            </button>

            <button
              type="button"
              class="secondary-button"
              :disabled="
                formDisabled || !hasUnsavedInput
              "
              @click="resetSelection"
            >

              <RefreshCw :size="16" />

              Reset Selection

            </button>

            <button
              type="submit"
              class="primary-button"
              :disabled="!canSubmit"
            >

              <LoaderCircle
                v-if="saving"
                :size="17"
                class="spinner"
              />

              <Save
                v-else
                :size="17"
              />

              {{
                saving
                  ? 'Saving Permissions...'
                  : 'Save Permissions'
              }}

            </button>

          </div>

        </footer>

      </form>

    </template>

  </section>

</template>

<style scoped>

/*
|--------------------------------------------------------------------------
| Page Layout
|--------------------------------------------------------------------------
*/

.role-permissions-page {
  display: flex;
  flex-direction: column;
  gap: 22px;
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
  gap: 10px;
  color: #64748b;
  font-size: 12px;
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

/*
|--------------------------------------------------------------------------
| Page Header
|--------------------------------------------------------------------------
*/

.page-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 20px;
  padding: 24px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #ffffff;
}

.page-identity {
  display: flex;
  align-items: flex-start;
  gap: 16px;
}

.page-icon {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  width: 60px;
  height: 60px;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  background: #f8fafc;
  color: #334155;
}

.eyebrow {
  display: block;
  margin-bottom: 7px;
  color: #64748b;
  font-size: 10px;
  font-weight: 650;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.page-header h1 {
  margin: 0 0 8px;
  color: #111827;
  font-size: 26px;
  font-weight: 650;
  letter-spacing: -0.03em;
}

.page-header p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.7;
}

.header-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
}

/*
|--------------------------------------------------------------------------
| Role Identity
|--------------------------------------------------------------------------
*/

.role-identity-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 18px;
  padding: 20px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #ffffff;
}

.role-identity {
  display: flex;
  align-items: center;
  gap: 15px;
  min-width: 0;
}

.role-icon {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  width: 50px;
  height: 50px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #f8fafc;
  color: #475569;
}

.role-identity h2 {
  margin: 0 0 7px;
  color: #111827;
  font-size: 18px;
  font-weight: 650;
  overflow-wrap: anywhere;
}

.role-identity p {
  margin: 0;
  color: #64748b;
  font-size: 12px;
  line-height: 1.7;
}

.role-identity p span {
  margin: 0 5px;
}

.role-metadata {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
}

.version-label {
  padding: 6px 10px;
  border: 1px solid #e2e8f0;
  border-radius: 5px;
  background: #f8fafc;
  color: #64748b;
  font-size: 11px;
}

/*
|--------------------------------------------------------------------------
| Statistics
|--------------------------------------------------------------------------
*/

.statistics-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.stat-card {
  display: flex;
  flex-direction: column;
  gap: 13px;
  min-width: 0;
  padding: 19px;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  background: #ffffff;
}

.stat-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  color: #64748b;
  font-size: 12px;
  font-weight: 550;
}

.stat-heading svg {
  flex-shrink: 0;
}

.stat-card > strong {
  color: #111827;
  font-size: 30px;
  font-weight: 650;
  font-variant-numeric: tabular-nums;
}

.stat-card > small {
  color: #64748b;
  font-size: 11px;
  line-height: 1.6;
}

.positive-text {
  color: #15803d !important;
}

.negative-text {
  color: #b91c1c !important;
}

/*
|--------------------------------------------------------------------------
| Assignment Impact
|--------------------------------------------------------------------------
*/

.impact-card {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  padding: 20px;
  border: 1px solid #cbd5e1;
  border-radius: 9px;
  background: #f8fafc;
}

.impact-icon {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  width: 48px;
  height: 48px;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  background: #ffffff;
  color: #475569;
}

.impact-content {
  flex: 1;
  min-width: 0;
}

.impact-content h3 {
  margin: 0 0 8px;
  color: #334155;
  font-size: 15px;
  font-weight: 650;
}

.impact-content p {
  margin: 0 0 8px;
  color: #475569;
  font-size: 13px;
  line-height: 1.8;
}

.impact-content small {
  display: block;
  color: #64748b;
  font-size: 11px;
  line-height: 1.8;
}

/*
|--------------------------------------------------------------------------
| Form Cards
|--------------------------------------------------------------------------
*/

.permission-form {
  display: flex;
  flex-direction: column;
  gap: 22px;
}

.form-card {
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
  padding: 21px;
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

.card-body {
  display: flex;
  flex-direction: column;
  gap: 20px;
  padding: 22px;
}

/*
|--------------------------------------------------------------------------
| Registry Summary
|--------------------------------------------------------------------------
*/

.registry-summary {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}

.registry-summary > div {
  display: flex;
  flex-direction: column;
  gap: 7px;
  padding: 15px;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
  background: #f8fafc;
}

.registry-summary strong {
  color: #172033;
  font-size: 22px;
  font-weight: 650;
}

.registry-summary small {
  color: #64748b;
  font-size: 11px;
  line-height: 1.6;
}

/*
|--------------------------------------------------------------------------
| Unavailable Permissions
|--------------------------------------------------------------------------
*/

.unavailable-card {
  border-color: #fcd34d;
}

.unavailable-card .card-heading {
  border-bottom-color: #fde68a;
  background: #fffbeb;
  border-radius: 10px 10px 0 0;
}

.unavailable-card .card-heading > svg {
  color: #b45309;
}

.unavailable-item {
  display: flex;
  align-items: flex-start;
  gap: 13px;
  padding: 16px;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
}

.unavailable-item > svg {
  flex-shrink: 0;
  color: #b45309;
}

.permission-information {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.permission-information strong {
  color: #334155;
  font-size: 13px;
  font-weight: 600;
  overflow-wrap: anywhere;
}

.permission-information code {
  color: #64748b;
  font-family: monospace;
  font-size: 11px;
  overflow-wrap: anywhere;
}

.permission-information small {
  color: #64748b;
  font-size: 11px;
  line-height: 1.7;
}

/*
|--------------------------------------------------------------------------
| Change Summary
|--------------------------------------------------------------------------
*/

.change-summary-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  align-items: start;
  gap: 18px;
}

.change-section {
  min-width: 0;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  overflow: hidden;
}

.change-heading {
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 15px;
  border-bottom: 1px solid #e2e8f0;
  font-size: 12px;
}

.change-heading strong {
  flex: 1;
  font-weight: 650;
}

.change-heading span {
  font-variant-numeric: tabular-nums;
}

.grant-heading {
  background: #f0fdf4;
  color: #166534;
}

.revoke-heading {
  background: #fef2f2;
  color: #991b1b;
}

.change-permission {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 15px;
}

.change-permission > svg {
  flex-shrink: 0;
}

.change-permission + .change-permission {
  border-top: 1px solid #f1f5f9;
}

.empty-change {
  padding: 20px 15px;
  color: #64748b;
  font-size: 12px;
}

.unchanged-summary {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 14px;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
  background: #f8fafc;
  color: #475569;
  font-size: 12px;
  line-height: 1.7;
}

/*
|--------------------------------------------------------------------------
| Sensitive Permissions
|--------------------------------------------------------------------------
*/

.sensitive-card {
  border-color: #fcd34d;
}

.sensitive-card .card-heading {
  border-bottom-color: #fde68a;
  border-radius: 10px 10px 0 0;
  background: #fffbeb;
}

.sensitive-card .card-heading > svg {
  color: #b45309;
}

.sensitive-label {
  align-self: flex-start;
  padding: 4px 7px;
  border: 1px solid #fde68a;
  border-radius: 4px;
  background: #fffbeb;
  color: #92400e;
  font-size: 10px;
}

.sensitive-statistics {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.sensitive-statistics > div {
  display: flex;
  flex-direction: column;
  gap: 7px;
  padding: 17px;
  border: 1px solid #fde68a;
  border-radius: 7px;
  background: #fffbeb;
}

.sensitive-statistics strong {
  color: #92400e;
  font-size: 24px;
  font-weight: 650;
}

.sensitive-statistics small {
  color: #92400e;
  font-size: 12px;
}

.supporting-text {
  margin: 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.8;
}

/*
|--------------------------------------------------------------------------
| Form Fields
|--------------------------------------------------------------------------
*/

.form-group {
  display: flex;
  flex-direction: column;
  gap: 9px;
}

.form-group > label {
  color: #334155;
  font-size: 13px;
  font-weight: 600;
}

.required {
  color: #b91c1c;
}

.form-group textarea {
  box-sizing: border-box;
  width: 100%;
  min-height: 120px;
  padding: 12px 14px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #172033;
  font-family: inherit;
  font-size: 13px;
  line-height: 1.7;
  resize: vertical;
}

.form-group textarea:focus {
  outline: none;
  border-color: #64748b;
  box-shadow: 0 0 0 3px rgb(100 116 139 / 10%);
}

.form-group textarea:disabled {
  background: #f8fafc;
  color: #64748b;
  cursor: not-allowed;
}

.form-group textarea[aria-invalid="true"] {
  border-color: #dc2626;
}

.form-group textarea::placeholder {
  color: #94a3b8;
}

.field-footer {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  color: #64748b;
  font-size: 11px;
  line-height: 1.7;
}

.field-footer > span:last-child {
  flex-shrink: 0;
}

.field-error {
  color: #b91c1c !important;
  font-size: 12px;
  line-height: 1.7;
}

.validation-panel {
  padding: 14px;
  border: 1px solid #fecaca;
  border-radius: 7px;
  background: #fef2f2;
  color: #991b1b;
}

.validation-panel p {
  margin: 0;
  font-size: 12px;
  line-height: 1.7;
}

.validation-panel p + p {
  margin-top: 7px;
}

/*
|--------------------------------------------------------------------------
| Confirmation
|--------------------------------------------------------------------------
*/

.confirmation-box {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 17px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #f8fafc;
  cursor: pointer;
}

.confirmation-box input {
  flex-shrink: 0;
  width: 17px;
  height: 17px;
  margin: 2px 0 0;
  accent-color: #111827;
}

.confirmation-box input:disabled {
  cursor: not-allowed;
}

.confirmation-box strong {
  display: block;
  margin-bottom: 7px;
  color: #334155;
  font-size: 13px;
  font-weight: 650;
}

.confirmation-box p {
  margin: 0;
  color: #64748b;
  font-size: 12px;
  line-height: 1.8;
}

/*
|--------------------------------------------------------------------------
| Buttons
|--------------------------------------------------------------------------
*/

.primary-button,
.secondary-button,
.danger-outline-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 41px;
  padding: 10px 16px;
  border-radius: 7px;
  font-family: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition:
    background 0.15s ease,
    border-color 0.15s ease;
}

.primary-button {
  border: 1px solid #111827;
  background: #111827;
  color: #ffffff;
}

.primary-button:hover:not(:disabled) {
  border-color: #334155;
  background: #334155;
}

.secondary-button {
  border: 1px solid #cbd5e1;
  background: #ffffff;
  color: #334155;
}

.secondary-button:hover:not(:disabled) {
  border-color: #94a3b8;
  background: #f8fafc;
}

.danger-outline-button {
  flex-shrink: 0;
  border: 1px solid #fecaca;
  background: #ffffff;
  color: #b91c1c;
}

.danger-outline-button:hover:not(:disabled) {
  border-color: #fca5a5;
  background: #fef2f2;
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.icon-button {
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

/*
|--------------------------------------------------------------------------
| Form Actions
|--------------------------------------------------------------------------
*/

.form-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 18px;
  padding: 20px;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  background: #ffffff;
}

.action-information {
  color: #64748b;
  font-size: 12px;
}

.action-buttons {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
}

.unsaved-indicator {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: #92400e;
}

.status-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #d97706;
}

/*
|--------------------------------------------------------------------------
| Messages
|--------------------------------------------------------------------------
*/

.message-panel {
  display: flex;
  align-items: flex-start;
  gap: 13px;
  padding: 17px;
  border: 1px solid;
  border-radius: 8px;
}

.message-panel > svg {
  flex-shrink: 0;
}

.message-content {
  flex: 1;
  min-width: 0;
}

.message-content strong {
  display: block;
  margin-bottom: 6px;
  font-size: 13px;
  font-weight: 650;
}

.message-content p {
  margin: 0;
  font-size: 12px;
  line-height: 1.8;
  overflow-wrap: anywhere;
}

.success-panel {
  border-color: #bbf7d0;
  background: #f0fdf4;
  color: #166534;
}

.error-panel {
  border-color: #fecaca;
  background: #fef2f2;
  color: #991b1b;
}

.warning-panel {
  border-color: #fde68a;
  background: #fffbeb;
  color: #92400e;
}

.protection-panel {
  border-color: #bfdbfe;
  background: #eff6ff;
  color: #1e40af;
}

.neutral-panel {
  border-color: #e2e8f0;
  background: #f8fafc;
  color: #475569;
}

.inline-warning {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 15px;
  border: 1px solid #fde68a;
  border-radius: 7px;
  background: #fffbeb;
  color: #92400e;
}

.inline-warning svg {
  flex-shrink: 0;
}

.inline-warning p {
  margin: 0;
  font-size: 12px;
  line-height: 1.8;
}

/*
|--------------------------------------------------------------------------
| Security Notice
|--------------------------------------------------------------------------
*/

.security-notice {
  display: flex;
  align-items: flex-start;
  gap: 13px;
  padding: 18px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #f8fafc;
  color: #475569;
}

.security-notice > svg {
  flex-shrink: 0;
}

.security-notice strong {
  display: block;
  margin-bottom: 7px;
  font-size: 13px;
  font-weight: 650;
}

.security-notice p {
  margin: 0;
  font-size: 12px;
  line-height: 1.8;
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
  padding: 40px 20px;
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

button:focus-visible,
input[type="checkbox"]:focus-visible {
  outline: 2px solid #315fc5;
  outline-offset: 3px;
}

/*
|--------------------------------------------------------------------------
| Responsive Layout
|--------------------------------------------------------------------------
*/

@media (max-width: 1100px) {

  .statistics-grid,
  .registry-summary {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

}

@media (max-width: 768px) {

  .page-header {
    padding: 18px;
  }

  .page-header h1 {
    font-size: 22px;
  }

  .change-summary-grid {
    grid-template-columns: 1fr;
  }

  .card-body {
    padding: 18px;
  }

  .form-actions {
    align-items: flex-start;
    flex-direction: column;
  }

  .action-buttons {
    width: 100%;
  }

  .message-panel {
    flex-wrap: wrap;
  }

  .unavailable-item {
    flex-wrap: wrap;
  }

}

@media (max-width: 480px) {

  .role-permissions-page {
    gap: 18px;
  }

  .page-icon {
    width: 45px;
    height: 45px;
  }

  .page-icon svg {
    width: 22px;
    height: 22px;
  }

  .page-identity {
    gap: 12px;
  }

  .stat-card {
    padding: 13px;
  }

  .stat-card > strong {
    font-size: 24px;
  }

  .stat-heading {
    font-size: 11px;
  }

  .registry-summary > div {
    padding: 12px;
  }

  .card-heading,
  .card-body {
    padding: 15px;
  }

  .action-buttons {
    display: grid;
    grid-template-columns: 1fr 1fr;
  }

  .action-buttons .primary-button {
    grid-column: 1 / -1;
  }

  .field-footer {
    flex-wrap: wrap;
  }

  .impact-card {
    padding: 15px;
  }

}

@media (prefers-reduced-motion: reduce) {

  .spinner {
    animation: none;
  }

}

</style>