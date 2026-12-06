<script setup>

import { computed } from 'vue'

import {
  AlertCircle,
  LoaderCircle,
  ShieldCheck,
  Shield,
  History,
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
  navigation,
  loading,
  error,
  load,
  formatDate,
  formatLabel,

} = useEmployeeAccess('details')

/*
|--------------------------------------------------------------------------
| Employee Profile Information
|--------------------------------------------------------------------------
*/

const personalInformation = computed(() => [

  {
    label: 'First Name',
    value: employee.value?.first_name,
  },

  {
    label: 'Last Name',
    value: employee.value?.last_name,
  },

  {
    label: 'Email Address',
    value: employee.value?.email,
  },

  {
    label: 'Telephone',
    value: employee.value?.phone,
  },

  {
    label: 'Employee Reference',
    value: employee.value?.employee_reference,
  },

])

/*
|--------------------------------------------------------------------------
| Employment Information
|--------------------------------------------------------------------------
*/

const employmentInformation = computed(() => [

  {
    label: 'Job Title',
    value: employee.value?.job_title,
  },

  {
    label: 'Department',
    value: employee.value?.department?.name,
  },

  {
    label: 'Employment Type',
    value: formatLabel(
      employee.value?.employment_type
    ),
  },

  {
    label: 'Start Date',
    value: employee.value?.start_date,
  },

  {
    label: 'End Date',
    value: employee.value?.end_date ||
      'Not specified',
  },

  {
    label: 'Employment Status',
    value: formatLabel(
      employee.value?.status
    ),
  },

])

/*
|--------------------------------------------------------------------------
| Account Security
|--------------------------------------------------------------------------
*/

const securityInformation = computed(() => [

  {
    label: 'Account Type',
    value: 'Platform Employee',
  },

  {
    label: 'Email Verification',
    value: employee.value?.email_verified_at
      ? 'Verified'
      : 'Not verified',
  },

  {
    label: 'Email Verified At',
    value: formatDate(
      employee.value?.email_verified_at
    ),
  },

  {
    label: 'MFA Requirement',
    value: employee.value?.mfa_required === true
      ? 'Required'
      : employee.value?.mfa_required === false
        ? 'Not required'
        : 'Not recorded',
  },

  {
    label: 'Active Role Assignments',
    value: employee.value?.roles_count ??
      'Unavailable',
  },

])

/*
|--------------------------------------------------------------------------
| Employee Lifecycle
|--------------------------------------------------------------------------
*/

const lifecycleInformation = computed(() => [

  {
    label: 'Account Created',
    value: formatDate(
      employee.value?.created_at
    ),
  },

  {
    label: 'Account Activated',
    value: formatDate(
      employee.value?.activated_at
    ),
  },

  {
    label: 'Account Suspended',
    value: formatDate(
      employee.value?.suspended_at
    ),
  },

  {
    label: 'Account Archived',
    value: formatDate(
      employee.value?.archived_at
    ),
  },

  {
    label: 'Last Updated',
    value: formatDate(
      employee.value?.updated_at
    ),
  },

])

const sections = computed(() => [

  {
    title: 'Personal Information',
    description: 'Employee identity and contact information.',
    fields: personalInformation.value,
  },

  {
    title: 'Employment Information',
    description: 'Department and employment arrangements.',
    fields: employmentInformation.value,
  },

  {
    title: 'Account Security',
    description: 'Account verification and access requirements.',
    fields: securityInformation.value,
  },

  {
    title: 'Account Lifecycle',
    description: 'Employee account lifecycle records.',
    fields: lifecycleInformation.value,
  },

])

</script>

<template>

  <section class="iv-employee-access">

    <EmployeeAccessHeader
      title="Employee Details"
      description="Review employee information, employment records and account security."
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

      Loading employee information...

    </div>

    <template v-else-if="employee && !error">

      <div class="iv-access-statistics">

        <article class="iv-access-statistic">

          <span>Account Status</span>

          <strong>

            {{ formatLabel(employee.status) }}

          </strong>

        </article>

        <article class="iv-access-statistic">

          <span>Active Roles</span>

          <strong>

            {{ employee.roles_count ?? '—' }}

          </strong>

        </article>

        <article class="iv-access-statistic">

          <span>Email Verification</span>

          <strong>

            {{
              employee.email_verified_at
                ? 'Verified'
                : 'Pending'
            }}

          </strong>

        </article>

        <article class="iv-access-statistic">

          <span>MFA Requirement</span>

          <strong>

            {{
              employee.mfa_required === true
                ? 'Required'
                : employee.mfa_required === false
                  ? 'Not required'
                  : 'Unknown'
            }}

          </strong>

        </article>

      </div>

      <div class="iv-access-grid">

        <article
          v-for="section in sections"
          :key="section.title"
          class="iv-access-card"
        >

          <header class="iv-access-card-heading">

            <h3>{{ section.title }}</h3>

            <p>{{ section.description }}</p>

          </header>

          <div class="iv-access-card-body">

            <div
              v-for="field in section.fields"
              :key="field.label"
              class="iv-access-field"
            >

              <span>{{ field.label }}</span>

              <strong>

                {{ field.value ?? 'Not specified' }}

              </strong>

            </div>

          </div>

        </article>

      </div>

      <article class="iv-access-card">

        <header class="iv-access-card-heading">

          <h3>Employee Access Administration</h3>

          <p>

            Manage employee access through the
            authorised Access Management modules.

          </p>

        </header>

        <div class="iv-access-card-body">

          <div class="iv-access-actions">

            <RouterLink
              :to="`/admin/access/users/${userId}/roles`"
              class="iv-access-button primary"
            >

              <Shield :size="17" />

              Manage Assigned Roles

            </RouterLink>

            <RouterLink
              :to="`/admin/access/users/${userId}/permissions`"
              class="iv-access-button"
            >

              <ShieldCheck :size="17" />

              View Effective Permissions

            </RouterLink>

            <RouterLink
              :to="`/admin/access/users/${userId}/activity`"
              class="iv-access-button"
            >

              <History :size="17" />

              View Access History

            </RouterLink>

          </div>

        </div>

      </article>

      <div class="iv-access-notice">

        <ShieldCheck :size="24" />

        <div>

          <strong>Protected Employee Account</strong>

          <p>

            Employee access is governed by account
            eligibility, assigned roles, effective
            permissions and authentication requirements.

            An MFA requirement does not, by itself,
            confirm that MFA enrolment has been completed.

          </p>

        </div>

      </div>

    </template>

  </section>

</template>