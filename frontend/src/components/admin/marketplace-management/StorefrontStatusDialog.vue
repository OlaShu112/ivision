<script setup>
import {
  ref,
  computed,
  watch,
  nextTick,
  onBeforeUnmount,
} from 'vue'

import {
  CheckCircle,
  XCircle,
  ShieldAlert,
  RefreshCw,
  AlertTriangle,
  LoaderCircle,
  X,
} from 'lucide-vue-next'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },

  storefront: {
    type: Object,
    default: null,
  },

  operation: {
    type: String,
    default: '',
  },

  submitting: {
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
const confirmed = ref(false)

const operations = {
  approve: {
    title: 'Approve Storefront',
    description:
      'Approve this business application and activate the storefront.',
    consequence:
      'The business will become active and eligible to access its seller portal.',
    button: 'Approve Storefront',
    icon: CheckCircle,
    tone: 'success',
    from: 'pending',
    reasonRequired: false,
  },

  reject: {
    title: 'Reject Application',
    description:
      'Reject this pending business application.',
    consequence:
      'The storefront will remain unavailable and the business owner will be notified.',
    button: 'Reject Application',
    icon: XCircle,
    tone: 'danger',
    from: 'pending',
    reasonRequired: true,
  },

  suspend: {
    title: 'Suspend Storefront',
    description:
      'Restrict this active business storefront.',
    consequence:
      'The storefront will no longer be publicly active. Existing records will be retained.',
    button: 'Suspend Storefront',
    icon: ShieldAlert,
    tone: 'danger',
    from: 'active',
    reasonRequired: true,
  },

  reactivate: {
    title: 'Reactivate Storefront',
    description:
      'Restore an existing suspended storefront.',
    consequence:
      'The storefront will return to active status, subject to its existing configuration.',
    button: 'Reactivate Storefront',
    icon: RefreshCw,
    tone: 'success',
    from: 'suspended',
    reasonRequired: false,
  },
}

const configuration = computed(() =>
  operations[props.operation] || null
)

const canSubmit = computed(() => {
  if (
    !configuration.value ||
    !props.storefront ||
    props.submitting ||
    !confirmed.value
  ) {
    return false
  }

  if (
    props.storefront.status !==
    configuration.value.from
  ) {
    return false
  }

  if (
    Number(props.storefront.is_main) === 1 &&
    ['reject', 'suspend'].includes(props.operation)
  ) {
    return false
  }

  const version = Number(
    props.storefront.status_version
  )

  if (
    props.storefront.status_version == null ||
    !Number.isSafeInteger(version) ||
    version < 0
  ) {
    return false
  }

  if (
    configuration.value.reasonRequired &&
    reason.value.trim().length < 5
  ) {
    return false
  }

  return true
})

watch(
  () => props.open,
  async value => {
    await nextTick()

    if (!dialog.value) return

    if (value && props.open) {
      reason.value = ''
      confirmed.value = false

      if (!dialog.value.open) {
        dialog.value.showModal()
      }
    } else if (!props.open && dialog.value.open) {
      dialog.value.close()
    }
  },
  { immediate: true }
)

function closeDialog() {
  if (!props.submitting) {
    emit('close')
  }
}

function handleCancel(event) {
  event.preventDefault()
  closeDialog()
}

function confirmOperation() {
  if (!canSubmit.value) return

  const data = {
    status_version:
      Number(props.storefront.status_version),
  }

  if (configuration.value.reasonRequired) {
    data.reason = reason.value.trim()
  }

  emit('confirm', {
    operation: props.operation,
    data,
  })
}

onBeforeUnmount(() => {
  if (dialog.value?.open) {
    dialog.value.close()
  }
})
</script>

<template>
  <Teleport to="body">

    <dialog
      ref="dialog"
      class="status-dialog"
      aria-labelledby="status-dialog-title"
      @cancel="handleCancel"
    >

      <form
        v-if="configuration && storefront"
        @submit.prevent="confirmOperation"
      >

        <header class="dialog-header">

          <div
            class="operation-icon"
            :class="configuration.tone"
          >
            <component
              :is="configuration.icon"
              :size="25"
            />
          </div>

          <button
            type="button"
            class="close-button"
            aria-label="Close confirmation"
            :disabled="submitting"
            @click="closeDialog"
          >
            <X :size="20" />
          </button>

        </header>

        <h2 id="status-dialog-title">
          {{ configuration.title }}
        </h2>

        <p class="description">
          {{ configuration.description }}
        </p>

        <div class="storefront-summary">
          <small>SELECTED STOREFRONT</small>

          <strong>{{ storefront.name }}</strong>

          <span>
            Storefront ID: #{{ storefront.id }}
          </span>
        </div>

        <div class="consequence">
          <AlertTriangle :size="19" />

          <p>{{ configuration.consequence }}</p>
        </div>

        <div
          v-if="error"
          class="error-message"
          role="alert"
        >
          {{ error }}
        </div>

        <fieldset :disabled="submitting">

          <div
            v-if="configuration.reasonRequired"
            class="reason-field"
          >
            <label for="lifecycle-reason">
              Administrative reason *
            </label>

            <textarea
              id="lifecycle-reason"
              v-model="reason"
              rows="4"
              minlength="5"
              maxlength="2000"
              required
              placeholder="Explain the reason for this decision..."
            />

            <small>
              {{ reason.length }} / 2000 characters
            </small>
          </div>

          <label class="confirmation">

            <input
              v-model="confirmed"
              type="checkbox"
              required
            />

            <span>
              I confirm this administrative decision
              and understand its consequences.
            </span>

          </label>

        </fieldset>

        <footer class="dialog-actions">

          <button
            type="button"
            class="button secondary"
            :disabled="submitting"
            @click="closeDialog"
          >
            Cancel
          </button>

          <button
            type="submit"
            class="button primary"
            :class="configuration.tone"
            :disabled="!canSubmit"
          >
            <LoaderCircle
              v-if="submitting"
              :size="16"
              class="spinner"
            />

            {{
              submitting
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
.status-dialog {
  box-sizing: border-box;
  width: min(520px, calc(100vw - 32px));
  max-height: 90vh;
  padding: 26px;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  background: #ffffff;
  color: #172033;
  box-shadow: 0 20px 60px rgb(15 23 42 / 20%);
}

.status-dialog::backdrop {
  background: rgb(15 23 42 / 55%);
}

.dialog-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.operation-icon {
  display: grid;
  place-items: center;
  width: 48px;
  height: 48px;
  border-radius: 10px;
}

.operation-icon.success {
  background: #ecfdf5;
  color: #047857;
}

.operation-icon.danger {
  background: #fef2f2;
  color: #b91c1c;
}

.close-button {
  border: 0;
  background: transparent;
  color: #64748b;
  cursor: pointer;
}

h2 {
  margin: 18px 0 8px;
  font-size: 21px;
}

.description {
  color: #64748b;
  font-size: 13px;
  line-height: 1.7;
}

.storefront-summary {
  display: flex;
  flex-direction: column;
  gap: 7px;
  padding: 16px;
  margin: 18px 0;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #f8fafc;
}

.storefront-summary small {
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1px;
  color: #64748b;
}

.storefront-summary span {
  font-size: 12px;
  color: #64748b;
}

.consequence {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 14px;
  margin-bottom: 20px;
  border: 1px solid #fde68a;
  border-radius: 7px;
  background: #fffbeb;
  color: #92400e;
}

.consequence svg {
  flex-shrink: 0;
}

.consequence p {
  margin: 0;
  font-size: 12px;
  line-height: 1.7;
}

fieldset {
  padding: 0;
  margin: 0;
  border: 0;
  min-width: 0;
}

.reason-field {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-bottom: 20px;
}

.reason-field label {
  font-size: 12px;
  font-weight: 600;
}

.reason-field textarea {
  box-sizing: border-box;
  width: 100%;
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  font: inherit;
  font-size: 13px;
  resize: vertical;
}

.reason-field small {
  text-align: right;
  color: #64748b;
  font-size: 11px;
}

.confirmation {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  font-size: 12px;
  color: #334155;
  line-height: 1.6;
}

.confirmation input {
  accent-color: #172033;
}

.dialog-actions {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 24px;
  padding-top: 18px;
  border-top: 1px solid #e2e8f0;
}

.button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 16px;
  border-radius: 7px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.secondary {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #334155;
}

.primary.success {
  background: #047857;
  border: 1px solid #047857;
  color: #ffffff;
}

.primary.danger {
  background: #b91c1c;
  border: 1px solid #b91c1c;
  color: #ffffff;
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.error-message {
  margin-bottom: 16px;
  padding: 12px;
  border: 1px solid #fecaca;
  border-radius: 7px;
  background: #fef2f2;
  color: #b91c1c;
  font-size: 12px;
}

.spinner {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .spinner {
    animation: none;
  }
}
</style>
