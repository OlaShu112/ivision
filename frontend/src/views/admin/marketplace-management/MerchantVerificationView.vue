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
  ShieldCheck,
  FileCheck,
  Send,
  Eye,
  CheckCircle,
  XCircle,
  History,
} from 'lucide-vue-next'

import merchantApi from
  '@/services/marketplace-management/merchantApi'

import verificationApi from
  '@/services/marketplace-management/merchantVerificationApi'

import MerchantVerificationDecisionDialog from
  '@/components/admin/marketplace-management/MerchantVerificationDecisionDialog.vue'

import
  '@/components/admin/marketplace-management/merchant-management.css'

const route = useRoute()
const router = useRouter()

const merchantId = computed(() =>
  Number(route.params.id)
)

const merchant = ref(null)
const history = ref(null)
const selected = ref(null)

const loading = ref(false)
const detailsLoading = ref(false)
const submitting = ref(false)

const error = ref('')
const detailsError = ref('')
const actionError = ref('')
const success = ref('')

const dialogOpen = ref(false)
const decision = ref('approve')

let generation = 0
let detailGeneration = 0
let disposed = false

const capabilities = computed(() =>
  history.value?.capabilities || {}
)

const applications = computed(() =>
  history.value?.applications || []
)

const pagination = computed(() =>
  history.value?.pagination || {}
)

const status = computed(() =>
  history.value?.verification_status ||
  'not_initialised'
)

const application = computed(() =>
  selected.value?.application || null
)

const canSubmit = computed(() =>
  capabilities.value.can_submit === true &&
  history.value?.profile_initialised === true &&
  ['unverified', 'rejected'].includes(status.value)
)

const canReview = computed(() =>
  capabilities.value.can_review === true &&
  status.value === 'pending' &&
  application.value?.status === 'pending'
)

const canApprove = computed(() =>
  canReview.value &&
  (
    capabilities.value.can_approve_own_submission === true ||
    Number(application.value?.submitted_by) !==
      Number(capabilities.value.administrator_id)
  )
)

const informationFields = [
  ['legal_business_name', 'Legal Business Name'],
  ['business_registration_number', 'Registration Number'],
  ['business_email', 'Business Email'],
  ['business_phone', 'Business Telephone'],
  ['country_code', 'Country Code'],
]

function unwrap(response) {
  const payload = response?.success === true
    ? response
    : response?.data

  if (payload?.success !== true || payload.data == null) {
    throw new Error('Invalid verification API response.')
  }

  return payload.data
}

function message(exception) {
  return exception?.response?.data?.message ||
    exception?.data?.message ||
    exception?.message ||
    'Unable to complete the verification operation.'
}

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? '—'
    : date.toLocaleString('en-GB')
}

function label(value) {
  return String(value || 'not_initialised')
    .replace(/_/g, ' ')
    .replace(/^./, character => character.toUpperCase())
}

function statusClass(value) {
  if (['verified', 'approved'].includes(value)) {
    return 'status-green'
  }

  if (value === 'pending') {
    return 'status-amber'
  }

  if (value === 'rejected') {
    return 'status-red'
  }

  return 'status-neutral'
}

function back() {
  router.push({
    name: 'admin.marketplace.merchants.show',
    params: {
      id: merchantId.value,
    },
  })
}

async function load(page = 1) {
  const current = ++generation
  const id = merchantId.value

  detailGeneration++

  loading.value = true
  detailsLoading.value = false
  error.value = ''
  detailsError.value = ''
  selected.value = null
  history.value = null

  try {
    const responses = await Promise.all([
      merchantApi.details(id),
      verificationApi.history(id, page),
    ])

    const [merchantData, historyData] =
      responses.map(unwrap)

    if (disposed || current !== generation) return

    if (Number(merchantData.merchant?.id) !== id) {
      throw new Error('Merchant identifier mismatch.')
    }

    if (!Array.isArray(historyData.applications)) {
      throw new Error('Invalid verification history.')
    }

    merchant.value = merchantData.merchant
    history.value = historyData

    const requestedApplication = Number(
      route.query.application
    )

    if (
      Number.isSafeInteger(requestedApplication) &&
      requestedApplication > 0 &&
      page === 1
    ) {
      await viewApplication(requestedApplication)
    }


  } catch (exception) {
    if (disposed || current !== generation) return

    error.value = message(exception)

  } finally {
    if (!disposed && current === generation) {
      loading.value = false
    }
  }
}

async function viewApplication(id) {
  const current = generation
  const detail = ++detailGeneration

  detailsLoading.value = true
  detailsError.value = ''
  selected.value = null

  try {
    const data = unwrap(
      await verificationApi.details(
        merchantId.value,
        id
      )
    )

    if (
      disposed ||
      current !== generation ||
      detail !== detailGeneration
    ) return

    if (Number(data.application?.id) !== Number(id)) {
      throw new Error('Application identifier mismatch.')
    }

    selected.value = data

  } catch (exception) {
    if (
      disposed ||
      current !== generation ||
      detail !== detailGeneration
    ) return

    detailsError.value = message(exception)

  } finally {
    if (
      !disposed &&
      current === generation &&
      detail === detailGeneration
    ) {
      detailsLoading.value = false
    }
  }
}

async function submitApplication() {
  if (!canSubmit.value || submitting.value) return

  if (!window.confirm(
    'Submit the current merchant business information for verification?'
  )) return

  const current = generation
  const id = merchantId.value

  submitting.value = true
  actionError.value = ''
  success.value = ''

  try {
    unwrap(
      await verificationApi.submit(
        id,
        history.value.verification_version
      )
    )

    if (disposed || current !== generation) return

    success.value =
      'Verification application submitted successfully.'

    await load()

  } catch (exception) {
    if (disposed || current !== generation) return

    actionError.value = message(exception)

    if (
      exception?.response?.status === 409 ||
      exception?.status === 409
    ) {
      await load()
    }

  } finally {
    submitting.value = false
  }
}

function openDecision(value) {
  if (submitting.value || !canReview.value) return

  if (value === 'approve' && !canApprove.value) return

  if (!['approve', 'reject'].includes(value)) return

  decision.value = value
  actionError.value = ''
  dialogOpen.value = true
}

async function review(payload) {
  if (submitting.value || !canReview.value) return

  if (decision.value === 'approve' && !canApprove.value) return

  const current = generation
  const id = merchantId.value
  const applicationId = application.value.id
  const operation = decision.value

  submitting.value = true
  actionError.value = ''
  success.value = ''

  try {
    unwrap(
      await verificationApi.review(
        id,
        applicationId,
        operation,
        {
          version: application.value.version,

          verification_version:
            selected.value.verification_version,

          reason: payload.reason,
        }
      )
    )

    if (disposed || current !== generation) return

    dialogOpen.value = false

    success.value = operation === 'approve'
      ? 'Merchant verification approved successfully.'
      : 'Merchant verification rejected successfully.'

    await load()

  } catch (exception) {
    if (disposed || current !== generation) return

    actionError.value = message(exception)

    if (
      exception?.response?.status === 409 ||
      exception?.status === 409
    ) {
      dialogOpen.value = false
      await load()
    }

  } finally {
    submitting.value = false
  }
}

watch(
  merchantId,
  () => {
    merchant.value = null
    dialogOpen.value = false
    actionError.value = ''
    success.value = ''
    load()
  },
  { immediate: true }
)

onBeforeUnmount(() => {
  disposed = true
  generation++
  detailGeneration++
})
</script>

<template>
  <main class="merchant-page">

    <header class="mm-header">
      <div>
        <div class="mm-eyebrow">
          IVISION MERCHANT COMPLIANCE
        </div>

        <h1>Merchant Verification</h1>

        <p>
          Review merchant business information,
          manage verification applications and
          record administrative decisions.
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

    <div
      v-if="actionError && !dialogOpen"
      class="mm-error"
    >
      {{ actionError }}
    </div>

    <div v-if="success" class="verification-success">
      <CheckCircle :size="18" />
      {{ success }}
    </div>

    <div v-if="loading" class="mm-card mm-empty">
      Loading verification information...
    </div>

    <template v-else-if="history">

      <section class="mm-card mm-profile-header">

        <div class="verification-icon">
          <ShieldCheck :size="30" />
        </div>

        <div class="mm-profile-content">
          <h2>{{ merchant?.business_name }}</h2>

          <p>
            {{ merchant?.name }} · {{ merchant?.email }}
          </p>

          <div class="mm-badges">
            <span
              class="verification-status"
              :class="statusClass(status)"
            >
              {{ label(status) }}
            </span>
          </div>
        </div>

        <button
          v-if="canSubmit"
          class="mm-button mm-button--primary"
          :disabled="submitting"
          @click="submitApplication"
        >
          <Send :size="15" />

          {{
            submitting
              ? 'Submitting...'
              : 'Submit for Verification'
          }}
        </button>

      </section>

      <div class="mm-grid">

        <section class="mm-card">
          <h2>Verification Status</h2>

          <div class="mm-data-row">
            <span>Current Status</span>

            <strong>{{ label(status) }}</strong>
          </div>

          <div class="mm-data-row">
            <span>Verification Version</span>

            <strong>
              {{ history.verification_version ?? '—' }}
            </strong>
          </div>

          <div class="mm-data-row">
            <span>Total Applications</span>

            <strong>
              {{ pagination.total ?? 0 }}
            </strong>
          </div>
        </section>

        <section class="mm-card">
          <h2>Verification Governance</h2>

          <div class="mm-data-row">
            <span>Submission Permission</span>

            <strong>
              {{ capabilities.can_submit ? 'Granted' : 'Not granted' }}
            </strong>
          </div>

          <div class="mm-data-row">
            <span>Review Permission</span>

            <strong>
              {{ capabilities.can_review ? 'Granted' : 'Not granted' }}
            </strong>
          </div>

          <div class="mm-notice">
            Approval requires a different administrator
            from the one who submitted the application.
          </div>
        </section>

      </div>

      <div
        v-if="!history.profile_initialised"
        class="mm-notice"
      >
        The merchant business profile must be
        initialised before verification can begin.
      </div>

      <section class="mm-card">

        <div class="mm-header">
          <div>
            <h2>Verification Applications</h2>

            <p>
              Review current and historical
              merchant verification applications.
            </p>
          </div>

          <History :size="22" />
        </div>

        <div
          v-if="!applications.length"
          class="mm-empty"
        >
          <FileCheck :size="38" />

          <h2>No verification applications</h2>

          <p>
            No applications have been recorded
            for this merchant.
          </p>
        </div>

        <div v-else class="mm-table-wrap">
          <table class="mm-table">
            <thead>
              <tr>
                <th>Application</th>
                <th>Status</th>
                <th>Submitted</th>
                <th>Reviewed</th>
                <th>Action</th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="item in applications"
                :key="item.id"
              >
                <td>#{{ item.id }}</td>

                <td>
                  <span
                    class="verification-status"
                    :class="statusClass(item.status)"
                  >
                    {{ label(item.status) }}
                  </span>
                </td>

                <td>
                  {{ formatDate(item.submitted_at) }}
                </td>

                <td>
                  {{ formatDate(item.reviewed_at) }}
                </td>

                <td>
                  <button
                    class="mm-button"
                    :disabled="submitting"
                    @click="viewApplication(item.id)"
                  >
                    <Eye :size="14" />
                    Review Details
                  </button>
                </td>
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

      <div
        v-if="detailsLoading"
        class="mm-card mm-empty"
      >
        Loading application details...
      </div>

      <div v-if="detailsError" class="mm-error">
        {{ detailsError }}
      </div>

      <section
        v-if="selected && application"
        class="mm-card"
      >
        <div class="mm-header">
          <div>
            <h2>
              Verification Application #{{ application.id }}
            </h2>

            <p>
              Business information captured
              at the time of submission.
            </p>
          </div>

          <span
            class="verification-status"
            :class="statusClass(application.status)"
          >
            {{ label(application.status) }}
          </span>
        </div>

        <div class="mm-grid" style="margin-top: 20px;">

          <div>
            <h2>Submitted Information</h2>

            <div
              v-for="[key, title] in informationFields"
              :key="key"
              class="mm-data-row"
            >
              <span>{{ title }}</span>

              <strong>
                {{ selected.submitted_information?.[key] || '—' }}
              </strong>
            </div>
          </div>

          <div>
            <h2>Administrative Review</h2>

            <div class="mm-data-row">
              <span>Submitted By</span>

              <strong>
                Administrator #{{ application.submitted_by ?? '—' }}
              </strong>
            </div>

            <div class="mm-data-row">
              <span>Submitted At</span>

              <strong>
                {{ formatDate(application.submitted_at) }}
              </strong>
            </div>

            <div class="mm-data-row">
              <span>Reviewed By</span>

              <strong>
                {{ application.reviewed_by ?? '—' }}
              </strong>
            </div>

            <div class="mm-data-row">
              <span>Reviewed At</span>

              <strong>
                {{ formatDate(application.reviewed_at) }}
              </strong>
            </div>

            <div class="mm-data-row">
              <span>Application Version</span>

              <strong>{{ application.version }}</strong>
            </div>
          </div>

        </div>

        <div
          v-if="selected.review_notes"
          class="mm-notice"
          style="margin-top: 20px;"
        >
          <strong>Approval Notes</strong>

          <p>{{ selected.review_notes }}</p>
        </div>

        <div
          v-if="selected.rejection_reason"
          class="mm-error"
          style="margin-top: 20px;"
        >
          <strong>Rejection Reason</strong>

          <div>{{ selected.rejection_reason }}</div>
        </div>

        <div
          v-if="canReview && !canApprove"
          class="mm-notice"
          style="margin-top: 20px;"
        >
          You submitted this application.
          A different authorised administrator
          must approve it.
        </div>

        <div
          v-if="canReview"
          class="mm-actions"
          style="margin-top: 24px;"
        >
          <button
            v-if="canApprove"
            class="mm-button approve-button"
            :disabled="submitting"
            @click="openDecision('approve')"
          >
            <CheckCircle :size="16" />
            Approve Verification
          </button>

          <button
            class="mm-button reject-button"
            :disabled="submitting"
            @click="openDecision('reject')"
          >
            <XCircle :size="16" />
            Reject Verification
          </button>
        </div>

      </section>

      <div class="mm-notice">
        Merchant verification represents an
        administrative review of submitted
        business information. It does not replace
        regulatory identity checks, Stripe
        verification or formal KYC procedures.
      </div>

    </template>

    <MerchantVerificationDecisionDialog
      :open="dialogOpen"
      :decision="decision"
      :application="application"
      :submitting="submitting"
      :error="actionError"
      @close="dialogOpen = false"
      @confirm="review"
    />

  </main>
</template>

<style scoped>
.verification-icon {
  display: grid;
  place-items: center;
  width: 64px;
  height: 64px;
  border-radius: 12px;
  background: #f1f5f9;
  color: #334155;
}

.verification-status {
  display: inline-flex;
  align-items: center;
  border-radius: 20px;
  padding: 6px 11px;
  font-size: 11px;
  font-weight: 650;
}

.status-green {
  color: #047857;
  background: #ecfdf5;
}

.status-amber {
  color: #92400e;
  background: #fffbeb;
}

.status-red {
  color: #b91c1c;
  background: #fef2f2;
}

.status-neutral {
  color: #475569;
  background: #f1f5f9;
}

.verification-success {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 14px;
  border: 1px solid #a7f3d0;
  border-radius: 8px;
  background: #ecfdf5;
  color: #047857;
  font-size: 13px;
}

.merchant-page .approve-button {
  background: #047857;
  border-color: #047857;
  color: #fff;
}

.merchant-page .reject-button {
  background: #fff;
  border-color: #fecaca;
  color: #b91c1c;
}

.merchant-page .approve-button:hover {
  background: #065f46;
}

.merchant-page .reject-button:hover {
  background: #fef2f2;
}
</style>
