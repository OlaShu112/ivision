<script setup>
import CountrySelect from './CountrySelect.vue'

/*
|--------------------------------------------------------------------------
| IVISION International Telephone Code Selector
|--------------------------------------------------------------------------
*/

defineProps({
  modelValue: {
    type: String,
    default: '',
  },

  label: {
    type: String,
    default: 'Dialling Code',
  },

  disabled: {
    type: Boolean,
    default: false,
  },

  required: {
    type: Boolean,
    default: false,
  },

  error: {
    type: String,
    default: '',
  },
})

const emit = defineEmits([
  'update:modelValue',
  'change',
])

/*
|--------------------------------------------------------------------------
| Telephone Region Selection
|--------------------------------------------------------------------------
*/

function handleChange(country) {
  emit('change', {
    country: country.code,
    name: country.name,
    dialCode: country.dialCode,
    flag: country.flag,
  })
}
</script>

<template>
  <div class="iv-phone-code-select">
    <CountrySelect
      :model-value="modelValue"
      :label="label"
      :disabled="disabled"
      :required="required"
      :error="error"
      :show-dial-code="true"
      :compact="true"
      reference-type="telephone"
      placeholder="Code"
      @update:model-value="
        emit('update:modelValue', $event)
      "
      @change="handleChange"
    />
  </div>
</template>

<style scoped>
.iv-phone-code-select {
  position: relative;
  width: 100%;
  min-width: 110px;
}

.iv-phone-code-select :deep(.iv-country-trigger) {
  justify-content: space-between;
  gap: 8px;
  min-height: 46px;
}

.iv-phone-code-select :deep(.iv-country-dial-code) {
  font-size: 14px;
  font-weight: 600;
  color: #0f172a;
}

.iv-phone-code-select :deep(.iv-country-dropdown) {
  width: max(100%, 300px);
  max-width: calc(100vw - 32px);
  right: auto;
}

.iv-phone-code-select :deep(.iv-country-option) {
  gap: 10px;
}

.iv-phone-code-select :deep(.iv-country-option-name) {
  font-size: 13px;
}

.iv-phone-code-select :deep(.iv-country-option-code) {
  font-size: 11px;
}

.iv-phone-code-select :deep(.iv-country-option .iv-country-dial-code) {
  font-size: 12px;
  color: #64748b;
}
</style>
