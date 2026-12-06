<script setup>
import { reactive, computed, watch, ref } from 'vue'

import {
  Store,
  User,
  Palette,
  CreditCard,
  ShieldCheck,
  Search,
  Save,
  LoaderCircle,
  AlertCircle,
} from 'lucide-vue-next'

const props = defineProps({
  mode: {
    type: String,
    default: 'create',
    validator: value => ['create', 'edit'].includes(value),
  },

  initialValues: {
    type: Object,
    default: () => ({}),
  },

  owners: {
    type: Array,
    default: () => [],
  },

  categories: {
    type: Array,
    default: () => [],
  },

  errors: {
    type: Object,
    default: () => ({}),
  },

  submitting: {
    type: Boolean,
    default: false,
  },

  searchingOwners: {
    type: Boolean,
    default: false,
  },

  ownerSearchError: {
    type: String,
    default: '',
  },
})

const emit = defineEmits([
  'submit',
  'cancel',
  'search-owners',
])

const isCreate = computed(() => props.mode === 'create')

const ownerSearch = ref('')

function defaults() {
  return {
    user_id: '',
    name: '',
    business_category_id: '',
    tagline: '',
    accent: '#1a1a1a',
    payment_mode: 'not_configured',
  }
}

const form = reactive({
  ...defaults(),
  ...props.initialValues,
  tagline: props.initialValues.tagline || '',
  accent: props.initialValues.accent || '#1a1a1a',
})

watch(
  () => props.initialValues,
  values => {
    Object.assign(form, defaults(), values)

    form.tagline = form.tagline || ''

    form.accent = form.accent || '#1a1a1a'
  },
  { deep: true }
)

const paymentModes = [
  {
    value: 'platform',
    title: 'IVISION Platform Payments',
    description:
      'Use the IVISION platform payment infrastructure, subject to payment onboarding.',
  },

  {
    value: 'independent',
    title: 'Independent Payments',
    description:
      'The business intends to configure its own supported payment arrangements.',
  },

  {
    value: 'not_configured',
    title: 'Configure Later',
    description:
      'Register the storefront without enabling customer checkout.',
  },
]

function fieldError(field) {
  const error = props.errors?.[field]

  return Array.isArray(error)
    ? error[0]
    : error || ''
}

function searchOwners() {
  emit('search-owners', ownerSearch.value.trim())
}

function submitForm() {
  if (props.submitting) return

  const branding = {
    tagline: form.tagline.trim() || null,
    accent: form.accent,
  }

  if (isCreate.value) {
    emit('submit', {
      user_id: Number(form.user_id),
      name: form.name.trim(),
      business_category_id:
        Number(form.business_category_id),
      payment_mode: form.payment_mode,
      ...branding,
    })

    return
  }

  emit('submit', branding)
}
</script>

<template>
  <form
    class="storefront-form"
    @submit.prevent="submitForm"
  >

    <fieldset :disabled="submitting">

      <!-- Business Owner -->

      <section
        v-if="isCreate"
        class="form-section"
      >
        <header class="section-heading">
          <User :size="21" />

          <div>
            <h3>Business Ownership</h3>
            <p>
              Select an eligible registered customer
              to own this storefront.
            </p>
          </div>
        </header>

        <div class="field">
          <label for="owner-search">
            Find business owner
          </label>

          <div class="search-group">
            <input
              id="owner-search"
              v-model="ownerSearch"
              type="search"
              maxlength="150"
              placeholder="Search by name or email"
              @keydown.enter.prevent="searchOwners"
            />

            <button
              type="button"
              class="button button-secondary"
              :disabled="searchingOwners"
              @click="searchOwners"
            >
              <LoaderCircle
                v-if="searchingOwners"
                :size="16"
                class="spinner"
              />

              <Search v-else :size="16" />

              Search
            </button>
          </div>

          <span
            v-if="ownerSearchError"
            class="field-error"
            role="alert"
          >
            {{ ownerSearchError }}
          </span>
        </div>

        <div class="field">
          <label for="storefront-owner">
            Business owner *
          </label>

          <select
            id="storefront-owner"
            v-model="form.user_id"
            required
          >
            <option value="" disabled>
              Select an eligible customer
            </option>

            <option
              v-for="owner in owners"
              :key="owner.id"
              :value="owner.id"
            >
              {{ owner.name }} — {{ owner.email }}
            </option>
          </select>

          <span
            v-if="fieldError('user_id')"
            class="field-error"
          >
            {{ fieldError('user_id') }}
          </span>

          <small>
            Customers who already own a storefront
            are not eligible.
          </small>
        </div>
      </section>

      <!-- Business Information -->

      <section class="form-section">

        <header class="section-heading">
          <Store :size="21" />

          <div>
            <h3>Business Information</h3>
            <p>
              Storefront identity and business classification.
            </p>
          </div>
        </header>

        <div class="form-grid">

          <div class="field">
            <label for="storefront-name">
              Storefront name *
            </label>

            <input
              id="storefront-name"
              v-model="form.name"
              type="text"
              minlength="2"
              maxlength="120"
              :readonly="!isCreate"
              required
            />

            <span
              v-if="fieldError('name')"
              class="field-error"
            >
              {{ fieldError('name') }}
            </span>
          </div>

          <div
            v-if="isCreate"
            class="field"
          >
            <label for="business-category">
              Business category *
            </label>

            <select
              id="business-category"
              v-model="form.business_category_id"
              required
            >
              <option value="" disabled>
                Select business category
              </option>

              <option
                v-for="category in categories"
                :key="category.id"
                :value="category.id"
              >
                {{ category.name }}
              </option>
            </select>

            <span
              v-if="fieldError('business_category_id')"
              class="field-error"
            >
              {{ fieldError('business_category_id') }}
            </span>
          </div>

          <div v-else class="field">
            <label>Business category</label>

            <div class="readonly-value">
              {{
                initialValues.business_category_name ||
                initialValues.type ||
                'Uncategorised'
              }}
            </div>
          </div>

          <div
            v-if="!isCreate"
            class="field"
          >
            <label>Business owner</label>

            <div class="readonly-value">
              {{ initialValues.owner_name || '—' }}
            </div>
          </div>

          <div
            v-if="!isCreate"
            class="field"
          >
            <label>Storefront slug</label>

            <div class="readonly-value">
              {{ initialValues.slug || '—' }}
            </div>
          </div>

        </div>
      </section>

      <!-- Storefront Branding -->

      <section class="form-section">

        <header class="section-heading">
          <Palette :size="21" />

          <div>
            <h3>Storefront Branding</h3>
            <p>
              Configure the business tagline
              and visual accent colour.
            </p>
          </div>
        </header>

        <div class="field">
          <label for="storefront-tagline">
            Business tagline
          </label>

          <textarea
            id="storefront-tagline"
            v-model="form.tagline"
            rows="3"
            maxlength="255"
            placeholder="A short description of the business"
          />

          <div class="field-footer">
            <span
              v-if="fieldError('tagline')"
              class="field-error"
            >
              {{ fieldError('tagline') }}
            </span>

            <small>
              {{ form.tagline.length }} / 255
            </small>
          </div>
        </div>

        <div class="field">
          <label for="storefront-accent">
            Brand accent colour *
          </label>

          <div class="colour-group">
            <input
              v-model="form.accent"
              type="color"
              aria-label="Select brand accent colour"
            />

            <input
              id="storefront-accent"
              v-model="form.accent"
              type="text"
              maxlength="7"
              pattern="#[0-9a-fA-F]{6}"
              required
            />
          </div>

          <span
            v-if="fieldError('accent')"
            class="field-error"
          >
            {{ fieldError('accent') }}
          </span>
        </div>

        <div class="brand-preview">
          <div
            class="preview-accent"
            :style="{
              backgroundColor:
                /^#[0-9a-fA-F]{6}$/.test(form.accent)
                  ? form.accent
                  : '#1a1a1a',
            }"
          />

          <div>
            <strong>
              {{ form.name || 'Your Storefront' }}
            </strong>

            <p>
              {{ form.tagline || 'Your business tagline' }}
            </p>
          </div>
        </div>

      </section>

      <!-- Payment Configuration -->

      <section
        v-if="isCreate"
        class="form-section"
      >
        <header class="section-heading">
          <CreditCard :size="21" />

          <div>
            <h3>Payment Configuration</h3>
            <p>
              Select the preferred payment arrangement.
              Checkout remains disabled until configured.
            </p>
          </div>
        </header>

        <label
          v-for="option in paymentModes"
          :key="option.value"
          class="payment-option"
          :class="{
            selected: form.payment_mode === option.value,
          }"
        >
          <input
            v-model="form.payment_mode"
            type="radio"
            name="payment_mode"
            :value="option.value"
          />

          <div>
            <strong>{{ option.title }}</strong>
            <p>{{ option.description }}</p>
          </div>
        </label>

        <span
          v-if="fieldError('payment_mode')"
          class="field-error"
        >
          {{ fieldError('payment_mode') }}
        </span>
      </section>

      <!-- Governance Notice -->

      <section class="governance-notice">
        <ShieldCheck :size="22" />

        <div>
          <strong>Administrative Governance</strong>

          <p v-if="isCreate">
            New storefronts are registered with pending
            status and require separate administrative approval.
          </p>

          <p v-else>
            Ownership, business identity, payment settings
            and lifecycle status cannot be changed through
            this form.
          </p>
        </div>
      </section>

      <!-- Form Actions -->

      <footer class="form-actions">

        <button
          type="button"
          class="button button-secondary"
          @click="emit('cancel')"
        >
          Cancel
        </button>

        <button
          type="submit"
          class="button button-primary"
          :disabled="submitting"
        >
          <LoaderCircle
            v-if="submitting"
            :size="16"
            class="spinner"
          />

          <Save v-else :size="16" />

          {{
            submitting
              ? 'Saving...'
              : isCreate
                ? 'Create Storefront'
                : 'Save Changes'
          }}
        </button>

      </footer>

    </fieldset>

  </form>
</template>

<style scoped>
fieldset {
  display: flex;
  flex-direction: column;
  gap: 20px;
  border: 0;
  padding: 0;
  margin: 0;
  min-width: 0;
}

.form-section {
  display: flex;
  flex-direction: column;
  gap: 20px;
  padding: 24px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.section-heading {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding-bottom: 17px;
  border-bottom: 1px solid #e2e8f0;
  color: #475569;
}

.section-heading h3 {
  margin: 0 0 5px;
  font-size: 15px;
  color: #172033;
}

.section-heading p,
.payment-option p,
.governance-notice p {
  margin: 0;
  color: #64748b;
  font-size: 12px;
  line-height: 1.7;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.field label {
  font-size: 12px;
  font-weight: 600;
  color: #334155;
}

.field input,
.field select,
.field textarea,
.readonly-value {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #ffffff;
  color: #172033;
  font: inherit;
  font-size: 13px;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
  outline: 2px solid #94a3b8;
  outline-offset: 1px;
}

.field input[readonly],
.readonly-value {
  background: #f8fafc;
  color: #64748b;
}

.field textarea {
  resize: vertical;
}

.field small {
  font-size: 11px;
  color: #64748b;
}

.field-error {
  color: #b91c1c;
  font-size: 12px;
}

.field-footer {
  display: flex;
  justify-content: space-between;
  gap: 10px;
}

.field-footer small {
  margin-left: auto;
}

.search-group,
.colour-group {
  display: flex;
  align-items: center;
  gap: 10px;
}

.colour-group input[type="color"] {
  width: 52px;
  height: 44px;
  flex-shrink: 0;
  padding: 4px;
  cursor: pointer;
}

.brand-preview {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 20px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #f8fafc;
}

.preview-accent {
  width: 48px;
  height: 48px;
  flex-shrink: 0;
  border-radius: 8px;
}

.brand-preview strong {
  color: #172033;
  font-size: 15px;
}

.brand-preview p {
  margin: 5px 0 0;
  color: #64748b;
  font-size: 12px;
  overflow-wrap: anywhere;
}

.payment-option {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 16px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  cursor: pointer;
}

.payment-option.selected {
  border-color: #475569;
  background: #f8fafc;
}

.payment-option strong {
  display: block;
  margin-bottom: 5px;
  color: #334155;
  font-size: 13px;
}

.payment-option input {
  accent-color: #172033;
}

.governance-notice {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 20px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #f8fafc;
  color: #475569;
}

.governance-notice strong {
  display: block;
  margin-bottom: 6px;
  font-size: 13px;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 12px;
}

.button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 17px;
  border-radius: 7px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  white-space: nowrap;
}

.button-primary {
  background: #172033;
  border: 1px solid #172033;
  color: #ffffff;
}

.button-secondary {
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #334155;
}

.button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.spinner {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .spinner {
    animation: none;
  }
}

@media (max-width: 650px) {
  .form-grid {
    grid-template-columns: 1fr;
  }

  .form-section {
    padding: 17px;
  }

  .search-group {
    flex-wrap: wrap;
  }
}
</style>
