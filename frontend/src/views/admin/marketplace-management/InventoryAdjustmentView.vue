<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import {
  ArrowLeft,
  Search,
  Save,
  ShieldCheck,
} from 'lucide-vue-next'

import { inventoryManagementApi } from
  '@/services/marketplace-management/inventoryManagementApi'

import { inventoryAdjustmentApi } from
  '@/services/marketplace-management/inventoryAdjustmentApi'

import '@/components/admin/marketplace-management/catalogue-directory.css'

const route = useRoute()
const router = useRouter()

const variantId = ref(route.query.variant_id || '')
const record = ref(null)
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const success = ref('')
const requestId = ref(null)

const capabilities = ref({
  adjustments_enabled: false,
  can_adjust: false,
})

const adjustmentTypes = [
  { value: 'stock_received', label: 'Stock Received', direction: 'increase' },
  { value: 'stock_correction', label: 'Stock Correction' },
  { value: 'damaged_goods', label: 'Damaged Goods', direction: 'decrease' },
  { value: 'lost_stock', label: 'Lost Stock', direction: 'decrease' },
  { value: 'returned_stock', label: 'Returned Stock', direction: 'increase' },
  { value: 'opening_stock', label: 'Opening Stock', direction: 'increase' },
  { value: 'manual_adjustment', label: 'Manual Adjustment' },
]

const form = reactive({
  type: 'stock_received',
  direction: 'increase',
  quantity: 1,
  reason: '',
})

const fixedDirection = computed(() =>
  adjustmentTypes.find(item =>
    item.value === form.type
  )?.direction
)

watch(() => form.type, () => {
  if (fixedDirection.value) {
    form.direction = fixedDirection.value
  }
})

watch(form, () => {
  requestId.value = null
}, { deep: true })

const currentStock = computed(() =>
  Number(record.value?.stock ?? 0)
)

const quantityChange = computed(() => {
  const quantity = Number(form.quantity || 0)

  return form.direction === 'increase'
    ? quantity
    : -quantity
})

const projectedStock = computed(() =>
  currentStock.value + quantityChange.value
)

const canSubmit = computed(() =>
  capabilities.value.can_adjust &&
  record.value &&
  Number.isInteger(Number(form.quantity)) &&
  Number(form.quantity) > 0 &&
  Number(form.quantity) <= 1000000 &&
  projectedStock.value >= 0 &&
  projectedStock.value <= 4294967295 &&
  form.reason.trim().length >= 10 &&
  !saving.value &&
  !loading.value
)

function unwrap(response) {
  const body = response?.success === true
    ? response
    : response?.data

  if (body?.success !== true) {
    throw new Error(body?.message || 'Invalid API response.')
  }

  return body.data
}

function message(exception) {
  return Object.values(
    exception?.response?.data?.errors || {}
  ).flat()[0]
    || exception?.response?.data?.message
    || exception.message
}

async function loadRecord() {
  if (saving.value) return

  error.value = ''
  success.value = ''
  record.value = null
  requestId.value = null

  const id = Number(variantId.value)

  if (!Number.isSafeInteger(id) || id < 1) {
    error.value = 'Enter a valid variant ID.'
    return
  }

  loading.value = true

  try {
    record.value = unwrap(
      await inventoryManagementApi.details(id)
    )
  } catch (exception) {
    error.value = message(exception)
  } finally {
    loading.value = false
  }
}

async function submit() {
  if (!canSubmit.value) return

  if (!window.confirm(
    `Confirm stock adjustment from ${currentStock.value} to ${projectedStock.value} units?`
  )) return

  saving.value = true
  error.value = ''
  success.value = ''

  try {
    if (!requestId.value) {
      requestId.value = crypto.randomUUID()
    }

    const result = unwrap(
      await inventoryAdjustmentApi.adjust({
        product_variant_id: record.value.id,
        type: form.type,
        direction: form.direction,
        quantity: Number(form.quantity),
        expected_stock: currentStock.value,
        reason: form.reason.trim(),
        request_id: requestId.value,
      })
    )

    success.value = result.duplicate_request
      ? 'This stock adjustment was already recorded.'
      : 'Stock adjustment recorded successfully.'

    record.value = null
    requestId.value = null
    form.reason = ''

    try {
      record.value = unwrap(
        await inventoryManagementApi.details(
          Number(variantId.value)
        )
      )
    } catch {
      error.value =
        'Adjustment recorded, but the inventory refresh failed. Reload before making another adjustment.'
    }

  } catch (exception) {
    error.value = message(exception)
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  try {
    capabilities.value = unwrap(
      await inventoryAdjustmentApi.capabilities()
    )

    if (variantId.value) {
      await loadRecord()
    }
  } catch (exception) {
    error.value = message(exception)
  }
})
</script>

<template>
  <section class="cd-page">

    <header class="cd-header">
      <div>
        <div class="cd-eyebrow">
          IVISION INVENTORY MANAGEMENT
        </div>

        <h1>Stock Adjustments</h1>

        <p>
          Record controlled inventory increases and
          reductions with full administrative accountability.
        </p>
      </div>

      <button
        class="cd-button"
        :disabled="saving"
        @click="router.push('/admin/marketplace/inventory')"
      >
        <ArrowLeft :size="15" />
        Back to Inventory
      </button>
    </header>

    <div v-if="error" class="cd-error" role="alert">
      {{ error }}
    </div>

    <div v-if="success" class="cd-notice" role="status">
      {{ success }}
    </div>

    <div
      v-if="!capabilities.adjustments_enabled"
      class="cd-notice"
    >
      <ShieldCheck :size="18" />

      Stock adjustments are currently disabled pending
      inventory integration and security verification.
    </div>

    <div
      v-else-if="!capabilities.can_adjust"
      class="cd-notice"
    >
      You do not have permission to adjust stock.
    </div>

    <article class="cd-card">

      <h2>Select Inventory Record</h2>

      <form
        class="cd-toolbar"
        @submit.prevent="loadRecord"
      >
        <input
          v-model="variantId"
          type="number"
          min="1"
          placeholder="Enter variant ID"
          aria-label="Variant ID"
          :disabled="loading || saving"
          required
        />

        <button
          class="cd-button"
          :disabled="loading || saving"
        >
          <Search :size="15" />
          Find Inventory
        </button>
      </form>

      <dl v-if="record" class="cd-details">

        <div>
          <dt>Product</dt>
          <dd>{{ record.product_name }}</dd>
        </div>

        <div>
          <dt>SKU</dt>
          <dd>{{ record.sku }}</dd>
        </div>

        <div>
          <dt>Storefront</dt>
          <dd>{{ record.storefront_name || 'Unassigned' }}</dd>
        </div>

        <div>
          <dt>Current Stock</dt>
          <dd>{{ record.stock }}</dd>
        </div>

      </dl>

    </article>

    <template v-if="record">

      <div class="cd-stats">

        <article class="cd-card">
          <div class="cd-stat-label">Current Stock</div>
          <div class="cd-stat-value">{{ currentStock }}</div>
        </article>

        <article class="cd-card">
          <div class="cd-stat-label">Quantity Change</div>
          <div class="cd-stat-value">
            {{ quantityChange > 0 ? '+' : '' }}{{ quantityChange }}
          </div>
        </article>

        <article class="cd-card">
          <div class="cd-stat-label">Projected Stock</div>
          <div class="cd-stat-value">{{ projectedStock }}</div>
        </article>

      </div>

      <form class="cd-card" @submit.prevent="submit">

        <h2>Adjustment Information</h2>

        <fieldset
          :disabled="!capabilities.can_adjust || saving"
          style="border: 0; padding: 0; margin: 0"
        >

          <div class="cd-form">

            <label class="cd-field">
              Adjustment Type

              <select v-model="form.type">
                <option
                  v-for="item in adjustmentTypes"
                  :key="item.value"
                  :value="item.value"
                >
                  {{ item.label }}
                </option>
              </select>
            </label>

            <label class="cd-field">
              Direction

              <select
                v-model="form.direction"
                :disabled="Boolean(fixedDirection)"
              >
                <option value="increase">Increase Stock</option>
                <option value="decrease">Decrease Stock</option>
              </select>
            </label>

            <label class="cd-field">
              Quantity

              <input
                v-model.number="form.quantity"
                type="number"
                min="1"
                max="1000000"
                required
              />
            </label>

          </div>

          <label
            class="cd-field"
            style="margin: 20px 0"
          >
            Adjustment Reason

            <textarea
              v-model="form.reason"
              minlength="10"
              maxlength="2000"
              rows="4"
              placeholder="Explain why this stock adjustment is required..."
              required
              style="padding: 12px; border: 1px solid #cbd5e1; border-radius: 7px; resize: vertical; font: inherit"
            />
          </label>

          <div
            v-if="projectedStock < 0"
            class="cd-error"
          >
            The adjustment cannot result in negative stock.
          </div>

          <div class="cd-notice">
            This adjustment will create a permanent
            inventory movement record associated with
            your administrator account.
          </div>

          <div
            class="cd-actions"
            style="margin-top: 20px"
          >
            <button
              class="cd-button cd-primary"
              :disabled="!canSubmit"
            >
              <Save :size="15" />

              {{ saving
                ? 'Recording Adjustment...'
                : 'Confirm Stock Adjustment'
              }}
            </button>
          </div>

        </fieldset>

      </form>

    </template>

  </section>
</template>
