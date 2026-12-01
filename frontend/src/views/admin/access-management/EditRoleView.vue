<script setup>

import {
  ref,
  reactive,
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
  ArrowRight,
  ShieldCheck,
  ShieldAlert,
  LockKeyhole,
  KeyRound,
  Users,
  Save,
  RefreshCw,
  AlertTriangle,
  LoaderCircle,
  Building2,
  History,
  Info,
  Pencil,
  X,
} from 'lucide-vue-next'

import {
  accessRoleApi,
} from '@/api/accessManagement'

import RoleStatusBadge from '@/components/admin/access-management/RoleStatusBadge.vue'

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

const original = ref(null)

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
| Form State
|--------------------------------------------------------------------------
*/

const form = reactive({

  name: '',

  description: '',

  department_id: null,

  version: null,

  reason: '',

  confirmed: false,

})

/*
|--------------------------------------------------------------------------
| Role Identifier
|--------------------------------------------------------------------------
*/

const roleId = computed(() => {

  return String(route.params.id ?? '')

})

const basePath = computed(() => {

  return `/admin/access/roles/${encodeURIComponent(roleId.value)}`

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

/*
|--------------------------------------------------------------------------
| Form Interaction
|--------------------------------------------------------------------------
*/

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
| Normalised Form Values
|--------------------------------------------------------------------------
*/

const normalisedName = computed(() => {

  return form.name.trim()

})

const normalisedDescription = computed(() => {

  return form.description.trim()

})

const normalisedReason = computed(() => {

  return form.reason.trim()

})

/*
|--------------------------------------------------------------------------
| Unsaved Changes
|--------------------------------------------------------------------------
*/

const hasChanges = computed(() => {

  if (!original.value) {

    return false

  }

  return (

    normalisedName.value !== original.value.name

    || normalisedDescription.value
      !== original.value.description

  )

})

const hasUnsavedInput = computed(() => {

  return Boolean(

    hasChanges.value

    || normalisedReason.value.length

    || form.confirmed

  )

})

/*
|--------------------------------------------------------------------------
| Change Summary
|--------------------------------------------------------------------------
*/

const changeSummary = computed(() => {

  if (!original.value) {

    return []

  }

  const changes = []

  if (

    normalisedName.value !== original.value.name

  ) {

    changes.push({

      field: 'Role Name',

      before: original.value.name,

      after: normalisedName.value,

    })

  }

  if (

    normalisedDescription.value
      !== original.value.description

  ) {

    changes.push({

      field: 'Role Description',

      before: original.value.description
        || 'No description',

      after: normalisedDescription.value
        || 'No description',

    })

  }

  return changes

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

    && normalisedName.value.length >= 2

    && normalisedName.value.length <= 150

    && normalisedDescription.value.length <= 2000

    && normalisedReason.value.length >= 5

    && normalisedReason.value.length <= 500

    && Number.isSafeInteger(form.version)

    && form.version >= 1

    && form.confirmed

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
| Initialise Form
|--------------------------------------------------------------------------
*/

function initialiseForm(data) {

  form.name = String(data.name ?? '')

  form.description = String(
    data.description ?? ''
  )

  form.department_id = data.department_id ?? null

  form.version = Number(data.version)

  form.reason = ''

  form.confirmed = false

  original.value = {

    name: form.name.trim(),

    description: form.description.trim(),

    department_id: form.department_id,

    version: form.version,

  }

}

/*
|--------------------------------------------------------------------------
| Load Existing Role
|--------------------------------------------------------------------------
*/

async function loadRole() {

  if (saving.value) {

    return false

  }

  const currentRequest = ++requestVersion

  const requestedId = roleId.value

  loading.value = true

  error.value = ''

  versionConflict.value = false

  clearMessages()

  role.value = null

  original.value = null

  if (!/^[1-9]\d*$/.test(requestedId)) {

    error.value = 'Invalid role identifier.'

    loading.value = false

    return false

  }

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

      || data.scope !== 'platform'

      || typeof data.name !== 'string'

      || !Number.isSafeInteger(Number(data.version))

      || Number(data.version) < 1

    ) {

      throw new Error(

        'The server returned invalid role information.'

      )

    }

    role.value = data

    initialiseForm(data)

    return true

  } catch (exception) {

    if (currentRequest === requestVersion) {

      error.value = exception?.message
        || 'Unable to retrieve the selected role.'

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
| Validation
|--------------------------------------------------------------------------
*/

function validateForm() {

  const errors = {}

  if (!editableRole.value) {

    errors.role = [

      'This role cannot be modified.',

    ]

  }

  if (

    normalisedName.value.length < 2

    || normalisedName.value.length > 150

  ) {

    errors.name = [

      'The role name must contain between 2 and 150 characters.',

    ]

  }

  if (normalisedDescription.value.length > 2000) {

    errors.description = [

      'The description must not exceed 2,000 characters.',

    ]

  }

  if (

    normalisedReason.value.length < 5

    || normalisedReason.value.length > 500

  ) {

    errors.reason = [

      'Provide a change reason between 5 and 500 characters.',

    ]

  }

  if (!form.confirmed) {

    errors.confirmed = [

      'You must confirm that the changes are authorised.',

    ]

  }

  if (

    !Number.isSafeInteger(form.version)

    || form.version < 1

  ) {

    errors.version = [

      'The role version is invalid. Reload the role.',

    ]

  }

  if (!hasChanges.value) {

    errors.changes = [

      'No changes have been made to this role.',

    ]

  }

  validationErrors.value = errors

  return Object.keys(errors).length === 0

}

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

function clearFieldError(field) {

  if (

    Object.prototype.hasOwnProperty.call(

      validationErrors.value,

      field

    )

  ) {

    const errors = {

      ...validationErrors.value,

    }

    delete errors[field]

    validationErrors.value = errors

  }

}

/*
|--------------------------------------------------------------------------
| Save Role Changes
|--------------------------------------------------------------------------
*/

async function saveRole() {

  if (formDisabled.value) {

    return

  }

  clearMessages()

  if (!validateForm()) {

    submitError.value =
      'Please review the highlighted fields.'

    return

  }

  saving.value = true

  const requestedId = roleId.value

  const currentRequest = requestVersion

  /*
  |--------------------------------------------------------------------------
  | Update Payload
  |--------------------------------------------------------------------------
  |
  | Department is deliberately omitted until the
  | Department Management module is implemented.
  |
  | Scope, slug, status, permissions and protection
  | attributes must not be modified through this form.
  |
  */

  const payload = {

    name: normalisedName.value,

    description: normalisedDescription.value
      || null,

    version: form.version,

    reason: normalisedReason.value,

    confirmed: true,

  }

  try {

    const response = await accessRoleApi.update(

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

      || !Number.isSafeInteger(
        Number(updatedRole.version)
      )

      || Number(updatedRole.version) <= payload.version

    ) {

      versionConflict.value = true

      submitError.value =

        'The server returned an unexpected update response. '

        + 'The changes may have been saved. Reload the role '

        + 'before attempting another update.'

      return

    }

    role.value = updatedRole

    initialiseForm(updatedRole)

    successMessage.value = response?.message

      || 'Role information updated successfully.'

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

    /*
    |--------------------------------------------------------------------------
    | Optimistic Concurrency Conflict
    |--------------------------------------------------------------------------
    */

    if (status === 409) {

      versionConflict.value = true

      submitError.value =

        'This role has changed since it was opened, '

        + 'or its current state prevents the update. '

        + 'Reload the latest role information before continuing.'

      return

    }

    /*
    |--------------------------------------------------------------------------
    | Authorisation Failure
    |--------------------------------------------------------------------------
    */

    if (status === 401 || status === 403) {

      versionConflict.value = true

      submitError.value =

        'You are no longer authorised to modify this role. '

        + 'Verify your session and administrative permissions.'

      return

    }

    /*
    |--------------------------------------------------------------------------
    | Validation Failure
    |--------------------------------------------------------------------------
    */

    if (

      status === 422

      || Object.keys(validationErrors.value).length

    ) {

      submitError.value = exception?.message

        || 'Please correct the validation errors.'

      return

    }

    /*
    |--------------------------------------------------------------------------
    | Uncertain Update Outcome
    |--------------------------------------------------------------------------
    |
    | A network failure or server error does not prove
    | that the database transaction was unsuccessful.
    |
    | Require a reload before another submission.
    |
    */

    versionConflict.value = true

    submitError.value = exception?.message

      || 'The update could not be confirmed. Reload the role.'

  } finally {

    if (currentRequest === requestVersion) {

      saving.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Reload Role
|--------------------------------------------------------------------------
*/

async function reloadRole() {

  if (loading.value || saving.value) {

    return

  }

  if (hasUnsavedInput.value) {

    const confirmed = window.confirm(

      'Reloading will discard your unsaved form changes. Continue?'

    )

    if (!confirmed) {

      return

    }

  }

  await loadRole()

}

/*
|--------------------------------------------------------------------------
| Reset Form
|--------------------------------------------------------------------------
*/

function resetForm() {

  if (

    saving.value

    || loading.value

    || versionConflict.value

    || !role.value

  ) {

    return

  }

  if (hasUnsavedInput.value) {

    const confirmed = window.confirm(

      'Discard all unsaved changes to this role?'

    )

    if (!confirmed) {

      return

    }

  }

  initialiseForm(role.value)

  clearMessages()

}

/*
|--------------------------------------------------------------------------
| Navigation
|--------------------------------------------------------------------------
*/

async function navigateTo(path) {

  if (saving.value || loading.value) {

    return

  }

  try {

    const destination = router.resolve(path)

    const matched = destination.matched.some(
      record => {

        return (

          record.path === '/admin/access/roles'

          || record.path.startsWith(
            '/admin/access/roles/'
          )

        )

      }
    )

    if (!matched) {

      submitError.value =

        'The requested management page has not been registered yet.'

      return

    }

    await router.push(path)

  } catch (exception) {

    submitError.value = exception?.message

      || 'Unable to open the requested page.'

  }

}

/*
|--------------------------------------------------------------------------
| Leave Page Protection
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

    'You have unsaved changes. Leave this page without saving?'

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

/*
|--------------------------------------------------------------------------
| Browser Refresh Protection
|--------------------------------------------------------------------------
*/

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

  (shouldProtect) => {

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

  return new Intl.DateTimeFormat(

    'en-GB',

    {

      day: '2-digit',

      month: 'short',

      year: 'numeric',

      hour: '2-digit',

      minute: '2-digit',

    }

  ).format(date)

}

/*
|--------------------------------------------------------------------------
| Role Identifier Watcher
|--------------------------------------------------------------------------
*/

watch(

  roleId,

  () => {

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

  window.removeEventListener(

    'beforeunload',

    handleBeforeUnload

  )

})

</script>

<template>

  <section class="edit-role-page">

    <!-- Breadcrumb -->

    <nav
      class="breadcrumb"
      aria-label="Breadcrumb"
    >

      <button
        type="button"
        :disabled="saving || loading"
        @click="navigateTo('/admin/access/roles')"
      >

        <ArrowLeft :size="16" />

        Role Management

      </button>

      <span>/</span>

      <button
        type="button"
        :disabled="saving || loading"
        @click="navigateTo(basePath)"
      >

        {{ role?.name || 'Role Details' }}

      </button>

      <span>/</span>

      <span aria-current="page">

        Edit Role

      </span>

    </nav>

    <!-- Page Header -->

    <header class="page-header">

      <div class="page-identity">

        <div class="page-icon">

          <Pencil :size="28" />

        </div>

        <div>

          <span class="eyebrow">

            IVISION Access Management

          </span>

          <h1>Edit Role</h1>

          <p>

            Update administrative role information
            and maintain an accountable change record.

          </p>

        </div>

      </div>

      <button
        type="button"
        class="secondary-button"
        :disabled="saving || loading"
        @click="navigateTo(basePath)"
      >

        <ArrowLeft :size="16" />

        Back to Role

      </button>

    </header>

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

      <h3>Loading role information</h3>

      <p>

        Retrieving the current administrative role.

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

      <h3>Unable to load role</h3>

      <p>{{ error }}</p>

      <button
        type="button"
        class="secondary-button"
        @click="reloadRole"
      >

        <RefreshCw :size="16" />

        Try Again

      </button>

    </div>

    <template v-else-if="role">

      <!-- Success Message -->

      <div
        v-if="successMessage"
        class="message-panel success-panel"
        role="status"
        aria-live="polite"
      >

        <ShieldCheck :size="21" />

        <div class="message-content">

          <strong>Role updated</strong>

          <p>{{ successMessage }}</p>

        </div>

        <button
          type="button"
          class="icon-button"
          aria-label="Dismiss success message"
          @click="successMessage = ''"
        >

          <X :size="18" />

        </button>

      </div>

      <!-- Submission Error -->

      <div
        v-if="submitError"
        class="message-panel error-panel"
        role="alert"
      >

        <AlertTriangle :size="21" />

        <div class="message-content">

          <strong>Update requires attention</strong>

          <p>{{ submitError }}</p>

          <p v-if="fieldError('version')">

            {{ fieldError('version') }}

          </p>

          <p v-if="fieldError('role')">

            {{ fieldError('role') }}

          </p>

          <p v-if="fieldError('changes')">

            {{ fieldError('changes') }}

          </p>

          <p v-if="fieldError('department_id')">

            {{ fieldError('department_id') }}

          </p>

        </div>

      </div>

      <!-- Version Conflict -->

      <div
        v-if="versionConflict"
        class="message-panel warning-panel"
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
          @click="reloadRole"
        >

          <RefreshCw :size="16" />

          Reload Role

        </button>

      </div>

      <!-- Protected Role -->

      <div
        v-if="protectedRole"
        class="message-panel protection-panel"
      >

        <LockKeyhole :size="22" />

        <div class="message-content">

          <strong>Protected administrative role</strong>

          <p>

            This role cannot be modified through
            ordinary administrative role operations.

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

            Archived roles are retained for
            administrative and historical reference.
            Editing is disabled.

          </p>

        </div>

      </div>

      <!-- Unsupported Role State -->

      <div
        v-else-if="!editableRole"
        class="message-panel warning-panel"
      >

        <ShieldAlert :size="22" />

        <div class="message-content">

          <strong>Role is read-only</strong>

          <p>

            The current role configuration does not
            permit editing.

          </p>

        </div>

      </div>

      <!-- Main Form -->

      <form
        class="edit-form"
        @submit.prevent="saveRole"
      >

        <div class="main-grid">

          <!-- Left Column -->

          <div class="main-column">

            <!-- Role Information -->

            <article class="form-card">

              <header class="card-heading">

                <div>

                  <h2>Role Information</h2>

                  <p>

                    General administrative role
                    configuration.

                  </p>

                </div>

                <ShieldCheck :size="21" />

              </header>

              <div class="card-body">

                <!-- Organisation -->

                <div class="form-group">

                  <label for="organisation">

                    Organisation

                  </label>

                  <input
                    id="organisation"
                    type="text"
                    value="IVISION Platform Administration"
                    readonly
                    class="readonly-input"
                  />

                </div>

                <!-- Role Name -->

                <div class="form-group">

                  <label for="role-name">

                    Role Name

                    <span class="required">*</span>

                  </label>

                  <input
                    id="role-name"
                    v-model="form.name"
                    type="text"
                    maxlength="150"
                    minlength="2"
                    required
                    autocomplete="off"
                    placeholder="Enter role name"
                    :disabled="formDisabled"
                    :class="{
                      'invalid-input': fieldError('name'),
                    }"
                    :aria-invalid="Boolean(fieldError('name'))"
                    aria-describedby="role-name-help"
                    @input="clearFieldError('name')"
                  />

                  <div
                    id="role-name-help"
                    class="field-footer"
                  >

                    <span
                      v-if="fieldError('name')"
                      class="field-error"
                    >

                      {{ fieldError('name') }}

                    </span>

                    <span v-else>

                      Use a unique and descriptive role name.

                    </span>

                    <span>

                      {{ form.name.length }}/150

                    </span>

                  </div>

                </div>

                <!-- Department -->

                <div class="form-group">

                  <label for="department">

                    Department

                  </label>

                  <div class="input-with-icon">

                    <Building2 :size="17" />

                    <input
                      id="department"
                      type="text"
                      :value="
                        role.department?.name
                          || (
                            role.department_id
                              ? `Department #${role.department_id}`
                              : 'No department assigned'
                          )
                      "
                      readonly
                      class="readonly-input"
                    />

                    <LockKeyhole :size="15" />

                  </div>

                  <small>

                    Department changes will be available
                    after the Department Management
                    module is implemented.

                  </small>

                </div>

                <!-- Scope and Version -->

                <div class="form-grid">

                  <div class="form-group">

                    <label for="role-scope">

                      Role Scope

                    </label>

                    <input
                      id="role-scope"
                      type="text"
                      value="Platform"
                      readonly
                      class="readonly-input"
                    />

                  </div>

                  <div class="form-group">

                    <label for="role-version">

                      Role Version

                    </label>

                    <input
                      id="role-version"
                      type="text"
                      :value="form.version"
                      readonly
                      class="readonly-input"
                    />

                  </div>

                </div>

                <!-- Description -->

                <div class="form-group">

                  <label for="role-description">

                    Role Description

                  </label>

                  <textarea
                    id="role-description"
                    v-model="form.description"
                    rows="6"
                    maxlength="2000"
                    placeholder="Describe the responsibilities and purpose of this role."
                    :disabled="formDisabled"
                    :class="{
                      'invalid-input': fieldError('description'),
                    }"
                    :aria-invalid="
                      Boolean(fieldError('description'))
                    "
                    aria-describedby="role-description-help"
                    @input="clearFieldError('description')"
                  />

                  <div
                    id="role-description-help"
                    class="field-footer"
                  >

                    <span
                      v-if="fieldError('description')"
                      class="field-error"
                    >

                      {{ fieldError('description') }}

                    </span>

                    <span v-else>

                      Explain the responsibilities
                      associated with this role.

                    </span>

                    <span>

                      {{ form.description.length }}/2000

                    </span>

                  </div>

                </div>

              </div>

            </article>

            <!-- Change Summary -->

            <article
              v-if="changeSummary.length"
              class="form-card"
            >

              <header class="card-heading">

                <div>

                  <h2>Change Summary</h2>

                  <p>

                    Review the proposed modifications
                    before saving.

                  </p>

                </div>

                <History :size="21" />

              </header>

              <div class="card-body">

                <div
                  v-for="change in changeSummary"
                  :key="change.field"
                  class="change-item"
                >

                  <h3>{{ change.field }}</h3>

                  <div class="change-grid">

                    <div class="change-value">

                      <small>Current Value</small>

                      <p>{{ change.before }}</p>

                    </div>

                    <div class="change-value proposed-value">

                      <small>Proposed Value</small>

                      <p>

                        {{ change.after || 'Empty' }}

                      </p>

                    </div>

                  </div>

                </div>

              </div>

            </article>

            <!-- Administrative Change Record -->

            <article class="form-card">

              <header class="card-heading">

                <div>

                  <h2>Administrative Change Record</h2>

                  <p>

                    Changes must have a documented
                    administrative justification.

                  </p>

                </div>

                <History :size="21" />

              </header>

              <div class="card-body">

                <div class="form-group">

                  <label for="change-reason">

                    Reason for Modification

                    <span class="required">*</span>

                  </label>

                  <textarea
                    id="change-reason"
                    v-model="form.reason"
                    rows="4"
                    maxlength="500"
                    minlength="5"
                    required
                    placeholder="Explain why this role needs to be modified."
                    :disabled="formDisabled"
                    :class="{
                      'invalid-input': fieldError('reason'),
                    }"
                    :aria-invalid="
                      Boolean(fieldError('reason'))
                    "
                    aria-describedby="change-reason-help"
                    @input="clearFieldError('reason')"
                  />

                  <div
                    id="change-reason-help"
                    class="field-footer"
                  >

                    <span
                      v-if="fieldError('reason')"
                      class="field-error"
                    >

                      {{ fieldError('reason') }}

                    </span>

                    <span v-else>

                      This reason will be included
                      in the role history.

                    </span>

                    <span>

                      {{ form.reason.length }}/500

                    </span>

                  </div>

                </div>

                <!-- Confirmation -->

                <label class="confirmation-box">

                  <input
                    v-model="form.confirmed"
                    type="checkbox"
                    required
                    :disabled="formDisabled"
                    @change="clearFieldError('confirmed')"
                  />

                  <div>

                    <strong>

                      Confirm administrative changes

                    </strong>

                    <p>

                      I confirm that these modifications
                      are authorised and understand that
                      they will be recorded in the
                      administrative role history.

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

          </div>

          <!-- Right Column -->

          <aside class="side-column">

            <!-- Role Status -->

            <article class="form-card">

              <header class="card-heading">

                <div>

                  <h2>Current Role</h2>

                  <p>

                    Existing role configuration.

                  </p>

                </div>

                <ShieldCheck :size="21" />

              </header>

              <div class="card-body">

                <div class="current-role">

                  <div class="current-role-icon">

                    <ShieldCheck :size="27" />

                  </div>

                  <h3>{{ role.name }}</h3>

                  <RoleStatusBadge
                    :status="role.status"
                    :is-system="Boolean(role.is_system)"
                    :is-protected="Boolean(role.is_protected)"
                  />

                </div>

                <dl class="information-list">

                  <div>

                    <dt>Role Type</dt>

                    <dd>

                      {{
                        role.is_system
                          ? 'System'
                          : 'Custom'
                      }}

                    </dd>

                  </div>

                  <div>

                    <dt>Protection</dt>

                    <dd>

                      {{
                        protectedRole
                          ? 'Protected'
                          : 'Standard'
                      }}

                    </dd>

                  </div>

                  <div>

                    <dt>Role Slug</dt>

                    <dd>{{ role.slug || '—' }}</dd>

                  </div>

                  <div>

                    <dt>Created</dt>

                    <dd>

                      {{ formatDate(role.created_at) }}

                    </dd>

                  </div>

                  <div>

                    <dt>Last Updated</dt>

                    <dd>

                      {{ formatDate(role.updated_at) }}

                    </dd>

                  </div>

                </dl>

              </div>

            </article>

            <!-- Permission Summary -->

            <article class="form-card">

              <header class="card-heading">

                <div>

                  <h2>Role Permissions</h2>

                  <p>

                    Current permission configuration.

                  </p>

                </div>

                <KeyRound :size="21" />

              </header>

              <div class="card-body">

                <div class="statistic">

                  <KeyRound :size="22" />

                  <div>

                    <strong>

                      {{ role.permission_count ?? '—' }}

                    </strong>

                    <small>Associated permissions</small>

                  </div>

                </div>

                <p class="supporting-text">

                  Editing role information does not
                  add or remove role permissions.

                </p>

                <button
                  type="button"
                  class="secondary-button full-width"
                  :disabled="saving || loading"
                  @click="
                    navigateTo(`${basePath}/permissions`)
                  "
                >

                  View Permissions

                  <ArrowRight :size="16" />

                </button>

              </div>

            </article>

            <!-- Assigned Users -->

            <article class="form-card">

              <header class="card-heading">

                <div>

                  <h2>Assigned Users</h2>

                  <p>

                    Existing role assignments.

                  </p>

                </div>

                <Users :size="21" />

              </header>

              <div class="card-body">

                <div class="statistic">

                  <Users :size="22" />

                  <div>

                    <strong>

                      {{ role.assigned_users_count ?? '—' }}

                    </strong>

                    <small>Current assignments</small>

                  </div>

                </div>

                <p class="supporting-text">

                  Updating role information does not
                  assign or revoke employee roles.

                </p>

                <button
                  type="button"
                  class="secondary-button full-width"
                  :disabled="saving || loading"
                  @click="
                    navigateTo(`${basePath}/users`)
                  "
                >

                  View Assigned Users

                  <ArrowRight :size="16" />

                </button>

              </div>

            </article>

            <!-- Security Notice -->

            <div class="security-notice">

              <ShieldAlert :size="22" />

              <div>

                <strong>Administrative Security</strong>

                <p>

                  Role changes are subject to backend
                  authorisation, role protection,
                  version validation and audit controls.

                  Active role status does not by itself
                  enable employee access.

                </p>

              </div>

            </div>

          </aside>

        </div>

        <!-- Form Actions -->

        <footer class="form-actions">

          <div class="form-action-information">

            <span
              v-if="hasChanges"
              class="unsaved-indicator"
            >

              <span class="status-dot" />

              Unsaved role changes

            </span>

            <span v-else>

              No pending role information changes

            </span>

          </div>

          <div class="action-buttons">

            <button
              type="button"
              class="secondary-button"
              :disabled="saving || loading"
              @click="navigateTo(basePath)"
            >

              Cancel

            </button>

            <button
              type="button"
              class="secondary-button"
              :disabled="
                formDisabled || !hasUnsavedInput
              "
              @click="resetForm"
            >

              <RefreshCw :size="16" />

              Reset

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
                  ? 'Saving Changes...'
                  : 'Save Changes'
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

.edit-role-page {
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

/*
|--------------------------------------------------------------------------
| Form Layout
|--------------------------------------------------------------------------
*/

.edit-form {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.main-grid {
  display: grid;
  grid-template-columns:
    minmax(0, 1.7fr)
    minmax(280px, 1fr);
  align-items: start;
  gap: 22px;
}

.main-column,
.side-column {
  display: flex;
  flex-direction: column;
  gap: 22px;
  min-width: 0;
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

.card-body {
  display: flex;
  flex-direction: column;
  gap: 20px;
  padding: 22px;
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
  min-width: 0;
}

.form-group > label {
  color: #334155;
  font-size: 13px;
  font-weight: 600;
}

.required {
  margin-left: 3px;
  color: #b91c1c;
}

.form-group input,
.form-group textarea {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  padding: 12px 13px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #172033;
  font-family: inherit;
  font-size: 13px;
  line-height: 1.6;
  transition:
    border-color 0.15s ease,
    box-shadow 0.15s ease;
}

.form-group input {
  min-height: 43px;
}

.form-group textarea {
  resize: vertical;
  min-height: 110px;
}

.form-group input::placeholder,
.form-group textarea::placeholder {
  color: #94a3b8;
}

.form-group input:focus,
.form-group textarea:focus {
  outline: none;
  border-color: #64748b;
  box-shadow: 0 0 0 3px rgb(100 116 139 / 10%);
}

.form-group .readonly-input {
  border-color: #e2e8f0;
  background: #f8fafc;
  color: #64748b;
  cursor: default;
}

.form-group input:disabled,
.form-group textarea:disabled {
  background: #f8fafc;
  color: #64748b;
  cursor: not-allowed;
}

.form-group .invalid-input {
  border-color: #dc2626;
}

.form-group .invalid-input:focus {
  box-shadow: 0 0 0 3px rgb(220 38 38 / 10%);
}

.form-group small,
.field-footer {
  color: #64748b;
  font-size: 11px;
  line-height: 1.7;
}

.field-footer {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

.field-footer > span:last-child {
  flex-shrink: 0;
}

.field-error {
  color: #b91c1c !important;
  font-size: 12px;
  line-height: 1.6;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
}

.input-with-icon {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0 12px;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
  background: #f8fafc;
  color: #64748b;
}

.input-with-icon svg {
  flex-shrink: 0;
}

.input-with-icon input {
  padding-right: 0;
  padding-left: 0;
  border: none;
  box-shadow: none;
}

/*
|--------------------------------------------------------------------------
| Current Role
|--------------------------------------------------------------------------
*/

.current-role {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  padding: 8px 0 20px;
  border-bottom: 1px solid #e2e8f0;
  text-align: center;
}

.current-role-icon {
  display: grid;
  place-items: center;
  width: 58px;
  height: 58px;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  background: #f8fafc;
  color: #334155;
}

.current-role h3 {
  margin: 0;
  color: #111827;
  font-size: 18px;
  font-weight: 650;
  overflow-wrap: anywhere;
}

.information-list {
  margin: 0;
}

.information-list > div {
  display: grid;
  grid-template-columns:
    minmax(0, 0.8fr)
    minmax(0, 1.2fr);
  align-items: start;
  gap: 12px;
  padding: 13px 0;
}

.information-list > div + div {
  border-top: 1px solid #f1f5f9;
}

.information-list dt {
  color: #64748b;
  font-size: 12px;
  line-height: 1.6;
}

.information-list dd {
  margin: 0;
  color: #334155;
  font-size: 12px;
  font-weight: 550;
  line-height: 1.6;
  overflow-wrap: anywhere;
}

/*
|--------------------------------------------------------------------------
| Statistics
|--------------------------------------------------------------------------
*/

.statistic {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 18px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #f8fafc;
  color: #475569;
}

.statistic > div {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.statistic strong {
  color: #111827;
  font-size: 30px;
  font-weight: 650;
  font-variant-numeric: tabular-nums;
}

.statistic small {
  color: #64748b;
  font-size: 11px;
}

.supporting-text {
  margin: 0;
  color: #64748b;
  font-size: 12px;
  line-height: 1.8;
}

/*
|--------------------------------------------------------------------------
| Change Summary
|--------------------------------------------------------------------------
*/

.change-item {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.change-item h3 {
  margin: 0;
  color: #334155;
  font-size: 13px;
  font-weight: 650;
}

.change-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.change-value {
  padding: 14px;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
  background: #f8fafc;
}

.change-value small {
  color: #64748b;
  font-size: 11px;
  font-weight: 600;
}

.change-value p {
  margin: 9px 0 0;
  color: #334155;
  font-size: 12px;
  line-height: 1.7;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

.proposed-value {
  border-color: #bfdbfe;
  background: #eff6ff;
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
.secondary-button {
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

.full-width {
  width: 100%;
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

.icon-button:hover {
  background: rgb(0 0 0 / 5%);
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

.form-action-information {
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

/*
|--------------------------------------------------------------------------
| Security Notice
|--------------------------------------------------------------------------
*/

.security-notice {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 17px;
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

  .main-grid {
    grid-template-columns: 1fr;
  }

  .side-column {
    display: grid;
    grid-template-columns:
      repeat(2, minmax(0, 1fr));
    align-items: start;
  }

}

@media (max-width: 768px) {

  .side-column {
    display: flex;
  }

  .page-header {
    padding: 18px;
  }

  .page-header h1 {
    font-size: 22px;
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

}

@media (max-width: 480px) {

  .edit-role-page {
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

  .form-grid,
  .change-grid {
    grid-template-columns: 1fr;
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

}

@media (prefers-reduced-motion: reduce) {

  .spinner {
    animation: none;
  }

}

</style>