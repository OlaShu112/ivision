import {
  ref,
  computed,
  watch,
  onBeforeUnmount,
} from 'vue'

import { useRoute } from 'vue-router'

import { accessUserApi } from '@/api/accessManagement'

/*
|--------------------------------------------------------------------------
| IVISION Employee Access Composable
|--------------------------------------------------------------------------
*/

export function useEmployeeAccess(resource = 'details') {

  const route = useRoute()

  const userId = computed(() =>
    Number(route.params.id)
  )

  const employee = ref(null)
  const records = ref(null)
  const metadata = ref(null)

  const loading = ref(false)
  const error = ref('')

  const page = ref(1)
  const perPage = ref(20)

  let requestVersion = 0
  let disposed = false

  /*
  |--------------------------------------------------------------------------
  | Employee Navigation
  |--------------------------------------------------------------------------
  */

  const navigation = computed(() => [

    {
      label: 'Employee Details',
      path: `/admin/access/users/${userId.value}`,
    },

    {
      label: 'Assigned Roles',
      path: `/admin/access/users/${userId.value}/roles`,
    },

    {
      label: 'Effective Permissions',
      path: `/admin/access/users/${userId.value}/permissions`,
    },

    {
      label: 'Access History',
      path: `/admin/access/users/${userId.value}/activity`,
    },

  ])

  /*
  |--------------------------------------------------------------------------
  | Date Formatting
  |--------------------------------------------------------------------------
  */

  function formatDate(value, includeTime = true) {

    if (!value) return 'Not recorded'

    const date = new Date(value)

    if (Number.isNaN(date.getTime())) {

      return 'Not recorded'

    }

    return new Intl.DateTimeFormat('en-GB', {

      dateStyle: 'medium',

      ...(includeTime
        ? { timeStyle: 'short' }
        : {}),

    }).format(date)

  }

  function formatLabel(value) {

    if (!value) return 'Not specified'

    return String(value)

      .replace(/[_.-]/g, ' ')

      .replace(/\b\w/g, letter =>
        letter.toUpperCase()
      )

  }

  /*
  |--------------------------------------------------------------------------
  | Retrieve Employee Information
  |--------------------------------------------------------------------------
  */

  async function load() {

    const version = ++requestVersion

    const id = userId.value

    loading.value = true

    error.value = ''

    employee.value = null

    records.value = null

    metadata.value = null

    try {

      if (!Number.isSafeInteger(id) || id < 1) {

        throw new Error(
          'Invalid employee identifier.'
        )

      }

      const requests = [

        accessUserApi.show(id),

      ]

      if (resource === 'permissions') {

        requests.push(
          accessUserApi.permissions(id)
        )

      }

      if (resource === 'activity') {

        requests.push(

          accessUserApi.activity(id, {

            page: page.value,

            per_page: perPage.value,

          })

        )

      }

      const [
        employeeResponse,
        resourceResponse,
      ] = await Promise.all(requests)

      if (
        disposed ||
        version !== requestVersion
      ) return

      if (
        !employeeResponse?.data ||
        Number(employeeResponse.data.id) !== id
      ) {

        throw new Error(
          'Invalid employee profile response.'
        )

      }

      employee.value = employeeResponse.data

      if (resource !== 'details') {

        if (
          !resourceResponse ||
          !Object.prototype.hasOwnProperty.call(
            resourceResponse,
            'data'
          )
        ) {

          throw new Error(
            'Invalid employee access response.'
          )

        }

        records.value = resourceResponse.data

        metadata.value =
          resourceResponse.meta || null

      }

    } catch (err) {

      if (
        disposed ||
        version !== requestVersion
      ) return

      error.value = err?.message ||

        'Unable to retrieve employee information.'

    } finally {

      if (
        !disposed &&
        version === requestVersion
      ) {

        loading.value = false

      }

    }

  }

  /*
  |--------------------------------------------------------------------------
  | Pagination
  |--------------------------------------------------------------------------
  */

  function changePage(value) {

    if (
      loading.value ||
      !Number.isSafeInteger(value) ||
      value < 1
    ) return

    page.value = value

    load()

  }

  /*
  |--------------------------------------------------------------------------
  | Lifecycle
  |--------------------------------------------------------------------------
  */

  watch(

    userId,

    () => {

      page.value = 1

      load()

    },

    {
      immediate: true,
    }

  )

  onBeforeUnmount(() => {

    disposed = true

    requestVersion++

  })

  return {

    userId,

    employee,

    records,

    metadata,

    navigation,

    loading,

    error,

    page,

    perPage,

    load,

    changePage,

    formatDate,

    formatLabel,

  }

}