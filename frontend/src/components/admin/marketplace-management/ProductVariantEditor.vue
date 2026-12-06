<script setup>
defineProps({
  modelValue: {
    type: Array,
    required: true,
  },
  disabled: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['update:modelValue'])

function addVariant(variants) {
  if (variants.length >= 100) return

  emit('update:modelValue', [
    ...variants,
    {
      sku: '',
      size_label: '',
      price: '',
      stock: 0,
      low_stock_threshold: 5,
    },
  ])
}

function updateVariant(variants, index, field, value) {
  emit(
    'update:modelValue',
    variants.map((variant, position) =>
      position === index
        ? { ...variant, [field]: value }
        : variant
    )
  )
}

function removeVariant(variants, index) {
  if (variants.length <= 1) return

  emit(
    'update:modelValue',
    variants.filter((_, position) => position !== index)
  )
}
</script>

<template>
  <section class="variant-editor">

    <div class="section-heading">
      <div>
        <h3>Product Variants</h3>
        <p>Configure product options, prices and opening stock.</p>
      </div>

      <button
        type="button"
        :disabled="disabled || modelValue.length >= 100"
        @click="addVariant(modelValue)"
      >
        + Add Variant
      </button>
    </div>

    <div
      v-for="(variant, index) in modelValue"
      :key="index"
      class="variant-card"
    >
      <div class="section-heading">
        <strong>Variant {{ index + 1 }}</strong>

        <button
          type="button"
          class="remove-button"
          :disabled="disabled || modelValue.length <= 1"
          @click="removeVariant(modelValue, index)"
        >
          Remove
        </button>
      </div>

      <div class="variant-grid">

        <label>
          SKU
          <input
            :value="variant.sku"
            :disabled="disabled"
            required
            maxlength="100"
            placeholder="SKU-001"
            @input="updateVariant(
              modelValue, index, 'sku', $event.target.value
            )"
          />
        </label>

        <label>
          Variant label
          <input
            :value="variant.size_label"
            :disabled="disabled"
            required
            maxlength="60"
            placeholder="Size, colour or specification"
            @input="updateVariant(
              modelValue, index, 'size_label', $event.target.value
            )"
          />
        </label>

        <label>
          Price
          <input
            type="number"
            min="0.01"
            max="100000"
            step="0.01"
            required
            :value="variant.price"
            :disabled="disabled"
            @input="updateVariant(
              modelValue, index, 'price', $event.target.value
            )"
          />
        </label>

        <label>
          Opening stock
          <input
            type="number"
            min="0"
            max="100000"
            step="1"
            required
            :value="variant.stock"
            :disabled="disabled"
            @input="updateVariant(
              modelValue, index, 'stock', $event.target.value
            )"
          />
        </label>

        <label>
          Low-stock threshold
          <input
            type="number"
            min="0"
            max="100000"
            step="1"
            :value="variant.low_stock_threshold"
            :disabled="disabled"
            @input="updateVariant(
              modelValue,
              index,
              'low_stock_threshold',
              $event.target.value
            )"
          />
        </label>

      </div>
    </div>
  </section>
</template>

<style scoped>
.variant-editor {
  display: grid;
  gap: 16px;
}

.section-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.section-heading h3 {
  margin: 0;
  color: #172033;
  font-size: 16px;
}

.section-heading p {
  margin: 6px 0 0;
  color: #64748b;
  font-size: 13px;
}

.variant-card {
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 18px;
  background: #fff;
}

.variant-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
  margin-top: 16px;
}

label {
  display: grid;
  gap: 7px;
  font-size: 13px;
  font-weight: 500;
  color: #334155;
}

input {
  width: 100%;
  box-sizing: border-box;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  padding: 10px 12px;
  font: inherit;
  background: #fff;
}

button {
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  padding: 9px 14px;
  background: #fff;
  cursor: pointer;
}

button:disabled {
  opacity: .5;
  cursor: not-allowed;
}

.remove-button {
  color: #b91c1c;
}

@media (max-width: 640px) {
  .variant-grid {
    grid-template-columns: 1fr;
  }

  .section-heading {
    flex-wrap: wrap;
  }
}
</style>
