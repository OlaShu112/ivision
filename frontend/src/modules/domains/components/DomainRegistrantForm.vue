<script setup>
import { reactive, ref, watch } from 'vue'
import { domainCheckoutApi } from '../services/domainCheckoutApi'

const props = defineProps({
  contact: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['saved', 'cancel'])

const busy = ref(false)
const error = ref('')

const fields = [
  { key: 'first_name', label: 'First name', required: true },
  { key: 'last_name', label: 'Last name', required: true },
  { key: 'organisation', label: 'Organisation' },
  { key: 'email', label: 'Email address', type: 'email', required: true },
  { key: 'telephone', label: 'Telephone (+44...)', type: 'tel', required: true },
  { key: 'address_line_one', label: 'Address line 1', required: true },
  { key: 'address_line_two', label: 'Address line 2' },
  { key: 'city', label: 'Town or city', required: true },
  { key: 'region', label: 'County or region' },
  { key: 'postal_code', label: 'Postcode', required: true },
]

const form = reactive({
  country_code: 'GB',
})

watch(
  () => props.contact,
  contact => {
    fields.forEach(field => {
      form[field.key] = contact?.[field.key] || ''
    })

    form.country_code = contact?.country_code || 'GB'
    error.value = ''
  },
  { immediate: true }
)

async function save() {
  if (busy.value) return

  busy.value = true
  error.value = ''

  try {
    if (!/^\+[1-9][0-9]{6,14}$/.test(form.telephone)) {
      throw new Error(
        'Enter an international telephone number, such as +447700900123.'
      )
    }

    const body = Object.fromEntries(
      Object.entries(form).map(([key, value]) => [
        key,
        typeof value === 'string' ? value.trim() : value,
      ])
    )

    const response = props.contact
      ? await domainCheckoutApi.updateContact(
          props.contact.id,
          body
        )
      : await domainCheckoutApi.createContact(body)

    emit('saved', response.data)
  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <form class="registrant-form" @submit.prevent="save">

    <h3>
      {{ contact ? 'Edit Registrant' : 'New Registrant' }}
    </h3>

    <p>
      Enter the legal contact details of the person or
      organisation that will own the domain.
    </p>

    <fieldset :disabled="busy">

      <div class="form-grid">

        <label
          v-for="field in fields"
          :key="field.key"
        >
          {{ field.label }}

          <input
            v-model="form[field.key]"
            :type="field.type || 'text'"
            :required="field.required || false"
            maxlength="254"
          />
        </label>

        <label>
          Country

          <select v-model="form.country_code">
            <option value="GB">United Kingdom</option>
          </select>
        </label>

      </div>

    </fieldset>

    <p v-if="error" class="error" role="alert">
      {{ error }}
    </p>

    <div class="actions">

      <button
        type="button"
        class="secondary"
        :disabled="busy"
        @click="$emit('cancel')"
      >
        Cancel
      </button>

      <button type="submit" :disabled="busy">
        {{ busy ? 'Saving...' : 'Save Registrant' }}
      </button>

    </div>

  </form>
</template>

<style scoped>
.registrant-form {
  padding: 24px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #f8fafc;
}

fieldset {
  border: 0;
  padding: 0;
  margin: 0;
  min-width: 0;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
  margin: 20px 0;
}

label {
  display: grid;
  gap: 8px;
  font-size: 14px;
  font-weight: 600;
}

input,
select {
  width: 100%;
  box-sizing: border-box;
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: white;
  font: inherit;
}

.actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}

button {
  padding: 12px 18px;
  border: 0;
  border-radius: 7px;
  background: #0f172a;
  color: white;
  font-weight: 600;
  cursor: pointer;
}

button.secondary {
  background: #e2e8f0;
  color: #0f172a;
}

button:disabled {
  opacity: .5;
  cursor: not-allowed;
}

.error {
  color: #b91c1c;
}

@media (max-width: 700px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
}
</style>
