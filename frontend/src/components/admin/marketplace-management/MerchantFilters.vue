<script setup>
import { reactive, watch } from 'vue'
import { Search, RotateCcw } from 'lucide-vue-next'

const props = defineProps({
  filters: {
    type: Object,
    default: () => ({}),
  },
  categories: {
    type: Array,
    default: () => [],
  },
  loading: Boolean,
})

const emit = defineEmits(['apply', 'reset'])

function defaults() {
  return {
    search: '',
    status: '',
    merchant_status: '',
    verification_status: '',
    email_verification: '',
    payment_status: '',
    business_category_id: '',
    date_from: '',
    date_to: '',
    sort_by: 'created_at',
    sort_direction: 'desc',
    per_page: 25,
  }
}

const form = reactive({
  ...defaults(),
  ...props.filters,
})

watch(
  () => props.filters,
  value => Object.assign(form, defaults(), value),
  { deep: true }
)

function apply() {
  emit('apply', {
    ...form,
    search: form.search.trim(),
    page: 1,
  })
}

function reset() {
  Object.assign(form, defaults())

  emit('reset', {
    ...form,
    page: 1,
  })
}
</script>

<template>
  <section class="mm-card">
    <h2>Search and Filter Merchants</h2>

    <p>
      Find independent merchants using business,
      verification and payment information.
    </p>

    <form @submit.prevent="apply">
      <fieldset
        class="mm-filters"
        :disabled="loading"
      >
        <div class="mm-field">
          <label for="merchant-search">Search</label>
          <input
            id="merchant-search"
            v-model="form.search"
            maxlength="150"
            placeholder="Name, email or reference"
          />
        </div>

        <div class="mm-field">
          <label for="merchant-store-status">
            Storefront Status
          </label>
          <select
            id="merchant-store-status"
            v-model="form.status"
          >
            <option value="">All statuses</option>
            <option value="active">Active</option>
            <option value="pending">Pending</option>
            <option value="suspended">Suspended</option>
            <option value="rejected">Rejected</option>
          </select>
        </div>

        <div class="mm-field">
          <label for="merchant-operational-status">
            Merchant Profile Status
          </label>
          <select
            id="merchant-operational-status"
            v-model="form.merchant_status"
          >
            <option value="">All statuses</option>
            <option value="active">Active</option>
            <option value="suspended">Suspended</option>
            <option value="not_initialised">
              Not initialised
            </option>
          </select>
        </div>

        <div class="mm-field">
          <label for="merchant-verification">
            Merchant Verification
          </label>
          <select
            id="merchant-verification"
            v-model="form.verification_status"
          >
            <option value="">All statuses</option>
            <option value="unverified">Unverified</option>
            <option value="pending">Pending review</option>
            <option value="verified">Verified</option>
            <option value="rejected">Rejected</option>
            <option value="not_initialised">
              Not initialised
            </option>
          </select>
        </div>

        <div class="mm-field">
          <label for="merchant-email-status">
            Email Verification
          </label>
          <select
            id="merchant-email-status"
            v-model="form.email_verification"
          >
            <option value="">All merchants</option>
            <option value="verified">Verified</option>
            <option value="unverified">Unverified</option>
          </select>
        </div>

        <div class="mm-field">
          <label for="merchant-payment-status">
            Stripe Charges
          </label>
          <select
            id="merchant-payment-status"
            v-model="form.payment_status"
          >
            <option value="">All payment accounts</option>
            <option value="enabled">Enabled</option>
            <option value="disabled">Disabled</option>
            <option value="not_configured">
              Not configured
            </option>
          </select>
        </div>

        <div class="mm-field">
          <label for="merchant-category">
            Business Category
          </label>
          <select
            id="merchant-category"
            v-model="form.business_category_id"
          >
            <option value="">All categories</option>
            <option
              v-for="category in categories"
              :key="category.id"
              :value="category.id"
            >
              {{ category.name }}
            </option>
          </select>
        </div>

        <div class="mm-field">
          <label for="merchant-page-size">
            Results per Page
          </label>
          <select
            id="merchant-page-size"
            v-model.number="form.per_page"
          >
            <option :value="10">10 results</option>
            <option :value="25">25 results</option>
            <option :value="50">50 results</option>
            <option :value="100">100 results</option>
          </select>
        </div>

        <div class="mm-field">
          <label for="merchant-date-from">
            Registered From
          </label>
          <input
            id="merchant-date-from"
            v-model="form.date_from"
            type="date"
            :max="form.date_to || undefined"
          />
        </div>

        <div class="mm-field">
          <label for="merchant-date-to">
            Registered To
          </label>
          <input
            id="merchant-date-to"
            v-model="form.date_to"
            type="date"
            :min="form.date_from || undefined"
          />
        </div>

        <div class="mm-field">
          <label for="merchant-sort-direction">
            Registration Order
          </label>
          <select
            id="merchant-sort-direction"
            v-model="form.sort_direction"
          >
            <option value="desc">Newest first</option>
            <option value="asc">Oldest first</option>
          </select>
        </div>
      </fieldset>

      <div class="mm-actions">
        <button
          class="mm-button mm-button--primary"
          type="submit"
          :disabled="loading"
        >
          <Search :size="15" />
          Apply Filters
        </button>

        <button
          class="mm-button"
          type="button"
          :disabled="loading"
          @click="reset"
        >
          <RotateCcw :size="15" />
          Reset Filters
        </button>
      </div>
    </form>
  </section>
</template>
