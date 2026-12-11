<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { Plus, Save, X } from 'lucide-vue-next'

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

const extensions = ref([])
const visible = ref(false)
const busy = ref(false)
const loading = ref(false)
const error = ref('')
const message = ref('')
const editing = ref(null)

const form = reactive({
  domain_extension_id: '',
  operation: 'register',
  registration_years: 1,
  retail_price: '',
})

const canManage = computed(() =>
  props.permissions.includes('domains.pricing.manage')
)

const selectedExtension = computed(() =>
  extensions.value.find(
    item => Number(item.id) === Number(form.domain_extension_id)
  )
)

function toMinor(value) {
  const text = String(value).trim()

  if (!/^\d{1,7}(?:\.\d{1,2})?$/.test(text)) {
    throw new Error('Enter a valid GBP price with up to two decimal places.')
  }

  const [whole, fraction = ''] = text.split('.')

  const amount =
    Number(whole) * 100 +
    Number(fraction.padEnd(2, '0'))

  if (amount < 1 || amount > 100000000) {
    throw new Error('Retail price is outside the permitted range.')
  }

  return amount
}

async function loadExtensions() {
  if (!canManage.value || loading.value) return

  loading.value = true
  error.value = ''

  try {
    let page = 1
    const records = []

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
  if (!canManage.value || busy.value) return

  editing.value = null
  error.value = ''
  message.value = ''

  Object.assign(form, {
    domain_extension_id: '',
    operation: 'register',
    registration_years: 1,
    retail_price: '',
  })

  visible.value = true

  loadExtensions()
}

function edit(item) {
  if (
    !canManage.value ||
    busy.value ||
    item.is_active ||
    item.starts_at
  ) return

  editing.value = item
  error.value = ''
  message.value = ''

  Object.assign(form, {
    domain_extension_id: item.domain_extension_id,
    operation: item.operation,
    registration_years: item.registration_years,
    retail_price: (
      Number(item.retail_price_minor) / 100
    ).toFixed(2),
  })

  visible.value = true

  loadExtensions()
}

function close() {
  if (busy.value) return

  visible.value = false
  editing.value = null
  error.value = ''
}

async function save() {
  if (!canManage.value || busy.value) return

  busy.value = true
  error.value = ''
  message.value = ''

  try {
    const retailMinor = toMinor(form.retail_price)

    let response

    if (editing.value) {
      response = await domainRetailPricingApi.updatePrice(
        editing.value.id,
        {
          retail_price_minor: retailMinor,
        }
      )
    } else {
      if (!selectedExtension.value) {
        throw new Error('Select a domain extension.')
      }

      const years = Number(form.registration_years)

      if (
        !Number.isInteger(years) ||
        years < 1 ||
        years > 100
      ) {
        throw new Error('Enter a valid registration period.')
      }

      response = await domainRetailPricingApi.createPrice({
        domain_extension_id: Number(form.domain_extension_id),
        operation: form.operation,
        registration_years: years,
        retail_price_minor: retailMinor,
      })
    }

    message.value =
      response.message || 'Retail price saved successfully.'

    visible.value = false
    editing.value = null

    emit('saved')

  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}

defineExpose({
  create,
  edit,
})

onMounted(loadExtensions)
</script>

<template>
  <div v-if="canManage" class="price-editor">

    <button
      v-if="!visible"
      type="button"
      class="primary-button"
      @click="create"
    >
      <Plus :size="16" />
      Create Retail Price
    </button>

    <p v-if="message" class="success" role="status">
      {{ message }}
    </p>

    <form
      v-if="visible"
      class="editor-panel"
      @submit.prevent="save"
    >
      <div class="panel-heading">
        <h3>
          {{ editing ? 'Edit Retail Price' : 'Create Retail Price' }}
        </h3>

        <button
          type="button"
          class="secondary-button"
          :disabled="busy"
          @click="close"
        >
          <X :size="16" />
          Close
        </button>
      </div>

      <div class="form-grid">

        <label>
          Domain extension

          <select
            v-model="form.domain_extension_id"
            :disabled="Boolean(editing) || loading || busy"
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
          Pricing operation

          <select
            v-model="form.operation"
            :disabled="Boolean(editing) || busy"
          >
            <option value="register">Registration</option>
            <option value="renew">Renewal</option>
          </select>
        </label>

        <label>
          Period (years)

          <input
            v-model.number="form.registration_years"
            type="number"
            min="1"
            max="100"
            step="1"
            :disabled="Boolean(editing) || busy"
            required
          />
        </label>

        <label>
          Retail price (GBP)

          <input
            v-model="form.retail_price"
            type="text"
            inputmode="decimal"
            placeholder="14.99"
            :disabled="busy"
            required
          />
        </label>

      </div>

      <p v-if="selectedExtension" class="page-description">
        Supported period:
        {{ selectedExtension.minimum_years ?? 'Unverified' }}
        –
        {{ selectedExtension.maximum_years ?? 'Unverified' }}
        years.
      </p>

      <p class="page-description">
        New prices are saved as inactive drafts.
        Activation requires verified registrar costs and
        any necessary currency conversion.
      </p>

      <p v-if="error" class="error" role="alert">
        {{ error }}
      </p>

      <div class="editor-actions">

        <button
          type="button"
          class="secondary-button"
          :disabled="busy"
          @click="close"
        >
          Cancel
        </button>

        <button
          type="submit"
          class="primary-button"
          :disabled="busy || loading"
        >
          <Save :size="16" />

          {{ busy ? 'Saving...' : 'Save Draft' }}
        </button>

      </div>
    </form>
  </div>
</template>

<style scoped>
.price-editor {
  margin: 20px 0;
}

.editor-panel {
  padding: 24px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #f8fafc;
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
