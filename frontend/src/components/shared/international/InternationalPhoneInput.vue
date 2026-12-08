<script setup>
import {
  computed,
  ref,
  watch,
  useId,
} from 'vue'

import {
  Phone,
  CircleCheck,
} from 'lucide-vue-next'

import PhoneCodeSelect from './PhoneCodeSelect.vue'

import {
  getTelephoneRegion,
  getDialCode,
  isValidTelephoneRegion,
} from '../../../utils/international/countries.js'

import {
  parsePhone,
  normalizePhone,
  formatNationalPhone,
  formatPhoneAsYouType,
  detectPhoneCountry,
} from '../../../utils/international/phone.js'

/*
|--------------------------------------------------------------------------
| IVISION Shared International Telephone Input
|--------------------------------------------------------------------------
*/

const props = defineProps({
  modelValue: {
    type: String,
    default: '',
  },

  defaultCountry: {
    type: String,
    default: '',
  },

  label: {
    type: String,
    default: 'Telephone Number',
  },

  placeholder: {
    type: String,
    default: 'Enter telephone number',
  },

  required: {
    type: Boolean,
    default: false,
  },

  disabled: {
    type: Boolean,
    default: false,
  },

  error: {
    type: String,
    default: '',
  },

  showValidation: {
    type: Boolean,
    default: true,
  },
})

const emit = defineEmits([
  'update:modelValue',
  'change',
  'validation',
  'country-change',
])

/*
|--------------------------------------------------------------------------
| Component State
|--------------------------------------------------------------------------
*/

const uid = useId()

const selectedCountry = ref('')
const nationalNumber = ref('')
const touched = ref(false)
const manuallySelected = ref(false)

let lastEmittedValue

/*
|--------------------------------------------------------------------------
| Country Information
|--------------------------------------------------------------------------
*/

function resolveCountry(code) {
  const normalized = String(code ?? '')
    .trim()
    .toUpperCase()

  return isValidTelephoneRegion(normalized)
    ? normalized
    : ''
}

const country = computed(() =>
  getTelephoneRegion(selectedCountry.value)
)

const dialCode = computed(() => {
  if (selectedCountry.value) {
    return getDialCode(selectedCountry.value)
  }

  const phone = parsePhone(nationalNumber.value)

  return phone?.isNonGeographic()
    ? `+${phone.countryCallingCode}`
    : ''
})

/*
|--------------------------------------------------------------------------
| Telephone Validation
|--------------------------------------------------------------------------
*/

const hasNumber = computed(() =>
  Boolean(nationalNumber.value.trim())
)

const parsedNumber = computed(() =>
  parsePhone(
    nationalNumber.value,
    selectedCountry.value || null
  )
)

const normalizedNumber = computed(() => {
  if (!hasNumber.value) return null

  if (parsedNumber.value?.ext) return null

  if (
    selectedCountry.value &&
    parsedNumber.value &&
    (
      `+${parsedNumber.value.countryCallingCode}` !==
        dialCode.value ||
      (
        parsedNumber.value.country &&
        parsedNumber.value.country !== selectedCountry.value
      )
    )
  ) {
    return null
  }

  return normalizePhone(
    nationalNumber.value,
    selectedCountry.value || null
  )
})

const isValid = computed(() =>
  Boolean(normalizedNumber.value)
)

const localError = computed(() => {
  if (!hasNumber.value) {
    return props.required
      ? 'Telephone number is required.'
      : ''
  }

  if (parsedNumber.value?.ext) {
    return 'Telephone extensions are not supported.'
  }

  if (
    !selectedCountry.value &&
    !nationalNumber.value.startsWith('+')
  ) {
    return 'Please select a telephone dialling code.'
  }

  if (
    selectedCountry.value &&
    parsedNumber.value &&
    (
      `+${parsedNumber.value.countryCallingCode}` !==
        dialCode.value ||
      (
        parsedNumber.value.country &&
        parsedNumber.value.country !== selectedCountry.value
      )
    )
  ) {
    return 'Telephone number does not match the selected dialling region.'
  }

  if (!isValid.value) {
    return 'Please enter a valid telephone number.'
  }

  return ''
})

const displayedError = computed(() => {
  if (props.error) return props.error

  if (!touched.value) return ''

  return localError.value
})

/*
|--------------------------------------------------------------------------
| Synchronise Existing Telephone Values
|--------------------------------------------------------------------------
*/

function synchronizeValue(value) {
  const input = String(value ?? '').trim()

  const detected = detectPhoneCountry(input)
  const international = parsePhone(input)

  if (international?.isNonGeographic()) {
    selectedCountry.value = ''
  } else if (detected) {
    selectedCountry.value = detected
  } else if (!selectedCountry.value) {
    selectedCountry.value =
      resolveCountry(props.defaultCountry)
  }

  if (!input) {
    nationalNumber.value = ''
    return
  }

  const parsed = parsePhone(
    input,
    selectedCountry.value || null
  )

  if (parsed?.isValid() && !parsed.ext) {
    nationalNumber.value =
      parsed.country && selectedCountry.value === parsed.country
        ? formatNationalPhone(input, parsed.country)
        : parsed.formatInternational()
  } else {
    // Preserve invalid legacy numbers for correction.
    nationalNumber.value = input
  }
}

watch(
  () => props.modelValue,
  value => {
    if (value === lastEmittedValue) return

    synchronizeValue(value)
  },
  { immediate: true }
)

watch(
  () => props.defaultCountry,
  value => {
    const nextCountry = resolveCountry(value)

    // Never override a manually selected telephone region.
    if (manuallySelected.value) return

    // Empty telephone inputs follow the legal country.
    // Clear stale dialling regions when no region exists.
    if (!hasNumber.value) {
      selectedCountry.value = nextCountry
      return
    }

    // Preserve existing telephone numbers and their regions.
    if (
      nextCountry &&
      !selectedCountry.value &&
      !nationalNumber.value.trim().startsWith('+')
    ) {
      selectedCountry.value = nextCountry
    }
  },
  { immediate: true }
)

/*
|--------------------------------------------------------------------------
| Emit Telephone Information
|--------------------------------------------------------------------------
*/

function emitValue() {
  const raw = nationalNumber.value.trim()

  // Keep incomplete or invalid input instead of silently
  // replacing it with null and losing the user's data.
  const value = normalizedNumber.value || raw

  lastEmittedValue = value

  emit('update:modelValue', value)

  emit('change', {
    country: selectedCountry.value || null,
    dialCode: dialCode.value || null,
    nationalNumber: nationalNumber.value,
    e164: normalizedNumber.value,
    valid: isValid.value,
    empty: !hasNumber.value,
  })
}

function validationResult() {
  return {
    valid: !localError.value,
    error: localError.value || null,
    value: normalizedNumber.value,
    country: selectedCountry.value || null,
    dialCode: dialCode.value || null,
    empty: !hasNumber.value,
  }
}

watch(
  [localError, normalizedNumber, selectedCountry],
  () => {
    emit('validation', validationResult())
  },
  { immediate: true }
)

/*
|--------------------------------------------------------------------------
| Telephone Country Selection
|--------------------------------------------------------------------------
*/

function handleCountryChange(code) {
  if (props.disabled) return

  const nextCountry = resolveCountry(code)

  if (!nextCountry) return

  const previousCountry = selectedCountry.value
  const previousNumber = normalizedNumber.value

  if (
    previousNumber &&
    previousCountry !== nextCountry
  ) {
    // Preserve the existing international number.
    // Never silently assign it to another country.
    nationalNumber.value = previousNumber
  }

  selectedCountry.value = nextCountry

  manuallySelected.value = true

  touched.value = hasNumber.value

  emit('country-change', {
    country: selectedCountry.value,
    dialCode: dialCode.value,
    name: country.value?.name || '',
  })

  emitValue()
}

/*
|--------------------------------------------------------------------------
| Telephone Input
|--------------------------------------------------------------------------
*/

function handleInput(event) {
  if (props.disabled) return

  const input = event.target.value

  nationalNumber.value = input

  if (input.trim().startsWith('+')) {
    const detected = detectPhoneCountry(input)
    const international = parsePhone(input)

    if (international?.isNonGeographic()) {
      selectedCountry.value = ''
      manuallySelected.value = true
    } else if (detected) {
      selectedCountry.value = detected
      manuallySelected.value = true
    }
  }

  emitValue()
}

/*
|--------------------------------------------------------------------------
| Format Telephone On Blur
|--------------------------------------------------------------------------
*/

function handleBlur() {
  touched.value = true

  if (normalizedNumber.value) {
    const parsed = parsePhone(
      normalizedNumber.value
    )

    nationalNumber.value =
      parsed?.country &&
      parsed.country === selectedCountry.value
        ? parsed.formatNational()
        : parsed?.formatInternational() ||
          nationalNumber.value
  } else if (
    hasNumber.value &&
    !localError.value
  ) {
    nationalNumber.value = formatPhoneAsYouType(
      nationalNumber.value,
      selectedCountry.value || null
    )
  }

  emitValue()

  emit('validation', validationResult())
}

/*
|--------------------------------------------------------------------------
| Public Validation Methods
|--------------------------------------------------------------------------
*/

function validate() {
  touched.value = true

  const result = validationResult()

  emit('validation', result)

  return result.valid
}

function getNormalizedValue() {
  return normalizedNumber.value
}

defineExpose({
  validate,
  getNormalizedValue,
})
</script>

<template>
  <div class="iv-international-phone">
    <label
      v-if="label"
      :for="`${uid}-number`"
      class="iv-phone-label"
    >
      {{ label }}

      <span
        v-if="required"
        class="iv-phone-required"
      >
        *
      </span>
    </label>

    <div class="iv-phone-fields">
      <div class="iv-phone-country">
        <PhoneCodeSelect
          :model-value="selectedCountry"
          label=""
          :disabled="disabled"
          @update:model-value="handleCountryChange"
        />
      </div>

      <div
        class="iv-phone-number-wrapper"
        :class="{
          'has-error': displayedError,
          'is-disabled': disabled,
        }"
      >
        <Phone
          :size="17"
          class="iv-phone-icon"
          aria-hidden="true"
        />

        <input
          :id="`${uid}-number`"
          :value="nationalNumber"
          type="tel"
          inputmode="tel"
          autocomplete="tel"
          :placeholder="placeholder"
          :required="required"
          :disabled="disabled"
          :aria-invalid="Boolean(displayedError)"
          :aria-describedby="
            displayedError
              ? `${uid}-error`
              : undefined
          "
          class="iv-phone-number"
          @input="handleInput"
          @blur="handleBlur"
        />

        <CircleCheck
          v-if="
            showValidation &&
            isValid &&
            !displayedError
          "
          :size="18"
          class="iv-phone-valid"
          aria-hidden="true"
        />
      </div>
    </div>

    <p
      v-if="displayedError"
      :id="`${uid}-error`"
      class="iv-phone-error"
      role="alert"
    >
      {{ displayedError }}
    </p>

    <div
      v-else-if="showValidation && isValid"
      class="iv-phone-normalized"
    >
      <CircleCheck
        :size="13"
        aria-hidden="true"
      />

      <span>
        International format:
        {{ normalizedNumber }}
      </span>
    </div>
  </div>
</template>

<style scoped>
.iv-international-phone {
  width: 100%;
  min-width: 0;
  font-family: inherit;
}

.iv-phone-label {
  display: block;
  margin-bottom: 8px;
  font-size: 13px;
  font-weight: 600;
  color: var(--ivision-text, #334155);
}

.iv-phone-required {
  margin-left: 2px;
  color: #dc2626;
}

.iv-phone-fields {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  width: 100%;
}

.iv-phone-country {
  flex: 0 0 122px;
  min-width: 110px;
}

.iv-phone-number-wrapper {
  display: flex;
  flex: 1;
  align-items: center;
  gap: 9px;

  min-width: 0;
  min-height: 46px;

  padding: 0 12px;

  border: 1px solid #dbe2ea;
  border-radius: 8px;

  background: #ffffff;

  box-sizing: border-box;

  transition:
    border-color 150ms ease,
    box-shadow 150ms ease;
}

.iv-phone-number-wrapper:focus-within {
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgb(37 99 235 / 10%);
}

.iv-phone-number-wrapper.has-error {
  border-color: #dc2626;
}

.iv-phone-number-wrapper.has-error:focus-within {
  box-shadow: 0 0 0 3px rgb(220 38 38 / 10%);
}

.iv-phone-number-wrapper.is-disabled {
  opacity: 0.6;
  background: #f8fafc;
}

.iv-phone-icon {
  flex-shrink: 0;
  color: #64748b;
}

.iv-phone-number {
  width: 100%;
  min-width: 0;

  padding: 11px 0;

  border: 0;
  outline: none;
  box-shadow: none;

  background: transparent;

  font: inherit;
  font-size: 14px;
  color: #0f172a;
}

.iv-phone-number::placeholder {
  color: #94a3b8;
}

.iv-phone-number:disabled {
  cursor: not-allowed;
}

.iv-phone-valid {
  flex-shrink: 0;
  color: #059669;
}

.iv-phone-error {
  margin: 6px 0 0;
  font-size: 12px;
  font-weight: 500;
  color: #dc2626;
}

.iv-phone-normalized {
  display: flex;
  align-items: center;
  gap: 6px;

  margin-top: 7px;

  font-size: 11px;
  color: #059669;
}

@media (max-width: 480px) {
  .iv-phone-fields {
    gap: 6px;
  }

  .iv-phone-country {
    flex-basis: 110px;
  }

  .iv-phone-number-wrapper {
    padding: 0 9px;
  }

  .iv-phone-icon {
    display: none;
  }
}
</style>
