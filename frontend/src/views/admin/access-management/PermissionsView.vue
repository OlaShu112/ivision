<script setup>
import {
  ref,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import {
  KeyRound,
  ShieldCheck,
  ShieldAlert,
  LockKeyhole,
  Search,
  RefreshCw,
  ChevronDown,
  ChevronRight,
  Layers,
  AlertTriangle,
  LoaderCircle,
  ArrowUpRight,
} from 'lucide-vue-next'

import {
  accessPermissionApi,
} from '@/api/accessManagement'

/*
|--------------------------------------------------------------------------
| IVISION Permission Management
|--------------------------------------------------------------------------
*/

const groups = ref([])
const metadata = ref(null)

const loading = ref(false)
const error = ref('')

const search = ref('')
const selectedGroup = ref('')
const selectedStatus = ref('all')

const collapsedGroups = ref([])

let requestVersion = 0

/*
|--------------------------------------------------------------------------
| Permission Statistics
|--------------------------------------------------------------------------
*/

const statistics = computed(() => [

  {
    label: 'Total Permissions',
    value: metadata.value?.total_permissions,
    icon: KeyRound,
    colour: 'blue',
  },

  {
    label: 'Permission Groups',
    value: metadata.value?.total_groups,
    icon: Layers,
    colour: 'purple',
  },

  {
    label: 'Verified Permissions',
    value: metadata.value?.verified_permissions,
    icon: ShieldCheck,
    colour: 'green',
  },

  {
    label: 'Assignable Permissions',
    value: metadata.value?.assignable_permissions,
    icon: KeyRound,
    colour: 'green',
  },

  {
    label: 'Protected Permissions',
    value: metadata.value?.protected_permissions,
    icon: LockKeyhole,
    colour: 'purple',
  },

  {
    label: 'Sensitive Permissions',
    value: metadata.value?.sensitive_permissions,
    icon: ShieldAlert,
    colour: 'amber',
  },

])

/*
|--------------------------------------------------------------------------
| Permission Filtering
|--------------------------------------------------------------------------
*/

const groupOptions = computed(() =>
  groups.value.map(group => ({
    key: group.key,
    label: group.label,
  }))
)

function matchesStatus(permission) {

  switch (selectedStatus.value) {

    case 'verified':
      return permission.verified === true

    case 'assignable':
      return permission.assignable === true

    case 'protected':
      return permission.protected === true

    case 'sensitive':
      return permission.sensitive === true

    case 'pending':
      return permission.verified !== true

    default:
      return true

  }

}

const filteredGroups = computed(() => {

  const query = search.value.trim().toLowerCase()

  return groups.value

    .filter(group =>
      !selectedGroup.value ||
      group.key === selectedGroup.value
    )

    .map(group => {

      const permissions = group.permissions.filter(
        permission => {

          const searchable = [

            permission.key,
            permission.label,
            permission.description,
            group.label,

          ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase()

          return (
            (!query || searchable.includes(query)) &&
            matchesStatus(permission)
          )

        }
      )

      return {
        ...group,
        permissions,
      }

    })

    .filter(group => group.permissions.length > 0)

})

const filteredCount = computed(() =>
  filteredGroups.value.reduce(
    (total, group) =>
      total + group.permissions.length,
    0
  )
)

/*
|--------------------------------------------------------------------------
| Load Permission Registry
|--------------------------------------------------------------------------
*/

async function loadPermissions() {

  const version = ++requestVersion

  loading.value = true
  error.value = ''

  try {

    const response = await accessPermissionApi.index()

    if (version !== requestVersion) return

    if (
      !response?.data ||
      !response?.meta
    ) {

      throw new Error(
        'The permission registry returned an invalid response.'
      )

    }

    const rawGroups = response.data

    if (typeof rawGroups !== 'object') {

      throw new Error(
        'The permission groups are invalid.'
      )

    }

    const entries = Array.isArray(rawGroups)

      ? rawGroups.map((group, index) => [
          group?.key ||
          group?.group ||
          String(index),
          group,
        ])

      : Object.entries(rawGroups)

    const seenPermissions = new Set()

    const normalised = entries.map(
      ([key, group]) => {

        if (
          !group ||
          !Array.isArray(group.permissions)
        ) {

          throw new Error(
            'A permission group has an invalid structure.'
          )

        }

        for (const permission of group.permissions) {

          if (
            typeof permission?.key !== 'string' ||
            !permission.key ||
            seenPermissions.has(permission.key)
          ) {

            throw new Error(
              'The permission registry contains an invalid or duplicate identifier.'
            )

          }

          seenPermissions.add(permission.key)

        }

        return {

          ...group,

          key: String(
            group.key || group.group || key
          ),

          label: group.label || key,

          permissions: group.permissions,

        }

      }
    )

    groups.value = normalised
    metadata.value = response.meta

    if (
      selectedGroup.value &&
      !normalised.some(
        group => group.key === selectedGroup.value
      )
    ) {

      selectedGroup.value = ''

    }

  } catch (exception) {

    if (version !== requestVersion) return

    groups.value = []
    metadata.value = null

    error.value =
      exception?.message ||
      'Unable to retrieve the permission registry.'

  } finally {

    if (version === requestVersion) {

      loading.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Group Controls
|--------------------------------------------------------------------------
*/

function isCollapsed(key) {

  return collapsedGroups.value.includes(key)

}

function toggleGroup(key) {

  if (isCollapsed(key)) {

    collapsedGroups.value =
      collapsedGroups.value.filter(
        item => item !== key
      )

  } else {

    collapsedGroups.value = [
      ...collapsedGroups.value,
      key,
    ]

  }

}

function expandAll() {

  collapsedGroups.value = []

}

function collapseAll() {

  collapsedGroups.value =
    groups.value.map(group => group.key)

}

function resetFilters() {

  search.value = ''
  selectedGroup.value = ''
  selectedStatus.value = 'all'

  expandAll()

}

/*
|--------------------------------------------------------------------------
| Permission Status
|--------------------------------------------------------------------------
*/

function permissionStatus(permission) {

  if (permission.protected === true) {

    return {
      label: 'Protected',
      colour: 'purple',
    }

  }

  if (permission.verified !== true) {

    return {
      label: 'Pending verification',
      colour: 'amber',
    }

  }

  if (permission.assignable === true) {

    return {
      label: 'Assignable',
      colour: 'green',
    }

  }

  return {
    label: 'Not assignable',
    colour: 'neutral',
  }

}

function formatNumber(value) {

  if (
    value === null ||
    value === undefined
  ) return '—'

  const number = Number(value)

  return Number.isFinite(number)

    ? new Intl.NumberFormat('en-GB').format(number)

    : '—'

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

/*
|--------------------------------------------------------------------------
| Lifecycle
|--------------------------------------------------------------------------
*/

onMounted(loadPermissions)

onBeforeUnmount(() => {

  requestVersion++

})
</script>

<template>
  <section class="permissions-page">

    <!-- Page Header -->

    <header class="panel page-header">

      <div>

        <div class="eyebrow">

          <ShieldCheck :size="15" />

          IVISION SECURITY

        </div>

        <h2>Permission Management</h2>

        <p>
          Manage the platform permission catalogue,
          administrative capabilities and role-based access.
        </p>

        <p
          v-if="metadata?.generated_at"
          class="updated-at"
        >
          Last updated:
          {{ formatDate(metadata.generated_at) }}
        </p>

      </div>

      <div class="header-actions">

        <button
          class="button secondary"
          :disabled="loading"
          @click="loadPermissions"
        >

          <RefreshCw
            :size="16"
            :class="{ spinning: loading }"
          />

          Refresh

        </button>

        <RouterLink
          :to="{ name: 'admin.access.roles' }"
          class="button primary"
        >

          Manage Role Permissions

          <ArrowUpRight :size="16" />

        </RouterLink>

      </div>

    </header>

    <!-- Error -->

    <div
      v-if="error"
      class="error-panel"
      role="alert"
    >

      <AlertTriangle :size="22" />

      <div>

        <strong>
          Unable to load permissions
        </strong>

        <p>{{ error }}</p>

      </div>

      <button
        class="button secondary"
        @click="loadPermissions"
      >
        Try Again
      </button>

    </div>

    <!-- Loading -->

    <div
      v-if="loading"
      class="panel empty-state"
      role="status"
    >

      <LoaderCircle
        :size="32"
        class="spinning"
      />

      <h3>Loading permissions</h3>

      <p>
        Retrieving the IVISION permission registry.
      </p>

    </div>

    <template v-else-if="metadata">

      <!-- Statistics -->

      <div class="statistics-grid">

        <article
          v-for="item in statistics"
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

      <!-- Permission Catalogue -->

      <section class="panel">

        <div class="section-heading">

          <div>

            <h3>Permission Catalogue</h3>

            <p>
              Browse registered administrative permissions
              across IVISION platform modules.
            </p>

          </div>

          <KeyRound :size="23" />

        </div>

        <!-- Filters -->

        <div class="filters">

          <div class="field search-field">

            <label for="permission-search">
              Search Permissions
            </label>

            <div class="search-input">

              <Search :size="17" />

              <input
                id="permission-search"
                v-model="search"
                type="search"
                placeholder="Search name or permission key..."
              />

            </div>

          </div>

          <div class="field">

            <label for="permission-group">
              Permission Group
            </label>

            <select
              id="permission-group"
              v-model="selectedGroup"
            >

              <option value="">
                All Groups
              </option>

              <option
                v-for="group in groupOptions"
                :key="group.key"
                :value="group.key"
              >

                {{ group.label }}

              </option>

            </select>

          </div>

          <div class="field">

            <label for="permission-status">
              Permission Status
            </label>

            <select
              id="permission-status"
              v-model="selectedStatus"
            >

              <option value="all">
                All Statuses
              </option>

              <option value="verified">
                Verified
              </option>

              <option value="assignable">
                Assignable
              </option>

              <option value="protected">
                Protected
              </option>

              <option value="sensitive">
                Sensitive
              </option>

              <option value="pending">
                Pending Verification
              </option>

            </select>

          </div>

          <button
            class="button secondary"
            @click="resetFilters"
          >

            Reset Filters

          </button>

        </div>

        <!-- Catalogue Toolbar -->

        <div class="catalogue-toolbar">

          <span>

            Showing
            <strong>{{ filteredCount }}</strong>
            permissions in
            <strong>{{ filteredGroups.length }}</strong>
            groups

          </span>

          <div class="toolbar-actions">

            <button
              class="button secondary small"
              @click="expandAll"
            >
              Expand All
            </button>

            <button
              class="button secondary small"
              @click="collapseAll"
            >
              Collapse All
            </button>

          </div>

        </div>

        <!-- Empty Search Results -->

        <div
          v-if="!filteredGroups.length"
          class="empty-state"
        >

          <Search :size="35" />

          <h3>No permissions found</h3>

          <p>
            Try changing your search or filters.
          </p>

          <button
            class="button secondary"
            @click="resetFilters"
          >

            Clear Filters

          </button>

        </div>

        <!-- Permission Groups -->

        <div
          v-for="group in filteredGroups"
          :key="group.key"
          class="permission-group"
        >

          <button
            class="group-header"
            :aria-expanded="!isCollapsed(group.key)"
            @click="toggleGroup(group.key)"
          >

            <div class="group-icon">

              <Layers :size="20" />

            </div>

            <div class="group-title">

              <strong>{{ group.label }}</strong>

              <span>

                {{ group.permissions.length }}
                matching permissions

              </span>

            </div>

            <ChevronRight
              v-if="isCollapsed(group.key)"
              :size="18"
            />

            <ChevronDown
              v-else
              :size="18"
            />

          </button>

          <div
            v-if="!isCollapsed(group.key)"
            class="table-wrapper"
          >

            <table>

              <thead>

                <tr>

                  <th>Permission</th>

                  <th>Permission Identifier</th>

                  <th>Verification</th>

                  <th>Status</th>

                  <th>Classification</th>

                </tr>

              </thead>

              <tbody>

                <tr
                  v-for="permission in group.permissions"
                  :key="permission.key"
                >

                  <td>

                    <strong>
                      {{ permission.label }}
                    </strong>

                    <p
                      v-if="permission.description"
                      class="permission-description"
                    >

                      {{ permission.description }}

                    </p>

                  </td>

                  <td>

                    <code>
                      {{ permission.key }}
                    </code>

                  </td>

                  <td>

                    <span
                      class="status"
                      :class="
                        permission.verified === true
                          ? 'green'
                          : 'amber'
                      "
                    >

                      {{
                        permission.verified === true
                          ? 'Verified'
                          : 'Pending'
                      }}

                    </span>

                  </td>

                  <td>

                    <span
                      class="status"
                      :class="
                        permissionStatus(permission).colour
                      "
                    >

                      {{
                        permissionStatus(permission).label
                      }}

                    </span>

                  </td>

                  <td>

                    <span
                      class="status"
                      :class="
                        permission.sensitive === true
                          ? 'amber'
                          : 'neutral'
                      "
                    >

                      {{
                        permission.sensitive === true
                          ? 'Sensitive'
                          : 'Standard'
                      }}

                    </span>

                  </td>

                </tr>

              </tbody>

            </table>

          </div>

        </div>

      </section>

      <!-- Permission Governance -->

      <section class="panel governance-panel">

        <div class="governance-icon">

          <ShieldCheck :size="26" />

        </div>

        <div class="governance-content">

          <h3>Role-Based Permission Management</h3>

          <p>
            Administrative permissions are assigned through
            platform roles. Open Role Management to configure
            the permissions associated with each role.
          </p>

        </div>

        <RouterLink
          :to="{ name: 'admin.access.roles' }"
          class="button primary"
        >

          Manage Roles

          <ArrowUpRight :size="16" />

        </RouterLink>

      </section>

    </template>

  </section>
</template>

<style scoped>
.permissions-page {
  display: flex;
  flex-direction: column;
  gap: 22px;
  min-width: 0;
  color: #172033;
}

.panel {
  padding: 24px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  min-width: 0;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 20px;
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 7px;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.4px;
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
  font-size: 13px;
  line-height: 1.6;
  color: #64748b;
  margin: 5px 0;
}

.updated-at {
  font-size: 11px;
  margin-top: 12px;
}

.header-actions,
.toolbar-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
}

.button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 15px;
  border-radius: 7px;
  font: inherit;
  font-size: 12px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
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

.button.small {
  padding: 7px 10px;
  font-size: 11px;
}

.button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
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
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  color: #64748b;
  font-size: 12px;
  font-weight: 600;
}

.statistic-icon {
  width: 40px;
  height: 40px;
  display: grid;
  place-items: center;
  border-radius: 9px;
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

.statistic-icon.purple {
  background: #f5f3ff;
  color: #7c3aed;
}

.statistic-icon.amber {
  background: #fffbeb;
  color: #d97706;
}

.statistic-value {
  display: block;
  font-size: 31px;
  font-weight: 700;
  margin-top: 14px;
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
    minmax(130px, 1fr)
    minmax(130px, 1fr)
    auto;
  align-items: end;
  gap: 14px;
  padding: 22px 0;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.field label {
  font-size: 11px;
  font-weight: 600;
  color: #475569;
}

.field input,
.field select {
  width: 100%;
  min-width: 0;
  height: 40px;
  padding: 0 11px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #172033;
  font: inherit;
  font-size: 12px;
  box-sizing: border-box;
}

.search-input {
  display: flex;
  align-items: center;
  gap: 9px;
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

.catalogue-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  padding: 0 0 18px;
  color: #64748b;
  font-size: 12px;
}

.permission-group {
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  margin-bottom: 14px;
  overflow: hidden;
}

.permission-group:last-child {
  margin-bottom: 0;
}

.group-header {
  display: flex;
  align-items: center;
  gap: 13px;
  width: 100%;
  padding: 17px;
  border: none;
  background: #f8fafc;
  text-align: left;
  color: #172033;
  cursor: pointer;
}

.group-icon {
  display: grid;
  place-items: center;
  width: 39px;
  height: 39px;
  background: #e2e8f0;
  border-radius: 8px;
  color: #475569;
}

.group-title {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 5px;
}

.group-title strong {
  font-size: 13px;
}

.group-title span {
  font-size: 11px;
  color: #64748b;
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
  padding: 15px;
  border-bottom: 1px solid #e2e8f0;
  vertical-align: middle;
}

th {
  background: #ffffff;
  color: #64748b;
  font-size: 11px;
  font-weight: 600;
  white-space: nowrap;
}

tbody tr:last-child td {
  border-bottom: none;
}

tbody tr:hover {
  background: #f8fafc;
}

code {
  font-size: 11px;
  padding: 4px 7px;
  border-radius: 4px;
  background: #f1f5f9;
  color: #334155;
  overflow-wrap: anywhere;
}

.permission-description {
  font-size: 11px;
  max-width: 280px;
}

.status {
  display: inline-flex;
  padding: 5px 8px;
  border-radius: 5px;
  font-size: 10px;
  font-weight: 600;
  white-space: nowrap;
}

.status.green {
  background: #dcfce7;
  color: #166534;
}

.status.amber {
  background: #fef3c7;
  color: #92400e;
}

.status.purple {
  background: #ede9fe;
  color: #6d28d9;
}

.status.neutral {
  background: #f1f5f9;
  color: #475569;
}

.governance-panel {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 18px;
}

.governance-icon {
  display: grid;
  place-items: center;
  width: 55px;
  height: 55px;
  background: #f1f5f9;
  border-radius: 10px;
  color: #334155;
}

.governance-content {
  flex: 1;
  min-width: 200px;
}

.empty-state {
  text-align: center;
  padding: 45px 20px;
  color: #64748b;
}

.empty-state h3 {
  margin-top: 15px;
}

.empty-state .button {
  margin-top: 12px;
}

.error-panel {
  display: flex;
  align-items: center;
  gap: 15px;
  padding: 18px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 9px;
  color: #991b1b;
}

.error-panel > div {
  flex: 1;
}

.error-panel p {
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
  .filters {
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
  .filters {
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
}
</style>