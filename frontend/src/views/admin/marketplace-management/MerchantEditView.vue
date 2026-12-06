<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft } from 'lucide-vue-next'

import merchantApi from '@/services/marketplace-management/merchantApi'
import MerchantForm from '@/components/admin/marketplace-management/MerchantForm.vue'

import '@/components/admin/marketplace-management/merchant-management.css'

const route = useRoute()
const router = useRouter()

const details = ref(null)
const capabilities = ref({})
const loading = ref(false)
const submitting = ref(false)
const error = ref('')
const submitError = ref('')
const validationErrors = ref({})
const saved = ref(false)

const merchantId = computed(() => Number(route.params.id))

const profile = computed(() =>
  details.value?.merchant_profile ?? null
)

const canEdit = computed(() =>
  capabilities.value.can_update === true &&
  !['pending', 'verified'].includes(
    profile.value?.verification_status
  )
)

let requestVersion = 0
let disposed = false

function unwrap(response) {
  const payload = response?.success === true
    ? response
    : response?.data

  if (payload?.success !== true || payload.data == null) {
    throw new Error('Invalid merchant API response.')
  }

  return payload.data
}

function message(exception) {
  return exception?.response?.data?.message ||
    exception?.message ||
    'Unable to complete the merchant operation.'
}

function back() {
  router.push({
    name: 'admin.marketplace.merchants.show',
    params: { id: merchantId.value },
  })
}

async function load() {
  const version = ++requestVersion
  const id = merchantId.value

  loading.value = true
  details.value = null
  error.value = ''
  submitError.value = ''
  validationErrors.value = {}
  saved.value = false

  try {
    if (!Number.isSafeInteger(id) || id < 1) {
      throw new Error('Invalid merchant identifier.')
    }

    const responses = await Promise.all([
      merchantApi.details(id),
      merchantApi.capabilities(),
    ])

    const [data, permissions] = responses.map(unwrap)

    if (disposed || version !== requestVersion) return

    if (Number(data.merchant?.id) !== id) {
      throw new Error('Merchant identifier mismatch.')
    }

    details.value = data
    capabilities.value = permissions

  } catch (exception) {
    if (disposed || version !== requestVersion) return

    error.value = message(exception)

  } finally {
    if (!disposed && version === requestVersion) {
      loading.value = false
    }
  }
}

async function submit(payload) {
  if (!canEdit.value || submitting.value || saved.value) return

  const id = merchantId.value
  const version = requestVersion

  submitting.value = true
  submitError.value = ''
  validationErrors.value = {}

  try {
    const result = unwrap(
      await merchantApi.updateProfile(id, payload)
    )

    if (disposed || version !== requestVersion) return

    if (Number(result.user_id) !== id) {
      throw new Error(
        'Unexpected update response. Refresh before retrying.'
      )
    }

    saved.value = true

  } catch (exception) {
    if (disposed || version !== requestVersion) return

    submitError.value = message(exception)

    validationErrors.value =
      exception?.response?.data?.errors ||
      exception?.data?.errors ||
      {}

  } finally {
    if (!disposed && version === requestVersion) {
      submitting.value = false
    }
  }

  if (!disposed && version === requestVersion && saved.value) {
    back()
  }
}

watch(merchantId, load, { immediate: true })

onBeforeUnmount(() => {
  disposed = true
  requestVersion++
})
</script>

<template>
  <main class="merchant-page">
    <header class="mm-header">
      <div>
        <div class="mm-eyebrow">
          IVISION MERCHANT ADMINISTRATION
        </div>

        <h1>Edit Merchant Profile</h1>

        <p>
          Update independent merchant business information.
        </p>
      </div>

      <button
        class="mm-button"
        :disabled="submitting"
        @click="back"
      >
        <ArrowLeft :size="15" />
        Merchant Details
      </button>
    </header>

    <div v-if="loading" class="mm-card mm-empty">
      Loading merchant profile...
    </div>

    <div v-else-if="error" class="mm-error">
      {{ error }}
    </div>

    <div v-else-if="saved" class="mm-notice">
      Merchant profile saved successfully.
      Return to merchant details to review the changes.
    </div>

    <template v-else-if="details">
      <section class="mm-card">
        <h2>{{ details.merchant.business_name }}</h2>

        <p>
          Merchant reference:
          {{ profile?.merchant_reference || 'Not initialised' }}
        </p>
      </section>

      <div v-if="!canEdit" class="mm-notice">
        This merchant profile cannot currently be edited.
        Editing requires the appropriate administrative
        permission and an eligible verification status.
      </div>

      <template v-else>
        <div v-if="submitError" class="mm-error">
          {{ submitError }}
        </div>

        <MerchantForm
          :profile="profile"
          :errors="validationErrors"
          :submitting="submitting"
          @submit="submit"
          @cancel="back"
        />
      </template>
    </template>
  </main>
</template>
