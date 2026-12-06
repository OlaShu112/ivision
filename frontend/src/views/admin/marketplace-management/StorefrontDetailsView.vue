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
  Store,
  User,
  Package,
  ShoppingBag,
  CreditCard,
  Globe,
  CalendarDays,
  ShieldCheck,
  ShieldAlert,
  CheckCircle,
  XCircle,
  RefreshCw,
  Pencil,
  AlertCircle,
  Layers,
} from 'lucide-vue-next'

import marketplaceApi from '@/services/marketplace-management/marketplaceApi'

import MarketplaceStatCard from '@/components/admin/marketplace-management/MarketplaceStatCard.vue'

import MarketplaceLoadingState from '@/components/admin/marketplace-management/MarketplaceLoadingState.vue'

import StorefrontStatusBadge from '@/components/admin/marketplace-management/StorefrontStatusBadge.vue'

import StorefrontStatusDialog from '@/components/admin/marketplace-management/StorefrontStatusDialog.vue'

import StorefrontActivityTimeline from '@/components/admin/marketplace-management/StorefrontActivityTimeline.vue'

const route = useRoute()
const router = useRouter()

const details = ref(null)
const loading = ref(true)
const error = ref('')
const successMessage = ref('')

const dialogOpen = ref(false)
const selectedOperation = ref('')
const submitting = ref(false)
const operationError = ref('')
const activityRefreshKey = ref(0)

let disposed = false
let requestVersion = 0

const storefront = computed(() =>
  details.value?.storefront || null
)

const statistics = computed(() =>
  details.value?.statistics || {}
)

const paymentAccount = computed(() =>
  details.value?.payment_account || null
)

const subscription = computed(() =>
  details.value?.subscription || null
)

const domains = computed(() =>
  details.value?.domains || []
)

const isMain = computed(() =>
  Number(storefront.value?.is_main) === 1
)

const cards = computed(() => [
  {
    title: 'Total Products',
    value: statistics.value.products,
    description: 'Registered catalogue products',
    icon: Package,
  },

  {
    title: 'Active Products',
    value: statistics.value.active_products,
    description: 'Products marked active',
    icon: CheckCircle,
  },

  {
    title: 'Total Orders',
    value: statistics.value.orders,
    description: 'Recorded storefront orders',
    icon: ShoppingBag,
  },

  {
    title: 'Paid Orders',
    value: statistics.value.paid_orders,
    description: 'Orders recorded as paid',
    icon: CreditCard,
  },
])

const operations = computed(() => {
  if (!storefront.value) return []

  switch (storefront.value.status) {

    case 'pending':
      return [
        {
          key: 'approve',
          label: 'Approve Storefront',
          icon: CheckCircle,
          tone: 'success',
        },

        ...(!isMain.value ? [{
          key: 'reject',
          label: 'Reject Application',
          icon: XCircle,
          tone: 'danger',
        }] : []),
      ]

    case 'active':
      return isMain.value ? [] : [
        {
          key: 'suspend',
          label: 'Suspend Storefront',
          icon: ShieldAlert,
          tone: 'danger',
        },
      ]

    case 'suspended':
      return [
        {
          key: 'reactivate',
          label: 'Reactivate Storefront',
          icon: RefreshCw,
          tone: 'success',
        },
      ]

    default:
      return []
  }
})

function unwrap(response) {
  const payload =
    response?.success === true
      ? response
      : response?.data

  if (
    payload?.success !== true ||
    payload.data == null
  ) {
    throw new Error(
      payload?.message ||
      'Invalid Marketplace response.'
    )
  }

  return payload.data
}

function message(exception) {
  return (
    exception?.response?.data?.message ||
    exception?.data?.message ||
    exception?.message ||
    'Unable to complete the requested operation.'
  )
}

function formatDate(value) {
  if (!value) return '—'

  const raw = String(value)

  const date = new Date(
    /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(raw)
      ? raw.replace(' ', 'T') + 'Z'
      : raw
  )

  if (Number.isNaN(date.getTime())) {
    return '—'
  }

  return new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(date)
}

function formatLabel(value) {
  if (!value) return '—'

  const text = String(value)
    .replace(/[_-]/g, ' ')

  return text.charAt(0).toUpperCase() +
    text.slice(1)
}

function yesNo(value) {
  if (value === null || value === undefined) {
    return 'Unknown'
  }

  return value === true || Number(value) === 1
    ? 'Yes'
    : 'No'
}

function initials(name) {
  return String(name || 'Store')
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map(word => word.charAt(0))
    .join('')
    .toUpperCase()
}

function returnToDirectory() {
  router.push({
    name: 'admin.marketplace.storefronts.index',
  })
}

function editStorefront() {
  if (!storefront.value) return

  router.push({
    name: 'admin.marketplace.storefronts.edit',
    params: {
      id: storefront.value.id,
    },
  })
}

async function loadDetails() {
  if (disposed) return

  const request = ++requestVersion

  loading.value = true
  error.value = ''
  details.value = null

  try {
    const id = Number(route.params.id)

    if (!Number.isSafeInteger(id) || id < 1) {
      throw new Error('Invalid storefront ID.')
    }

    const response =
      await marketplaceApi.storefrontDetails(id)

    if (
      disposed ||
      request !== requestVersion
    ) {
      return
    }

    const result = unwrap(response)

    if (
      !result.storefront ||
      Number(result.storefront.id) !== id
    ) {
      throw new Error(
        'Invalid storefront details response.'
      )
    }

    details.value = result

  } catch (exception) {

    if (
      disposed ||
      request !== requestVersion
    ) {
      return
    }

    details.value = null
    error.value = message(exception)

  } finally {

    if (
      !disposed &&
      request === requestVersion
    ) {
      loading.value = false
    }
  }
}

function openOperation(operation) {
  if (
    submitting.value ||
    loading.value ||
    !operations.value.some(
      item => item.key === operation
    )
  ) {
    return
  }

  selectedOperation.value = operation
  operationError.value = ''
  successMessage.value = ''
  dialogOpen.value = true
}

function closeOperation() {
  if (submitting.value) return

  dialogOpen.value = false
  selectedOperation.value = ''
  operationError.value = ''
}

async function executeOperation({ operation, data }) {
  if (
    submitting.value ||
    !storefront.value ||
    operation !== selectedOperation.value ||
    disposed
  ) {
    return
  }

  const id = storefront.value.id
  const request = requestVersion

  submitting.value = true
  operationError.value = ''
  successMessage.value = ''

  try {
    const response =
      await marketplaceApi.changeStorefrontStatus(
        id,
        operation,
        data
      )

    if (
      disposed ||
      request !== requestVersion
    ) {
      return
    }

    const result = unwrap(response)

    if (Number(result.id) !== Number(id)) {
      throw new Error(
        'Unable to verify the updated storefront. Refresh before retrying.'
      )
    }

    dialogOpen.value = false
    selectedOperation.value = ''

    successMessage.value =
      'Storefront status updated successfully.'

    activityRefreshKey.value++

    await loadDetails()

  } catch (exception) {

    if (
      disposed ||
      request !== requestVersion
    ) {
      return
    }

    const status =
      exception?.response?.status ||
      exception?.status

    if (Number(status) === 409) {

      dialogOpen.value = false
      selectedOperation.value = ''

      await loadDetails()

      if (!disposed && !error.value) {
        error.value =
          'The storefront was changed by another administrator. Refresh and review its current status before continuing.'
      }

      return
    }

    operationError.value = message(exception)

  } finally {

    if (!disposed) {
      submitting.value = false
    }
  }
}

watch(
  () => route.params.id,
  () => {
    dialogOpen.value = false
    selectedOperation.value = ''
    operationError.value = ''
    successMessage.value = ''
    loadDetails()
  },
  { immediate: true }
)

onBeforeUnmount(() => {
  disposed = true
  requestVersion++
})
</script>

<template>
  <main class="storefront-details">

    <button
      type="button"
      class="back-button"
      :disabled="submitting"
      @click="returnToDirectory"
    >
      <ArrowLeft :size="16" />
      Back to Storefront Management
    </button>

    <header class="page-header">

      <div>
        <div class="section-label">
          <Store :size="15" />
          IVISION MARKETPLACE
        </div>

        <h1>Storefront Details</h1>

        <p>
          Business profile, operational information
          and administrative governance.
        </p>
      </div>

      <div class="header-actions">

        <button
          type="button"
          class="button secondary"
          :disabled="loading || submitting"
          @click="loadDetails"
        >
          <RefreshCw :size="16" />
          Refresh
        </button>

        <button
          v-if="storefront && !error"
          type="button"
          class="button primary"
          :disabled="submitting"
          @click="editStorefront"
        >
          <Pencil :size="15" />
          Edit Storefront
        </button>

      </div>

    </header>

    <div
      v-if="successMessage"
      class="notice success-notice"
      role="status"
    >
      <CheckCircle :size="19" />
      {{ successMessage }}
    </div>

    <div
      v-if="error"
      class="notice error-notice"
      role="alert"
    >
      <AlertCircle :size="20" />

      <div>
        <strong>Storefront information notice</strong>
        <p>{{ error }}</p>
      </div>
    </div>

    <MarketplaceLoadingState
      v-if="loading"
      message="Loading storefront details..."
    />

    <template v-else-if="storefront">

      <!-- Storefront Profile -->

      <section class="profile-card">

        <div class="profile-identity">

          <div
            class="profile-avatar"
            :style="{
              borderColor:
                /^#[0-9a-fA-F]{6}$/.test(
                  storefront.accent || ''
                )
                  ? storefront.accent
                  : '#cbd5e1',
            }"
          >
            {{ initials(storefront.name) }}
          </div>

          <div class="profile-text">

            <div class="profile-title">

              <h2>{{ storefront.name }}</h2>

              <StorefrontStatusBadge
                :status="storefront.status"
              />

            </div>

            <p>
              {{
                storefront.tagline ||
                'No business tagline configured.'
              }}
            </p>

            <span class="muted">
              Storefront ID: #{{ storefront.id }}
              · {{ storefront.slug }}
            </span>

          </div>

        </div>

        <div
          v-if="isMain"
          class="main-store-notice"
        >
          <ShieldCheck :size="17" />
          Protected main IVISION storefront
        </div>

      </section>

      <!-- Catalogue and Order Statistics -->

      <section class="statistics-grid">

        <MarketplaceStatCard
          v-for="card in cards"
          :key="card.title"
          :title="card.title"
          :value="card.value ?? null"
          :description="card.description"
          :icon="card.icon"
          tone="neutral"
          :loading="false"
        />

      </section>

      <!-- Business Information -->

      <section class="information-grid">

        <article class="panel">

          <header class="panel-header">
            <Store :size="20" />
            <h3>Business Information</h3>
          </header>

          <dl class="information-list">

            <div>
              <dt>Storefront name</dt>
              <dd>{{ storefront.name }}</dd>
            </div>

            <div>
              <dt>Business category</dt>
              <dd>
                {{
                  storefront.business_category_name ||
                  'Uncategorised'
                }}
              </dd>
            </div>

            <div>
              <dt>Registered brand</dt>
              <dd>{{ storefront.brand_name || '—' }}</dd>
            </div>

            <div>
              <dt>Business type</dt>
              <dd>{{ formatLabel(storefront.type) }}</dd>
            </div>

            <div>
              <dt>Storefront slug</dt>
              <dd>{{ storefront.slug }}</dd>
            </div>

            <div>
              <dt>Brand accent</dt>
              <dd>{{ storefront.accent || '—' }}</dd>
            </div>

          </dl>

        </article>

        <article class="panel">

          <header class="panel-header">
            <User :size="20" />
            <h3>Business Ownership</h3>
          </header>

          <dl class="information-list">

            <div>
              <dt>Business owner</dt>
              <dd>{{ storefront.owner_name || '—' }}</dd>
            </div>

            <div>
              <dt>Email address</dt>
              <dd>{{ storefront.owner_email || '—' }}</dd>
            </div>

            <div>
              <dt>Owner account ID</dt>
              <dd>{{ storefront.user_id || '—' }}</dd>
            </div>

            <div>
              <dt>Registered</dt>
              <dd>{{ formatDate(storefront.created_at) }}</dd>
            </div>

            <div>
              <dt>Last updated</dt>
              <dd>{{ formatDate(storefront.updated_at) }}</dd>
            </div>

          </dl>

        </article>

        <!-- Payment Account -->

        <article class="panel">

          <header class="panel-header">
            <CreditCard :size="20" />
            <h3>Stripe Payment Account</h3>
          </header>

          <dl
            v-if="paymentAccount"
            class="information-list"
          >

            <div>
              <dt>Account status</dt>
              <dd>
                {{ formatLabel(paymentAccount.status) }}
              </dd>
            </div>

            <div>
              <dt>Currency</dt>
              <dd>
                {{
                  paymentAccount.currency
                    ?.toUpperCase() || '—'
                }}
              </dd>
            </div>

            <div>
              <dt>Charges enabled</dt>
              <dd>
                {{ yesNo(paymentAccount.charges_enabled) }}
              </dd>
            </div>

            <div>
              <dt>Payouts enabled</dt>
              <dd>
                {{ yesNo(paymentAccount.payouts_enabled) }}
              </dd>
            </div>

            <div>
              <dt>Details submitted</dt>
              <dd>
                {{ yesNo(paymentAccount.details_submitted) }}
              </dd>
            </div>

            <div>
              <dt>Onboarding date</dt>
              <dd>
                {{ formatDate(paymentAccount.onboarded_at) }}
              </dd>
            </div>

          </dl>

          <div v-else class="empty-panel">
            <CreditCard :size="27" />
            <p>No Stripe Connect account recorded.</p>
          </div>

          <p class="panel-note">
            Stripe account readiness does not independently
            confirm that storefront checkout is enabled.
          </p>

        </article>

        <!-- Subscription Information -->

        <article class="panel">

          <header class="panel-header">
            <Layers :size="20" />
            <h3>Latest Subscription Record</h3>
          </header>

          <dl
            v-if="subscription"
            class="information-list"
          >

            <div>
              <dt>Subscription status</dt>
              <dd>{{ formatLabel(subscription.status) }}</dd>
            </div>

            <div>
              <dt>Plan ID</dt>
              <dd>
                {{ subscription.subscription_plan_id || '—' }}
              </dd>
            </div>

            <div>
              <dt>Billing interval</dt>
              <dd>
                {{ formatLabel(subscription.billing_interval) }}
              </dd>
            </div>

            <div>
              <dt>Pricing currency</dt>
              <dd>
                {{
                  subscription.pricing_currency
                    ?.toUpperCase() || '—'
                }}
              </dd>
            </div>

            <div>
              <dt>Current period starts</dt>
              <dd>
                {{ formatDate(subscription.current_period_start) }}
              </dd>
            </div>

            <div>
              <dt>Current period ends</dt>
              <dd>
                {{ formatDate(subscription.current_period_end) }}
              </dd>
            </div>

            <div>
              <dt>Cancel at period end</dt>
              <dd>
                {{ yesNo(subscription.cancel_at_period_end) }}
              </dd>
            </div>

          </dl>

          <div v-else class="empty-panel">
            <Layers :size="27" />
            <p>No subscription record available.</p>
          </div>

        </article>

      </section>

      <!-- Registered Domains -->

      <section class="panel">

        <header class="panel-header">
          <Globe :size="20" />
          <h3>Storefront Domains</h3>
        </header>

        <div
          v-if="domains.length === 0"
          class="empty-panel"
        >
          <Globe :size="30" />
          <p>No registered custom domains.</p>
        </div>

        <div v-else class="table-wrapper">

          <table class="domain-table">

            <thead>
              <tr>
                <th>Domain</th>
                <th>Status</th>
                <th>SSL status</th>
                <th>Primary</th>
                <th>Verified</th>
                <th>SSL expiry</th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="domain in domains"
                :key="domain.id"
              >
                <td>
                  <strong>{{ domain.domain }}</strong>
                </td>

                <td>{{ formatLabel(domain.status) }}</td>

                <td>{{ formatLabel(domain.ssl_status) }}</td>

                <td>{{ yesNo(domain.is_primary) }}</td>

                <td>{{ formatDate(domain.verified_at) }}</td>

                <td>{{ formatDate(domain.ssl_expires_at) }}</td>
              </tr>
            </tbody>

          </table>

        </div>

      </section>

      <!-- Lifecycle Governance -->

      <section class="panel">

        <header class="panel-header">
          <ShieldCheck :size="21" />
          <h3>Lifecycle Governance</h3>
        </header>

        <dl class="information-list lifecycle-information">

          <div>
            <dt>Current status</dt>
            <dd>
              <StorefrontStatusBadge
                :status="storefront.status"
              />
            </dd>
          </div>

          <div>
            <dt>First approved</dt>
            <dd>{{ formatDate(storefront.approved_at) }}</dd>
          </div>

          <div>
            <dt>Last rejected</dt>
            <dd>{{ formatDate(storefront.rejected_at) }}</dd>
          </div>

          <div>
            <dt>Last suspended</dt>
            <dd>{{ formatDate(storefront.suspended_at) }}</dd>
          </div>

          <div>
            <dt>Status version</dt>
            <dd>{{ storefront.status_version }}</dd>
          </div>

        </dl>

        <div class="lifecycle-actions">

          <p>
            Administrative decisions are subject to
            permission checks, lifecycle validation
            and audit recording.
          </p>

          <div
            v-if="operations.length && !error"
            class="operation-buttons"
          >

            <button
              v-for="operation in operations"
              :key="operation.key"
              type="button"
              class="button"
              :class="operation.tone"
              :disabled="submitting"
              @click="openOperation(operation.key)"
            >
              <component
                :is="operation.icon"
                :size="16"
              />

              {{ operation.label }}
            </button>

          </div>

          <p v-else-if="isMain">
            The main IVISION storefront is protected
            from suspension and rejection.
          </p>

          <p v-else-if="storefront.status === 'rejected'">
            No further lifecycle operation is currently
            available for this rejected application.
          </p>

        </div>

      </section>

      <!-- Administrative Audit History -->

      <StorefrontActivityTimeline
        :key="storefront.id"
        :storefront-id="storefront.id"
        :refresh-key="activityRefreshKey"
      />

      <!-- Status Confirmation Dialog -->

      <StorefrontStatusDialog
        :open="dialogOpen"
        :storefront="storefront"
        :operation="selectedOperation"
        :submitting="submitting"
        :error="operationError"
        @close="closeOperation"
        @confirm="executeOperation"
      />

    </template>

  </main>
</template>

<style scoped>
.storefront-details {
  display: flex;
  flex-direction: column;
  gap: 22px;
  min-width: 0;
}

.back-button {
  display: inline-flex;
  align-items: center;
  align-self: flex-start;
  gap: 8px;
  padding: 0;
  border: 0;
  background: transparent;
  color: #475569;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 18px;
}

.section-label {
  display: flex;
  align-items: center;
  gap: 7px;
  margin-bottom: 10px;
  color: #64748b;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.2px;
}

.page-header h1 {
  margin: 0 0 8px;
  color: #172033;
  font-size: 25px;
  font-weight: 650;
}

.page-header p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.7;
}

.header-actions,
.operation-buttons {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
}

.button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 15px;
  border-radius: 7px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.primary {
  background: #172033;
  border: 1px solid #172033;
  color: #ffffff;
}

.secondary {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #334155;
}

.button.success {
  background: #047857;
  border: 1px solid #047857;
  color: #ffffff;
}

.button.danger {
  background: #ffffff;
  border: 1px solid #fecaca;
  color: #b91c1c;
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.profile-card,
.panel {
  min-width: 0;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #ffffff;
}

.profile-card {
  padding: 26px;
}

.profile-identity {
  display: flex;
  align-items: center;
  gap: 20px;
}

.profile-avatar {
  display: grid;
  place-items: center;
  width: 76px;
  height: 76px;
  flex-shrink: 0;
  border: 2px solid #cbd5e1;
  border-radius: 12px;
  background: #f1f5f9;
  color: #334155;
  font-size: 24px;
  font-weight: 700;
}

.profile-text {
  min-width: 0;
}

.profile-title {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
}

.profile-title h2 {
  margin: 0;
  color: #172033;
  font-size: 23px;
  overflow-wrap: anywhere;
}

.profile-text p {
  margin: 9px 0;
  color: #475569;
  font-size: 13px;
  overflow-wrap: anywhere;
}

.muted {
  color: #64748b;
  font-size: 11px;
  overflow-wrap: anywhere;
}

.main-store-notice {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 20px;
  padding: 12px;
  border: 1px solid #bae6fd;
  border-radius: 7px;
  background: #f0f9ff;
  color: #0369a1;
  font-size: 12px;
}

.statistics-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.information-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
}

.panel-header {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 20px;
  border-bottom: 1px solid #e2e8f0;
  color: #475569;
}

.panel-header h3 {
  margin: 0;
  color: #172033;
  font-size: 15px;
  font-weight: 600;
}

.information-list {
  margin: 0;
  padding: 5px 20px;
}

.information-list > div {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  padding: 14px 0;
  border-bottom: 1px solid #f1f5f9;
}

.information-list > div:last-child {
  border-bottom: 0;
}

.information-list dt {
  color: #64748b;
  font-size: 12px;
}

.information-list dd {
  margin: 0;
  color: #334155;
  font-size: 12px;
  font-weight: 600;
  text-align: right;
  overflow-wrap: anywhere;
}

.empty-panel {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 40px 20px;
  color: #64748b;
  font-size: 12px;
  text-align: center;
}

.empty-panel p {
  margin: 0;
}

.panel-note {
  padding: 12px 20px;
  margin: 0;
  border-top: 1px solid #e2e8f0;
  color: #64748b;
  font-size: 11px;
  line-height: 1.7;
}

.table-wrapper {
  overflow-x: auto;
}

.domain-table {
  width: 100%;
  min-width: 750px;
  border-collapse: collapse;
  text-align: left;
}

.domain-table th {
  padding: 13px 18px;
  background: #f8fafc;
  color: #64748b;
  font-size: 11px;
}

.domain-table td {
  padding: 15px 18px;
  border-bottom: 1px solid #f1f5f9;
  color: #334155;
  font-size: 12px;
}

.lifecycle-actions {
  padding: 20px;
  border-top: 1px solid #e2e8f0;
}

.lifecycle-actions p {
  margin: 0 0 15px;
  color: #64748b;
  font-size: 12px;
  line-height: 1.7;
}

.notice {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 16px;
  border-radius: 8px;
  font-size: 13px;
}

.notice p {
  margin: 6px 0 0;
  line-height: 1.6;
}

.success-notice {
  border: 1px solid #a7f3d0;
  background: #ecfdf5;
  color: #047857;
}

.error-notice {
  border: 1px solid #fecaca;
  background: #fef2f2;
  color: #b91c1c;
}

@media (max-width: 1100px) {
  .statistics-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 750px) {
  .information-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 550px) {
  .statistics-grid {
    grid-template-columns: 1fr;
  }

  .profile-identity {
    align-items: flex-start;
    flex-direction: column;
  }

  .profile-card {
    padding: 18px;
  }

  .information-list > div {
    align-items: flex-start;
    flex-direction: column;
    gap: 6px;
  }

  .information-list dd {
    text-align: left;
  }
}
</style>
