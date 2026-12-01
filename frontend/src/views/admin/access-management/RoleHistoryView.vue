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
  History,
  ShieldCheck,
  ShieldAlert,
  Search,
  RefreshCw,
  ChevronLeft,
  ChevronRight,
  ChevronDown,
  ChevronUp,
  PlusCircle,
  MinusCircle,
  CheckCircle,
  Pencil,
  Copy,
  Archive,
  KeyRound,
  Users,
  Clock,
  LockKeyhole,
  AlertTriangle,
  LoaderCircle,
  FileText,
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

const roleId = computed(() => {

  return String(route.params.id ?? '')

})

/*
|--------------------------------------------------------------------------
| Page State
|--------------------------------------------------------------------------
*/

const role = ref(null)

const records = ref([])

const loading = ref(false)

const error = ref('')

const search = ref('')

const actionFilter = ref('')

const expandedRecords = ref([])

const pagination = ref({

  current_page: 1,

  last_page: 1,

  per_page: 25,

  total: 0,

})

let requestVersion = 0

/*
|--------------------------------------------------------------------------
| Administrative History Actions
|--------------------------------------------------------------------------
*/

const actionDefinitions = {

  'role.created': {

    label: 'Role Created',

    description: 'A new administrative role was created.',

    icon: PlusCircle,

    tone: 'positive',

  },

  'role.updated': {

    label: 'Role Information Updated',

    description: 'Administrative role information was modified.',

    icon: Pencil,

    tone: 'neutral',

  },

  'role.permissions.updated': {

    label: 'Role Permissions Updated',

    description: 'Role permission associations were changed.',

    icon: KeyRound,

    tone: 'warning',

  },

  'role.duplicated': {

    label: 'Role Duplicated',

    description: 'An administrative role was duplicated.',

    icon: Copy,

    tone: 'neutral',

  },

  'role.activated': {

    label: 'Role Activated',

    description: 'The administrative role was activated.',

    icon: CheckCircle,

    tone: 'positive',

  },

  'role.deactivated': {

    label: 'Role Deactivated',

    description: 'The administrative role was deactivated.',

    icon: MinusCircle,

    tone: 'warning',

  },

  'role.archived': {

    label: 'Role Archived',

    description: 'The administrative role was archived.',

    icon: Archive,

    tone: 'negative',

  },

}

/*
|--------------------------------------------------------------------------
| Action Presentation
|--------------------------------------------------------------------------
*/

function actionDefinition(action) {

  return actionDefinitions[action] || {

    label: action || 'Administrative Activity',

    description: 'A recorded administrative operation.',

    icon: History,

    tone: 'neutral',

  }

}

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

/*
|--------------------------------------------------------------------------
| History Statistics
|--------------------------------------------------------------------------
*/

const permissionChangesOnPage = computed(() => {

  return records.value.filter(record => {

    return record.action === 'role.permissions.updated'

  }).length

})

const lifecycleChangesOnPage = computed(() => {

  return records.value.filter(record => {

    return [

      'role.activated',

      'role.deactivated',

      'role.archived',

    ].includes(record.action)

  }).length

})

/*
|--------------------------------------------------------------------------
| Administrator Identification
|--------------------------------------------------------------------------
*/

function administratorName(record) {

  const administrator = record.administrator

  if (administrator?.name) {

    return administrator.name

  }

  if (record.administrator_id != null) {

    return `Administrator #${record.administrator_id}`

  }

  return 'Administrator unavailable'

}

function administratorEmail(record) {

  return record.administrator?.email || ''

}

/*
|--------------------------------------------------------------------------
| Date Formatting
|--------------------------------------------------------------------------
*/

function formatDate(value) {

  if (!value) {

    return 'Not recorded'

  }

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {

    return 'Invalid date'

  }

  return new Intl.DateTimeFormat('en-GB', {

    day: '2-digit',

    month: 'short',

    year: 'numeric',

    hour: '2-digit',

    minute: '2-digit',

    second: '2-digit',

    timeZone: 'Europe/London',

    timeZoneName: 'short',

  }).format(date)

}

/*
|--------------------------------------------------------------------------
| Snapshot Normalisation
|--------------------------------------------------------------------------
*/

function normaliseSnapshot(value) {

  if (!value) {

    return null

  }

  if (typeof value === 'string') {

    try {

      const parsed = JSON.parse(value)

      return parsed

        && typeof parsed === 'object'

        && !Array.isArray(parsed)

        ? parsed

        : null

    } catch {

      return null

    }

  }

  return typeof value === 'object'

    && !Array.isArray(value)

    ? value

    : null

}

function beforeSnapshot(record) {

  return normaliseSnapshot(record.before)

}

function afterSnapshot(record) {

  return normaliseSnapshot(record.after)

}

/*
|--------------------------------------------------------------------------
| Snapshot Permission Extraction
|--------------------------------------------------------------------------
*/

function snapshotPermissions(snapshot) {

  if (!Array.isArray(snapshot?.permissions)) {

    return null

  }

  const keys = snapshot.permissions.map(permission => {

    if (typeof permission === 'string') {

      return permission

    }

    return permission?.permission || permission?.key

  })

  if (keys.some(key => {

    return typeof key !== 'string' || !key.length

  })) {

    return null

  }

  return [...new Set(keys)].sort()

}

/*
|--------------------------------------------------------------------------
| Permission Change Comparison
|--------------------------------------------------------------------------
*/

function permissionComparison(record) {

  const before = beforeSnapshot(record)

  const after = afterSnapshot(record)

  const previous = record.action === 'role.created'

    && !before

    ? []

    : snapshotPermissions(before)

  const updated = snapshotPermissions(after)

  if (previous === null || updated === null) {

    return {

      available: false,

      added: [],

      removed: [],

      unchanged: [],

    }

  }

  const previousSet = new Set(previous)

  const updatedSet = new Set(updated)

  return {

    available: true,

    added: updated.filter(key => {

      return !previousSet.has(key)

    }),

    removed: previous.filter(key => {

      return !updatedSet.has(key)

    }),

    unchanged: updated.filter(key => {

      return previousSet.has(key)

    }),

  }

}

/*
|--------------------------------------------------------------------------
| Role Information Comparison
|--------------------------------------------------------------------------
*/

const comparableFields = [

  {

    key: 'name',

    label: 'Role Name',

  },

  {

    key: 'slug',

    label: 'Role Identifier',

  },

  {

    key: 'description',

    label: 'Description',

  },

  {

    key: 'scope',

    label: 'Administrative Scope',

  },

  {

    key: 'department_id',

    label: 'Department ID',

  },

  {

    key: 'status',

    label: 'Role Status',

  },

  {

    key: 'is_system',

    label: 'System Role',

  },

  {

    key: 'is_protected',

    label: 'Protected Role',

  },

  {

    key: 'version',

    label: 'Role Version',

  },

]

function hasField(snapshot, key) {

  return snapshot !== null

    && Object.prototype.hasOwnProperty.call(

      snapshot,

      key

    )

}

function fieldChanges(record) {

  const before = beforeSnapshot(record)

  const after = afterSnapshot(record)

  if (!after) {

    return []

  }

  return comparableFields

    .filter(field => {

      if (!hasField(after, field.key)) {

        return false

      }

      if (!hasField(before, field.key)) {

        return true

      }

      return before[field.key] !== after[field.key]

    })

    .map(field => ({

      key: field.key,

      label: field.label,

      previous: hasField(before, field.key)

        ? before[field.key]

        : undefined,

      updated: after[field.key],

    }))

}

function formatValue(value) {

  if (value === undefined) {

    return 'Not recorded'

  }

  if (value === null || value === '') {

    return 'Not set'

  }

  if (typeof value === 'boolean') {

    return value ? 'Yes' : 'No'

  }

  if (typeof value === 'object') {

    return JSON.stringify(value)

  }

  return String(value)

}

/*
|--------------------------------------------------------------------------
| Record Presentation
|--------------------------------------------------------------------------
*/

const presentedRecords = computed(() => {

  return records.value.map(record => ({

    ...record,

    presentation: actionDefinition(record.action),

    permissionChanges: permissionComparison(record),

    informationChanges: fieldChanges(record),

    beforeData: beforeSnapshot(record),

    afterData: afterSnapshot(record),

  }))

})

/*
|--------------------------------------------------------------------------
| Current Page Search and Filtering
|--------------------------------------------------------------------------
|
| The existing backend provides pagination.
|
| Search and action filtering are intentionally
| restricted to the currently retrieved page.
|
*/

const filteredRecords = computed(() => {

  const query = search.value.trim().toLowerCase()

  return presentedRecords.value.filter(record => {

    if (

      actionFilter.value

      && record.action !== actionFilter.value

    ) {

      return false

    }

    if (!query) {

      return true

    }

    const searchable = [

      record.id,

      record.action,

      record.presentation.label,

      record.reason,

      record.role_version,

      administratorName(record),

      administratorEmail(record),

      ...record.permissionChanges.added,

      ...record.permissionChanges.removed,

    ]

      .filter(value => value != null)

      .join(' ')

      .toLowerCase()

    return searchable.includes(query)

  })

})

const hasFilters = computed(() => {

  return Boolean(

    search.value.trim()

    || actionFilter.value

  )

})

function resetFilters() {

  search.value = ''

  actionFilter.value = ''

}

/*
|--------------------------------------------------------------------------
| Pagination
|--------------------------------------------------------------------------
*/

const firstRecord = computed(() => {

  if (!records.value.length) {

    return 0

  }

  return (

    (pagination.value.current_page - 1)

    * pagination.value.per_page

  ) + 1

})

const lastRecord = computed(() => {

  if (!records.value.length) {

    return 0

  }

  return firstRecord.value + records.value.length - 1

})

function validPagination(meta) {

  if (!meta || typeof meta !== 'object') {

    throw new Error(

      'The server returned invalid history pagination.'

    )

  }

  const result = {

    current_page: Number(meta.current_page),

    last_page: Number(meta.last_page),

    per_page: Number(meta.per_page),

    total: Number(meta.total),

  }

  if (

    !Number.isSafeInteger(result.current_page)

    || result.current_page < 1

    || !Number.isSafeInteger(result.last_page)

    || result.last_page < 1

    || !Number.isSafeInteger(result.per_page)

    || result.per_page < 1

    || !Number.isSafeInteger(result.total)

    || result.total < 0

  ) {

    throw new Error(

      'The history pagination values are invalid.'

    )

  }

  return result

}

/*
|--------------------------------------------------------------------------
| Load Role and Administrative History
|--------------------------------------------------------------------------
*/

async function loadHistory(page = 1) {

  const currentRequest = ++requestVersion

  const requestedId = roleId.value

  loading.value = true

  error.value = ''

  role.value = null

  records.value = []

  expandedRecords.value = []

  pagination.value = {

    current_page: 1,

    last_page: 1,

    per_page: 25,

    total: 0,

  }

  if (!/^[1-9]\d*$/.test(requestedId)) {

    error.value = 'Invalid administrative role identifier.'

    loading.value = false

    return false

  }

  const requestedPage = Number(page)

  if (

    !Number.isSafeInteger(requestedPage)

    || requestedPage < 1

  ) {

    error.value = 'Invalid history page.'

    loading.value = false

    return false

  }

  try {

    const [

      roleResponse,

      historyResponse,

    ] = await Promise.all([

      accessRoleApi.show(requestedId),

      accessRoleApi.history(requestedId, {

        page: requestedPage,

        per_page: 25,

      }),

    ])

    if (currentRequest !== requestVersion) {

      return false

    }

    const roleData = roleResponse?.data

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

    if (!Array.isArray(historyResponse?.data)) {

      throw new Error(

        'The server returned an invalid history collection.'

      )

    }

    const historyData = historyResponse.data

    const recordIds = new Set()

    for (const record of historyData) {

      if (

        !record

        || record.id == null

        || String(record.role_id) !== requestedId

        || typeof record.action !== 'string'

        || recordIds.has(String(record.id))

      ) {

        throw new Error(

          'The server returned an invalid or mismatched history record.'

        )

      }

      recordIds.add(String(record.id))

    }

    const meta = validPagination(

      historyResponse.meta

    )

    if (meta.current_page > meta.last_page) {

      return await loadHistory(meta.last_page)

    }

    role.value = roleData

    records.value = historyData

    pagination.value = meta

    return true

  } catch (exception) {

    if (currentRequest === requestVersion) {

      error.value = exception?.message

        || 'Unable to retrieve administrative role history.'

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
| Pagination Actions
|--------------------------------------------------------------------------
*/

function previousPage() {

  if (

    loading.value

    || pagination.value.current_page <= 1

  ) {

    return

  }

  loadHistory(

    pagination.value.current_page - 1

  )

}

function nextPage() {

  if (

    loading.value

    || pagination.value.current_page

      >= pagination.value.last_page

  ) {

    return

  }

  loadHistory(

    pagination.value.current_page + 1

  )

}

function refreshHistory() {

  if (loading.value) {

    return

  }

  loadHistory(

    pagination.value.current_page

  )

}

/*
|--------------------------------------------------------------------------
| Expand and Collapse History Records
|--------------------------------------------------------------------------
*/

function isExpanded(recordId) {

  return expandedRecords.value.includes(

    String(recordId)

  )

}

function toggleRecord(recordId) {

  const key = String(recordId)

  if (isExpanded(key)) {

    expandedRecords.value =

      expandedRecords.value.filter(id => {

        return id !== key

      })

    return

  }

  expandedRecords.value = [

    ...expandedRecords.value,

    key,

  ]

}

function expandAll() {

  expandedRecords.value =

    filteredRecords.value.map(record => {

      return String(record.id)

    })

}

function collapseAll() {

  expandedRecords.value = []

}

/*
|--------------------------------------------------------------------------
| Affected User Count
|--------------------------------------------------------------------------
*/

function affectedUsers(record) {

  if (record.affected_users == null) {

    return 'Not recorded'

  }

  const count = Number(record.affected_users)

  if (

    !Number.isSafeInteger(count)

    || count < 0

  ) {

    return 'Not recorded'

  }

  return count

}

/*
|--------------------------------------------------------------------------
| Raw Snapshot Presentation
|--------------------------------------------------------------------------
*/

function formatSnapshot(snapshot) {

  if (!snapshot) {

    return 'No snapshot recorded.'

  }

  return JSON.stringify(snapshot, null, 2)

}

/*
|--------------------------------------------------------------------------
| Navigation
|--------------------------------------------------------------------------
*/

function navigateToRoles() {

  router.push({

    name: 'admin.access.roles',

  })

}

function navigateBack() {

  if (!/^[1-9]\d*$/.test(roleId.value)) {

    navigateToRoles()

    return

  }

  router.push({

    name: 'admin.access.roles.show',

    params: {

      id: roleId.value,

    },

  })

}

/*
|--------------------------------------------------------------------------
| Initial Loading and Route Changes
|--------------------------------------------------------------------------
*/

watch(

  roleId,

  () => {

    resetFilters()

    loadHistory(1)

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

  <section class="role-history-page">

    <!-- Breadcrumb -->

    <nav
      class="breadcrumb"
      aria-label="Breadcrumb"
    >

      <button
        type="button"
        @click="navigateToRoles"
      >

        <ArrowLeft :size="15" />

        Role Management

      </button>

      <span>/</span>

      <button
        type="button"
        @click="navigateBack"
      >

        {{ role?.name || 'Role Details' }}

      </button>

      <span>/</span>

      <span aria-current="page">

        Role History

      </span>

    </nav>

    <!-- Page Header -->

    <header class="page-header">

      <div class="page-identity">

        <div class="page-icon">

          <History :size="28" />

        </div>

        <div>

          <span class="eyebrow">

            IVISION Access Management

          </span>

          <h1>Administrative Role History</h1>

          <p>

            Review recorded role changes,
            permission modifications and
            administrative decisions.

          </p>

        </div>

      </div>

      <div class="header-actions">

        <button
          type="button"
          class="secondary-button"
          :disabled="loading"
          @click="refreshHistory"
        >

          <RefreshCw :size="16" />

          Refresh

        </button>

        <button
          type="button"
          class="secondary-button"
          @click="navigateBack"
        >

          <ArrowLeft :size="16" />

          Back to Role

        </button>

      </div>

    </header>

    <!-- Loading -->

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

      <h3>Loading administrative history</h3>

      <p>

        Retrieving role information and
        recorded administrative changes.

      </p>

    </div>

    <!-- Error -->

    <div
      v-else-if="error"
      class="state-card"
      role="alert"
    >

      <AlertTriangle
        :size="36"
        class="negative-text"
      />

      <h3>Unable to retrieve role history</h3>

      <p>{{ error }}</p>

      <button
        type="button"
        class="secondary-button"
        @click="refreshHistory"
      >

        <RefreshCw :size="16" />

        Try Again

      </button>

    </div>

    <template v-else-if="role">

      <!-- Role Identity -->

      <article class="role-card">

        <div class="role-identity">

          <div class="role-icon">

            <ShieldCheck :size="26" />

          </div>

          <div>

            <h2>{{ role.name }}</h2>

            <p>

              IVISION Platform Administration

              <span>·</span>

              {{
                role.department?.name
                  || 'No department assigned'
              }}

            </p>

          </div>

        </div>

        <div class="role-metadata">

          <RoleStatusBadge
            :status="role.status"
            :is-system="Boolean(role.is_system)"
            :is-protected="protectedRole"
          />

          <span class="read-only-label">

            <LockKeyhole :size="13" />

            Read Only

          </span>

        </div>

      </article>

      <!-- History Statistics -->

      <div class="statistics-grid">

        <article class="stat-card">

          <div class="stat-heading">

            <span>Total History Records</span>

            <History :size="19" />

          </div>

          <strong>

            {{ pagination.total }}

          </strong>

          <small>

            All recorded history entries

          </small>

        </article>

        <article class="stat-card">

          <div class="stat-heading">

            <span>Current Role Version</span>

            <FileText :size="19" />

          </div>

          <strong>

            {{ role.version }}

          </strong>

          <small>

            Latest role configuration

          </small>

        </article>

        <article class="stat-card">

          <div class="stat-heading">

            <span>Permission Changes</span>

            <KeyRound :size="19" />

          </div>

          <strong>

            {{ permissionChangesOnPage }}

          </strong>

          <small>

            On the current history page

          </small>

        </article>

        <article class="stat-card">

          <div class="stat-heading">

            <span>Lifecycle Changes</span>

            <ShieldAlert :size="19" />

          </div>

          <strong>

            {{ lifecycleChangesOnPage }}

          </strong>

          <small>

            On the current history page

          </small>

        </article>

      </div>

      <!-- Read Only Notice -->

      <div class="security-notice">

        <LockKeyhole :size="23" />

        <div>

          <strong>

            Administrative History Protection

          </strong>

          <p>

            This interface is read-only.

            Administrative history records cannot
            be edited or deleted through this page.

            Recorded snapshots describe historical
            configurations and do not necessarily
            represent current effective access.

          </p>

        </div>

      </div>

      <!-- History Panel -->

      <article class="history-panel">

        <header class="panel-header">

          <div>

            <h2>Administrative Activity</h2>

            <p>

              Recorded changes associated
              with this administrative role.

            </p>

          </div>

          <History :size="22" />

        </header>

        <!-- Search and Filters -->

        <div class="filter-panel">

          <div class="filter-grid">

            <div class="filter-group">

              <label for="history-search">

                Search History

              </label>

              <div class="search-input">

                <Search :size="17" />

                <input
                  id="history-search"
                  v-model="search"
                  type="search"
                  placeholder="Search actions, reasons or permissions..."
                />

              </div>

            </div>

            <div class="filter-group">

              <label for="history-action">

                Administrative Action

              </label>

              <select
                id="history-action"
                v-model="actionFilter"
              >

                <option value="">

                  All Actions

                </option>

                <option
                  v-for="(definition, key) in actionDefinitions"
                  :key="key"
                  :value="key"
                >

                  {{ definition.label }}

                </option>

              </select>

            </div>

            <div class="filter-actions">

              <button
                type="button"
                class="secondary-button"
                :disabled="!hasFilters"
                @click="resetFilters"
              >

                Reset Filters

              </button>

            </div>

          </div>

          <p class="filter-note">

            Search and action filters apply
            only to the current history page.

          </p>

        </div>

        <!-- Record Controls -->

        <div class="record-controls">

          <span>

            Showing {{ filteredRecords.length }}

            of {{ records.length }}

            records on this page

          </span>

          <div class="record-control-actions">

            <button
              type="button"
              class="text-button"
              :disabled="!filteredRecords.length"
              @click="expandAll"
            >

              Expand All

            </button>

            <button
              type="button"
              class="text-button"
              :disabled="!expandedRecords.length"
              @click="collapseAll"
            >

              Collapse All

            </button>

          </div>

        </div>

        <!-- No History -->

        <div
          v-if="!records.length"
          class="empty-state"
        >

          <History :size="38" />

          <h3>No administrative history found</h3>

          <p>

            No history records were returned
            for this role and page.

          </p>

        </div>

        <!-- No Matching Records -->

        <div
          v-else-if="!filteredRecords.length"
          class="empty-state"
        >

          <Search :size="38" />

          <h3>No matching history records</h3>

          <p>

            Adjust the filters or navigate
            to another history page.

          </p>

          <button
            type="button"
            class="secondary-button"
            @click="resetFilters"
          >

            Clear Filters

          </button>

        </div>

        <!-- History Records -->

        <div
          v-else
          class="history-list"
        >

          <article
            v-for="record in filteredRecords"
            :key="record.id"
            class="history-record"
          >

            <!-- Record Heading -->

            <div class="record-header">

              <div
                class="record-icon"
                :class="`tone-${record.presentation.tone}`"
              >

                <component
                  :is="record.presentation.icon"
                  :size="22"
                />

              </div>

              <div class="record-identity">

                <h3>

                  {{ record.presentation.label }}

                </h3>

                <p>

                  {{ record.presentation.description }}

                </p>

                <div class="record-time">

                  <Clock :size="13" />

                  {{ formatDate(record.created_at) }}

                </div>

              </div>

              <div class="record-version">

                Version

                {{ record.role_version ?? '—' }}

              </div>

            </div>

            <!-- Change Reason -->

            <div class="reason-panel">

              <span>Administrative Reason</span>

              <p>

                {{ record.reason || 'No reason recorded.' }}

              </p>

            </div>

            <!-- Record Metadata -->

            <div class="record-metadata">

              <div class="metadata-item">

                <span>Performed By</span>

                <strong>

                  {{ administratorName(record) }}

                </strong>

                <small
                  v-if="administratorEmail(record)"
                >

                  {{ administratorEmail(record) }}

                </small>

              </div>

              <div class="metadata-item">

                <span>Affected Users</span>

                <strong class="inline-value">

                  <Users :size="15" />

                  {{ affectedUsers(record) }}

                </strong>

                <small>

                  Recorded assignment impact

                </small>

              </div>

              <div class="metadata-item">

                <span>History Record ID</span>

                <strong>

                  #{{ record.id }}

                </strong>

              </div>

            </div>

            <!-- Permission Change Preview -->

            <div
              v-if="
                record.permissionChanges.available
                && (
                  record.permissionChanges.added.length
                  || record.permissionChanges.removed.length
                )
              "
              class="permission-preview"
            >

              <span class="positive-text">

                <PlusCircle :size="15" />

                {{ record.permissionChanges.added.length }}

                granted

              </span>

              <span class="negative-text">

                <MinusCircle :size="15" />

                {{ record.permissionChanges.removed.length }}

                revoked

              </span>

            </div>

            <!-- Details Toggle -->

            <button
              type="button"
              class="details-toggle"
              :aria-expanded="isExpanded(record.id)"
              :aria-controls="`history-details-${record.id}`"
              @click="toggleRecord(record.id)"
            >

              <span>

                {{
                  isExpanded(record.id)
                    ? 'Hide Change Details'
                    : 'View Change Details'
                }}

              </span>

              <ChevronUp
                v-if="isExpanded(record.id)"
                :size="17"
              />

              <ChevronDown
                v-else
                :size="17"
              />

            </button>

            <!-- Expanded Change Details -->

            <div
              v-if="isExpanded(record.id)"
              :id="`history-details-${record.id}`"
              class="record-details"
            >

              <!-- Information Changes -->

              <section class="detail-section">

                <h4>

                  <Pencil :size="17" />

                  Role Information Changes

                </h4>

                <div
                  v-if="record.informationChanges.length"
                  class="comparison-wrapper"
                >

                  <table class="comparison-table">

                    <thead>

                      <tr>

                        <th scope="col">

                          Field

                        </th>

                        <th scope="col">

                          Previous Value

                        </th>

                        <th scope="col">

                          Updated Value

                        </th>

                      </tr>

                    </thead>

                    <tbody>

                      <tr
                        v-for="change in record.informationChanges"
                        :key="change.key"
                      >

                        <td>

                          {{ change.label }}

                        </td>

                        <td class="previous-value">

                          {{ formatValue(change.previous) }}

                        </td>

                        <td class="updated-value">

                          {{ formatValue(change.updated) }}

                        </td>

                      </tr>

                    </tbody>

                  </table>

                </div>

                <p
                  v-else
                  class="detail-empty"
                >

                  No comparable role information
                  changes are available.

                </p>

              </section>

              <!-- Permission Changes -->

              <section class="detail-section">

                <h4>

                  <KeyRound :size="17" />

                  Permission Changes

                </h4>

                <template
                  v-if="record.permissionChanges.available"
                >

                  <div class="permission-comparison-grid">

                    <!-- Granted Permissions -->

                    <div class="permission-section">

                      <div class="permission-heading granted-heading">

                        <PlusCircle :size="17" />

                        <strong>Granted Permissions</strong>

                        <span>

                          {{
                            record.permissionChanges.added.length
                          }}

                        </span>

                      </div>

                      <div
                        v-if="!record.permissionChanges.added.length"
                        class="permission-empty"
                      >

                        No new permissions recorded.

                      </div>

                      <div
                        v-for="permission in record.permissionChanges.added"
                        :key="permission"
                        class="permission-item"
                      >

                        <PlusCircle
                          :size="15"
                          class="positive-text"
                        />

                        <code>{{ permission }}</code>

                      </div>

                    </div>

                    <!-- Revoked Permissions -->

                    <div class="permission-section">

                      <div class="permission-heading revoked-heading">

                        <MinusCircle :size="17" />

                        <strong>Revoked Permissions</strong>

                        <span>

                          {{
                            record.permissionChanges.removed.length
                          }}

                        </span>

                      </div>

                      <div
                        v-if="!record.permissionChanges.removed.length"
                        class="permission-empty"
                      >

                        No revoked permissions recorded.

                      </div>

                      <div
                        v-for="permission in record.permissionChanges.removed"
                        :key="permission"
                        class="permission-item"
                      >

                        <MinusCircle
                          :size="15"
                          class="negative-text"
                        />

                        <code>{{ permission }}</code>

                      </div>

                    </div>

                  </div>

                  <div class="unchanged-notice">

                    <ShieldCheck :size="17" />

                    {{
                      record.permissionChanges.unchanged.length
                    }}

                    permission associations remained unchanged.

                  </div>

                </template>

                <p
                  v-else
                  class="detail-empty"
                >

                  A complete permission comparison
                  is unavailable for this history record.

                </p>

              </section>

              <!-- Recorded Snapshots -->

              <section class="detail-section">

                <h4>

                  <FileText :size="17" />

                  Recorded Configuration Snapshots

                </h4>

                <p class="snapshot-description">

                  These snapshots preserve the recorded
                  configuration associated with this
                  administrative operation.

                </p>

                <div class="snapshot-grid">

                  <details class="snapshot-panel">

                    <summary>

                      Previous Configuration

                    </summary>

                    <pre>{{ formatSnapshot(record.beforeData) }}</pre>

                  </details>

                  <details class="snapshot-panel">

                    <summary>

                      Updated Configuration

                    </summary>

                    <pre>{{ formatSnapshot(record.afterData) }}</pre>

                  </details>

                </div>

              </section>

            </div>

          </article>

        </div>

        <!-- Pagination -->

        <footer class="pagination">

          <div class="pagination-information">

            <span>

              Records {{ firstRecord }}–{{ lastRecord }}

              of {{ pagination.total }}

            </span>

            <small>

              Page {{ pagination.current_page }}

              of {{ pagination.last_page }}

            </small>

          </div>

          <div class="pagination-actions">

            <button
              type="button"
              class="secondary-button"
              :disabled="
                loading
                || pagination.current_page <= 1
              "
              @click="previousPage"
            >

              <ChevronLeft :size="17" />

              Previous

            </button>

            <button
              type="button"
              class="secondary-button"
              :disabled="
                loading
                || pagination.current_page >= pagination.last_page
              "
              @click="nextPage"
            >

              Next

              <ChevronRight :size="17" />

            </button>

          </div>

        </footer>

      </article>

      <!-- Audit Interpretation -->

      <div class="security-notice">

        <ShieldCheck :size="23" />

        <div>

          <strong>

            Administrative Accountability

          </strong>

          <p>

            History records support administrative
            accountability and security investigations.

            Recorded affected-user counts describe
            assignment impact at the time of the operation.

            They do not establish that every affected
            user gained or lost effective access.

            Other roles and security controls may
            influence the final access decision.

          </p>

        </div>

      </div>

    </template>

  </section>

</template>

<style scoped>

/*
|--------------------------------------------------------------------------
| Page Layout
|--------------------------------------------------------------------------
*/

.role-history-page {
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

.breadcrumb button:hover {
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
  line-height: 1.8;
}

.header-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

/*
|--------------------------------------------------------------------------
| Role Identity
|--------------------------------------------------------------------------
*/

.role-card {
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

.read-only-label {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 10px;
  border: 1px solid #e2e8f0;
  border-radius: 5px;
  background: #f8fafc;
  color: #475569;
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
| History Panel
|--------------------------------------------------------------------------
*/

.history-panel {
  min-width: 0;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #ffffff;
}

.panel-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 15px;
  padding: 22px;
  border-bottom: 1px solid #e2e8f0;
}

.panel-header > svg {
  flex-shrink: 0;
  color: #64748b;
}

.panel-header h2 {
  margin: 0 0 7px;
  color: #111827;
  font-size: 17px;
  font-weight: 650;
}

.panel-header p {
  margin: 0;
  color: #64748b;
  font-size: 12px;
  line-height: 1.7;
}

/*
|--------------------------------------------------------------------------
| Filters
|--------------------------------------------------------------------------
*/

.filter-panel {
  padding: 20px;
  border-bottom: 1px solid #e2e8f0;
}

.filter-grid {
  display: grid;
  grid-template-columns:
    minmax(0, 2fr)
    minmax(180px, 1fr)
    auto;
  align-items: end;
  gap: 15px;
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.filter-group label {
  color: #334155;
  font-size: 12px;
  font-weight: 600;
}

.search-input {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 41px;
  padding: 0 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #64748b;
}

.search-input svg {
  flex-shrink: 0;
}

.search-input input {
  width: 100%;
  min-width: 0;
  padding: 10px 0;
  border: none;
  outline: none;
  background: transparent;
  color: #172033;
  font-family: inherit;
  font-size: 12px;
}

.search-input:focus-within {
  border-color: #64748b;
  box-shadow: 0 0 0 3px rgb(100 116 139 / 10%);
}

.filter-group select {
  box-sizing: border-box;
  width: 100%;
  min-height: 43px;
  padding: 10px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #334155;
  font-family: inherit;
  font-size: 12px;
}

.filter-note {
  margin: 12px 0 0;
  color: #64748b;
  font-size: 11px;
  line-height: 1.7;
}

/*
|--------------------------------------------------------------------------
| Record Controls
|--------------------------------------------------------------------------
*/

.record-controls {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  padding: 16px 22px;
  color: #64748b;
  font-size: 12px;
}

.record-control-actions {
  display: flex;
  align-items: center;
  gap: 15px;
}

.text-button {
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
  text-decoration: underline;
}

/*
|--------------------------------------------------------------------------
| History Records
|--------------------------------------------------------------------------
*/

.history-list {
  display: flex;
  flex-direction: column;
  gap: 18px;
  padding: 0 22px 22px;
}

.history-record {
  min-width: 0;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  background: #ffffff;
  overflow: hidden;
}

.record-header {
  display: flex;
  align-items: flex-start;
  gap: 15px;
  padding: 20px;
}

.record-icon {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  width: 44px;
  height: 44px;
  border: 1px solid;
  border-radius: 9px;
}

.tone-positive {
  border-color: #bbf7d0;
  background: #f0fdf4;
  color: #15803d;
}

.tone-neutral {
  border-color: #e2e8f0;
  background: #f8fafc;
  color: #475569;
}

.tone-warning {
  border-color: #fde68a;
  background: #fffbeb;
  color: #b45309;
}

.tone-negative {
  border-color: #fecaca;
  background: #fef2f2;
  color: #b91c1c;
}

.record-identity {
  flex: 1;
  min-width: 0;
}

.record-identity h3 {
  margin: 0 0 6px;
  color: #172033;
  font-size: 15px;
  font-weight: 650;
  overflow-wrap: anywhere;
}

.record-identity p {
  margin: 0 0 9px;
  color: #64748b;
  font-size: 12px;
  line-height: 1.7;
}

.record-time {
  display: flex;
  align-items: center;
  gap: 7px;
  color: #64748b;
  font-size: 11px;
}

.record-version {
  flex-shrink: 0;
  padding: 6px 10px;
  border: 1px solid #e2e8f0;
  border-radius: 5px;
  background: #f8fafc;
  color: #475569;
  font-size: 11px;
}

/*
|--------------------------------------------------------------------------
| Change Reason
|--------------------------------------------------------------------------
*/

.reason-panel {
  margin: 0 20px 18px;
  padding: 15px;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
  background: #f8fafc;
}

.reason-panel > span {
  display: block;
  margin-bottom: 7px;
  color: #64748b;
  font-size: 11px;
  font-weight: 600;
}

.reason-panel p {
  margin: 0;
  color: #334155;
  font-size: 13px;
  line-height: 1.8;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

/*
|--------------------------------------------------------------------------
| Record Metadata
|--------------------------------------------------------------------------
*/

.record-metadata {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 15px;
  padding: 0 20px 20px;
}

.metadata-item {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
}

.metadata-item > span {
  color: #64748b;
  font-size: 11px;
}

.metadata-item > strong {
  color: #334155;
  font-size: 13px;
  font-weight: 600;
  overflow-wrap: anywhere;
}

.metadata-item > small {
  color: #64748b;
  font-size: 11px;
  line-height: 1.6;
  overflow-wrap: anywhere;
}

.inline-value {
  display: inline-flex;
  align-items: center;
  gap: 7px;
}

/*
|--------------------------------------------------------------------------
| Permission Preview
|--------------------------------------------------------------------------
*/

.permission-preview {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 18px;
  padding: 0 20px 18px;
}

.permission-preview > span {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  font-size: 12px;
  font-weight: 600;
}

.positive-text {
  color: #15803d;
}

.negative-text {
  color: #b91c1c;
}

/*
|--------------------------------------------------------------------------
| Details Toggle
|--------------------------------------------------------------------------
*/

.details-toggle {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  width: 100%;
  padding: 15px 20px;
  border: none;
  border-top: 1px solid #e2e8f0;
  background: #f8fafc;
  color: #334155;
  font-family: inherit;
  font-size: 12px;
  font-weight: 600;
  text-align: left;
  cursor: pointer;
}

.details-toggle:hover {
  background: #f1f5f9;
}

/*
|--------------------------------------------------------------------------
| Expanded Details
|--------------------------------------------------------------------------
*/

.record-details {
  display: flex;
  flex-direction: column;
  gap: 24px;
  padding: 22px;
  border-top: 1px solid #e2e8f0;
}

.detail-section {
  min-width: 0;
}

.detail-section h4 {
  display: flex;
  align-items: center;
  gap: 9px;
  margin: 0 0 15px;
  color: #334155;
  font-size: 13px;
  font-weight: 650;
}

.detail-section h4 svg {
  flex-shrink: 0;
}

.detail-empty {
  margin: 0;
  padding: 14px;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  background: #f8fafc;
  color: #64748b;
  font-size: 12px;
  line-height: 1.7;
}

/*
|--------------------------------------------------------------------------
| Information Comparison
|--------------------------------------------------------------------------
*/

.comparison-wrapper {
  overflow-x: auto;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
}

.comparison-table {
  width: 100%;
  min-width: 500px;
  border-collapse: collapse;
  text-align: left;
  font-size: 12px;
}

.comparison-table th {
  padding: 13px;
  border-bottom: 1px solid #e2e8f0;
  background: #f8fafc;
  color: #475569;
  font-weight: 600;
}

.comparison-table td {
  padding: 13px;
  border-bottom: 1px solid #f1f5f9;
  color: #334155;
  line-height: 1.7;
  vertical-align: top;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

.comparison-table tbody tr:last-child td {
  border-bottom: none;
}

.comparison-table td:first-child {
  width: 25%;
  font-weight: 600;
}

.comparison-table .previous-value {
  color: #64748b;
}

.comparison-table .updated-value {
  color: #172033;
  font-weight: 550;
}

/*
|--------------------------------------------------------------------------
| Permission Comparison
|--------------------------------------------------------------------------
*/

.permission-comparison-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  align-items: start;
  gap: 15px;
}

.permission-section {
  min-width: 0;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
  overflow: hidden;
}

.permission-heading {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 13px;
  border-bottom: 1px solid #e2e8f0;
  font-size: 12px;
}

.permission-heading strong {
  flex: 1;
  font-weight: 650;
}

.granted-heading {
  background: #f0fdf4;
  color: #166534;
}

.revoked-heading {
  background: #fef2f2;
  color: #991b1b;
}

.permission-item {
  display: flex;
  align-items: flex-start;
  gap: 9px;
  padding: 13px;
}

.permission-item + .permission-item {
  border-top: 1px solid #f1f5f9;
}

.permission-item > svg {
  flex-shrink: 0;
}

.permission-item code {
  color: #334155;
  font-family: monospace;
  font-size: 11px;
  line-height: 1.7;
  overflow-wrap: anywhere;
}

.permission-empty {
  padding: 15px;
  color: #64748b;
  font-size: 12px;
}

.unchanged-notice {
  display: flex;
  align-items: center;
  gap: 9px;
  margin-top: 14px;
  padding: 13px;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
  background: #f8fafc;
  color: #475569;
  font-size: 12px;
  line-height: 1.7;
}

/*
|--------------------------------------------------------------------------
| Recorded Snapshots
|--------------------------------------------------------------------------
*/

.snapshot-description {
  margin: 0 0 14px;
  color: #64748b;
  font-size: 12px;
  line-height: 1.7;
}

.snapshot-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  align-items: start;
  gap: 15px;
}

.snapshot-panel {
  min-width: 0;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
  overflow: hidden;
}

.snapshot-panel summary {
  padding: 14px;
  background: #f8fafc;
  color: #334155;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.snapshot-panel pre {
  max-height: 420px;
  margin: 0;
  padding: 15px;
  overflow: auto;
  border-top: 1px solid #e2e8f0;
  background: #ffffff;
  color: #334155;
  font-family: monospace;
  font-size: 11px;
  line-height: 1.8;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

/*
|--------------------------------------------------------------------------
| Buttons
|--------------------------------------------------------------------------
*/

.secondary-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 41px;
  padding: 10px 15px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #334155;
  font-family: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition:
    background 0.15s ease,
    border-color 0.15s ease;
}

.secondary-button:hover:not(:disabled) {
  border-color: #94a3b8;
  background: #f8fafc;
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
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
  flex-wrap: wrap;
  gap: 16px;
  padding: 20px 22px;
  border-top: 1px solid #e2e8f0;
}

.pagination-information {
  display: flex;
  flex-direction: column;
  gap: 6px;
  color: #475569;
  font-size: 12px;
}

.pagination-information small {
  color: #64748b;
  font-size: 11px;
}

.pagination-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

/*
|--------------------------------------------------------------------------
| Loading and Empty States
|--------------------------------------------------------------------------
*/

.state-card,
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 15px;
  min-height: 240px;
  padding: 40px 20px;
  color: #64748b;
  text-align: center;
}

.state-card {
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #ffffff;
}

.state-card h3,
.empty-state h3 {
  margin: 0;
  color: #334155;
  font-size: 16px;
  font-weight: 650;
}

.state-card p,
.empty-state p {
  max-width: 450px;
  margin: 0;
  font-size: 13px;
  line-height: 1.8;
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
select:focus-visible,
summary:focus-visible {
  outline: 2px solid #315fc5;
  outline-offset: 3px;
}

/*
|--------------------------------------------------------------------------
| Responsive Layout
|--------------------------------------------------------------------------
*/

@media (max-width: 1100px) {

  .statistics-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filter-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filter-actions {
    grid-column: 1 / -1;
  }

}

@media (max-width: 768px) {

  .page-header {
    padding: 18px;
  }

  .page-header h1 {
    font-size: 22px;
  }

  .record-metadata {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .permission-comparison-grid,
  .snapshot-grid {
    grid-template-columns: 1fr;
  }

  .history-list {
    padding: 0 15px 15px;
  }

  .record-details {
    padding: 16px;
  }

  .record-header {
    flex-wrap: wrap;
  }

  .record-version {
    margin-left: auto;
  }

}

@media (max-width: 480px) {

  .role-history-page {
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

  .filter-grid,
  .record-metadata {
    grid-template-columns: 1fr;
  }

  .record-header {
    padding: 15px;
  }

  .reason-panel {
    margin: 0 15px 15px;
  }

  .record-metadata {
    padding: 0 15px 15px;
  }

  .record-icon {
    width: 38px;
    height: 38px;
  }

  .pagination-actions {
    width: 100%;
  }

  .pagination-actions button {
    flex: 1;
  }

}

@media (prefers-reduced-motion: reduce) {

  .spinner {
    animation: none;
  }

}

</style>