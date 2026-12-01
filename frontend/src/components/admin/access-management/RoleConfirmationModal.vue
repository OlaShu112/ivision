<script setup>
import {
  computed,
  ref,
  watch,
  nextTick,
  onMounted,
} from 'vue'

import {
  AlertTriangle,
  X,
  LoaderCircle,
} from 'lucide-vue-next'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },

  role: {
    type: Object,
    default: null,
  },

  action: {
    type: String,
    default: '',
  },

  busy: {
    type: Boolean,
    default: false,
  },

  error: {
    type: String,
    default: '',
  },
})

const emit = defineEmits([
  'close',
  'confirm',
])

const dialog = ref(null)
const reason = ref('')
const name = ref('')
const confirmed = ref(false)

const configurations = {
  activate: {
    title: 'Activate role',
    description:
      'This role will become active. Existing valid assignments may regain their permissions.',
    button: 'Activate role',
    danger: false,
  },

  deactivate: {
    title: 'Deactivate role',
    description:
      'Permissions inherited through this role will become unavailable while it is inactive.',
    button: 'Deactivate role',
    danger: true,
  },

  archive: {
    title: 'Archive role',
    description:
      'This role will be permanently archived. Its history and assignment records will be retained.',
    button: 'Archive role',
    danger: true,
  },

  duplicate: {
    title: 'Duplicate role',
    description:
      'A new draft role will be created using the existing role configuration. Employee assignments will not be copied.',
    button: 'Duplicate role',
    danger: false,
  },
}

const configuration = computed(() => {
  return configurations[props.action] ?? null
})

const canSubmit = computed(() => {
  return Boolean(
    props.role &&
    configuration.value &&
    Number.isInteger(props.role.version) &&
    props.role.version >= 1 &&
    reason.value.trim().length >= 5 &&
    reason.value.trim().length <= 500 &&
    confirmed.value &&
    !props.busy &&
    (
      props.action !== 'duplicate' ||
      (
        name.value.trim().length >= 2 &&
        name.value.trim().length <= 150
      )
    )
  )
})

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

watch(
  () => [
    props.open,
    props.role?.id,
    props.action,
  ],
  () => {
    reason.value = ''
    confirmed.value = false

    name.value = props.action === 'duplicate'
      ? `${props.role?.name ?? ''} Copy`
      : ''

    syncDialog()
  }
)

onMounted(syncDialog)

function close() {
  if (!props.busy) {
    emit('close')
  }
}

function submit() {
  if (!canSubmit.value) {
    return
  }

  const payload = {
    reason: reason.value.trim(),
    version: props.role.version,
    confirmed: true,
  }

  if (props.action === 'duplicate') {
    payload.name = name.value.trim()
  }

  emit('confirm', {
    action: props.action,
    roleId: props.role.id,
    payload,
  })
}
</script>

<template>
  <Teleport to="body">

    <dialog
      ref="dialog"
      class="role-confirmation-dialog"
      aria-labelledby="role-confirmation-title"
      @cancel.prevent="close"
    >

      <form
        v-if="configuration && role"
        class="role-confirmation-form"
        @submit.prevent="submit"
      >

        <header class="confirmation-header">

          <div class="confirmation-heading">

            <div
              class="confirmation-icon"
              :class="{
                'confirmation-icon--danger':
                  configuration.danger,
              }"
            >
              <AlertTriangle :size="21" />
            </div>

            <div>
              <h2 id="role-confirmation-title">
                {{ configuration.title }}
              </h2>

              <p>{{ role.name }}</p>
            </div>

          </div>

          <button
            type="button"
            class="close-button"
            aria-label="Close confirmation"
            :disabled="busy"
            @click="close"
          >
            <X :size="20" />
          </button>

        </header>

        <div class="confirmation-body">

          <p class="confirmation-description">
            {{ configuration.description }}
          </p>

          <div class="role-summary">

            <div>
              <span>Current status</span>
              <strong>{{ role.status }}</strong>
            </div>

            <div>
              <span>Assigned users</span>
              <strong>
                {{ role.assigned_users_count ?? 'Unknown' }}
              </strong>
            </div>

            <div>
              <span>Role version</span>
              <strong>{{ role.version }}</strong>
            </div>

          </div>

          <div
            v-if="action === 'duplicate'"
            class="form-field"
          >
            <label for="duplicate-role-name">
              New role name
            </label>

            <input
              id="duplicate-role-name"
              v-model="name"
              type="text"
              minlength="2"
              maxlength="150"
              :disabled="busy"
              required
            />
          </div>

          <div class="form-field">

            <label for="role-change-reason">
              Reason for change
            </label>

            <textarea
              id="role-change-reason"
              v-model="reason"
              rows="4"
              minlength="5"
              maxlength="500"
              placeholder="Explain why this change is required..."
              :disabled="busy"
              required
            />

            <span class="field-hint">
              {{ reason.length }}/500 characters
            </span>

          </div>

          <label class="confirmation-checkbox">

            <input
              v-model="confirmed"
              type="checkbox"
              :disabled="busy"
              required
            />

            <span>
              I understand the impact of this operation
              and confirm the requested change.
            </span>

          </label>

          <div
            v-if="error"
            class="confirmation-error"
            role="alert"
          >
            {{ error }}
          </div>

        </div>

        <footer class="confirmation-footer">

          <button
            type="button"
            class="button-secondary"
            :disabled="busy"
            @click="close"
          >
            Cancel
          </button>

          <button
            type="submit"
            class="button-primary"
            :class="{
              'button-danger': configuration.danger,
            }"
            :disabled="!canSubmit"
          >
            <LoaderCircle
              v-if="busy"
              class="loading-spinner"
              :size="16"
            />

            {{
              busy
                ? 'Processing...'
                : configuration.button
            }}
          </button>

        </footer>

      </form>

    </dialog>

  </Teleport>
</template>

<style scoped>
.role-confirmation-dialog {
  width: min(520px, calc(100% - 32px));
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

.role-confirmation-dialog::backdrop {
  background: rgb(15 23 42 / 55%);
}

.confirmation-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  padding: 22px;
  border-bottom: 1px solid #e5e7eb;
}

.confirmation-heading {
  display: flex;
  align-items: center;
  gap: 12px;
}

.confirmation-icon {
  display: grid;
  place-items: center;
  width: 42px;
  height: 42px;
  border-radius: 9px;
  background: #fffbeb;
  color: #92400e;
  flex-shrink: 0;
}

.confirmation-icon--danger {
  background: #fef2f2;
  color: #b91c1c;
}

.confirmation-heading h2 {
  margin: 0 0 5px;
  font-size: 17px;
  font-weight: 650;
}

.confirmation-heading p {
  margin: 0;
  font-size: 12px;
  color: #64748b;
}

.close-button {
  border: 0;
  background: transparent;
  color: #64748b;
  cursor: pointer;
}

.confirmation-body {
  display: flex;
  flex-direction: column;
  gap: 18px;
  padding: 22px;
}

.confirmation-description {
  margin: 0;
  color: #475569;
  font-size: 13px;
  line-height: 1.7;
}

.role-summary {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
  padding: 15px;
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

.role-summary div {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.role-summary span {
  font-size: 11px;
  color: #64748b;
}

.role-summary strong {
  font-size: 14px;
  font-weight: 600;
  text-transform: capitalize;
}

.form-field {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-field label {
  font-size: 13px;
  font-weight: 600;
}

.form-field input,
.form-field textarea {
  box-sizing: border-box;
  width: 100%;
  padding: 11px 12px;
  border: 1px solid #d1d5db;
  border-radius: 7px;
  background: #ffffff;
  color: #172033;
  font-family: inherit;
  font-size: 13px;
}

.form-field textarea {
  resize: vertical;
  min-height: 90px;
}

.field-hint {
  font-size: 11px;
  color: #64748b;
  text-align: right;
}

.confirmation-checkbox {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  font-size: 12px;
  line-height: 1.6;
  color: #475569;
}

.confirmation-checkbox input {
  margin-top: 3px;
  accent-color: #172033;
}

.confirmation-error {
  padding: 12px;
  border: 1px solid #fecaca;
  border-radius: 7px;
  background: #fef2f2;
  color: #b91c1c;
  font-size: 12px;
}

.confirmation-footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding: 18px 22px;
  border-top: 1px solid #e5e7eb;
}

.button-primary,
.button-secondary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 16px;
  border-radius: 7px;
  font-family: inherit;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.button-secondary {
  border: 1px solid #d1d5db;
  background: #ffffff;
  color: #334155;
}

.button-primary {
  border: 1px solid #172033;
  background: #172033;
  color: #ffffff;
}

.button-danger {
  border-color: #b91c1c;
  background: #b91c1c;
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.loading-spinner {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .loading-spinner {
    animation: none;
  }
}
</style>