<script setup>
import {
  ref,
  watch,
  nextTick,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import {
  ShieldAlert,
  Users,
  KeyRound,
  History,
  X,
  LoaderCircle,
  AlertTriangle,
  RefreshCw,
} from 'lucide-vue-next'

import { api } from '../../../api/http'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },

  role: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['close'])

const dialog = ref(null)
const loading = ref(false)
const error = ref('')
const impact = ref(null)
const permissions = ref([])
const permissionsError = ref('')

let requestVersion = 0

async function loadImpact() {
  const currentRequest = ++requestVersion

  impact.value = null
  permissions.value = []
  error.value = ''
  permissionsError.value = ''

  if (!props.open || !props.role?.id) {
    loading.value = false
    return
  }

  loading.value = true

  const roleId = encodeURIComponent(props.role.id)

  try {
    const response = await api(
      `/admin/access/roles/${roleId}/impact`
    )

    if (currentRequest !== requestVersion) {
      return
    }

    if (!response?.data) {
      throw new Error(
        'The impact assessment is unavailable.'
      )
    }

    impact.value = response.data

    try {
      const permissionResponse = await api(
        `/admin/access/roles/${roleId}/permissions`
      )

      if (currentRequest !== requestVersion) {
        return
      }

      const permissionData = permissionResponse?.data

      if (
        permissionData?.version !==
        impact.value.version
      ) {
        impact.value = null

        throw new Error(
          'The role changed during assessment. Refresh and try again.'
        )
      }

      permissions.value = Array.isArray(
        permissionData?.permissions
      )
        ? permissionData.permissions
        : []

    } catch (exception) {
      if (currentRequest === requestVersion) {
        permissionsError.value =
          exception?.message ||
          'Unable to retrieve role permissions.'
      }
    }

  } catch (exception) {
    if (currentRequest === requestVersion) {
      error.value =
        exception?.message ||
        'Unable to retrieve the impact assessment.'
    }

  } finally {
    if (currentRequest === requestVersion) {
      loading.value = false
    }
  }
}

async function syncDialog() {
  await nextTick()

  if (!dialog.value) {
    return
  }

  if (props.open && !dialog.value.open) {
    dialog.value.showModal()

  } else if (!props.open && dialog.value.open) {
    dialog.value.close()
  }
}

function close() {
  requestVersion++
  emit('close')
}

watch(
  () => [
    props.open,
    props.role?.id,
    props.role?.version,
  ],
  () => {
    syncDialog()
    loadImpact()
  }
)

onMounted(() => {
  syncDialog()

  if (props.open) {
    loadImpact()
  }
})

onBeforeUnmount(() => {
  requestVersion++
})
</script>

<template>
  <Teleport to="body">

    <dialog
      ref="dialog"
      class="impact-dialog"
      aria-labelledby="impact-title"
      @cancel.prevent="close"
    >

      <header class="impact-header">

        <div class="impact-heading">

          <div class="impact-icon">
            <ShieldAlert :size="24" />
          </div>

          <div>
            <h2 id="impact-title">
              Permission Impact Assessment
            </h2>

            <p>{{ role?.name ?? 'Role assessment' }}</p>
          </div>

        </div>

        <button
          type="button"
          class="icon-button"
          aria-label="Close impact assessment"
          @click="close"
        >
          <X :size="20" />
        </button>

      </header>

      <main
        class="impact-body"
        :aria-busy="loading"
      >

        <div
          v-if="loading"
          class="loading-state"
          role="status"
        >
          <LoaderCircle
            :size="28"
            class="spinner"
          />

          <p>Assessing role permissions...</p>
        </div>

        <div
          v-else-if="error"
          class="error-state"
          role="alert"
        >
          <AlertTriangle :size="20" />

          <p>{{ error }}</p>

          <button
            type="button"
            class="secondary-button"
            @click="loadImpact"
          >
            Try again
          </button>
        </div>

        <template v-else-if="impact">

          <div class="impact-statistics">

            <article class="stat-card">

              <Users :size="19" />

              <span>Potentially affected users</span>

              <strong>
                {{ impact.affected_users ?? 'Unavailable' }}
              </strong>

            </article>

            <article class="stat-card">

              <KeyRound :size="19" />

              <span>Role permissions</span>

              <strong>
                {{ impact.permission_count ?? 'Unavailable' }}
              </strong>

            </article>

            <article class="stat-card">

              <History :size="19" />

              <span>Role version</span>

              <strong>
                {{ impact.version ?? 'Unavailable' }}
              </strong>

            </article>

          </div>

          <section class="impact-information">

            <h3>Role information</h3>

            <dl class="information-grid">

              <div>
                <dt>Role name</dt>
                <dd>{{ impact.role_name }}</dd>
              </div>

              <div>
                <dt>Role identifier</dt>
                <dd>{{ impact.role_id }}</dd>
              </div>

              <div>
                <dt>Role protection</dt>

                <dd>
                  {{
                    impact.is_protected
                      ? 'Protected'
                      : 'Custom role'
                  }}
                </dd>
              </div>

            </dl>

          </section>

          <section class="warning-panel">

            <AlertTriangle :size="20" />

            <div>

              <h3>Potential access changes</h3>

              <p>
                Deactivating this role may remove
                permissions inherited through it.
                Employees may retain equivalent
                permissions through other active roles.
              </p>

              <p>
                The affected user count represents
                current, unexpired and non-revoked
                assignments. It does not establish
                each employee's final effective access.
              </p>

            </div>

          </section>

          <section
            v-if="impact.is_protected"
            class="protected-panel"
          >
            <ShieldAlert :size="20" />

            <div>
              <h3>Protected role</h3>

              <p>
                This role cannot be modified through
                ordinary role management operations.
              </p>
            </div>

          </section>

          <section class="permission-section">

            <div class="section-heading">
              <h3>Associated permissions</h3>

              <span>
                {{ impact.permission_count }}
                permissions
              </span>
            </div>

            <p
              v-if="permissionsError"
              class="error-message"
              role="alert"
            >
              {{ permissionsError }}
            </p>

            <div
              v-else-if="permissions.length === 0"
              class="empty-state"
            >
              No permissions returned.
            </div>

            <div
              v-else
              class="permission-list"
            >

              <div
                v-for="permission in permissions"
                :key="permission"
                class="permission-item"
              >
                <KeyRound :size="14" />

                <span>{{ permission }}</span>
              </div>

            </div>

          </section>

        </template>

        <div
          v-else
          class="empty-state"
        >
          {{
            permissionsError ||
            'No assessment is available. Refresh to try again.'
          }}
        </div>

      </main>

      <footer class="impact-footer">

        <p>
          Read-only assessment. No records are modified.
        </p>

        <div class="footer-actions">

          <button
            type="button"
            class="secondary-button"
            :disabled="loading"
            @click="loadImpact"
          >
            <RefreshCw :size="15" />
            Refresh
          </button>

          <button
            type="button"
            class="primary-button"
            @click="close"
          >
            Close
          </button>

        </div>

      </footer>

    </dialog>

  </Teleport>
</template>

<style scoped>
.impact-dialog {
  width: min(680px, calc(100% - 32px));
  max-height: 90dvh;
  padding: 0;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: #ffffff;
  color: #172033;
  font-family: inherit;
  box-shadow: 0 20px 60px rgb(15 23 42 / 20%);
  overflow-y: auto;
}

.impact-dialog::backdrop {
  background: rgb(15 23 42 / 55%);
}

.impact-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  padding: 22px;
  border-bottom: 1px solid #e5e7eb;
}

.impact-heading {
  display: flex;
  align-items: center;
  gap: 12px;
}

.impact-icon {
  display: grid;
  place-items: center;
  width: 46px;
  height: 46px;
  flex-shrink: 0;
  border-radius: 9px;
  background: #f1f5f9;
  color: #334155;
}

.impact-heading h2 {
  margin: 0 0 5px;
  font-size: 17px;
  font-weight: 650;
}

.impact-heading p {
  margin: 0;
  color: #64748b;
  font-size: 12px;
}

.icon-button {
  display: grid;
  place-items: center;
  padding: 5px;
  border: 0;
  background: transparent;
  color: #64748b;
  cursor: pointer;
}

.impact-body {
  display: flex;
  flex-direction: column;
  gap: 22px;
  padding: 22px;
}

.impact-statistics {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.stat-card {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 16px;
  border: 1px solid #e5e7eb;
  border-radius: 9px;
  background: #ffffff;
}

.stat-card svg {
  color: #64748b;
}

.stat-card span {
  font-size: 11px;
  color: #64748b;
}

.stat-card strong {
  font-size: 24px;
  font-weight: 650;
  overflow-wrap: anywhere;
}

.impact-information h3,
.permission-section h3 {
  margin: 0 0 14px;
  font-size: 14px;
  font-weight: 650;
}

.information-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
  margin: 0;
  padding: 16px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  background: #f8fafc;
}

.information-grid dt {
  margin-bottom: 6px;
  font-size: 11px;
  color: #64748b;
}

.information-grid dd {
  margin: 0;
  font-size: 13px;
  font-weight: 550;
  overflow-wrap: anywhere;
}

.warning-panel,
.protected-panel {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 15px;
  border-radius: 8px;
}

.warning-panel {
  border: 1px solid #fde68a;
  background: #fffbeb;
  color: #92400e;
}

.protected-panel {
  border: 1px solid #bfdbfe;
  background: #eff6ff;
  color: #1e40af;
}

.warning-panel svg,
.protected-panel svg {
  flex-shrink: 0;
}

.warning-panel h3,
.protected-panel h3 {
  margin: 0 0 7px;
  font-size: 13px;
}

.warning-panel p,
.protected-panel p {
  margin: 0;
  font-size: 12px;
  line-height: 1.7;
}

.warning-panel p + p {
  margin-top: 8px;
}

.section-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 12px;
}

.section-heading h3 {
  margin: 0;
}

.section-heading span {
  font-size: 11px;
  color: #64748b;
}

.permission-list {
  max-height: 260px;
  overflow-y: auto;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

.permission-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px;
  font-size: 12px;
  color: #334155;
  overflow-wrap: anywhere;
}

.permission-item + .permission-item {
  border-top: 1px solid #e5e7eb;
}

.permission-item svg {
  flex-shrink: 0;
  color: #64748b;
}

.loading-state,
.empty-state,
.error-state {
  padding: 30px 15px;
  text-align: center;
  font-size: 13px;
  color: #64748b;
}

.loading-state,
.error-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}

.error-state,
.error-message {
  color: #b91c1c;
}

.error-message {
  font-size: 12px;
  line-height: 1.6;
}

.impact-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 15px;
  padding: 18px 22px;
  border-top: 1px solid #e5e7eb;
}

.impact-footer p {
  margin: 0;
  font-size: 11px;
  color: #64748b;
}

.footer-actions {
  display: flex;
  gap: 8px;
  margin-left: auto;
}

.primary-button,
.secondary-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  padding: 10px 15px;
  border-radius: 7px;
  font-family: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.primary-button {
  border: 1px solid #172033;
  background: #172033;
  color: #ffffff;
}

.secondary-button {
  border: 1px solid #d1d5db;
  background: #ffffff;
  color: #334155;
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

button:focus-visible {
  outline: 2px solid #64748b;
  outline-offset: 2px;
}

.spinner {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 600px) {
  .impact-statistics,
  .information-grid {
    grid-template-columns: 1fr;
  }

  .impact-header,
  .impact-body,
  .impact-footer {
    padding: 16px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .spinner {
    animation: none;
  }
}
</style>