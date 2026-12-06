<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { commerceOperationsApi as operations } from '@/services/marketplace-management/commerceOperationsApi'

const props = defineProps({
  module: {
    type: String,
    required: true,
  },
  record: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['updated'])

const capabilities = ref({})
const enabled = ref(false)
const busy = ref(false)
const error = ref('')
const success = ref('')
const action = ref('')
const reason = ref('')
const price = ref('')
const tracking = ref('')
const orderStatus = ref('')
const history = ref([])
const historyOpen = ref(false)

const allowed = computed(
  () => capabilities.value[props.module] || {}
)

async function loadCapabilities() {
  try {
    const response = await operations.capabilities()

    capabilities.value = response.data.modules || {}
    enabled.value = response.data.writes_enabled

  } catch (exception) {
    error.value = exception.message
  }
}

function reset() {
  action.value = ''
  reason.value = ''
  error.value = ''
  success.value = ''
  price.value = props.record?.price ?? ''
  tracking.value = props.record?.tracking_number ?? ''
  orderStatus.value = ''
  history.value = []
  historyOpen.value = false
}

watch(
  () => props.record?.id,
  reset,
  { immediate: true }
)

async function loadHistory() {
  error.value = ''

  try {
    const response = await operations.priceHistory(
      props.record.id
    )

    history.value = response.data.data || []
    historyOpen.value = true

  } catch (exception) {
    error.value = exception.message
  }
}

async function submit() {
  if (!props.record || busy.value) return

  if (!window.confirm(
    'Confirm this administrative operation?'
  )) return

  busy.value = true
  error.value = ''
  success.value = ''

  try {
    const id = props.record.id
    let response

    if (action.value === 'price') {
      response = await operations.updatePrice(id, {
        price: price.value,
        expected_price: props.record.price,
        reason: reason.value,
      })
    } else if (action.value === 'promotion-status') {
      response = await operations.promotionStatus(id, {
        is_active: !Number(props.record.is_active),
        reason: reason.value,
      })
    } else if (action.value === 'order-status') {
      response = await operations.updateOrder(id, {
        status: orderStatus.value,
        tracking_number: tracking.value || null,
      })
    } else if (
      ['approved', 'rejected'].includes(action.value)
    ) {
      response = await operations.returnDecision(id, {
        decision: action.value,
        reason: reason.value,
      })
    } else {
      throw new Error('Unsupported administrative operation.')
    }

    success.value =
      response?.data?.message ||
      'Administrative operation completed.'

    action.value = ''
    reason.value = ''

    emit('updated', id)

  } catch (exception) {
    error.value =
      exception.message || 'Operation failed.'

  } finally {
    busy.value = false
  }
}

onMounted(loadCapabilities)
</script>

<template>
  <section v-if="record" class="cm-operation-panel">

    <h3>Administrative Operations</h3>

    <p v-if="!enabled" class="cm-operation-notice">
      Administrative writes are disabled pending
      integration testing.
    </p>

    <div v-if="error" class="cm-error">
      {{ error }}
    </div>

    <p v-if="success" role="status">
      {{ success }}
    </p>

    <div class="cm-actions cm-operation-buttons">

      <button
        v-if="module === 'pricing' && allowed.update"
        class="cm-button cm-primary"
        @click="action = 'price'"
      >
        Change Price
      </button>

      <button
        v-if="module === 'pricing' && allowed.history"
        class="cm-button"
        @click="loadHistory"
      >
        Price History
      </button>

      <button
        v-if="module === 'promotions' && allowed.activate"
        class="cm-button"
        @click="action = 'promotion-status'"
      >
        {{ Number(record.is_active)
          ? 'Deactivate Promotion'
          : 'Activate Promotion' }}
      </button>

      <button
        v-if="module === 'orders' && allowed.update"
        class="cm-button cm-primary"
        @click="action = 'order-status'"
      >
        Update Fulfilment
      </button>

      <button
        v-if="module === 'returns'
          && record.status === 'requested'
          && allowed.approve"
        class="cm-button cm-primary"
        @click="action = 'approved'"
      >
        Approve Return
      </button>

      <button
        v-if="module === 'returns'
          && record.status === 'requested'
          && allowed.reject"
        class="cm-button"
        @click="action = 'rejected'"
      >
        Reject Return
      </button>

    </div>

    <form
      v-if="action"
      class="cm-operation-form"
      @submit.prevent="submit"
    >
      <label v-if="action === 'price'">
        New Price
        <input
          v-model="price"
          type="number"
          min="0"
          max="99999999.99"
          step="0.01"
          required
        />
      </label>

      <template v-if="action === 'order-status'">
        <label>
          Fulfilment Status
          <select v-model="orderStatus" required>
            <option value="">Select status</option>
            <option value="processing">Processing</option>
            <option value="shipped">Shipped</option>
            <option value="delivered">Delivered</option>
          </select>
        </label>

        <label>
          Tracking Number
          <input v-model="tracking" maxlength="100" />
        </label>
      </template>

      <label v-if="action !== 'order-status'">
        Reason for Administrative Action

        <textarea
          v-model="reason"
          minlength="10"
          maxlength="2000"
          rows="4"
          required
        />
      </label>

      <div class="cm-actions">
        <button
          class="cm-button cm-primary"
          :disabled="busy"
          type="submit"
        >
          {{ busy ? 'Processing...' : 'Confirm Operation' }}
        </button>

        <button
          class="cm-button"
          type="button"
          :disabled="busy"
          @click="action = ''"
        >
          Cancel
        </button>
      </div>
    </form>

    <div v-if="historyOpen" class="cm-table-wrapper">
      <h3>Price History — Latest 25 Records</h3>

      <table class="cm-table">
        <thead>
          <tr>
            <th>Previous Price</th>
            <th>New Price</th>
            <th>Reason</th>
            <th>Administrator ID</th>
            <th>Date</th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="entry in history" :key="entry.id">
            <td>{{ entry.previous_price }}</td>
            <td>{{ entry.new_price }}</td>
            <td>{{ entry.reason }}</td>
            <td>{{ entry.performed_by }}</td>
            <td>{{ entry.created_at }}</td>
          </tr>
        </tbody>
      </table>

      <p v-if="!history.length">No price history recorded.</p>
    </div>

  </section>
</template>

<style scoped>
.cm-operation-panel {
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid #e2e8f0;
}

.cm-operation-notice {
  padding: 12px;
  background: #f8fafc;
  color: #475569;
  font-size: 13px;
  border-radius: 7px;
}

.cm-operation-buttons {
  flex-wrap: wrap;
  margin: 16px 0;
}

.cm-operation-form {
  display: grid;
  gap: 16px;
  padding: 20px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  margin-top: 16px;
}

.cm-operation-form label {
  display: grid;
  gap: 8px;
  font-size: 13px;
  font-weight: 600;
}

.cm-operation-form input,
.cm-operation-form select,
.cm-operation-form textarea {
  padding: 11px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font: inherit;
  background: #ffffff;
  color: #0f172a;
}
</style>
