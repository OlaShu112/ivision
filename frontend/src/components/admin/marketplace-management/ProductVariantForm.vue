<script setup>
import { reactive, ref } from 'vue'
import { Plus, Trash2, Save } from 'lucide-vue-next'

import './catalogue-directory.css'

const props = defineProps({
  variant: {
    type: Object,
    default: null,
  },

  product: {
    type: Object,
    required: true,
  },

  saving: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['submit', 'cancel'])

const form = reactive({
  sku: props.variant?.sku || '',
  size_label: props.variant?.size_label
    || props.variant?.label
    || '',
  price: props.variant?.price ?? '',
  low_stock_threshold:
    props.variant?.low_stock_threshold ?? 5,
})

const attributes = ref(
  Object.entries(props.variant?.attributes || {})
    .map(([key, value]) => ({
      key,
      value: String(value ?? ''),
    }))
)

const error = ref('')

function addAttribute() {
  if (attributes.value.length >= 30) return

  attributes.value.push({
    key: '',
    value: '',
  })
}

function submit() {
  error.value = ''

  const entries = attributes.value.map(item => [
    item.key.trim(),
    item.value.trim(),
  ])

  const keys = entries.map(([key]) => key)

  if (
    keys.some(key => !key) ||
    new Set(keys).size !== keys.length
  ) {
    error.value = 'Attribute names must be unique and cannot be empty.'
    return
  }

  const payload = {
    sku: form.sku.trim().toUpperCase(),
    size_label: form.size_label.trim(),
    low_stock_threshold: Number(form.low_stock_threshold),
    attributes: Object.fromEntries(entries),
    approval_version: Number(props.product.approval_version),
  }

  if (!props.variant) {
    payload.product_id = props.product.id
    payload.price = form.price
  }

  emit('submit', payload)
}
</script>

<template>
  <form class="cd-page" @submit.prevent="submit">

    <div v-if="error" class="cd-error">
      {{ error }}
    </div>

    <article class="cd-card">

      <h2>Variant Information</h2>

      <p class="cd-muted">
        Product: {{ product.name }}
      </p>

      <div class="cd-form">

        <label class="cd-field">
          SKU

          <input
            v-model="form.sku"
            maxlength="120"
            placeholder="SKU-001"
            required
          />
        </label>

        <label class="cd-field">
          Variant Name

          <input
            v-model="form.size_label"
            maxlength="60"
            placeholder="Black / XL"
            required
          />
        </label>

        <label v-if="!variant" class="cd-field">
          Initial Price

          <input
            v-model="form.price"
            type="number"
            min="0"
            max="99999999.99"
            step="0.01"
            required
          />
        </label>

        <label class="cd-field">
          Low-stock Threshold

          <input
            v-model.number="form.low_stock_threshold"
            type="number"
            min="0"
            max="1000000"
            required
          />
        </label>

      </div>

    </article>

    <article class="cd-card">

      <div class="cd-header">
        <div>
          <h2>Variant Attributes</h2>

          <p>
            Define colours, materials, sizes and other
            industry-specific characteristics.
          </p>
        </div>

        <button
          type="button"
          class="cd-button"
          :disabled="attributes.length >= 30 || saving"
          @click="addAttribute"
        >
          <Plus :size="15" />
          Add Attribute
        </button>
      </div>

      <div
        v-for="(attribute, index) in attributes"
        :key="index"
        class="cd-toolbar"
        style="margin-top: 16px"
      >
        <input
          v-model="attribute.key"
          placeholder="Attribute name"
          aria-label="Attribute name"
          maxlength="100"
          required
        />

        <input
          v-model="attribute.value"
          placeholder="Attribute value"
          aria-label="Attribute value"
          maxlength="255"
        />

        <button
          type="button"
          class="cd-button cd-danger"
          aria-label="Remove attribute"
          :disabled="saving"
          @click="attributes.splice(index, 1)"
        >
          <Trash2 :size="15" />
        </button>
      </div>

      <div v-if="!attributes.length" class="cd-empty">
        No additional attributes configured.
      </div>

    </article>

    <div class="cd-notice">
      Existing prices and stock quantities are managed
      separately through Pricing Management and Inventory
      Stock Adjustments.
    </div>

    <div class="cd-actions">

      <button
        type="button"
        class="cd-button"
        :disabled="saving"
        @click="emit('cancel')"
      >
        Cancel
      </button>

      <button
        type="submit"
        class="cd-button cd-primary"
        :disabled="saving"
      >
        <Save :size="15" />

        {{ saving
          ? 'Saving...'
          : variant
            ? 'Save Changes'
            : 'Create Variant'
        }}
      </button>

    </div>

  </form>
</template>
