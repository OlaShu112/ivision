<script setup>

import {
  ref,
  computed,
} from 'vue'

import {
  ShieldCheck,
  CheckCircle2,
  AlertCircle,
  LoaderCircle,
  LockKeyhole,
} from 'lucide-vue-next'

import EmployeeAccessHeader from
  '@/components/admin/access-management/EmployeeAccessHeader.vue'

import {
  useEmployeeAccess,
} from '@/composables/useEmployeeAccess'

import '@/assets/css/employee-access.css'

const {

  employee,
  records,
  navigation,
  loading,
  error,
  load,
  formatLabel,

} = useEmployeeAccess('permissions')

const search = ref('')
const moduleFilter = ref('')

/*
|--------------------------------------------------------------------------
| Permission Response Normalisation
|--------------------------------------------------------------------------
*/

const permissionSource = computed(() => {

  if (Array.isArray(records.value)) {

    return records.value

  }

  if (
    Array.isArray(
      records.value?.effective_permissions
    )
  ) {

    return records.value.effective_permissions

  }

  if (
    Array.isArray(records.value?.permissions)
  ) {

    return records.value.permissions

  }

  return null

})

const permissions = computed(() => {

  if (!permissionSource.value) return []

  const unique = new Map()

  for (const item of permissionSource.value) {

    const key = typeof item === 'string'

      ? item

      : item?.key ||
        item?.permission_key ||
        item?.permission

    if (
      typeof key !== 'string' ||
      !key.trim()
    ) continue

    const parts = key.split('.')

    const moduleName =

      typeof item === 'object' &&
      typeof item.module === 'string'

        ? item.module

        : parts[0] === 'platform'

          ? parts[1] || 'general'

          : parts[0] || 'general'

    unique.set(key, {

      key,

      module: moduleName,

      label:

        typeof item === 'object' &&
        typeof item.label === 'string'

          ? item.label

          : formatLabel(
              parts.slice(-1)[0]
            ),

    })

  }

  return [...unique.values()]

    .sort((a, b) =>
      a.key.localeCompare(b.key)
    )

})

const invalidResponse = computed(() => {

  if (
    loading.value ||
    error.value ||
    records.value === null
  ) return false

  return permissionSource.value === null ||

    (
      permissionSource.value.length > 0 &&
      permissions.value.length === 0
    )

})

/*
|--------------------------------------------------------------------------
| Module Directory
|--------------------------------------------------------------------------
*/

const modules = computed(() =>

  [...new Set(

    permissions.value.map(
      item => item.module
    )

  )].sort()

)

/*
|--------------------------------------------------------------------------
| Search and Filtering
|--------------------------------------------------------------------------
*/

const filteredPermissions = computed(() => {

  const query = search.value.trim().toLowerCase()

  return permissions.value.filter(item => {

    const matchesSearch = !query ||

      item.key.toLowerCase().includes(query) ||

      item.label.toLowerCase().includes(query)

    const matchesModule = !moduleFilter.value ||

      item.module === moduleFilter.value

    return matchesSearch && matchesModule

  })

})

const groupedPermissions = computed(() => {

  const groups = new Map()

  for (const permission of filteredPermissions.value) {

    if (!groups.has(permission.module)) {

      groups.set(permission.module, [])

    }

    groups.get(permission.module).push(permission)

  }

  return [...groups.entries()].map(

    ([module, items]) => ({

      module,

      label: formatLabel(module),

      items,

    })

  )

})

</script>

<template>

  <section class="iv-employee-access">

    <EmployeeAccessHeader
      title="Effective Permissions"
      description="Inspect employee permissions resolved by the platform access control system."
      :employee="employee"
      :navigation="navigation"
      :loading="loading"
      @refresh="load"
    />

    <div
      v-if="error || invalidResponse"
      class="iv-access-notice error"
      role="alert"
    >

      <AlertCircle :size="21" />

      {{
        error ||
        'The permission response format could not be verified.'
      }}

    </div>

    <div
      v-if="loading"
      class="iv-access-empty"
    >

      <LoaderCircle
        :size="30"
        class="iv-access-spin"
      />

      Loading effective permissions...

    </div>

    <template
      v-else-if="
        employee &&
        !error &&
        !invalidResponse
      "
    >

      <div class="iv-access-statistics">

        <article class="iv-access-statistic">

          <span>Resolved Permissions</span>

          <strong>{{ permissions.length }}</strong>

        </article>

        <article class="iv-access-statistic">

          <span>Permission Modules</span>

          <strong>{{ modules.length }}</strong>

        </article>

        <article class="iv-access-statistic">

          <span>Active Role Assignments</span>

          <strong>

            {{ employee.roles_count ?? '—' }}

          </strong>

        </article>

        <article class="iv-access-statistic">

          <span>Account Status</span>

          <strong>

            {{ formatLabel(employee.status) }}

          </strong>

        </article>

      </div>

      <div class="iv-access-notice warning">

        <LockKeyhole :size="23" />

        <div>

          <strong>Role-Based Access Control</strong>

          <p>

            Permissions are managed through assigned roles.

            This directory does not independently authorise
            access to protected endpoints.

            Account eligibility, feature flags and backend
            permission enforcement still apply.

          </p>

        </div>

      </div>

      <article class="iv-access-card">

        <header class="iv-access-card-heading">

          <h3>Effective Permission Directory</h3>

          <p>

            Search and inspect the employee's
            resolved permission identifiers.

          </p>

        </header>

        <div class="iv-access-filters">

          <input
            v-model="search"
            class="iv-access-input"
            type="search"
            aria-label="Search permissions"
            placeholder="Search permissions..."
          />

          <select
            v-model="moduleFilter"
            class="iv-access-input"
            aria-label="Filter permission modules"
          >

            <option value="">

              All Modules

            </option>

            <option
              v-for="module in modules"
              :key="module"
              :value="module"
            >

              {{ formatLabel(module) }}

            </option>

          </select>

        </div>

        <div
          v-if="!groupedPermissions.length"
          class="iv-access-empty"
        >

          <ShieldCheck :size="36" />

          <h3>No matching permissions</h3>

          <p>

            No resolved permissions match the
            current search and filters.

          </p>

        </div>

        <section
          v-for="group in groupedPermissions"
          :key="group.module"
          class="iv-access-permission-group"
        >

          <h4>

            {{ group.label }}

            ({{ group.items.length }})

          </h4>

          <div
            v-for="permission in group.items"
            :key="permission.key"
            class="iv-access-permission"
          >

            <CheckCircle2 :size="19" />

            <div>

              <strong>{{ permission.label }}</strong>

              <small>{{ permission.key }}</small>

            </div>

          </div>

        </section>

        <footer class="iv-access-pagination">

          Showing {{ filteredPermissions.length }}

          of {{ permissions.length }} resolved permissions

        </footer>

      </article>

    </template>

  </section>

</template>