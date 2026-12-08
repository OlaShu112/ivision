
<script setup>
import {
  ref,
  reactive,
  computed,
  onMounted, onBeforeUnmount } from 'vue'

import {
  useRoute,
  useRouter
} from 'vue-router'

import {
  getOnboardingSelection,
  getWebsiteSolution,
  hasCompletePackage,
  onboardingQuery
} from '@/utils/businessOnboarding'

import {
  publicTemplateApi
} from '@/api/websiteTemplates'
import { api } from '@/api/http'

const route = useRoute()
const router = useRouter()

const selection = computed(() =>
  getOnboardingSelection(route.query)
)

const websiteSolution = computed(() =>
  getWebsiteSolution(route.query)
)

const packageSelected = computed(() =>
  hasCompletePackage(route.query)
)

const isEcommerce = computed(() =>
  !selection.value.website_type ||
  selection.value.website_type === 'ecommerce'
)

const loading = ref(false)
const checking = ref(true)
const loadingCategories = ref(false)
const storeCheckFailed = ref(false)

const error = ref('')
const categoryError = ref('')
const success = ref('')

const existingStore = ref(null)

const applicationAccess = ref(null)
const applicationSubscription = ref(null)
const applicationEligibility = ref(null)
const paymentLoading = ref(false)
const paymentError = ref('')

const dashboardAllowed = computed(() =>
  applicationAccess.value?.allowed === true
)

const paymentAvailable = computed(() =>
  applicationEligibility.value?.eligible_for_payment === true &&
  applicationEligibility.value?.checkout_enabled === true
)

const applicationPrice = computed(() => {
  const item = applicationSubscription.value

  if (!item || item.price_minor == null) {
    return 'Not confirmed'
  }

  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: item.currency || 'GBP'
  }).format(Number(item.price_minor) / 100)
})

const applicationSteps = computed(() => [
  {
    title: 'Business application submitted',
    complete: Boolean(existingStore.value)
  },
  {
    title: 'Merchant verification',
    complete:
      applicationEligibility.value?.merchant_verified === true
  },
  {
    title: 'Business approval',
    complete:
      existingStore.value?.status === 'active' &&
      Boolean(existingStore.value?.approved_at)
  },
  {
    title: 'Subscription activation',
    complete: dashboardAllowed.value
  }
])

async function proceedToPayment() {
  if (paymentLoading.value || !paymentAvailable.value) return

  paymentLoading.value = true
  paymentError.value = ''

  try {
    const response = await api(
      '/my-store/subscription/checkout',
      { method: 'POST' }
    )

    const checkoutUrl = response?.checkout_url

    if (!checkoutUrl) {
      throw new Error('Payment checkout is unavailable.')
    }

    const destination = new URL(checkoutUrl)

    if (
      destination.protocol !== 'https:' ||
      destination.hostname !== 'checkout.stripe.com'
    ) {
      throw new Error('Invalid payment destination.')
    }

    window.location.assign(destination.href)

  } catch (err) {
    paymentError.value =
      err?.message || 'Unable to initialise payment.'
  } finally {
    paymentLoading.value = false
  }
}


const subscription = ref(null)
const subscriptionEligibility = ref(null)

const subscriptionPrice = computed(() => {
  if (subscription.value?.price_minor == null) {
    return 'Price unavailable'
  }

  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: subscription.value.currency || 'GBP'
  }).format(subscription.value.price_minor / 100)
})
const storeCategories = ref([])

const form = reactive({
  name: '',
  business_category_id: '',
  tagline: '',
  payment_mode: 'not_configured'
})

async function loadBusinessCategories() {
  loadingCategories.value = true
  categoryError.value = ''

  try {
    const response = await api('/business-categories')

    const categories = Array.isArray(response)
      ? response
      : response?.data

    if (!Array.isArray(categories)) {
      throw new Error('Invalid business category response.')
    }

    storeCategories.value = categories

    if (!categories.length) {
      categoryError.value =
        'No business categories are currently available.'
    }

  } catch (err) {
    storeCategories.value = []

    categoryError.value =
      'Unable to load business categories. Please try again.'

  } finally {
    loadingCategories.value = false
  }
}

async function checkExistingStore() {
  checking.value = true
  storeCheckFailed.value = false
  error.value = ''

  try {
    const response = await api('/my-store', {
      method: 'GET'
    })

    if (
      !response ||
      !Object.prototype.hasOwnProperty.call(response, 'store')
    ) {
      throw new Error('Invalid business application response.')
    }

    if (
      response.store !== null &&
      (
        typeof response.store !== 'object' ||
        !response.store.id ||
        !response.store.status
      )
    ) {
      throw new Error('Invalid saved business application.')
    }
    existingStore.value = response?.store ?? null
    applicationAccess.value = response?.dashboard_access ?? null
    applicationSubscription.value = response?.subscription ?? null
    applicationEligibility.value =
      response?.subscription_eligibility ?? null

    subscription.value = response?.subscription ?? null
    subscriptionEligibility.value =
      response?.subscription_eligibility ?? null

  } catch (err) {
    storeCheckFailed.value = true

    error.value =
      'Unable to check your store details. Please try again.'

  } finally {
    checking.value = false
  }
}

async function initialise() {
  await checkExistingStore()

  if (!existingStore.value && !storeCheckFailed.value) {
    await loadBusinessCategories()
  }
}

function categoryLabel(store) {
  if (!store) return 'Not specified'

  return store.business_category?.name ||
    storeCategories.value.find(category =>
      Number(category.id) === Number(store.business_category_id)
    )?.name ||
    store.type ||
    'Not specified'
}

function formatDate(value) {
  if (!value) return 'Not recorded'

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? 'Not recorded'
    : date.toLocaleDateString('en-GB')
}

async function submit() {
  if (
    loading.value ||
    checking.value ||
    loadingCategories.value ||
    storeCheckFailed.value ||
    existingStore.value
  ) return

  error.value = ''
  success.value = ''

  if (form.name.trim().length < 2) {
    error.value = 'Please enter a valid store name.'
    return
  }

  const selectedCategory = storeCategories.value.find(
    category =>
      Number(category.id) === Number(form.business_category_id)
  )

  if (!selectedCategory) {
    error.value = 'Please select an available business category.'
    return
  }

  loading.value = true

  try {
    const response = await api('/stores', {
      method: 'POST',
      body: {
        name: form.name.trim(),
        business_category_id: Number(form.business_category_id),
        tagline: form.tagline.trim(),
        payment_mode: form.payment_mode,
          website_type: selection.value.website_type,
          plan: selection.value.plan,
          billing: selection.value.billing,
          template: selection.value.template || null
      }
    })

    if (!response?.store) {
      throw new Error('Invalid store registration response.')
    }

    existingStore.value = response.store
    await checkExistingStore()

    success.value = response.message ||
      'Your store application has been submitted successfully.'

  } catch (err) {
    const validationErrors =
      err?.response?.data?.errors || err?.errors

    error.value =
      validationErrors?.name?.[0] ||
      validationErrors?.business_category_id?.[0] ||
      validationErrors?.tagline?.[0] ||
      err?.message ||
      'Unable to submit your application.'

  } finally {
    loading.value = false
  }
}

onMounted(initialise)

/*
|--------------------------------------------------------------------------
| IVISION Subscription Package Selection
|--------------------------------------------------------------------------
*/

const availableSubscriptionPlans = ref([])
const selectedSubscriptionPlan = ref('')
const selectedBillingInterval = ref('monthly')

const loadingSubscriptionPlans = ref(false)
const savingSubscriptionPlan = ref(false)
const subscriptionSelectionError = ref('')

const chosenSubscriptionPlan = computed(() =>
  availableSubscriptionPlans.value.find(
    plan => plan.slug === selectedSubscriptionPlan.value
  )
)

const chosenSubscriptionPrice = computed(() => {
  const plan = chosenSubscriptionPlan.value

  if (!plan) return '—'

  const amount = selectedBillingInterval.value === 'annual'
    ? plan.annual_price_minor
    : plan.monthly_price_minor

  if (amount == null) return 'Unavailable'

  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: plan.currency || 'GBP'
  }).format(amount / 100)
})

async function loadSubscriptionPlans() {
  loadingSubscriptionPlans.value = true
  subscriptionSelectionError.value = ''

  try {
    const response = await api('/platform/subscription-plans')

    const plans = Array.isArray(response)
      ? response
      : response?.data

    if (!Array.isArray(plans)) {
      throw new Error('Invalid subscription catalogue response.')
    }

    availableSubscriptionPlans.value = plans

    if (plans.length) {
      selectedSubscriptionPlan.value = plans[0].slug
    } else {
      subscriptionSelectionError.value =
        'No subscription packages are currently available.'
    }

  } catch (err) {
    subscriptionSelectionError.value =
      err.message || 'Unable to load subscription packages.'
  } finally {
    loadingSubscriptionPlans.value = false
  }
}

async function selectSubscriptionPackage() {
  if (
    savingSubscriptionPlan.value ||
    !chosenSubscriptionPlan.value
  ) return

  savingSubscriptionPlan.value = true
  subscriptionSelectionError.value = ''

  try {
    await api('/my-store/subscription/select', {
      method: 'POST',
      body: {
        plan: selectedSubscriptionPlan.value,
        billing: selectedBillingInterval.value
      }
    })

    await checkExistingStore()

  } catch (err) {
    subscriptionSelectionError.value =
      err.message || 'Unable to select subscription package.'
  } finally {
    savingSubscriptionPlan.value = false
  }
}

onMounted(loadSubscriptionPlans)



// ==================================================
// IVISION Subscription Payment Confirmation
// ==================================================

let paymentConfirmationTimer = null
let paymentConfirmationStopped = false

async function confirmSubscriptionPayment() {
  const params = new URLSearchParams(window.location.search)

  if (params.get('payment') !== 'success') return

  for (let attempt = 0; attempt < 20; attempt++) {
    if (paymentConfirmationStopped) return

    try {
      const response = await api('/my-store')

      if (paymentConfirmationStopped) return

      if (response?.dashboard_access?.allowed === true) {
        window.location.replace('/seller/login')
        return
      }
    } catch {
      // Allow temporary network or webhook delays.
    }

    await new Promise(resolve => {
      paymentConfirmationTimer = window.setTimeout(resolve, 3000)
    })
  }

  if (!paymentConfirmationStopped) {
    await checkExistingStore()
  }
}

onMounted(() => {
  confirmSubscriptionPayment()
})

onBeforeUnmount(() => {
  paymentConfirmationStopped = true

  if (paymentConfirmationTimer !== null) {
    window.clearTimeout(paymentConfirmationTimer)
  }
})

</script>

<template>
  <main class="container open-store">



    <p
      v-if="existingStore"
      class="application-saved-notice"
      role="status"
    >
      Your application is saved securely.
      You can leave this page, sign out and return
      at any time to check your application status.
    </p>


    <div class="page-heading">
      <h1>
        {{
          existingStore
            ? 'Business Application Portal'
            : websiteSolution.heading
        }}
      </h1>

      <p v-if="!existingStore">
         {{ websiteSolution.description }}
     </p>
   </div>

    <p v-if="checking" role="status">
      Checking your store details...
    </p>

    <div v-else-if="storeCheckFailed" class="notice">
      <p class="error" role="alert">{{ error }}</p>

      <button
        type="button"
        class="primary-button"
        @click="initialise"
      >
        Try Again
      </button>
    </div>

    <div v-else-if="existingStore" class="notice">

      <h2>Business Application Overview</h2>
      <p class="portal-intro">
        Track your application, verification and subscription
        activation from one place.
      </p>

      <p v-if="success" class="success" role="status">
        {{ success }}
      </p>

      <p>
        <strong>Business name:</strong>
        {{ existingStore.name }}
      </p>

      <p>
        <strong>Business category:</strong>
        {{ categoryLabel(existingStore) }}
      </p>

      <p>
        <strong>Application date:</strong>
        {{ formatDate(existingStore.created_at) }}
      </p>

      <p>
        <strong>Status:</strong>

        <span
          class="store-status"
          :class="`status-${existingStore.status}`"
        >
          {{
      existingStore.status === 'active'
        ? (
            dashboardAllowed
              ? 'Activated'
              : 'Approved — Awaiting Activation'
          )
        : existingStore.status === 'pending'
          ? 'Pending Approval'
          : existingStore.status
    }}
        </span>
      </p>


      <section class="application-progress">
        <h3>Application Progress</h3>

        <div
          v-for="(step, index) in applicationSteps"
          :key="step.title"
          class="application-step"
        >
          <span
            class="step-number"
            :class="{ completed: step.complete }"
          >
            {{ step.complete ? '✓' : index + 1 }}
          </span>

          <span>{{ step.title }}</span>

          <span
            class="step-status"
            :class="{ completed: step.complete }"
          >
            {{ step.complete ? 'Completed' : 'Incomplete' }}
          </span>
        </div>
      </section>

      <section class="application-package">
        <span class="package-label">
          YOUR SUBSCRIPTION PACKAGE
        </span>

        <template v-if="applicationSubscription">
          <h3>{{ applicationSubscription.plan_name }}</h3>

          <div class="package-price">
            {{ applicationPrice }}
            <small>
              / {{ applicationSubscription.billing_interval ===
                'annual' ? 'year' : 'month' }}
            </small>
          </div>

          <p>
            Subscription status:
            <strong>
              {{ applicationSubscription.status }}
            </strong>
          </p>

          <p v-if="applicationSubscription.current_period_end">
            Current billing period ends:
            {{ formatDate(
              applicationSubscription.current_period_end
            ) }}
          </p>
        </template>

        <div v-else>

<div
  v-if="subscriptionEligibility?.business_approved === true &&
        subscriptionEligibility?.merchant_verified === true"
  class="subscription-package-selector"
>
  <h3>Choose your subscription package</h3>

  <p>
    Select a package and billing period to activate
    your IVISION business.
  </p>

  <p v-if="loadingSubscriptionPlans">
    Loading subscription packages…
  </p>

  <template v-else>
    <label for="subscription-plan">
      Subscription Package
    </label>

    <select
      id="subscription-plan"
      v-model="selectedSubscriptionPlan"
      :disabled="savingSubscriptionPlan"
    >
      <option
        v-for="plan in availableSubscriptionPlans"
        :key="plan.id"
        :value="plan.slug"
      >
        {{ plan.name }}
      </option>
    </select>

    <label for="subscription-billing">
      Billing Period
    </label>

    <select
      id="subscription-billing"
      v-model="selectedBillingInterval"
      :disabled="savingSubscriptionPlan"
    >
      <option value="monthly">Monthly</option>
      <option value="annual">Annually</option>
    </select>

    <div
      v-if="chosenSubscriptionPlan"
      class="subscription-package-price"
    >
      <strong>{{ chosenSubscriptionPrice }}</strong>

      <span>
        / {{ selectedBillingInterval === 'annual'
          ? 'year'
          : 'month' }}
      </span>
    </div>

    <p v-if="chosenSubscriptionPlan?.description">
      {{ chosenSubscriptionPlan.description }}
    </p>

    <button
      type="button"
      class="subscription-select-button"
      :disabled="savingSubscriptionPlan ||
                 !chosenSubscriptionPlan ||
                 chosenSubscriptionPrice === 'Unavailable'"
      @click="selectSubscriptionPackage"
    >
      {{ savingSubscriptionPlan
        ? 'Saving subscription…'
        : 'Select Subscription and Continue' }}
    </button>

    <p class="subscription-security-note">
      Your dashboard will become available after
      successful payment verification.
    </p>
  </template>

  <p
    v-if="subscriptionSelectionError"
    class="subscription-selection-error"
    role="alert"
  >
    {{ subscriptionSelectionError }}
  </p>
</div>

<p v-else>
  Subscription selection will become available
  after business approval and merchant verification.
</p>

</div>
      </section>

      <div
        v-if="existingStore.status === 'pending'"
        class="status-panel pending-panel"
      >
        <h3>Application Under Review</h3>

        <p>
          Your business application is awaiting approval.
          Subscription payment becomes available after
          the required verification and approval checks.
        </p>
      </div>

      <div
        v-else-if="dashboardAllowed"
        class="status-panel active-panel"
      >
        <h3>Your Business Is Ready</h3>

        <p>
          Your business has been authorised to access
          the IVISION Business Dashboard.
        </p>

        <button
          type="button"
          class="primary-button"
          @click="router.push({ name: 'seller' })"
        >
          Open Business Dashboard
        </button>
      </div>

      <div
        v-else-if="existingStore.status === 'active'"
        class="status-panel pending-panel"
      >
        <h3>
          {{
            applicationEligibility?.eligible_for_payment
              ? 'Complete Your Subscription Payment'
              : 'Business Activation Required'
          }}
        </h3>

        <p v-if="applicationEligibility?.eligible_for_payment">
          Your business is eligible for subscription payment.
          Complete your payment to activate dashboard access.
        </p>

        <p v-else>
          Your dashboard remains restricted until all
          verification and subscription requirements are met.
        </p>

        <p v-if="paymentError" class="error" role="alert">
          {{ paymentError }}
        </p>

        <button
          v-if="applicationEligibility?.eligible_for_payment"
          type="button"
          class="primary-button"
          :disabled="!paymentAvailable || paymentLoading"
          @click="proceedToPayment"
        >
          {{
            paymentLoading
              ? 'Connecting to Stripe...'
              : 'Proceed to Secure Payment'
          }}
        </button>

        <p v-if="
          applicationEligibility?.eligible_for_payment &&
          !paymentAvailable
        ">
          Secure payment is not currently available.
          Please check again later.
        </p>
      </div>

      <div
        v-else-if="existingStore.status === 'rejected'"
        class="status-panel restricted-panel"
      >
        <h3>Application Not Approved</h3>

        <p>
          Unfortunately, your business application
          has not been approved.
        </p>

        <p v-if="existingStore.rejected_at">
          Decision date:
          {{ formatDate(existingStore.rejected_at) }}
        </p>

        <div class="reason">
          <strong>Reason for rejection</strong>

          <p>
            {{
              existingStore.rejection_reason ||
              'Please contact support for further information.'
            }}
          </p>
        </div>

        <p>
          Contact the platform support team
          if you would like your application
          to be reconsidered.
        </p>
      </div>

      <div
        v-else-if="existingStore.status === 'suspended'"
        class="status-panel restricted-panel"
      >
        <h3>Business Suspended</h3>

        <p>
          Your storefront is currently suspended
          and seller access is restricted.
        </p>

        <p v-if="existingStore.suspended_at">
          Suspension date:
          {{ formatDate(existingStore.suspended_at) }}
        </p>

        <div class="reason">
          <strong>Reason for suspension</strong>

          <p>
            {{
              existingStore.suspension_reason ||
              'Please contact support for further information.'
            }}
          </p>
        </div>

        <p>
          Please contact platform support
          to discuss the next steps.
        </p>
      </div>

      <p v-else>
        Please contact support to confirm your
        business application status.
      </p>



    </div>

    <form
      v-else
      class="store-form"
      @submit.prevent="submit"
    >
      <div class="field">
        <label for="store-name">
           {{ websiteSolution.nameLabel }}
        </label>

        <input
          id="store-name"
          v-model="form.name"
          type="text"
          minlength="2"
          maxlength="120"
          required
          :disabled="loading"
          :placeholder="`Enter your ${websiteSolution.nameLabel.toLowerCase()}`"
        />

        <small class="field-help">
          Choose a unique name for your business.
        </small>
      </div>

      <div class="field">
        <label for="store-category">
          Business Category
        </label>

        <select
          id="store-category"
          v-model="form.business_category_id"
          :disabled="
            loading ||
            loadingCategories ||
            !storeCategories.length
          "
          required
        >
          <option value="" disabled>
            {{
              loadingCategories
                ? 'Loading business categories...'
                : 'Select your business category'
            }}
          </option>

          <option
            v-for="category in storeCategories"
            :key="category.id"
            :value="category.id"
          >
            {{ category.name }}
          </option>
        </select>

        <small class="field-help">
          Choose the category that best describes
          your business.
        </small>

        <p v-if="categoryError" class="error" role="alert">
          {{ categoryError }}
        </p>

        <button
          v-if="categoryError"
          type="button"
          class="secondary-button"
          :disabled="loadingCategories"
          @click="loadBusinessCategories"
        >
          Reload Categories
        </button>

        <small class="field-help">
          If your business category is not listed,
          please contact platform support.
        </small>
      </div>

      <div class="field">
        <label for="store-tagline">
           {{ websiteSolution.taglineLabel }}
        </label>

        <textarea
          id="store-tagline"
          v-model="form.tagline"
          maxlength="255"
          rows="3"
          :disabled="loading"
          placeholder="Tell customers about your store"
        />

        <small class="field-help">
          {{ form.tagline.length }} / 255 characters
        </small>
      </div>


      <fieldset class="payment-options">
        <legend>Payment Preferences</legend>

        <p class="payment-intro">
          Choose how your business will receive payments.
          You can configure or change your payment provider
          later.
        </p>

        <label class="payment-option">
          <input
            v-model="form.payment_mode"
            type="radio"
            value="platform"
            :disabled="loading"
          />

          <span>
            <strong>Use IVISION Payment Gateway</strong>
            <small>
              Accept payments through the integrated
              Stripe Connect payment infrastructure.
              Account verification and applicable fees
              will be confirmed during payment setup.
            </small>
          </span>
        </label>

        <label class="payment-option">
          <input
            v-model="form.payment_mode"
            type="radio"
            value="independent"
            :disabled="loading"
          />

          <span>
            <strong>Use My Own Payment Gateway</strong>
            <small>
              Connect your own supported merchant account
              and receive payments directly through your
              chosen provider.
            </small>
          </span>
        </label>

        <label class="payment-option">
          <input
            v-model="form.payment_mode"
            type="radio"
            value="not_configured"
            :disabled="loading"
          />

          <span>
            <strong>Configure Payments Later</strong>
            <small>
              Create your business and configure your
              storefront before activating online payments.
            </small>
          </span>
        </label>

        <p class="payment-intro">
          Online checkout will remain disabled until your
          selected payment provider has been configured
          and verified.
        </p>
      </fieldset>

      <div class="approval-notice">
        <strong>Business Approval</strong>

        <p>
          All new businesses are reviewed by the
          IVISION administration team before
          they can begin selling on the marketplace.
        </p>

        <p>
          We will notify you by email when a decision
          has been made regarding your application.
        </p>
      </div>

      <p v-if="error" class="error" role="alert">
        {{ error }}
      </p>

      <button
        type="submit"
        class="primary-button"
        :disabled="
          loading ||
          loadingCategories ||
          !storeCategories.length
        "
      >
        {{ loading ? 'Submitting...' : 'Submit Application' }}
      </button>
    </form>

  </main>
</template>

<style scoped>
.open-store {
  max-width: 760px;
  padding-top: 55px;
  padding-bottom: 80px;
}

.page-heading {
  margin-bottom: 35px;
}

.page-heading h1 {
  margin-bottom: 12px;
  font-size: clamp(28px, 4vw, 42px);
}

.page-heading p {
  color: #666;
  line-height: 1.7;
}

.store-form,
.notice {
  padding: 30px;
  border: 1px solid #e8e8e8;
  border-radius: 10px;
  background: #fff;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-bottom: 22px;
}

.field label {
  font-weight: 600;
}

.field input,
.field select,
.field textarea {
  width: 100%;
  padding: 12px;
  border: 1px solid #d8d8d8;
  border-radius: 5px;
  font: inherit;
  box-sizing: border-box;
  background: #fff;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
  outline: 2px solid #555;
  outline-offset: 2px;
}

.field input:disabled,
.field select:disabled,
.field textarea:disabled {
  background: #f5f5f5;
  cursor: not-allowed;
}

.field-help {
  color: #777;
  font-size: 13px;
  line-height: 1.5;
}

.primary-button,
.secondary-button {
  padding: 13px 24px;
  border: 1px solid #222;
  border-radius: 5px;
  font: inherit;
  cursor: pointer;
}

.primary-button {
  background: #222;
  color: #fff;
}

.secondary-button {
  background: #fff;
  color: #222;
}

.primary-button:disabled,
.secondary-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.error {
  color: #b42318;
  margin-bottom: 16px;
}

.success {
  color: #16703c;
  margin-bottom: 16px;
}

.notice h2 {
  margin-bottom: 20px;
}

.notice p {
  margin-bottom: 12px;
}

.approval-notice,
.status-panel {
  padding: 20px;
  background: #f7f7f7;
  border: 1px solid #e8e8e8;
  border-radius: 6px;
  margin: 22px 0;
}

.status-panel h3 {
  margin-bottom: 12px;
}

.status-panel p,
.approval-notice p {
  margin-top: 8px;
  line-height: 1.6;
}

.pending-panel {
  background: #fff8e9;
  border-color: #e8d6ac;
}

.active-panel {
  background: #f0f8f2;
  border-color: #b9dfc4;
}

.restricted-panel {
  background: #fff3f3;
  border-color: #e9bcbc;
}

.reason {
  background: #fff;
  padding: 16px;
  margin: 16px 0;
  border-radius: 5px;
  overflow-wrap: anywhere;
  white-space: pre-wrap;
}

.store-status {
  display: inline-block;
  padding: 5px 10px;
  margin-left: 6px;
  border-radius: 4px;
  font-size: 13px;
  font-weight: 600;
  text-transform: capitalize;
}

.status-pending {
  background: #fff4dc;
  color: #946200;
}

.status-active {
  background: #e5f5e9;
  color: #16703c;
}

.status-suspended,
.status-rejected {
  background: #fce8e8;
  color: #b42318;
}

@media (max-width: 640px) {
  .open-store {
    padding-top: 30px;
    padding-bottom: 40px;
  }

  .store-form,
  .notice {
    padding: 20px;
  }

  .primary-button,
  .secondary-button {
    width: 100%;
  }
}

.payment-options {
  border: 1px solid #dedede;
  border-radius: 8px;
  padding: 20px;
  margin: 25px 0;
}

.payment-options legend {
  font-weight: 700;
  padding: 0 8px;
}

.payment-intro {
  color: #666;
  font-size: 14px;
  line-height: 1.6;
  margin: 12px 0;
}

.payment-option {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  border: 1px solid #dedede;
  border-radius: 8px;
  padding: 16px;
  margin: 12px 0;
  cursor: pointer;
}

.payment-option:has(input:checked) {
  border-color: #222;
  background: #f7f7f7;
}

.payment-option input {
  width: auto;
  margin-top: 5px;
  accent-color: #222;
}

.payment-option strong {
  display: block;
  margin-bottom: 6px;
}

.payment-option small {
  display: block;
  color: #666;
  line-height: 1.6;
}


.subscription-payment-panel {
  background: #f8fafc;
  border: 1px solid #dbe3eb;
  border-radius: 12px;
  padding: 24px;
  margin: 20px 0;
}

.subscription-label {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 1.5px;
  color: #64748b;
}

.subscription-summary {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 24px;
  margin: 20px 0;
}

.subscription-total {
  font-size: 32px;
  font-weight: 700;
  color: #0f172a;
  margin: 18px 0 8px;
}

.subscription-payment-note {
  font-size: 13px;
  color: #64748b;
  margin-top: 12px;
}

.subscription-payment-panel button:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}


.portal-intro {
  color: #64748b;
  margin-bottom: 24px;
  line-height: 1.6;
}

.application-progress,
.application-package {
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 24px;
  margin: 24px 0;
  background: #ffffff;
}

.application-progress h3 {
  margin-bottom: 20px;
}

.application-step {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 0;
  border-bottom: 1px solid #f1f5f9;
  font-size: 14px;
}

.application-step:last-child {
  border-bottom: none;
}

.step-number {
  display: grid;
  place-items: center;
  width: 30px;
  height: 30px;
  flex-shrink: 0;
  border-radius: 50%;
  background: #f1f5f9;
  color: #64748b;
  font-weight: 600;
}

.step-number.completed {
  background: #dcfce7;
  color: #15803d;
}

.step-status {
  margin-left: auto;
  font-size: 12px;
  color: #64748b;
}

.step-status.completed {
  color: #15803d;
}

.package-label {
  display: block;
  font-size: 11px;
  letter-spacing: 1.2px;
  font-weight: 700;
  color: #64748b;
  margin-bottom: 12px;
}

.package-price {
  font-size: 32px;
  font-weight: 700;
  color: #0f172a;
  margin: 16px 0;
}

.package-price small {
  font-size: 14px;
  font-weight: 400;
  color: #64748b;
}

.primary-button:disabled {
  opacity: .5;
  cursor: not-allowed;
}

@media (max-width: 640px) {
  .application-progress,
  .application-package {
    padding: 16px;
  }

  .application-step {
    font-size: 12px;
  }
}


.business-centre-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 24px;
}

.business-centre-back {
  margin-right: auto;
  color: #475569;
  font-size: 14px;
  text-decoration: none;
}

.business-centre-back:hover {
  text-decoration: underline;
}

.application-saved-notice {
  padding: 14px 18px;
  margin-bottom: 24px;
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  border-radius: 8px;
  color: #166534;
  font-size: 14px;
  line-height: 1.6;
}

@media (max-width: 600px) {
  .business-centre-actions {
    justify-content: flex-start;
  }

  .business-centre-back {
    width: 100%;
  }
}


.subscription-package-selector {
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 24px;
  margin-top: 16px;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  background: #ffffff;
}

.subscription-package-selector h3 {
  margin: 0;
  font-size: 19px;
  color: #172033;
}

.subscription-package-selector label {
  font-size: 13px;
  font-weight: 600;
  color: #334155;
}

.subscription-package-selector select {
  width: 100%;
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #172033;
  font-size: 14px;
}

.subscription-package-price {
  display: flex;
  align-items: baseline;
  gap: 5px;
  padding: 16px 0;
}

.subscription-package-price strong {
  font-size: 34px;
  font-weight: 700;
  color: #172033;
}

.subscription-package-price span {
  color: #64748b;
  font-size: 14px;
}

.subscription-select-button {
  width: 100%;
  padding: 15px;
  border: 0;
  border-radius: 8px;
  background: #172033;
  color: #ffffff;
  font-weight: 600;
  cursor: pointer;
}

.subscription-select-button:hover {
  background: #334155;
}

.subscription-select-button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.subscription-security-note {
  color: #64748b;
  font-size: 12px;
  text-align: center;
}

.subscription-selection-error {
  padding: 12px;
  border-radius: 6px;
  background: #fef2f2;
  color: #b91c1c;
  font-size: 13px;
}

</style>
