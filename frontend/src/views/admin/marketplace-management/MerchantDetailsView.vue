<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import {
  ArrowLeft,
  RefreshCw,
  Pencil,
  Package,
  ShoppingBag,
  CheckCircle,
  CalendarDays,
} from 'lucide-vue-next'

import merchantApi from '@/services/marketplace-management/merchantApi'

import MerchantStatusBadge from '@/components/admin/marketplace-management/MerchantStatusBadge.vue'
import MarketplaceStatCard from '@/components/admin/marketplace-management/MarketplaceStatCard.vue'
import MerchantActivityTimeline from '@/components/admin/marketplace-management/MerchantActivityTimeline.vue'

import '@/components/admin/marketplace-management/merchant-management.css'

const route = useRoute()
const router = useRouter()

const details = ref(null)
const capabilities = ref({})
const loading = ref(false)
const error = ref('')

const merchantId = computed(() => Number(route.params.id))

const merchant = computed(() =>
  details.value?.merchant || {}
)

const profile = computed(() =>
  details.value?.merchant_profile || null
)

const verification = computed(() =>
  details.value?.verification || {}
)

const paymentAccount = computed(() =>
  details.value?.payment_account || null
)

const paymentSettings = computed(() =>
  details.value?.payment_settings || null
)

const performance = computed(() =>
  details.value?.performance || {}
)

const canEdit = computed(() =>
  capabilities.value.can_update === true &&
  !['pending', 'verified'].includes(
    profile.value?.verification_status
  )
)

const cards = computed(() => [
  {
    title: 'Total Products',
    value: performance.value.total_products,
    description: 'Products registered by this business',
    icon: Package,
  },
  {
    title: 'Total Orders',
    value: performance.value.total_orders,
    description: 'Recorded business orders',
    icon: ShoppingBag,
  },
  {
    title: 'Paid Orders',
    value: performance.value.paid_orders,
    description: 'Orders recorded as paid',
    icon: CheckCircle,
  },
  {
    title: 'Orders This Month',
    value: performance.value.orders_this_month,
    description: 'Current month order activity',
    icon: CalendarDays,
  },
])

const initials = computed(() =>
  String(
    merchant.value.business_name ||
    merchant.value.name ||
    'Merchant'
  )
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map(word => word[0].toUpperCase())
    .join('')
)

let requestVersion = 0
let disposed = false

function unwrap(response) {
  const payload = response?.success === true
    ? response
    : response?.data

  if (payload?.success !== true || payload.data == null) {
    throw new Error('Invalid merchant API response.')
  }

  return payload.data
}

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? '—'
    : date.toLocaleString('en-GB')
}

function yesNo(value) {
  if ([true, 1, '1'].includes(value)) return 'Yes'
  if ([false, 0, '0'].includes(value)) return 'No'
  return 'Unknown'
}

function label(value) {
  if (!value) return '—'

  return String(value)
    .replace(/_/g, ' ')
    .replace(/^./, character => character.toUpperCase())
}

function back() {
  router.push({
    name: 'admin.marketplace.merchants.index',
  })
}

function edit() {
  if (!canEdit.value) return

  router.push({
    name: 'admin.marketplace.merchants.edit',
    params: { id: merchantId.value },
  })
}

async function load() {
  const version = ++requestVersion
  const id = merchantId.value

  loading.value = true
  error.value = ''
  details.value = null
  capabilities.value = {}

  try {
    if (!Number.isSafeInteger(id) || id < 1) {
      throw new Error('Invalid merchant identifier.')
    }

    const responses = await Promise.all([
      merchantApi.details(id),
      merchantApi.capabilities(),
    ])

    const [data, permissions] = responses.map(unwrap)

    if (disposed || version !== requestVersion) return

    if (Number(data.merchant?.id) !== id) {
      throw new Error('Merchant identifier mismatch.')
    }

    details.value = data
    capabilities.value = permissions

  } catch (exception) {
    if (disposed || version !== requestVersion) return

    error.value =
      exception?.response?.data?.message ||
      exception?.message ||
      'Merchant details unavailable.'

  } finally {
    if (!disposed && version === requestVersion) {
      loading.value = false
    }
  }
}

watch(merchantId, load, { immediate: true })

onBeforeUnmount(() => {
  disposed = true
  requestVersion++
})
</script>

<template>
  <main class="merchant-page">
    <header class="mm-header">
      <div>
        <div class="mm-eyebrow">
          IVISION MERCHANT GOVERNANCE
        </div>

        <h1>Merchant Details</h1>

        <p>
          Business ownership, merchant governance,
          payment readiness and operational activity.
        </p>
      </div>

      <div class="mm-actions">
        <button class="mm-button" @click="back">
          <ArrowLeft :size="15" />
          All Merchants
        </button>

        <button
          class="mm-button"
          :disabled="loading"
          @click="load"
        >
          <RefreshCw :size="15" />
          Refresh
        </button>

        <button
          v-if="details && canEdit"
          class="mm-button mm-button--primary"
          @click="edit"
        >
          <Pencil :size="15" />
          Edit Profile
        </button>
      </div>
    </header>

    <div v-if="loading" class="mm-card mm-empty">
      Loading merchant information...
    </div>

    <div v-else-if="error" class="mm-error">
      {{ error }}
    </div>

    <template v-else-if="details">
      <section class="mm-card mm-profile-header">
        <div class="mm-avatar">
          {{ initials }}
        </div>

        <div class="mm-profile-content">
          <h1>{{ merchant.business_name || 'Merchant' }}</h1>

          <p>
            {{ merchant.name || merchant.owner_name || '—' }}
            · {{ merchant.email || merchant.owner_email || '—' }}
          </p>

          <p>
            {{ profile?.merchant_reference || 'Profile not initialised' }}
          </p>

          <div class="mm-badges">
            <span>Storefront:</span>

            <MerchantStatusBadge
              :status="merchant.storefront_status || merchant.status"
              type="storefront"
            />

            <span>Merchant profile:</span>

            <MerchantStatusBadge
              :status="profile?.status"
            />

            <span>Verification:</span>

            <MerchantStatusBadge
              :status="profile?.verification_status"
              type="verification"
            />
          </div>
        </div>
      </section>

      <div class="mm-grid">
        <MarketplaceStatCard
          v-for="card in cards"
          :key="card.title"
          v-bind="card"
        />
      </div>

      <div class="mm-grid">
        <section class="mm-card">
          <h2>Merchant Account</h2>

          <div class="mm-data-row">
            <span>Merchant ID</span>
            <strong>#{{ merchant.id }}</strong>
          </div>

          <div class="mm-data-row">
            <span>Account Holder</span>
            <strong>
              {{ merchant.name || merchant.owner_name || '—' }}
            </strong>
          </div>

          <div class="mm-data-row">
            <span>Account Email</span>
            <strong>
              {{ merchant.email || merchant.owner_email || '—' }}
            </strong>
          </div>

          <div class="mm-data-row">
            <span>Email Verified</span>
            <strong>
              {{ yesNo(verification.email_verified) }}
            </strong>
          </div>

          <div class="mm-data-row">
            <span>Merchant Reference</span>
            <strong>
              {{ profile?.merchant_reference || '—' }}
            </strong>
          </div>
        </section>

        <section class="mm-card">
          <h2>Business Ownership</h2>

          <div class="mm-data-row">
            <span>Storefront ID</span>
            <strong>#{{ merchant.store_id }}</strong>
          </div>

          <div class="mm-data-row">
            <span>Trading Name</span>
            <strong>{{ merchant.business_name || '—' }}</strong>
          </div>

          <div class="mm-data-row">
            <span>Business Category</span>
            <strong>
              {{ merchant.business_category_name || '—' }}
            </strong>
          </div>

          <div class="mm-data-row">
            <span>Storefront Status</span>
            <MerchantStatusBadge
              :status="merchant.storefront_status || merchant.status"
              type="storefront"
            />
          </div>

          <div class="mm-data-row">
            <span>Registered</span>
            <strong>{{ formatDate(merchant.created_at) }}</strong>
          </div>
        </section>

        <section class="mm-card">
          <h2>Legal Business Information</h2>

          <div class="mm-data-row">
            <span>Legal Business Name</span>
            <strong>{{ profile?.legal_business_name || '—' }}</strong>
          </div>

          <div class="mm-data-row">
            <span>Registration Number</span>
            <strong>
              {{ profile?.business_registration_number || '—' }}
            </strong>
          </div>

          <div class="mm-data-row">
            <span>Business Email</span>
            <strong>{{ profile?.business_email || '—' }}</strong>
          </div>

          <div class="mm-data-row">
            <span>Business Telephone</span>
            <strong>{{ profile?.business_phone || '—' }}</strong>
          </div>

          <div class="mm-data-row">
            <span>Country Code</span>
            <strong>{{ profile?.country_code || '—' }}</strong>
          </div>
        </section>

        <section class="mm-card">


          <div class="mm-actions" style="margin: 14px 0;">
            <RouterLink
              class="mm-button"
              :to="{
                name: 'admin.marketplace.merchants.lifecycle',
                params: { id: $route.params.id },
              }"
            >
              Lifecycle Management
            </RouterLink>
          </div>

<h2>Merchant Verification</h2>

          <div
            class="mm-actions"
            style="margin: 14px 0;"
          >
            <RouterLink
              class="mm-button mm-button--primary"
              :to="{
                name: 'admin.marketplace.merchants.verification',
                params: { id: merchantId },
              }"
            >
              Manage Verification
            </RouterLink>
          </div>


          <div class="mm-data-row">
            <span>Verification Status</span>
            <MerchantStatusBadge
              :status="profile?.verification_status"
              type="verification"
            />
          </div>

          <div class="mm-data-row">
            <span>Verified At</span>
            <strong>{{ formatDate(profile?.verified_at) }}</strong>
          </div>

          <div class="mm-data-row">
            <span>Verification Version</span>
            <strong>{{ profile?.verification_version ?? '—' }}</strong>
          </div>

          <div class="mm-notice" style="margin-top: 16px;">
            Merchant verification is managed through the
            dedicated verification workspace.
            Email verification does not constitute
            business verification.
          </div>
        </section>

        <section class="mm-card">
          <h2>Payment Account</h2>

          <div v-if="!paymentAccount" class="mm-notice">
            No Stripe seller account is configured.
          </div>

          <template v-else>
            <div class="mm-data-row">
              <span>Account Status</span>
              <strong>{{ label(paymentAccount.status) }}</strong>
            </div>

            <div class="mm-data-row">
              <span>Currency</span>
              <strong>
                {{ paymentAccount.currency?.toUpperCase() || '—' }}
              </strong>
            </div>

            <div class="mm-data-row">
              <span>Charges Enabled</span>
              <strong>{{ yesNo(paymentAccount.charges_enabled) }}</strong>
            </div>

            <div class="mm-data-row">
              <span>Payouts Enabled</span>
              <strong>{{ yesNo(paymentAccount.payouts_enabled) }}</strong>
            </div>

            <div class="mm-data-row">
              <span>Details Submitted</span>
              <strong>{{ yesNo(paymentAccount.details_submitted) }}</strong>
            </div>
          </template>

          <div class="mm-data-row">
            <span>Payment Mode</span>
            <strong>{{ label(paymentSettings?.payment_mode) }}</strong>
          </div>

          <div class="mm-data-row">
            <span>Checkout Enabled</span>
            <strong>{{ yesNo(paymentSettings?.checkout_enabled) }}</strong>
          </div>
        </section>

        <section class="mm-card">
          <h2>Merchant Operational Governance</h2>

          <div class="mm-data-row">
            <span>Recorded Profile Status</span>
            <MerchantStatusBadge :status="profile?.status" />
          </div>

          <div class="mm-data-row">
            <span>Suspended At</span>
            <strong>{{ formatDate(profile?.suspended_at) }}</strong>
          </div>

          <div class="mm-data-row">
            <span>Reactivated At</span>
            <strong>{{ formatDate(profile?.reactivated_at) }}</strong>
          </div>

          <div class="mm-data-row">
            <span>Status Version</span>
            <strong>{{ profile?.status_version ?? '—' }}</strong>
          </div>

          <div class="mm-notice" style="margin-top: 16px;">
            Independent merchant suspension and
            reactivation are not yet enabled.
            Profile status alone does not determine
            effective seller access.
          </div>
        </section>
      </div>

      <MerchantActivityTimeline
        v-if="merchant.store_id"
        :store-id="merchant.store_id"
      />
    </template>
  </main>
</template>
