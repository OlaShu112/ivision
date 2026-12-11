
<script setup>
import { ref, reactive, computed, onMounted } from 'vue'

import {
  LayoutTemplate,
  RefreshCw,
  Plus,
  Save,
  Tag,
  AlertCircle,
} from 'lucide-vue-next'

import {
  adminTemplateApi,
  adminTemplatePricingApi,
  templateRegistrationApi,
  templatePriceWriteApi,
} from '@/api/websiteTemplates'

const templates = ref([])
const prices = ref([])
const selectedTemplate = ref(null)

const loading = ref(false)
const saving = ref(false)
const registering = ref(false)

const error = ref('')
const message = ref('')

const editingPriceId = ref(null)
const activationReason = ref('')

const form = reactive({
  price: '',
  discountType: 'none',
  discount: '',
  startsAt: '',
  endsAt: '',
  saleStartsAt: '',
  saleEndsAt: '',
  reason: '',
})

function toMinor(value) {
  const text = String(value).trim()

  if (!/^\d+(\.\d{1,2})?$/.test(text)) {
    return null
  }

  const amount = Math.round(Number(text) * 100)

  return Number.isSafeInteger(amount)
    ? amount
    : null
}

const standardMinor = computed(() =>
  toMinor(form.price)
)

const saleMinor = computed(() => {

  const original = standardMinor.value

  if (original === null || original < 0) {
    return null
  }

  if (form.discountType === 'none') {
    return null
  }

  const discount = Number(form.discount)

  if (
    form.discount === '' ||
    !Number.isFinite(discount) ||
    discount <= 0
  ) {
    return null
  }

  if (form.discountType === 'percentage') {

    if (discount > 100) return null

    return Math.round(
      original * (1 - discount / 100)
    )

  }

  if (form.discountType === 'fixed') {

    const amount = toMinor(form.discount)

    if (amount === null || amount > original) {
      return null
    }

    return original - amount

  }

  return null

})

const savingMinor = computed(() => {

  if (
    standardMinor.value === null ||
    saleMinor.value === null
  ) {
    return 0
  }

  return standardMinor.value - saleMinor.value

})

function money(amount) {

  if (amount === null || amount === undefined) {
    return 'Not configured'
  }

  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
  }).format(Number(amount) / 100)

}

function resetForm() {

  editingPriceId.value = null

  Object.assign(form, {
    price: '',
    discountType: 'none',
    discount: '',
    startsAt: '',
    endsAt: '',
    saleStartsAt: '',
    saleEndsAt: '',
    reason: '',
  })

}

function localDate(value) {

  if (!value) return ''

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) return ''

  const local = new Date(
    date.getTime() -
    date.getTimezoneOffset() * 60000
  )

  return local.toISOString().slice(0, 16)

}

function apiDate(value) {

  if (!value) return null

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {
    throw new Error('Invalid pricing date.')
  }

  return date.toISOString()

}

async function loadTemplates() {

  loading.value = true
  error.value = ''

  try {

    const response =
      await adminTemplateApi.catalogue({
        per_page: 50,
      })

    templates.value = response.data ?? []

  } catch (err) {

    error.value =
      err.message || 'Unable to load website templates.'

  } finally {

    loading.value = false

  }

}

async function loadPrices(template) {

  selectedTemplate.value = template
  activationReason.value = ''

  prices.value = []
  resetForm()
  error.value = ''

  loading.value = true

  try {

    const response =
      await adminTemplatePricingApi.prices(
        template.id,
        {
          per_page: 100,
        }
      )

    if (selectedTemplate.value?.id === template.id) {
      prices.value = response.data ?? []
    }

  } catch (err) {

    error.value =
      err.message || 'Unable to load template prices.'

  } finally {

    loading.value = false

  }

}

async function registerOfficial() {

  if (registering.value) return

  if (!window.confirm(
    'Register missing official IVISION templates as inactive drafts? Existing templates will be preserved.'
  )) {
    return
  }

  registering.value = true
  error.value = ''
  message.value = ''

  try {

    const response =
      await templateRegistrationApi.registerOfficial(true)

    message.value =
      response.message ||
      'Template registration completed.'

    await loadTemplates()

  } catch (err) {

    error.value =
      err.message || 'Registration failed.'

  } finally {

    registering.value = false

  }

}

function editPrice(price) {

  if (price.is_active || price.livemode) return

  editingPriceId.value = price.id

  form.price =
    (Number(price.price_minor) / 100).toFixed(2)

  form.discountType =
    price.sale_price_minor !== null &&
    price.sale_price_minor !== undefined
      ? 'fixed'
      : 'none'

  form.discount =
    form.discountType === 'fixed'
      ? (
          (
            Number(price.price_minor) -
            Number(price.sale_price_minor)
          ) / 100
        ).toFixed(2)
      : ''

  form.startsAt = localDate(price.starts_at)
  form.endsAt = localDate(price.ends_at)

  form.saleStartsAt =
    localDate(price.sale_starts_at)

  form.saleEndsAt =
    localDate(price.sale_ends_at)

  form.reason = ''

}

async function savePrice() {

  if (!selectedTemplate.value || saving.value) return

  error.value = ''
  message.value = ''

  if (
    standardMinor.value === null ||
    standardMinor.value > 99999999
  ) {

    error.value = 'Enter a valid standard price.'
    return

  }

  if (
    form.discountType !== 'none' &&
    (
      saleMinor.value === null ||
      saleMinor.value >= standardMinor.value
    )
  ) {

    error.value = 'Enter a valid promotional discount.'
    return

  }

  if (form.reason.trim().length < 5) {

    error.value =
      'Enter a reason of at least five characters.'

    return

  }

  saving.value = true

  try {

    const payload = {

      price_minor: standardMinor.value,

      sale_price_minor: saleMinor.value,

      starts_at: apiDate(form.startsAt),

      ends_at: apiDate(form.endsAt),

      sale_starts_at:
        form.discountType === 'none'
          ? null
          : apiDate(form.saleStartsAt),

      sale_ends_at:
        form.discountType === 'none'
          ? null
          : apiDate(form.saleEndsAt),

      reason: form.reason.trim(),

    }

    const template = selectedTemplate.value

    const response = editingPriceId.value

      ? await templatePriceWriteApi.update(
          template.id,
          editingPriceId.value,
          payload
        )

      : await templatePriceWriteApi.create(
          template.id,
          payload
        )

    await loadPrices(template)

    message.value =
      response.message || 'Draft price saved.'

  } catch (err) {

    error.value =
      err.message || 'Unable to save the draft price.'

  } finally {

    saving.value = false

  }

}

onMounted(loadTemplates)

async function openTemplatePricing(template) {
  try {
    await loadPrices(template)
  } finally {
    requestAnimationFrame(() => {
      document.querySelector('.pricing-section')
        ?.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        })
    })
  }
}


async function changePriceStatus(price) {
  if (
    !selectedTemplate.value ||
    saving.value ||
    loading.value ||
    price.livemode
  ) {
    return
  }

  const template = selectedTemplate.value
  const action = price.is_active
    ? 'deactivate'
    : 'activate'

  error.value = ''
  message.value = ''

  const reason = activationReason.value.trim()

  if (
    reason.trim().length < 5 ||
    reason.trim().length > 500
  ) {
    error.value =
      'Enter an activation or deactivation reason in the field above the pricing records.'
    return
  }

  if (!window.confirm(
    `Confirm ${action} of this test-mode price?`
  )) {
    return
  }

  saving.value = true
  error.value = ''
  message.value = ''

  try {
    if (price.is_active) {
      await adminTemplatePricingApi.deactivate(
        template.id,
        price.id,
        reason.trim()
      )
    } else {
      await adminTemplatePricingApi.activate(
        template.id,
        price.id,
        reason.trim()
      )
    }

    await loadPrices(template)

    activationReason.value = ''

    message.value =
      `Test-mode price ${action}d successfully.`

  } catch (err) {
    error.value =
      err.message ||
      'Unable to change the pricing status.'
  } finally {
    saving.value = false
  }
}

</script>

<template>
  <div class="template-admin">

    <header class="page-heading">

      <div>
        <h1>Website Templates</h1>

        <p>
          Manage IVISION website designs,
          pricing and promotional offers.
        </p>
      </div>

      <div class="heading-actions">

        <button
          class="secondary-button"
          :disabled="loading || saving || registering"
          @click="loadTemplates"
        >
          <RefreshCw :size="16" />
          Refresh
        </button>

        <button
          class="primary-button"
          :disabled="registering || saving || loading"
          @click="registerOfficial"
        >
          <Plus :size="16" />

          {{
            registering
              ? 'Registering...'
              : 'Synchronise Templates'
          }}
        </button>

      </div>

    </header>

    <div
      v-if="error"
      class="notice error-notice"
      role="alert"
    >
      <AlertCircle :size="18" />
      {{ error }}
    </div>

    <div
      v-if="message"
      class="notice success-notice"
      role="status"
    >
      {{ message }}
    </div>

    <section class="summary-grid">

      <article class="summary-card">
        <span>Total Templates</span>
        <strong>{{ templates.length }}</strong>
      </article>

      <article class="summary-card">
        <span>Published Templates</span>

        <strong>
          {{ templates.filter(t => t.is_active).length }}
        </strong>
      </article>

      <article class="summary-card">
        <span>Payment environment</span>
        <strong>Test</strong>
      </article>

      <article class="summary-card">
        <span>Template checkout</span>
        <strong>Disabled</strong>
      </article>

    </section>

    <p v-if="loading" role="status">
      Loading template information...
    </p>

    <section class="template-grid">

      <article
        v-for="template in templates"
        :key="template.id"
        class="template-card"
        :class="{
          selected:
            selectedTemplate?.id === template.id
        }"
      >

        <img
          v-if="template.preview_image"
          :src="template.preview_image"
          :alt="template.name"
          class="preview-image"
        />

        <div v-else class="image-placeholder">
          <LayoutTemplate :size="40" />
        </div>

        <div class="template-content">

          <span class="category">
            {{ template.category }}
          </span>

          <h2>{{ template.name }}</h2>

          <p>{{ template.short_description }}</p>

          <span class="status-label">
            {{ template.status === 'draft' ? 'Not Published' : template.status }}
          </span>

          <button
            class="secondary-button full-width"
            :disabled="loading || saving || registering"
            @click="openTemplatePricing(template)"
          >
            <Tag :size="16" />
            Manage Pricing
          </button>

        </div>

      </article>

    </section>

    <div
      v-if="!loading && !templates.length"
      class="panel"
    >
      No templates loaded. Register the official
      templates to begin.
    </div>

    <section
      v-if="selectedTemplate"
      class="pricing-section"
      style="scroll-margin-top: 100px"
    >

      <div class="panel">
        <strong>Stripe Test Mode</strong>

        <p>
          All prices are configured in GBP.
          No real payments will be collected.
        </p>

        <p
          v-if="error"
          role="alert"
          style="color: #b91c1c"
        >
          {{ error }}
        </p>

        <p
          v-if="message"
          role="status"
          style="color: #047857"
        >
          {{ message }}
        </p>

        <p v-if="loading" role="status">
          Loading template pricing...
        </p>
      </div>

      <div class="panel">

        <div class="panel-heading">

          <div>
            <h2>
              {{ selectedTemplate.name }} — Pricing
            </h2>

            <p>
              Configure standard and promotional prices.
            </p>
          </div>

          <button
            class="secondary-button"
            :disabled="saving"
            @click="resetForm"
          >
            <Plus :size="16" />
            New Price
          </button>

        </div>

        <form @submit.prevent="savePrice">

          <fieldset :disabled="saving || loading">

            <div class="form-grid">

              <label>
                Standard price (£)

                <input
                  v-model="form.price"
                  type="number"
                  min="0"
                  max="999999.99"
                  step="0.01"
                  required
                  placeholder="0.00"
                />
              </label>

              <label>
                Discount type

                <select v-model="form.discountType">
                  <option value="none">
                    No discount
                  </option>

                  <option value="percentage">
                    Percentage discount
                  </option>

                  <option value="fixed">
                    Fixed amount discount
                  </option>
                </select>
              </label>

              <label v-if="form.discountType !== 'none'">

                {{
                  form.discountType === 'percentage'
                    ? 'Discount (%)'
                    : 'Discount (£)'
                }}

                <input
                  v-model="form.discount"
                  type="number"
                  min="0.01"
                  :max="
                    form.discountType === 'percentage'
                      ? 100
                      : undefined
                  "
                  step="0.01"
                  required
                />

              </label>

              <label>
                Price starts

                <input
                  v-model="form.startsAt"
                  type="datetime-local"
                />
              </label>

              <label>
                Price ends

                <input
                  v-model="form.endsAt"
                  type="datetime-local"
                />
              </label>

              <template v-if="form.discountType !== 'none'">

                <label>
                  Promotion starts

                  <input
                    v-model="form.saleStartsAt"
                    type="datetime-local"
                  />
                </label>

                <label>
                  Promotion ends

                  <input
                    v-model="form.saleEndsAt"
                    type="datetime-local"
                  />
                </label>

              </template>

            </div>

            <div class="price-preview">

              <span>Calculated customer price</span>

              <strong>
                {{ standardMinor === null ? 'Enter a price' : money(saleMinor ?? standardMinor) }}
              </strong>

              <small v-if="savingMinor > 0">
                Customer saving: {{ money(savingMinor) }}
              </small>

            </div>

            <label>
              Reason for pricing change

              <textarea
                v-model="form.reason"
                required
                minlength="5"
                maxlength="500"
                rows="3"
                placeholder="Explain the pricing decision..."
              />
            </label>

            <button
              type="submit"
              class="primary-button"
              :disabled="saving || loading"
            >
              <Save :size="16" />

              {{
                saving
                  ? 'Saving...'
                  : editingPriceId
                    ? 'Update Price'
                    : 'Save Price'
              }}

            </button>

          </fieldset>

        </form>

        <p class="safety-note">
          New prices are saved as inactive test-mode pricing records.
          Saving a price does not activate checkout.
        </p>

      </div>

      <div class="panel">

        <h2>Existing Pricing Records</h2>

        <div
          style="
            padding: 20px;
            margin: 20px 0;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
          "
        >
          <h3>Price Activation Management</h3>

          <p>
            Enter a reason before activating or
            deactivating an existing price.
          </p>

          <label>
            Activation or deactivation reason

            <textarea
              v-model="activationReason"
              rows="3"
              maxlength="500"
              :disabled="saving || loading"
              placeholder="Enter the reason for changing the price status..."
              style="width: 100%; margin-top: 8px;"
            />
          </label>

          <small>
            {{ activationReason.trim().length }}/500 characters.
            Minimum 5 characters.
          </small>

          <p>
            Payment environment: <strong>Stripe Test Mode</strong>
          </p>
        </div>

        <p>
          Previous prices are retained for financial
          and administrative history.
        </p>

        <div class="table-wrapper">

          <table>

            <thead>
              <tr>
                <th>Standard price</th>
                <th>Promotional price</th>
                <th>Status</th>
                <th>Environment</th>
                <th>Action</th>
              </tr>
            </thead>

            <tbody>

              <tr
                v-for="price in prices"
                :key="price.id"
              >

                <td>
                  {{ money(price.price_minor) }}
                </td>

                <td>
                  {{ price.sale_price_minor == null ? 'No promotion' : money(price.sale_price_minor) }}
                </td>

                <td>
                  {{ price.is_active ? 'Active' : 'Inactive' }}
                </td>

                <td>
                  {{ price.livemode ? 'Live' : 'Test' }}
                </td>

                <td>
                  <button
                    class="secondary-button"
                    :disabled="
                      price.is_active ||
                      price.livemode ||
                      saving ||
                      loading
                    "
                    @click="editPrice(price)"
                  >
                    Edit Price
                  </button>

                  <button
                    type="button"
                    class="secondary-button"
                    :disabled="
                      price.livemode ||
                      saving ||
                      loading
                    "
                    @click="changePriceStatus(price)"
                  >
                    {{
                      price.is_active
                        ? 'Deactivate Price'
                        : 'Activate Price'
                    }}
                  </button>
                </td>

              </tr>

              <tr v-if="!prices.length">

                <td colspan="5">
                  No pricing records found.
                </td>

              </tr>

            </tbody>

          </table>

        </div>

      </div>

    </section>

  </div>
</template>

<style scoped>
.template-admin {
  display: grid;
  gap: 24px;
  color: inherit;
}

.page-heading,
.panel-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

h1 {
  font-size: 28px;
  font-weight: 700;
  margin: 0 0 8px;
}

h2 {
  font-size: 18px;
  font-weight: 600;
  margin: 8px 0;
}

p {
  color: #64748b;
  line-height: 1.6;
}

.heading-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.primary-button,
.secondary-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  border-radius: 7px;
  padding: 11px 16px;
  font-weight: 600;
  cursor: pointer;
}

.primary-button {
  background: #172b40;
  border: 1px solid #172b40;
  color: white;
}

.secondary-button {
  background: white;
  border: 1px solid #dce3eb;
  color: #172b40;
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.summary-card,
.panel,
.template-card {
  background: white;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
}

.summary-card {
  padding: 22px;
  display: grid;
  gap: 12px;
}

.summary-card span {
  color: #64748b;
  font-size: 13px;
}

.summary-card strong {
  font-size: 25px;
  color: #172b40;
}

.template-grid {
  display: grid;
  grid-template-columns: repeat(
    auto-fit,
    minmax(min(100%, 240px), 1fr)
  );
  gap: 20px;
}

.template-card {
  overflow: hidden;
}

.template-card.selected {
  outline: 2px solid #172b40;
}

.preview-image {
  width: 100%;
  aspect-ratio: 16 / 10;
  object-fit: cover;
  object-position: top;
}

.image-placeholder {
  min-height: 160px;
  display: grid;
  place-items: center;
  background: #f1f5f9;
  color: #64748b;
}

.template-content {
  padding: 18px;
  display: grid;
  gap: 10px;
}

.category {
  color: #64748b;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 1px;
}

.status-label {
  width: fit-content;
  background: #f1f5f9;
  color: #475569;
  padding: 5px 10px;
  border-radius: 5px;
  font-size: 12px;
  text-transform: capitalize;
}

.full-width {
  width: 100%;
}

.pricing-section {
  display: grid;
  gap: 24px;
}

.panel {
  padding: 24px;
}

fieldset {
  border: 0;
  padding: 0;
  margin: 20px 0 0;
  min-width: 0;
  display: grid;
  gap: 20px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
}

label {
  display: grid;
  gap: 8px;
  font-size: 14px;
  font-weight: 600;
}

input,
select,
textarea {
  box-sizing: border-box;
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  padding: 12px;
  font: inherit;
  background: white;
  color: #172b40;
}

input:focus,
select:focus,
textarea:focus,
button:focus-visible {
  outline: 2px solid #2563eb;
  outline-offset: 2px;
}

.price-preview {
  display: grid;
  gap: 8px;
  background: #f8fafc;
  padding: 20px;
  border-radius: 8px;
}

.price-preview strong {
  font-size: 32px;
  color: #172b40;
}

.notice {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 15px;
  border-radius: 8px;
}

.error-notice {
  background: #fef2f2;
  color: #991b1b;
}

.success-notice {
  background: #f0fdf4;
  color: #166534;
}

.safety-note {
  margin-top: 20px;
  font-size: 13px;
}

.table-wrapper {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

th,
td {
  padding: 15px;
  border-bottom: 1px solid #e2e8f0;
  white-space: nowrap;
}

th {
  background: #f8fafc;
  font-size: 13px;
}

@media (max-width: 900px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .summary-grid,
  .form-grid {
    grid-template-columns: 1fr;
  }

  .panel {
    padding: 16px;
  }
}
</style>
