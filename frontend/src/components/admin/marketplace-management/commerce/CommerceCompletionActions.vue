<script setup>
import { ref, computed, onMounted } from 'vue'

import { commerceOperationsApi as operations }
  from '@/services/marketplace-management/commerceOperationsApi'

import { commerceCompletionApi as completion }
  from '@/services/marketplace-management/commerceCompletionApi'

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
const action = ref('')
const reason = ref('')
const error = ref('')
const success = ref('')
const busy = ref(false)
const quantities = ref({})
const received = ref(false)

const promotion = ref({
  code: '',
  type: 'percent',
  value: '',
  min_subtotal: 0,
  usage_limit: '',
  expires_at: '',
})

const allowed = computed(
  () => capabilities.value[props.module] || {}
)

const orderAllowed = computed(
  () => capabilities.value.orders || {}
)

const returnAllowed = computed(
  () => capabilities.value.returns || {}
)

const refundAllowed = computed(
  () => capabilities.value.refunds || {}
)

async function loadCapabilities() {
  try {
    const response = await operations.capabilities()
    capabilities.value = response.data.modules || {}
  } catch (exception) {
    error.value = exception.message
  }
}

function start(name) {
  action.value = name
  reason.value = ''
  error.value = ''
  success.value = ''
  quantities.value = {}
  received.value = false

  if (name === 'promotion-edit' && props.record) {
    const record = props.record

    promotion.value = {
      code: record.code,
      type: record.type,
      value: record.value,
      min_subtotal: record.min_subtotal,
      usage_limit: record.usage_limit ?? '',
      expires_at: record.expires_at
        ? String(record.expires_at)
            .replace(' ', 'T')
            .slice(0, 16)
        : '',
    }
  }

  if (name === 'promotion-create') {
    promotion.value = {
      code: '',
      type: 'percent',
      value: '',
      min_subtotal: 0,
      usage_limit: '',
      expires_at: '',
    }
  }
}

async function submit() {
  if (busy.value) return

  if (!window.confirm(
    'Confirm this administrative operation?'
  )) return

  busy.value = true
  error.value = ''
  success.value = ''

  try {
    const id = props.record?.id
    let response

    if (action.value === 'archive-promotion') {

      response = await completion.archivePromotion(id, {
        reason: reason.value,
      })

    } else if (action.value === 'complete-return') {

      response = await completion.completeReturn(id, {
        reason: reason.value,
      })

    } else if (action.value.startsWith('promotion-')) {
      const payload = {
        ...promotion.value,
        usage_limit: promotion.value.usage_limit || null,
        expires_at: promotion.value.expires_at || null,
        reason: reason.value,
      }

      response = action.value === 'promotion-create'
        ? await operations.createPromotion(payload)
        : await operations.updatePromotion(id, payload)

    } else if (action.value === 'cancel-order') {
      response = await completion.cancelOrder(id, {
        reason: reason.value,
      })

    } else if (action.value === 'refund') {
      response = await operations.requestRefund(id, {
        reason: reason.value,
      })

    } else if (action.value === 'create-return') {
      const items = Object.entries(quantities.value)
        .filter(([, quantity]) => Number(quantity) > 0)
        .map(([itemId, quantity]) => ({
          order_item_id: Number(itemId),
          quantity: Number(quantity),
        }))

      if (!items.length) {
        throw new Error('Select at least one return item.')
      }

      response = await completion.createReturn(id, {
        reason: reason.value,
        items,
      })

    } else if (action.value === 'receive-return') {
      response = await completion.receiveReturn(id, {
        reason: reason.value,
        all_items_received: received.value,
      })

    } else if (action.value.startsWith('review-')) {
      response = await completion.moderateReview(id, {
        status: action.value.replace('review-', ''),
        moderation_version: props.record.moderation_version,
        reason: reason.value,
      })

    } else {
      throw new Error('Unsupported operation.')
    }

    success.value =
      response?.data?.message ||
      'Administrative record updated.'

    action.value = ''

    emit('updated', id)

  } catch (exception) {
    error.value =
      exception.message || 'Unable to complete operation.'

  } finally {
    busy.value = false
  }
}

onMounted(loadCapabilities)
</script>

<template>
  <section class="cc-panel">

    <div v-if="error" class="cm-error">
      {{ error }}
    </div>

    <p v-if="success" role="status">
      {{ success }}
    </p>

    <div class="cm-actions cc-buttons">
      <button
        v-if="module === 'promotions'
          && record
          && allowed.archive
          && Number(record.is_active)"
        class="cm-button cc-danger"
        @click="start('archive-promotion')"
      >
        Archive Promotion
      </button>

      <button
        v-if="module === 'returns'
          && record?.status === 'received'
          && allowed.complete"
        class="cm-button cm-primary"
        @click="start('complete-return')"
      >
        Complete Return
      </button>


      <button
        v-if="module === 'promotions'
          && !record && allowed.create"
        class="cm-button cm-primary"
        @click="start('promotion-create')"
      >
        Create Promotion
      </button>

      <button
        v-if="module === 'promotions'
          && record && allowed.update
          && !Number(record.is_active)"
        class="cm-button"
        @click="start('promotion-edit')"
      >
        Edit Promotion
      </button>

      <template v-if="module === 'orders' && record">

        <button
          v-if="orderAllowed.cancel
            && record.status === 'pending'
            && record.payment_status === 'unpaid'"
          class="cm-button"
          @click="start('cancel-order')"
        >
          Request Cancellation
        </button>

        <button
          v-if="refundAllowed.process
            && record.payment_status === 'paid'
            && !['cancelled', 'refunded'].includes(record.status)"
          class="cm-button"
          @click="start('refund')"
        >
          Request Full Refund
        </button>

        <button
          v-if="returnAllowed.create
            && record.status === 'delivered'
            && record.payment_status === 'paid'"
          class="cm-button"
          @click="start('create-return')"
        >
          Create Return
        </button>

      </template>

      <button
        v-if="module === 'returns'
          && record?.status === 'approved'
          && allowed.receive"
        class="cm-button cm-primary"
        @click="start('receive-return')"
      >
        Receive Returned Items
      </button>

      <template v-if="module === 'reviews'
        && record
        && record.moderation_status !== 'removed'">

        <button
          v-if="allowed.moderate
            && record.moderation_status !== 'hidden'"
          class="cm-button"
          @click="start('review-hidden')"
        >
          Hide Review
        </button>

        <button
          v-if="allowed.moderate
            && record.moderation_status === 'hidden'"
          class="cm-button"
          @click="start('review-published')"
        >
          Publish Review
        </button>

        <button
          v-if="allowed.remove"
          class="cm-button cc-danger"
          @click="start('review-removed')"
        >
          Remove Review
        </button>

      </template>

    </div>

    <form
      v-if="action"
      class="cc-form"
      @submit.prevent="submit"
    >

      <h3>
        {{ action.replaceAll('-', ' ').toUpperCase() }}
      </h3>

      <template v-if="action.startsWith('promotion-')">

        <label>
          Coupon Code
          <input
            v-model="promotion.code"
            maxlength="100"
            required
          />
        </label>

        <label>
          Discount Type
          <select v-model="promotion.type">
            <option value="percent">Percentage</option>
            <option value="fixed">Fixed Amount</option>
          </select>
        </label>

        <label>
          Discount Value
          <input
            v-model="promotion.value"
            type="number"
            min="0.01"
            :max="promotion.type === 'percent'
              ? 100 : 99999999.99"
            step="0.01"
            required
          />
        </label>

        <label>
          Minimum Order Value
          <input
            v-model="promotion.min_subtotal"
            type="number"
            min="0"
            step="0.01"
          />
        </label>

        <label>
          Usage Limit
          <input
            v-model="promotion.usage_limit"
            type="number"
            min="1"
            step="1"
          />
        </label>

        <label>
          Expiry Date
          <input
            v-model="promotion.expires_at"
            type="datetime-local"
          />
        </label>

        <p class="cc-notice">
          Coupon redemption remains subject to checkout
          integration and activation safeguards.
        </p>

      </template>

      <template v-if="action === 'create-return'">

        <label
          v-for="item in record.items || []"
          :key="item.id"
        >
          {{ item.name }} —
          Purchased: {{ item.quantity }}

          <input
            v-model.number="quantities[item.id]"
            type="number"
            min="0"
            :max="item.quantity"
            step="1"
          />
        </label>

      </template>

      <label
        v-if="action === 'receive-return'"
        class="cc-checkbox"
      >
        <input
          v-model="received"
          type="checkbox"
          required
        />

        I confirm all items in this return have been
        physically received.
      </label>

      <p v-if="action === 'refund'" class="cc-notice">
        This registers a full refund request.
        It does not transfer money.
      </p>

      <p v-if="action === 'cancel-order'" class="cc-notice">
        This registers a cancellation request.
        It does not cancel the order or restore stock.
      </p>

      <p
        v-if="action.startsWith('review-')"
        class="cc-notice"
      >
        This changes the administrative moderation status.
        Hidden and removed reviews are excluded from the public catalogue.
      </p>

      <label>
        Administrative Reason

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
          type="submit"
          :disabled="busy"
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

  </section>
</template>

<style scoped>
.cc-panel {
  margin: 16px 0;
}

.cc-buttons {
  flex-wrap: wrap;
}

.cc-form {
  display: grid;
  gap: 16px;
  padding: 22px;
  margin-top: 16px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #fff;
}

.cc-form h3 {
  font-size: 14px;
  margin: 0;
}

.cc-form label {
  display: grid;
  gap: 8px;
  font-size: 13px;
  font-weight: 600;
}

.cc-form input:not([type="checkbox"]),
.cc-form textarea,
.cc-form select {
  padding: 11px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  font: inherit;
  color: #0f172a;
  background: #fff;
}

.cc-form .cc-checkbox {
  display: flex;
  align-items: center;
}

.cc-notice {
  padding: 12px;
  background: #f8fafc;
  color: #475569;
  font-size: 13px;
  line-height: 1.6;
}

.cc-danger {
  color: #b91c1c;
  border-color: #fecaca;
}
</style>
