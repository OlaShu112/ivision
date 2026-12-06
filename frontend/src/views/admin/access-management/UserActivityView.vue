<script setup>

import {
  ref,
  computed,
  watch,
} from 'vue'

import {
  History,
  AlertCircle,
  LoaderCircle,
  ShieldCheck,
  ChevronLeft,
  ChevronRight,
} from 'lucide-vue-next'

import EmployeeAccessHeader from
  '@/components/admin/access-management/EmployeeAccessHeader.vue'

import {
  useEmployeeAccess,
} from '@/composables/useEmployeeAccess'

import '@/assets/css/employee-access.css'

const {

  userId,
  employee,
  records,
  metadata,
  navigation,
  loading,
  error,
  page,
  load,
  changePage,
  formatDate,
  formatLabel,

} = useEmployeeAccess('activity')

const search = ref('')
const actionFilter = ref('')

/*
|--------------------------------------------------------------------------
| Activity Records
|--------------------------------------------------------------------------
*/

const activity = computed(() => {

  if (Array.isArray(records.value)) {

    return records.value

  }

  if (Array.isArray(records.value?.data)) {

    return records.value.data

  }

  if (Array.isArray(records.value?.activity)) {

    return records.value.activity

  }

  return null

})

const pagination = computed(() =>

  metadata.value ||

  (
    records.value?.current_page
      ? records.value
      : null
  )

)

const currentPage = computed(() =>

  Number(
    pagination.value?.current_page ||
    page.value
  )

)

const lastPage = computed(() =>

  Math.max(
    1,
    Number(pagination.value?.last_page) || 1
  )

)

const actions = computed(() =>

  [...new Set(

    (activity.value || [])

      .map(item => item.action)

      .filter(
        value => typeof value === 'string'
      )

  )].sort()

)

/*
|--------------------------------------------------------------------------
| Activity Formatting
|--------------------------------------------------------------------------
*/

function administratorName(item) {

  return item.administrator?.name ||

    item.administrator_name ||

    item.actor?.name ||

    (
      item.administrator_id

        ? `Administrator #${item.administrator_id}`

        : 'Not recorded'
    )

}

function actionLabel(value) {

  const labels = {

    'employee.created':
      'Employee Created',

    'employee.updated':
      'Employee Updated',

    'employee.suspended':
      'Employee Suspended',

    'employee.archived':
      'Employee Archived',

    'employee.role.assigned':
      'Role Assigned',

    'employee.role.revoked':
      'Role Revoked',

    'session.revoked':
      'Session Revoked',

    'employee.invitation.created':
      'Invitation Created',

    'employee.invitation.revoked':
      'Invitation Revoked',

  }

  return labels[value] ||
    formatLabel(value)

}

/*
|--------------------------------------------------------------------------
| Search Current Activity Page
|--------------------------------------------------------------------------
*/

const filteredActivity = computed(() => {

  const query = search.value.trim().toLowerCase()

  return (activity.value || []).filter(item => {

    const searchable = [

      item.action,

      item.reason,

      item.subject_type,

      administratorName(item),

    ].filter(Boolean)

      .join(' ')

      .toLowerCase()

    const matchesSearch = !query ||

      searchable.includes(query)

    const matchesAction = !actionFilter.value ||

      item.action === actionFilter.value

    return matchesSearch && matchesAction

  })

})

watch(userId, () => {

  search.value = ''

  actionFilter.value = ''

})

</script>

<template>

  <section class="iv-employee-access">

    <EmployeeAccessHeader
      title="Employee Access History"
      description="Review recorded administrative actions affecting this employee."
      :employee="employee"
      :navigation="navigation"
      :loading="loading"
      @refresh="load"
    />

    <div
      v-if="error"
      class="iv-access-notice error"
      role="alert"
    >

      <AlertCircle :size="21" />

      {{ error }}

    </div>

    <div
      v-if="loading"
      class="iv-access-empty"
    >

      <LoaderCircle
        :size="30"
        class="iv-access-spin"
      />

      Loading employee access history...

    </div>

    <div
      v-else-if="
        !error &&
        employee &&
        activity === null
      "
      class="iv-access-notice error"
    >

      <AlertCircle :size="21" />

      The activity response format could not be verified.

    </div>

    <template
      v-else-if="
        employee &&
        !error &&
        activity !== null
      "
    >

      <div class="iv-access-statistics">

        <article class="iv-access-statistic">

          <span>Total Recorded Events</span>

          <strong>

            {{ pagination?.total ?? '—' }}

          </strong>

        </article>

        <article class="iv-access-statistic">

          <span>Events on Current Page</span>

          <strong>{{ activity.length }}</strong>

        </article>

        <article class="iv-access-statistic">

          <span>Action Types on Page</span>

          <strong>{{ actions.length }}</strong>

        </article>

        <article class="iv-access-statistic">

          <span>Account Status</span>

          <strong>

            {{ formatLabel(employee.status) }}

          </strong>

        </article>

      </div>

      <article class="iv-access-card">

        <header class="iv-access-card-heading">

          <h3>Administrative Activity Directory</h3>

          <p>

            Search and inspect activity records
            returned for this employee.

          </p>

        </header>

        <div class="iv-access-filters">

          <input
            v-model="search"
            type="search"
            class="iv-access-input"
            aria-label="Search current activity page"
            placeholder="Search current page..."
          />

          <select
            v-model="actionFilter"
            class="iv-access-input"
            aria-label="Filter activity actions"
          >

            <option value="">

              All Actions on Page

            </option>

            <option
              v-for="action in actions"
              :key="action"
              :value="action"
            >

              {{ actionLabel(action) }}

            </option>

          </select>

        </div>

        <div
          v-if="!filteredActivity.length"
          class="iv-access-empty"
        >

          <History :size="36" />

          <h3>No matching activity records</h3>

          <p>

            No records match the current page
            and selected filters.

          </p>

        </div>

        <div
          v-else
          class="iv-access-table-wrapper"
        >

          <table class="iv-access-table">

            <thead>

              <tr>

                <th>Action</th>

                <th>Administrator</th>

                <th>Subject</th>

                <th>Administrative Reason</th>

                <th>Date and Time</th>

              </tr>

            </thead>

            <tbody>

              <tr
                v-for="(item, index) in filteredActivity"
                :key="item.id ?? index"
              >

                <td>

                  <strong>

                    {{ actionLabel(item.action) }}

                  </strong>

                </td>

                <td>

                  {{ administratorName(item) }}

                </td>

                <td>

                  {{ formatLabel(item.subject_type) }}

                  <template v-if="item.subject_id">

                    #{{ item.subject_id }}

                  </template>

                </td>

                <td>

                  {{ item.reason || 'Not recorded' }}

                </td>

                <td>

                  {{ formatDate(item.created_at) }}

                </td>

              </tr>

            </tbody>

          </table>

        </div>

        <footer class="iv-access-pagination">

          <span>

            Showing {{ filteredActivity.length }}

            of {{ activity.length }} records on this page

          </span>

          <div
            v-if="pagination"
            class="iv-access-actions"
          >

            <button
              class="iv-access-button"
              :disabled="
                loading ||
                currentPage <= 1
              "
              @click="changePage(currentPage - 1)"
            >

              <ChevronLeft :size="16" />

              Previous

            </button>

            <span>

              Page {{ currentPage }} of {{ lastPage }}

            </span>

            <button
              class="iv-access-button"
              :disabled="
                loading ||
                currentPage >= lastPage
              "
              @click="changePage(currentPage + 1)"
            >

              Next

              <ChevronRight :size="16" />

            </button>

          </div>

        </footer>

      </article>

      <div class="iv-access-notice">

        <ShieldCheck :size="24" />

        <div>

          <strong>Administrative Accountability</strong>

          <p>

            This interface provides read-only access
            to employee activity records.

            Administrative activity must be retained
            according to the platform's audit and
            data retention policies.

          </p>

        </div>

      </div>

    </template>

  </section>

</template>