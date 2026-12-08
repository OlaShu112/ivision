<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  product: {
    type: Object,
    required: true,
  },
  operation: {
    type: String,
    required: true,
  },
  saving: Boolean,
  error: String,
})

const emit = defineEmits(['cancel', 'confirm'])

const reason = ref('')
const confirmed = ref(false)

const titles = {
  submit: 'Submit for Approval',
  approve: 'Approve Product',
  reject: 'Reject Product',
  suspend: 'Suspend Product',
  reactivate: 'Reactivate Product',
  archive: 'Archive Product',
}

const title = computed(() =>
  titles[props.operation] || 'Product Decision'
)

const valid = computed(() =>
  confirmed.value &&
  reason.value.trim().length >= 10 &&
  reason.value.trim().length <= 2000
)

function submit() {
  if (!valid.value || props.saving) return

  emit('confirm', {
    approval_version: props.product.approval_version,
    reason: reason.value.trim(),
  })
}
</script>

<template>
  <Teleport to="body">

    <div class="approval-overlay">

      <section
        class="approval-dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="product-decision-title"
      >
        <div class="eyebrow">
          IVISION PRODUCT GOVERNANCE
        </div>

        <h2 id="product-decision-title">
          {{ title }}
        </h2>

        <p>
          Product: <strong>{{ product.name }}</strong>
        </p>

        <div class="notice">
          This decision will be recorded in the product approval
          history. Rejected, suspended and archived products
          cannot remain publicly available. Approval alone
          does not publish a product.
        </div>

        <div v-if="error" class="error" role="alert">
          {{ error }}
        </div>

        <form @submit.prevent="submit">

          <label>
            Administrative reason
            <textarea
              v-model="reason"
              rows="5"
              required
              minlength="10"
              maxlength="2000"
              :disabled="saving"
              placeholder="Explain the reason for this decision..."
            />
          </label>

          <small>{{ reason.length }} / 2000</small>

          <label class="confirmation">
            <input
              v-model="confirmed"
              type="checkbox"
              :disabled="saving"
            />

            I confirm this administrative decision.
          </label>

          <div class="actions">

            <button
              type="button"
              :disabled="saving"
              @click="emit('cancel')"
            >
              Cancel
            </button>

            <button
              type="submit"
              class="primary"
              :disabled="!valid || saving"
            >
              {{ saving ? 'Processing...' : title }}
            </button>

          </div>
        </form>
      </section>
    </div>

  </Teleport>
</template>

<style scoped>
.approval-overlay {
  position: fixed;
  inset: 0;
  z-index: 2000;
  display: grid;
  place-items: center;
  background: rgb(15 23 42 / 55%);
  padding: 20px;
}

.approval-dialog {
  width: min(100%, 520px);
  max-height: 90vh;
  overflow: auto;
  box-sizing: border-box;
  background: #fff;
  border-radius: 12px;
  padding: 26px;
  color: #172033;
}

.eyebrow {
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.4px;
  color: #64748b;
}

h2 {
  margin: 10px 0;
  font-size: 22px;
}

p,
small {
  color: #64748b;
  font-size: 13px;
}

.notice,
.error {
  padding: 12px;
  margin: 16px 0;
  border-radius: 7px;
  background: #f1f5f9;
  font-size: 13px;
}

.error {
  background: #fef2f2;
  color: #b91c1c;
}

label {
  display: grid;
  gap: 8px;
  font-size: 13px;
  font-weight: 600;
}

textarea {
  width: 100%;
  box-sizing: border-box;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  padding: 12px;
  font: inherit;
}

.confirmation {
  display: flex;
  align-items: center;
  margin: 20px 0;
}

.actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

button {
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #fff;
  padding: 10px 15px;
  cursor: pointer;
}

.primary {
  background: #172033;
  color: #fff;
}

button:disabled {
  opacity: .5;
  cursor: not-allowed;
}
</style>
