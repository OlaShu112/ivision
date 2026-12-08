<script setup>
import { reactive, ref, watch } from 'vue'
import { Save, ShieldCheck } from 'lucide-vue-next'

import CountrySelect from '@/components/shared/international/CountrySelect.vue'

import InternationalPhoneInput from '@/components/shared/international/InternationalPhoneInput.vue'

import {
  isValidLegalCountryCode,
} from '@/utils/international/countries.js'

const props = defineProps({
  profile: {
    type: Object,
    default: null,
  },
  errors: {
    type: Object,
    default: () => ({}),
  },
  submitting: Boolean,
})

const emit = defineEmits(['submit', 'cancel'])

const fields = [
  {
    key: 'legal_business_name',
    label: 'Legal Business Name',
    placeholder: 'Registered legal business name',
    maxlength: 255,
    type: 'text',
  },
  {
    key: 'business_registration_number',
    label: 'Business Registration Number',
    placeholder: 'Company registration number',
    maxlength: 100,
    type: 'text',
  },
  {
    key: 'business_email',
    label: 'Business Email Address',
    placeholder: 'business@example.com',
    maxlength: 255,
    type: 'email',
  },
  {
    key: 'country_code',
    label: 'Country of Business Registration',
    placeholder: 'Select business country',
    maxlength: 2,
    type: 'text',
  },
  {
    key: 'business_phone',
    label: 'Business Telephone',
    placeholder: 'Enter telephone number',
    maxlength: 50,
    type: 'tel',
  },
]

const form = reactive({})

const phoneInput = ref(null)

const localErrors = reactive({
  country_code: '',
})

function fieldError(key) {
  const error = props.errors?.[key]

  return localErrors[key] ||
    (Array.isArray(error) ? error[0] : error) ||
    ''
}

function handleCountryChange() {
  localErrors.country_code = ''
}

watch(
  () => props.profile,
  profile => {
    localErrors.country_code = ''

    fields.forEach(field => {
      form[field.key] = profile?.[field.key] ?? ''
    })
  },
  { immediate: true }
)

/*
|--------------------------------------------------------------------------
| Merchant Profile Validation and Submission
|--------------------------------------------------------------------------
*/

function submit() {
  if (props.submitting) return

  localErrors.country_code = ''

  const countryCode = String(
    form.country_code ?? ''
  ).trim().toUpperCase()

  const countryValid = isValidLegalCountryCode(countryCode)

  if (!countryValid) {
    localErrors.country_code =
      'Please select a valid country of business registration.'
  }

  const telephoneValid =
    phoneInput.value?.validate() === true

  if (!countryValid || !telephoneValid) {
    return
  }

  const payload = {}

  fields.forEach(field => {
    const value = String(
      form[field.key] ?? ''
    ).trim()

    payload[field.key] = value || null
  })

  payload.country_code = countryCode

  payload.business_phone =
    phoneInput.value.getNormalizedValue() || null

  emit('submit', payload)
}
</script>

<template>
  <form class="mm-card" @submit.prevent="submit">
    <h2>Merchant Business Information</h2>

    <p>
      Maintain the merchant's legal and
      operational business contact information.
    </p>

    <fieldset
      :disabled="submitting"
      style="border: 0; padding: 0; margin: 24px 0;"
    >
      <div class="mm-fields">
        <div
          v-for="field in fields"
          :key="field.key"
          class="mm-field"
        >
          <!-- International Registration Country -->

          <CountrySelect
            v-if="field.key === 'country_code'"
            v-model="form.country_code"
            reference-type="legal"
            label="Country of Business Registration"
            placeholder="Select business country"
            :required="true"
            :disabled="submitting"
            :error="fieldError('country_code')"
            @change="handleCountryChange"
          />

          <!-- International Business Telephone -->

          <InternationalPhoneInput
            v-else-if="field.key === 'business_phone'"
            :ref="element => phoneInput = element"
            v-model="form.business_phone"
            :default-country="form.country_code"
            label="Business Telephone"
            placeholder="Enter telephone number"
            :disabled="submitting"
            :error="fieldError('business_phone')"
            :show-validation="true"
          />

          <!-- Standard Business Information -->

          <template v-else>
            <label :for="field.key">
              {{ field.label }}
            </label>

            <input
              :id="field.key"
              v-model="form[field.key]"
              :type="field.type"
              :placeholder="field.placeholder"
              :maxlength="field.maxlength"
            />

            <span
              v-if="fieldError(field.key)"
              class="mm-field-error"
            >
              {{ fieldError(field.key) }}
            </span>
          </template>
        </div>
      </div>
    </fieldset>

    <div class="mm-notice">
      <ShieldCheck :size="17" />

      <strong>Protected merchant information</strong>

      <p>
        These changes do not modify the merchant's
        customer login, account role, storefront
        approval, verification decisions or
        Stripe payment credentials.
      </p>
    </div>

    <div class="mm-actions" style="margin-top: 24px;">
      <button
        class="mm-button mm-button--primary"
        type="submit"
        :disabled="submitting"
      >
        <Save :size="15" />

        {{ submitting ? 'Saving...' : 'Save Merchant Profile' }}
      </button>

      <button
        class="mm-button"
        type="button"
        :disabled="submitting"
        @click="$emit('cancel')"
      >
        Cancel
      </button>
    </div>
  </form>
</template>
