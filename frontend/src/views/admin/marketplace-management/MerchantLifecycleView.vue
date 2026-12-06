<script setup>
import {
  ref,
  computed,
  watch,
  onBeforeUnmount,
} from 'vue'

import {
  useRoute,
  useRouter,
} from 'vue-router'

import {
  ArrowLeft,
  RefreshCw,
  ShieldAlert,
  ShieldCheck,
  History,
  AlertTriangle,
} from 'lucide-vue-next'

import lifecycleApi from
  '@/services/marketplace-management/merchantLifecycleApi'

import
  '@/components/admin/marketplace-management/merchant-management.css'

const route = useRoute()
const router = useRouter()

const merchantId = computed(() =>
  Number(route.params.id)
)

const lifecycle = ref(null)
const history = ref([])
const pagination = ref({})

const loading = ref(false)
const submitting = ref(false)
const error = ref('')
const success = ref('')

const operation = ref('')
const reason = ref('')
const confirmed = ref(false)

let generation = 0
let disposed = false

const capabilities = computed(() =>
  lifecycle.value?.capabilities || {}
)

const validDecision = computed(() => {
  const permitted =
    operation.value === 'suspend'
      ? capabilities.value.can_suspend
      : operation.value === 'reactivate'
        ? capabilities.value.can_reactivate
        : false

  return permitted === true &&
    reason.value.trim().length >= 10 &&
    reason.value.trim().length <= 2000 &&
    confirmed.value &&
    !loading.value &&
    !submitting.value
})

function unwrap(response) {
  const payload = response?.success === true
    ? response
    : response?.data

  if (payload?.success !== true || payload.data == null) {
    throw new Error('Invalid lifecycle API response.')
  }

  return payload.data
}

function label(value) {
  if (!value) return 'Not initialised'

  return String(value)
    .replace(/_/g, ' ')
    .replace(/^./, character => character.toUpperCase())
}

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? '—'
    : date.toLocaleString('en-GB')
}

function back() {
  router.push({
    name: 'admin.marketplace.merchants.show',
    params: {
      id: merchantId.value,
    },
  })
}

function cancelDecision() {
  operation.value = ''
  reason.value = ''
  confirmed.value = false
}

async function load(page = 1) {
  const current = ++generation
  const id = merchantId.value

  loading.value = true
  error.value = ''

  cancelDecision()

  lifecycle.value = null
  history.value = []
  pagination.value = {}

  try {
    const responses = await Promise.all([
      lifecycleApi.details(id),
      lifecycleApi.history(id, page),
    ])

    const [details, records] = responses.map(unwrap)

    if (disposed || current !== generation) return

    if (Number(details.merchant_id) !== id) {
      throw new Error('Merchant identifier mismatch.')
    }

    lifecycle.value = details
    history.value = records.history || []
    pagination.value = records.pagination || {}

  } catch (exception) {
    if (disposed || current !== generation) return

    error.value =
      exception?.response?.data?.message ||
      exception?.message ||
      'Unable to retrieve merchant lifecycle information.'

  } finally {
    if (!disposed && current === generation) {
      loading.value = false
    }
  }
}

function beginDecision(value) {
  if (loading.value || submitting.value) return

  if (
    value === 'suspend' &&
    capabilities.value.can_suspend !== true
  ) return

  if (
    value === 'reactivate' &&
    capabilities.value.can_reactivate !== true
  ) return

  if (!['suspend', 'reactivate'].includes(value)) return

  cancelDecision()

  operation.value = value
  error.value = ''
  success.value = ''
}

async function submitDecision() {
  if (!validDecision.value) return

  const current = generation
  const id = merchantId.value
  const action = operation.value

  submitting.value = true
  error.value = ''
  success.value = ''

  try {
    unwrap(
      await lifecycleApi.transition(
        id,
        action,
        {
          status_version: lifecycle.value.status_version,
          reason: reason.value.trim(),
        }
      )
    )

    if (disposed || current !== generation) return

    success.value = action === 'suspend'
      ? 'Merchant status changed to suspended.'
      : 'Merchant status changed to active.'

    cancelDecision()

    await load()

  } catch (exception) {
    if (disposed || current !== generation) return

    const message =
      exception?.response?.data?.message ||
      exception?.message ||
      'Unable to update merchant status.'

    if (
      exception?.response?.status === 409 ||
      exception?.status === 409
    ) {
      cancelDecision()
      await load()
    }

    error.value = message

  } finally {
    submitting.value = false
  }
}

watch(
  merchantId,
  () => {
    success.value = ''
    load()
  },
  { immediate: true }
)

onBeforeUnmount(() => {
  disposed = true
  generation++
})
</script>

<template>
  <main class="merchant-page">

    <header class="mm-header">
      <div>
        <div class="mm-eyebrow">
          IVISION MERCHANT GOVERNANCE
        </div>

        <h1>Merchant Lifecycle Management</h1>

        <p>
          Manage merchant operational status,
          administrative decisions and lifecycle history.
        </p>
      </div>

      <div class="mm-actions">
        <button
          class="mm-button"
          :disabled="submitting"
          @click="back"
        >
          <ArrowLeft :size="15" />
          Merchant Details
        </button>

        <button
          class="mm-button"
          :disabled="loading || submitting"
          @click="load()"
        >
          <RefreshCw :size="15" />
          Refresh
        </button>
      </div>
    </header>

    <div v-if="error" class="mm-error">
      {{ error }}
    </div>

    <div v-if="success" class="lifecycle-success">
      {{ success }}
    </div>

    <div v-if="loading" class="mm-card mm-empty">
      Loading merchant lifecycle information...
    </div>

    <template v-else-if="lifecycle">

      <div
        v-if="!lifecycle.lifecycle_enabled"
        class="mm-notice lifecycle-notice"
      >
        <AlertTriangle :size="22" />

        <div>
          <strong>Lifecycle operations disabled</strong>

          <p>
            Merchant suspension and reactivation
            are unavailable until operational
            access enforcement has been integrated
            and verified.
          </p>
        </div>
      </div>

      <div class="lifecycle-grid">

        <section class="mm-card">
          <ShieldCheck :size="24" />

          <h2>Merchant Status</h2>

          <strong
            class="lifecycle-status"
            :class="lifecycle.merchant_status"
          >
            {{ label(lifecycle.merchant_status) }}
          </strong>

          <p>Independent merchant operational status.</p>
        </section>

        <section class="mm-card">
          <h2>Storefront Status</h2>

          <strong class="lifecycle-status">
            {{ label(lifecycle.storefront_status) }}
          </strong>

          <p>Existing storefront approval status.</p>
        </section>

        <section class="mm-card">
          <h2>Verification Status</h2>

          <strong class="lifecycle-status">
            {{ label(lifecycle.verification_status) }}
          </strong>

          <p>Independent merchant verification status.</p>
        </section>

      </div>

      <section class="mm-card">
        <h2>Lifecycle Information</h2>

        <div class="mm-data-row">
          <span>Merchant ID</span>
          <strong>{{ lifecycle.merchant_id }}</strong>
        </div>

        <div class="mm-data-row">
          <span>Status Version</span>
          <strong>{{ lifecycle.status_version ?? '—' }}</strong>
        </div>

        <div class="mm-data-row">
          <span>Last Suspended</span>

          <strong>
            {{ formatDate(lifecycle.suspended_at) }}
          </strong>
        </div>

        <div class="mm-data-row">
          <span>Last Reactivated</span>

          <strong>
            {{ formatDate(lifecycle.reactivated_at) }}
          </strong>
        </div>

        <div class="mm-actions" style="margin-top: 20px;">

          <button
            v-if="capabilities.can_suspend"
            class="mm-button suspend-button"
            :disabled="submitting"
            @click="beginDecision('suspend')"
          >
            <ShieldAlert :size="16" />
            Suspend Merchant
          </button>

          <button
            v-if="capabilities.can_reactivate"
            class="mm-button reactivate-button"
            :disabled="submitting"
            @click="beginDecision('reactivate')"
          >
            <ShieldCheck :size="16" />
            Reactivate Merchant
          </button>

        </div>
      </section>

      <section v-if="operation" class="mm-card">

        <h2>
          {{
            operation === 'suspend'
              ? 'Confirm Merchant Suspension'
              : 'Confirm Merchant Reactivation'
          }}
        </h2>

        <p>
          This decision will be recorded in
          the merchant status history and audit logs.
        </p>

        <form @submit.prevent="submitDecision">

          <div class="mm-field">
            <label for="lifecycle-reason">
              Administrative Reason
            </label>

            <textarea
              id="lifecycle-reason"
              v-model="reason"
              rows="5"
              minlength="10"
              maxlength="2000"
              required
              :disabled="submitting"
              placeholder="Provide the reason for this decision..."
            />

            <small>
              {{ reason.length }} / 2000 characters
            </small>
          </div>

          <label class="lifecycle-confirmation">
            <input
              v-model="confirmed"
              type="checkbox"
              :disabled="submitting"
            />

            I confirm this administrative decision.
          </label>

          <div class="mm-actions">
            <button
              type="button"
              class="mm-button"
              :disabled="submitting"
              @click="cancelDecision"
            >
              Cancel
            </button>

            <button
              type="submit"
              class="mm-button"
              :class="
                operation === 'suspend'
                  ? 'suspend-button'
                  : 'reactivate-button'
              "
              :disabled="!validDecision"
            >
              {{
                submitting
                  ? 'Processing...'
                  : 'Confirm Decision'
              }}
            </button>
          </div>

        </form>

      </section>

      <section class="mm-card">

        <header class="mm-header">
          <div>
            <h2>Merchant Status History</h2>

            <p>
              Recorded administrative lifecycle decisions.
            </p>
          </div>

          <History :size="22" />
        </header>

        <div v-if="!history.length" class="mm-empty">
          No merchant lifecycle decisions recorded.
        </div>

        <div v-else class="mm-table-wrap">

          <table class="mm-table">
            <thead>
              <tr>
                <th>Previous Status</th>
                <th>New Status</th>
                <th>Administrator</th>
                <th>Version</th>
                <th>Date</th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="record in history"
                :key="record.id"
              >
                <td>{{ label(record.previous_status) }}</td>
                <td>{{ label(record.new_status) }}</td>

                <td>
                  {{ record.administrator_name || '—' }}
                </td>

                <td>{{ record.status_version }}</td>

                <td>{{ formatDate(record.created_at) }}</td>
              </tr>
            </tbody>
          </table>

        </div>

        <div
          v-if="pagination.last_page > 1"
          class="mm-pagination"
        >
          <p>
            Page {{ pagination.current_page }}
            of {{ pagination.last_page }}
          </p>

          <div class="mm-actions">
            <button
              class="mm-button"
              :disabled="
                submitting ||
                pagination.current_page <= 1
              "
              @click="load(pagination.current_page - 1)"
            >
              Previous
            </button>

            <button
              class="mm-button"
              :disabled="
                submitting ||
                pagination.current_page >= pagination.last_page
              "
              @click="load(pagination.current_page + 1)"
            >
              Next
            </button>
          </div>
        </div>

      </section>

    </template>

  </main>
</template>

<style scoped>
.lifecycle-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18px;
}

.lifecycle-status {
  display: block;
  font-size: 25px;
  margin: 15px 0;
  color: #334155;
}

.lifecycle-status.active {
  color: #047857;
}

.lifecycle-status.suspended {
  color: #b91c1c;
}

.lifecycle-notice {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.lifecycle-success {
  background: #ecfdf5;
  color: #047857;
  padding: 14px;
  border: 1px solid #a7f3d0;
  border-radius: 8px;
}

.lifecycle-confirmation {
  display: flex;
  gap: 10px;
  align-items: center;
  margin: 20px 0;
  font-size: 13px;
}

.merchant-page .suspend-button {
  background: #b91c1c;
  color: #ffffff;
  border-color: #b91c1c;
}

.merchant-page .reactivate-button {
  background: #047857;
  color: #ffffff;
  border-color: #047857;
}

textarea {
  box-sizing: border-box;
  width: 100%;
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  font: inherit;
  resize: vertical;
}

@media (max-width: 850px) {
  .lifecycle-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
