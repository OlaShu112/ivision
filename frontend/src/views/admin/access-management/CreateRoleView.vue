<script setup>

import {
  ref,
  reactive,
  onMounted,
} from 'vue'

import { useRouter } from 'vue-router'

import {
  ArrowLeft,
  ShieldCheck,
  Save,
  AlertCircle,
} from 'lucide-vue-next'

import PermissionSelector from
  '@/components/admin/access-management/PermissionSelector.vue'

import {
  accessPermissionApi,
  accessRoleApi,
} from '@/api/accessManagement'

const router = useRouter()

const groups = ref([])

const loading = ref(true)

const catalogueReady = ref(false)

const saving = ref(false)

const error = ref('')

const fieldErrors = ref({})

const form = reactive({

  name: '',

  description: '',

  scope: 'platform',

  department_id: null,

  status: 'draft',

  permissions: [],

  reason: '',

})

async function loadPermissions() {

  loading.value = true

  catalogueReady.value = false

  error.value = ''

  try {

    const response =
      await accessPermissionApi.index()

    if (!Array.isArray(response.data)) {

      throw new Error(
        'Invalid permission catalogue response.'
      )

    }

    groups.value = response.data

    catalogueReady.value = true

  } catch (exception) {

    error.value = exception.message
      || 'Unable to load the permission catalogue.'

  } finally {

    loading.value = false

  }

}

async function createRole() {

  if (
    saving.value
    || loading.value
    || !catalogueReady.value
  ) {

    return

  }

  error.value = ''

  fieldErrors.value = {}

  if (form.name.trim().length < 2) {

    fieldErrors.value.name = [
      'Please enter a valid role name.',
    ]

    return

  }

  if (form.reason.trim().length < 5) {

    fieldErrors.value.reason = [
      'Please provide a reason for creating this role.',
    ]

    return

  }

  saving.value = true

  try {

    await accessRoleApi.create({

      name: form.name.trim(),

      description: form.description.trim() || null,

      scope: 'platform',

      department_id: null,

      status: 'draft',

      permissions: [...form.permissions],

      reason: form.reason.trim(),

    })

    await router.push('/admin/access/roles')

  } catch (exception) {

    fieldErrors.value =
      exception.errors
      || exception.data?.errors
      || {}

    error.value = exception.message
      || 'Unable to create the role.'

  } finally {

    saving.value = false

  }

}

onMounted(loadPermissions)

</script>

<template>

  <section class="create-role-page">

    <RouterLink
      to="/admin/access/roles"
      class="back-link"
    >

      <ArrowLeft :size="17" />

      Back to Role Management

    </RouterLink>

    <header class="page-heading">

      <div>

        <h2>Create New Role</h2>

        <p>
          Define a custom role and select the
          administrative permissions it will receive.
        </p>

      </div>

      <ShieldCheck :size="30" />

    </header>

    <div
      v-if="error"
      class="error-message"
      role="alert"
    >

      <AlertCircle :size="20" />

      <div>

        {{ error }}

        <button
          v-if="!catalogueReady && !loading"
          type="button"
          @click="loadPermissions"
        >

          Retry

        </button>

      </div>

    </div>

    <form
      class="role-form"
      @submit.prevent="createRole"
    >

      <section class="form-card">

        <h3>Role Information</h3>

        <p class="section-description">
          Provide the basic details for the new role.
        </p>

        <div class="form-grid">

          <div class="form-field">

            <label for="role-name">
              Role Name *
            </label>

            <input
              id="role-name"
              v-model="form.name"
              type="text"
              placeholder="e.g. Receptionist"
              maxlength="150"
              required
              :disabled="saving"
            />

            <small
              v-if="fieldErrors.name"
              class="field-error"
            >

              {{ fieldErrors.name[0] }}

            </small>

          </div>

          <div class="form-field">

            <label for="role-scope">
              Access Scope
            </label>

            <select
              id="role-scope"
              v-model="form.scope"
              disabled
            >

              <option value="platform">
                IVISION Platform
              </option>

            </select>

          </div>

          <div class="form-field">

            <label for="department">
              Department
            </label>

            <select
              id="department"
              disabled
            >

              <option>
                All departments — platform role
              </option>

            </select>

            <small>
              Department selection will be enabled
              when Department Management is implemented.
            </small>

          </div>

          <div class="form-field">

            <label for="role-status">
              Role Status
            </label>

            <select
              id="role-status"
              v-model="form.status"
              disabled
            >

              <option value="draft">
                Draft
              </option>

            </select>

          </div>

          <div class="form-field full-width">

            <label for="role-description">
              Description
            </label>

            <textarea
              id="role-description"
              v-model="form.description"
              rows="4"
              maxlength="2000"
              placeholder="Describe the responsibilities of this role..."
              :disabled="saving"
            />

          </div>

        </div>

      </section>

      <section class="form-card">

        <PermissionSelector
          v-model="form.permissions"
          :groups="groups"
          :loading="loading"
          :disabled="
            saving
            || loading
            || !catalogueReady
          "
        />

        <small
          v-if="fieldErrors.permissions"
          class="field-error"
        >

          {{ fieldErrors.permissions[0] }}

        </small>

      </section>

      <section class="form-card">

        <h3>Administrative Record</h3>

        <p class="section-description">

          The reason will be recorded in
          the role's change history.

        </p>

        <div class="form-field">

          <label for="creation-reason">

            Reason for creating this role *

          </label>

          <textarea
            id="creation-reason"
            v-model="form.reason"
            rows="3"
            minlength="5"
            maxlength="500"
            required
            :disabled="saving"
            placeholder="Explain why this role is required..."
          />

          <small
            v-if="fieldErrors.reason"
            class="field-error"
          >

            {{ fieldErrors.reason[0] }}

          </small>

        </div>

      </section>

      <div class="form-notice">

        <ShieldCheck :size="21" />

        <p>

          New roles are saved as drafts.
          Unverified and protected permissions cannot
          be assigned. Creating a role does not
          automatically grant employee access.

        </p>

      </div>

      <footer class="form-actions">

        <RouterLink
          to="/admin/access/roles"
          class="secondary-button"
        >

          Cancel

        </RouterLink>

        <button
          type="submit"
          class="primary-button"
          :disabled="
            saving
            || loading
            || !catalogueReady
          "
        >

          <Save :size="17" />

          {{ saving ? 'Creating Role...' : 'Create Role' }}

        </button>

      </footer>

    </form>

  </section>

</template>

<style scoped>

.create-role-page {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: #475569;
  text-decoration: none;
  font-size: 13px;
}

.page-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
}

.page-heading h2 {
  margin: 0 0 8px;
  font-size: 24px;
}

.page-heading p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
}

.role-form {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.form-card {
  padding: 26px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.form-card h3 {
  margin: 0 0 8px;
  font-size: 17px;
}

.section-description {
  margin: 0 0 22px;
  color: #64748b;
  font-size: 13px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 22px;
}

.form-field {
  display: flex;
  flex-direction: column;
  gap: 9px;
}

.form-field label {
  font-size: 13px;
  font-weight: 600;
}

.form-field input,
.form-field select,
.form-field textarea {
  box-sizing: border-box;
  width: 100%;
  padding: 12px 14px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #172033;
  font: inherit;
  font-size: 13px;
}

.form-field textarea {
  resize: vertical;
}

.form-field input:focus,
.form-field textarea:focus {
  outline: 2px solid #94a3b8;
  outline-offset: 2px;
}

.form-field select:disabled {
  background: #f8fafc;
  color: #64748b;
}

.form-field small {
  color: #64748b;
  font-size: 11px;
  line-height: 1.5;
}

.full-width {
  grid-column: 1 / -1;
}

.field-error {
  color: #b91c1c !important;
}

.error-message {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 18px;
  border: 1px solid #fecaca;
  background: #fef2f2;
  color: #991b1b;
  border-radius: 8px;
  font-size: 13px;
}

.error-message button {
  display: block;
  margin-top: 10px;
  cursor: pointer;
}

.form-notice {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 18px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  color: #475569;
}

.form-notice svg {
  flex-shrink: 0;
}

.form-notice p {
  margin: 0;
  font-size: 13px;
  line-height: 1.6;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}

.primary-button,
.secondary-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 13px 20px;
  border: 1px solid #111827;
  border-radius: 7px;
  background: #111827;
  color: #ffffff;
  text-decoration: none;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.secondary-button {
  background: #ffffff;
  border-color: #cbd5e1;
  color: #334155;
}

.primary-button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

@media (max-width: 768px) {

  .form-grid {
    grid-template-columns: 1fr;
  }

  .form-card {
    padding: 18px;
  }

}

</style>