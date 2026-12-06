<script setup>
import { reactive, watch } from 'vue'
import { Save, ShieldCheck } from 'lucide-vue-next'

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
    key: 'business_phone',
    label: 'Business Telephone',
    placeholder: '+44',
    maxlength: 50,
    type: 'tel',
  },
  {
    key: 'country_code',
    label: 'Country Code',
    placeholder: 'GB',
    maxlength: 2,
    type: 'text',
  },
]

const form = reactive({})

watch(
  () => props.profile,
  profile => {
    fields.forEach(field => {
      form[field.key] = profile?.[field.key] ?? ''
    })
  },
  { immediate: true }
)

function submit() {
  const payload = {}

  fields.forEach(field => {
    let value = String(form[field.key] ?? '').trim()

    if (field.key === 'country_code') {
      value = value.toUpperCase()
    }

    payload[field.key] = value || null
  })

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
          <label :for="field.key">
            {{ field.label }}
          </label>

          <input
            :id="field.key"
            v-model="form[field.key]"
            :type="field.type"
            :placeholder="field.placeholder"
            :maxlength="field.maxlength"
            :pattern="
              field.key === 'country_code'
                ? '[A-Za-z]{2}'
                : undefined
            "
          />

          <span
            v-if="errors[field.key]"
            class="mm-field-error"
          >
            {{ errors[field.key][0] }}
          </span>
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
