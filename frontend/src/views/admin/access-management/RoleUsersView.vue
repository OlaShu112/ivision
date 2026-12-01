<script setup>
import {
  ref,
  computed,
  watch,
  onBeforeUnmount,
} from 'vue'

import { useRoute } from 'vue-router'

import {
  Users,
  ArrowLeft,
  RefreshCw,
  AlertTriangle,
  ChevronLeft,
  ChevronRight,
} from 'lucide-vue-next'

import {
  accessRoleApi,
} from '@/api/accessManagement'

const route = useRoute()

const role = ref(null)
const assignments = ref([])
const loading = ref(false)
const error = ref('')

const pagination = ref({
  current_page: 1,
  last_page: 1,
  per_page: 25,
  total: 0,
})

let requestVersion = 0

const roleId = computed(() =>
  String(route.params.id || '')
)

const activeAssignments = computed(() =>
  assignments.value.filter(
    item => item.assignment_active === true
  ).length
)

const revokedAssignments = computed(() =>
  assignments.value.filter(
    item => Boolean(item.revoked_at)
  ).length
)

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {
    return '—'
  }

  return new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(date)
}

function assignmentStatus(item) {
  if (item.revoked_at) {
    return 'Revoked'
  }

  if (
    item.expires_at &&
    new Date(item.expires_at).getTime() <= Date.now()
  ) {
    return 'Expired'
  }

  if (item.assignment_active === true) {
    return 'Active'
  }

  return 'Inactive'
}

async function loadPage(page = 1) {
  const version = ++requestVersion
  const id = roleId.value

  loading.value = true
  error.value = ''
  assignments.value = []

  try {
    if (!/^[1-9]\d*$/.test(id)) {
      throw new Error('Invalid role identifier.')
    }

    const [roleResponse, usersResponse] =
      await Promise.all([
        accessRoleApi.show(id),

        accessRoleApi.users(id, {
          page,
          per_page: 25,
        }),
      ])

    if (version !== requestVersion) return

    if (
      !roleResponse?.data ||
      String(roleResponse.data.id) !== id ||
      !Array.isArray(usersResponse?.data) ||
      !usersResponse?.meta
    ) {
      throw new Error(
        'The server returned an invalid response.'
      )
    }

    role.value = roleResponse.data
    assignments.value = usersResponse.data

    pagination.value = {
      current_page:
        usersResponse.meta.current_page,

      last_page:
        usersResponse.meta.last_page,

      per_page:
        usersResponse.meta.per_page,

      total:
        usersResponse.meta.total,
    }

  } catch (exception) {
    if (version !== requestVersion) return

    role.value = null
    assignments.value = []

    error.value =
      exception?.message ||
      'Unable to retrieve role assignments.'

  } finally {
    if (version === requestVersion) {
      loading.value = false
    }
  }
}

watch(
  roleId,
  () => {
    role.value = null
    loadPage(1)
  },
  { immediate: true }
)

onBeforeUnmount(() => {
  requestVersion++
})
</script>

<template>
  <section class="role-users">

    <RouterLink
      to="/admin/access/roles"
      class="back-link"
    >
      <ArrowLeft :size="17" />
      Back to Role Management
    </RouterLink>

    <header class="page-header">
      <div class="heading">
        <div class="heading-icon">
          <Users :size="26" />
        </div>

        <div>
          <span class="eyebrow">
            IVISION ACCESS MANAGEMENT
          </span>

          <h2>Assigned Users</h2>

          <p>
            Review administrative role assignments,
            expiry dates and revocation status.
          </p>
        </div>
      </div>

      <button
        class="button"
        :disabled="loading"
        @click="loadPage(pagination.current_page)"
      >
        <RefreshCw :size="16" />
        Refresh
      </button>
    </header>

    <div
      v-if="error"
      class="error-panel"
      role="alert"
    >
      <AlertTriangle :size="20" />

      <span>{{ error }}</span>

      <button
        class="button"
        @click="loadPage(1)"
      >
        Retry
      </button>
    </div>

    <div
      v-else-if="loading"
      class="panel loading-panel"
      role="status"
    >
      Loading role assignments...
    </div>

    <template v-else-if="role">

      <div class="panel role-information">
        <div>
          <span class="eyebrow">
            ADMINISTRATIVE ROLE
          </span>

          <h3>{{ role.name }}</h3>

          <p>
            {{ role.description || 'No description provided.' }}
          </p>
        </div>

        <span class="status-badge">
          {{ role.status }}
        </span>
      </div>

      <nav class="role-navigation">
        <RouterLink
          :to="{
            name: 'admin.access.roles.show',
            params: { id: role.id },
          }"
        >
          Overview
        </RouterLink>

        <RouterLink
          :to="{
            name: 'admin.access.roles.permissions',
            params: { id: role.id },
          }"
        >
          Permissions
        </RouterLink>

        <span class="selected-tab">
          Assigned Users
        </span>

        <RouterLink
          :to="{
            name: 'admin.access.roles.history',
            params: { id: role.id },
          }"
        >
          History
        </RouterLink>
      </nav>

      <div class="statistics">

        <article class="panel statistic">
          <span>Total assignment records</span>
          <strong>{{ pagination.total }}</strong>
        </article>

        <article class="panel statistic">
          <span>Active assignments on this page</span>
          <strong>{{ activeAssignments }}</strong>
        </article>

        <article class="panel statistic">
          <span>Revoked assignments on this page</span>
          <strong>{{ revokedAssignments }}</strong>
        </article>

      </div>

      <div class="notice">
        An active assignment does not necessarily
        mean the employee has effective platform access.
        Employee status, security requirements and
        permission enforcement also apply.
      </div>

      <div class="panel">

        <div class="table-heading">
          <h3>Role Assignment Directory</h3>

          <p>
            Current and historical assignment records.
          </p>
        </div>

        <div
          v-if="!assignments.length"
          class="empty-state"
        >
          <Users :size="38" />

          <h3>No assigned users</h3>

          <p>
            No assignment records were found
            for this page.
          </p>
        </div>

        <div v-else class="table-wrapper">

          <table>
            <thead>
              <tr>
                <th>Employee</th>
                <th>User ID</th>
                <th>Assigned By</th>
                <th>Assigned At</th>
                <th>Expires At</th>
                <th>Revoked At</th>
                <th>Status</th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="item in assignments"
                :key="item.id"
              >
                <td>
                  <strong>
                    {{ item.user?.name || 'Unavailable' }}
                  </strong>

                  <small>
                    {{ item.user?.email || '—' }}
                  </small>
                </td>

                <td>#{{ item.user_id }}</td>

                <td>
                  {{ item.assigned_by
                    ? `#${item.assigned_by}`
                    : '—'
                  }}
                </td>

                <td>
                  {{ formatDate(item.assigned_at) }}
                </td>

                <td>
                  {{ item.expires_at
                    ? formatDate(item.expires_at)
                    : 'No expiry'
                  }}
                </td>

                <td>
                  {{ formatDate(item.revoked_at) }}
                </td>

                <td>
                  <span
                    class="status-badge"
                    :class="assignmentStatus(item).toLowerCase()"
                  >
                    {{ assignmentStatus(item) }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>

        </div>

        <footer class="pagination">
          <span>
            Page {{ pagination.current_page }}
            of {{ pagination.last_page }}
          </span>

          <div class="pagination-actions">

            <button
              class="button"
              :disabled="
                loading ||
                pagination.current_page <= 1
              "
              @click="
                loadPage(pagination.current_page - 1)
              "
            >
              <ChevronLeft :size="16" />
              Previous
            </button>

            <button
              class="button"
              :disabled="
                loading ||
                pagination.current_page >=
                pagination.last_page
              "
              @click="
                loadPage(pagination.current_page + 1)
              "
            >
              Next
              <ChevronRight :size="16" />
            </button>

          </div>
        </footer>

      </div>

    </template>

  </section>
</template>

<style scoped>
.role-users {
  display: flex;
  flex-direction: column;
  gap: 20px;
  color: #172033;
  min-width: 0;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: #475569;
  font-size: 13px;
  text-decoration: none;
  align-self: flex-start;
}

.page-header,
.panel {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
}

.page-header {
  padding: 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
}

.heading {
  display: flex;
  align-items: center;
  gap: 16px;
}

.heading-icon {
  background: #111827;
  color: #fff;
  border-radius: 10px;
  padding: 15px;
}

.eyebrow {
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.3px;
  color: #64748b;
}

h2 {
  font-size: 24px;
  margin: 6px 0;
}

h3 {
  font-size: 16px;
  margin: 8px 0;
}

p {
  font-size: 13px;
  color: #64748b;
  line-height: 1.6;
  margin: 5px 0;
}

.button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  border: 1px solid #dbe2ea;
  background: #fff;
  color: #172033;
  padding: 10px 14px;
  border-radius: 7px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.button:hover:not(:disabled) {
  background: #f1f5f9;
}

.button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.role-information {
  padding: 22px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 15px;
}

.role-navigation {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.role-navigation a,
.selected-tab {
  padding: 11px 15px;
  font-size: 12px;
  font-weight: 600;
  text-decoration: none;
  color: #475569;
  border-radius: 7px;
  border: 1px solid #e2e8f0;
  background: #fff;
}

.selected-tab {
  color: #fff;
  background: #111827;
}

.statistics {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.statistic {
  padding: 22px;
}

.statistic span {
  font-size: 12px;
  color: #64748b;
}

.statistic strong {
  display: block;
  margin-top: 12px;
  font-size: 28px;
}

.notice {
  padding: 15px;
  background: #eff6ff;
  color: #1e40af;
  border: 1px solid #bfdbfe;
  border-radius: 8px;
  font-size: 12px;
  line-height: 1.7;
}

.table-heading {
  padding: 20px;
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

th {
  background: #f8fafc;
  color: #64748b;
  font-weight: 600;
}

th,
td {
  padding: 15px;
  border-bottom: 1px solid #e2e8f0;
}

td small {
  display: block;
  color: #64748b;
  margin-top: 5px;
}

.status-badge {
  display: inline-flex;
  padding: 6px 10px;
  background: #f1f5f9;
  color: #475569;
  border-radius: 5px;
  font-size: 11px;
  font-weight: 600;
  text-transform: capitalize;
}

.status-badge.active {
  background: #dcfce7;
  color: #166534;
}

.status-badge.revoked {
  background: #fee2e2;
  color: #991b1b;
}

.status-badge.expired {
  background: #fef3c7;
  color: #92400e;
}

.pagination {
  padding: 18px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  font-size: 12px;
  color: #64748b;
}

.pagination-actions {
  display: flex;
  gap: 8px;
}

.empty-state,
.loading-panel {
  padding: 50px 20px;
  text-align: center;
  color: #64748b;
}

.error-panel {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px;
  border: 1px solid #fecaca;
  border-radius: 8px;
  background: #fef2f2;
  color: #991b1b;
}

.error-panel span {
  flex: 1;
}

@media (max-width: 768px) {
  .statistics {
    grid-template-columns: 1fr;
  }

  .page-header {
    padding: 18px;
  }

  .heading {
    align-items: flex-start;
  }

  h2 {
    font-size: 20px;
  }
}
</style>