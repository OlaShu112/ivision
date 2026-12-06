<script setup>
import { ref, computed, watch, nextTick } from 'vue'

import {
  ShieldCheck,
  ShieldX,
  AlertTriangle,
  X,
} from 'lucide-vue-next'

const props = defineProps({
  open: Boolean,

  decision: {
    type: String,
    default: 'approve',
  },

  application: {
    type: Object,
    default: null,
  },

  submitting: Boolean,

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

const approving = computed(() =>
  props.decision === 'approve'
)

const valid = computed(() =>
  ['approve', 'reject'].includes(props.decision) &&
  reason.value.trim().length >= 10 &&
  reason.value.trim().length <= 2000 &&
  confirmed.value &&
  !props.submitting
)

watch(
  () => props.open,
  async open => {
    await nextTick()

    if (!dialog.value) return

    if (open) {
      reason.value = ''
      confirmed.value = false

      if (!dialog.value.open) {
        dialog.value.showModal()
      }
    } else if (dialog.value.open) {
      dialog.value.close()
    }
  }
)

function close() {
  if (!props.submitting) {
    emit('close')
  }
}

function submit() {
  if (!valid.value) return

  emit('confirm', {
    reason: reason.value.trim(),
  })
}
</script>

<template>
  <dialog
    ref="dialog"
    class="verification-dialog"
    @cancel.prevent="close"
  >
    <form @submit.prevent="submit">

      <header class="dialog-header">
        <div
          class="decision-icon"
          :class="approving ? 'approved' : 'rejected'"
        >
          <ShieldCheck
            v-if="approving"
            :size="26"
          />

          <ShieldX
            v-else
            :size="26"
          />
        </div>

        <button
          type="button"
          class="close-button"
          aria-label="Close verification dialog"
          :disabled="submitting"
          @click="close"
        >
          <X :size="20" />
        </button>
      </header>

      <h2>
        {{
          approving
            ? 'Approve Merchant Verification'
            : 'Reject Merchant Verification'
        }}
      </h2>

      <p>
        Verification application #{{ application?.id }}
      </p>

      <div class="warning">
        <AlertTriangle :size="19" />

        <span>
          This decision will be recorded in the
          merchant verification history and
          Marketplace audit logs.
        </span>
      </div>

      <div v-if="error" class="error">
        {{ error }}
      </div>

      <label for="verification-reason">
        {{ approving ? 'Approval Notes' : 'Rejection Reason' }}
      </label>

      <textarea
        id="verification-reason"
        v-model="reason"
        rows="5"
        minlength="10"
        maxlength="2000"
        required
        :disabled="submitting"
        placeholder="Explain the reason for your decision..."
      />

      <small>
        {{ reason.length }} / 2000 characters
      </small>

      <label class="confirmation">
        <input
          v-model="confirmed"
          type="checkbox"
          :disabled="submitting"
        />

        <span>
          I confirm that I have reviewed the
          submitted business information and
          accept responsibility for this decision.
        </span>
      </label>

      <footer>
        <button
          type="button"
          class="secondary-button"
          :disabled="submitting"
          @click="close"
        >
          Cancel
        </button>

        <button
          type="submit"
          class="decision-button"
          :class="approving ? 'approve' : 'reject'"
          :disabled="!valid"
        >
          {{
            submitting
              ? 'Processing...'
              : approving
                ? 'Confirm Approval'
                : 'Confirm Rejection'
          }}
        </button>
      </footer>
    </form>
  </dialog>
</template>

<style scoped>
.verification-dialog {
  width: min(540px, calc(100% - 32px));
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 28px;
  color: #172033;
  background: #ffffff;
}

.verification-dialog::backdrop {
  background: rgba(15, 23, 42, .55);
}

.dialog-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.decision-icon {
  display: grid;
  place-items: center;
  width: 52px;
  height: 52px;
  border-radius: 12px;
}

.approved {
  background: #ecfdf5;
  color: #047857;
}

.rejected {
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

p, small {
  color: #64748b;
  font-size: 12px;
}

.warning {
  display: flex;
  gap: 10px;
  padding: 14px;
  margin: 20px 0;
  border-radius: 8px;
  background: #fffbeb;
  color: #92400e;
  font-size: 13px;
  line-height: 1.6;
}

.error {
  padding: 12px;
  margin-bottom: 16px;
  background: #fef2f2;
  color: #b91c1c;
  border-radius: 7px;
  font-size: 13px;
}

label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 8px;
}

textarea {
  box-sizing: border-box;
  width: 100%;
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  resize: vertical;
  font: inherit;
  font-size: 13px;
}

.confirmation {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin: 20px 0;
  line-height: 1.6;
  font-weight: 400;
}

.confirmation input {
  margin-top: 4px;
}

footer {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 10px;
}

footer button {
  border: 1px solid #dbe2ea;
  border-radius: 7px;
  padding: 11px 16px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.secondary-button {
  background: #fff;
  color: #334155;
}

.approve {
  background: #047857;
  color: #fff;
}

.reject {
  background: #b91c1c;
  color: #fff;
}

button:disabled {
  opacity: .5;
  cursor: not-allowed;
}
</style>
