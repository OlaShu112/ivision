<script setup>
import { ref, reactive, computed } from 'vue'
import { Plus, Save } from 'lucide-vue-next'

import {
  domainAdminApi,
  domainRetailPricingApi,
} from '@/services/domain-management/domainAdminApi'

const props = defineProps({
  permissions: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['saved'])

const visible = ref(false)
const busy = ref(false)
const loading = ref(false)
const error = ref('')
const message = ref('')
const editing = ref(null)
const extensions = ref([])

const allowed = computed(() =>
  props.permissions.includes('domains.promotions.manage')
)

const form = reactive({
  domain_extension_id: '',
  environment: 'production',
  name: '',
  code: '',
  discount_type: 'percentage',
  discount: '',
  starts_at: '',
  ends_at: '',
})

function localDate(value) {
  if (!value) return ''

  const date = new Date(value)

  if (!Number.isFinite(date.getTime())) return ''

  return new Date(
    date.getTime() - date.getTimezoneOffset() * 60000
  ).toISOString().slice(0, 16)
}

async function loadExtensions() {
  loading.value = true

  try {
    const records = []
    let page = 1

    while (true) {
      const response = await domainAdminApi.extensions({
        page,
        per_page: 100,
      })

      const paginator = Array.isArray(response.data)
        ? response
        : response.data

      if (!Array.isArray(paginator?.data)) {
        throw new Error('Unexpected extension response.')
      }

      records.push(...paginator.data)

      if (page >= Number(paginator.last_page || 1)) {
        break
      }

      page++
    }

    extensions.value = records
  } catch (exception) {
    error.value = exception.message
  } finally {
    loading.value = false
  }
}

function create() {
  if (!allowed.value || busy.value) return

  editing.value = null
  error.value = ''
  message.value = ''

  Object.assign(form, {
    domain_extension_id: '',
    environment: 'production',
    name: '',
    code: '',
    discount_type: 'percentage',
    discount: '',
    starts_at: '',
    ends_at: '',
  })

  visible.value = true
  loadExtensions()
}

function edit(item) {
  if (!allowed.value || busy.value || item.is_active) {
    return
  }

  editing.value = item
  error.value = ''
  message.value = ''

  Object.assign(form, {
    domain_extension_id: item.domain_extension_id,
    environment: item.environment,
    name: item.name,
    code: item.code || '',
    discount_type: item.discount_type,
    discount: (item.discount_value / 100).toFixed(2),
    starts_at: localDate(item.starts_at),
    ends_at: localDate(item.ends_at),
  })

  visible.value = true
  loadExtensions()
}

function discountMinor() {
  const value = String(form.discount).trim()

  if (!/^\d{1,7}(?:\.\d{1,2})?$/.test(value)) {
    throw new Error('Enter a valid discount amount.')
  }

  const [whole, fraction = ''] = value.split('.')

  const amount =
    Number(whole) * 100 +
    Number(fraction.padEnd(2, '0'))

  if (
    amount <= 0 ||
    amount > 100000000 ||
    (form.discount_type === 'percentage' && amount >= 10000)
  ) {
    throw new Error('The discount amount is outside the permitted range.')
  }

  return amount
}

async function save() {
  if (!allowed.value || busy.value) return

  busy.value = true
  error.value = ''

  try {
    const start = new Date(form.starts_at)
    const end = new Date(form.ends_at)

    if (
      !Number.isFinite(start.getTime()) ||
      !Number.isFinite(end.getTime()) ||
      end <= start ||
      end <= new Date()
    ) {
      throw new Error('Enter a valid promotional period.')
    }

    if (!form.name.trim() || !form.domain_extension_id) {
      throw new Error('Promotion name and extension are required.')
    }

    const body = {
      domain_extension_id: Number(form.domain_extension_id),
      environment: form.environment,
      name: form.name.trim(),
      code: form.code.trim().toUpperCase() || null,
      discount_type: form.discount_type,
      discount_value: discountMinor(),
      starts_at: start.toISOString(),
      ends_at: end.toISOString(),
    }

    const response = editing.value
      ? await domainRetailPricingApi.updatePromotion(
          editing.value.id,
          body
        )
      : await domainRetailPricingApi.createPromotion(body)

    message.value =
      response.message || 'Promotion saved successfully.'

    visible.value = false
    editing.value = null

    emit('saved')
  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}

defineExpose({ create, edit })
</script>

<template>
  <div v-if="allowed" class="promotion-editor">

    <button
      v-if="!visible"
      type="button"
      class="primary-button"
      @click="create"
    >
      <Plus :size="16" />
      Create Promotion
    </button>

    <p v-if="message" class="success" role="status">
      {{ message }}
    </p>

    <form
      v-if="visible"
      class="editor-panel"
      @submit.prevent="save"
    >
      <h3>
        {{ editing ? 'Edit Promotion' : 'Create Promotion' }}
      </h3>

      <fieldset :disabled="busy || loading">
        <div class="form-grid">

          <label>
            Promotion name

            <input
              v-model="form.name"
              maxlength="150"
              placeholder="New Business Domain Offer"
              required
            />
          </label>

          <label>
            Domain extension

            <select
              v-model="form.domain_extension_id"
              required
            >
              <option value="">Select extension</option>

              <option
                v-for="item in extensions"
                :key="item.id"
                :value="item.id"
              >
                .{{ item.extension }}
              </option>
            </select>
          </label>

          <label>
            Environment

            <select v-model="form.environment">
              <option value="production">Production</option>
              <option value="sandbox">Sandbox</option>
            </select>
          </label>

          <label>
            Discount code (optional)

            <input
              v-model="form.code"
              maxlength="100"
              placeholder="WELCOME20"
            />

            <small>
              Leave blank for an automatic promotion.
            </small>
          </label>

          <label>
            Discount type

            <select v-model="form.discount_type">
              <option value="percentage">
                Percentage (%)
              </option>

              <option value="fixed">
                Fixed amount (£)
              </option>
            </select>
          </label>

          <label>
            Discount amount

            <input
              v-model="form.discount"
              inputmode="decimal"
              placeholder="10.00"
              required
            />
          </label>

          <label>
            Starts

            <input
              v-model="form.starts_at"
              type="datetime-local"
              required
            />
          </label>

          <label>
            Ends

            <input
              v-model="form.ends_at"
              type="datetime-local"
              required
            />
          </label>

        </div>
      </fieldset>

      <p class="page-description">
        Promotions are saved as inactive drafts.
        Discounts apply to eligible domain registrations,
        not renewals.
      </p>

      <p v-if="error" class="error" role="alert">
        {{ error }}
      </p>

      <div class="editor-actions">

        <button
          type="button"
          class="secondary-button"
          :disabled="busy"
          @click="visible = false"
        >
          Cancel
        </button>

        <button
          type="submit"
          class="primary-button"
          :disabled="busy || loading"
        >
          <Save :size="16" />
          {{ busy ? 'Saving...' : 'Save Promotion' }}
        </button>

      </div>
    </form>
  </div>
</template>

<style scoped>
.promotion-editor {
  margin: 20px 0;
}

.editor-panel {
  padding: 24px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #f8fafc;
}

fieldset {
  padding: 0;
  margin: 0;
  border: 0;
  min-width: 0;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
  margin: 20px 0;
}

label {
  display: flex;
  flex-direction: column;
  gap: 8px;
  font-size: 14px;
  font-weight: 600;
}

input,
select {
  width: 100%;
  min-height: 44px;
  padding: 10px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: white;
  font: inherit;
}

small {
  color: #64748b;
  font-weight: 400;
}

.editor-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  margin-top: 20px;
}

.error {
  color: #b91c1c;
}

.success {
  color: #047857;
}

@media (max-width: 700px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
}
</style>
