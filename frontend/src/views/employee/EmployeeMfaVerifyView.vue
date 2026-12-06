<script setup>

import {
  ref,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import { useRouter } from 'vue-router'

import {
  useEmployeeAuthStore,
} from '@/stores/employeeAuth'

import {
  useEmployeeChallenge,
} from '@/composables/useEmployeeChallenge'

import {
  ShieldCheck,
  Smartphone,
  KeyRound,
  CheckCircle2,
  AlertCircle,
  Clock3,
  ArrowRight,
  ArrowLeft,
  LockKeyhole,
  LoaderCircle,
  Info,
} from 'lucide-vue-next'

import '@/assets/css/employee-security.css'

/*
|--------------------------------------------------------------------------
| IVISION Employee Identity Verification
|--------------------------------------------------------------------------
*/

const router = useRouter()

const employeeAuth = useEmployeeAuthStore()

const {
  expired,
  expiring,
  formattedTime,
} = useEmployeeChallenge()

const method = ref('totp')

const code = ref('')

const error = ref('')

const submitting = ref(false)

const uncertainOutcome = ref(false)

let disposed = false

let authenticationHandoff = false

const busy = computed(() =>

  submitting.value ||
  employeeAuth.loading

)

const recoveryMethod = computed(() =>
  method.value === 'recovery'
)

const validCode = computed(() => {

  if (recoveryMethod.value) {

    return /^[A-F0-9]{20}$/.test(

      code.value
        .toUpperCase()
        .replace(/-/g, '')

    )

  }

  return /^\d{6}$/.test(code.value)

})

const canSubmit = computed(() =>

  validCode.value &&

  !expired.value &&

  !busy.value &&

  !uncertainOutcome.value

)

onMounted(async () => {

  if (!employeeAuth.requiresMfaVerification) {

    await router.replace({
      name: 'employee.login',
    })

  }

})

/*
|--------------------------------------------------------------------------
| Select Verification Method
|--------------------------------------------------------------------------
*/

function selectMethod(value) {

  if (
    busy.value ||
    expired.value ||
    uncertainOutcome.value
  ) return

  if (!['totp', 'recovery'].includes(value)) {

    return

  }

  method.value = value

  code.value = ''

  error.value = ''

}

/*
|--------------------------------------------------------------------------
| Normalize Authentication Code
|--------------------------------------------------------------------------
*/

function normalizeCode(event) {

  const value = event.target.value

  if (recoveryMethod.value) {

    const normalized = value

      .toUpperCase()

      .replace(/[^A-F0-9]/g, '')

      .slice(0, 20)

    code.value = normalized

      .match(/.{1,5}/g)

      ?.join('-') || ''

  } else {

    code.value = value

      .replace(/\D/g, '')

      .slice(0, 6)

  }

  event.target.value = code.value

  error.value = ''

}

/*
|--------------------------------------------------------------------------
| Verify Employee Identity
|--------------------------------------------------------------------------
*/

async function verify() {

  if (!canSubmit.value) return

  submitting.value = true

  error.value = ''

  try {

    const result = await employeeAuth.verifyMfa(

      code.value,

      method.value

    )

    if (disposed || !result) return

    if (
      result.authenticated &&
      employeeAuth.isAuthenticated
    ) {

      const validSession =
        await employeeAuth.validateSession()

      if (disposed) return

      if (!validSession) {

        await employeeAuth.logout()

        uncertainOutcome.value = true

        error.value =
          'Your session could not be validated. Please sign in again.'

        return

      }

      authenticationHandoff = true

      await router.replace({
        name: 'employee.dashboard',
      })

      return

    }

    uncertainOutcome.value = true

    error.value =
      'Unable to establish a verified employee session.'

  } catch (err) {

    if (disposed) return

    if (
      err?.status === 0 ||
      err?.status >= 500 ||
      typeof err?.status !== 'number'
    ) {

      uncertainOutcome.value = true

      error.value =
        'The verification outcome could not be confirmed. Restart authentication before trying again.'

    } else if (err?.status === 429) {

      error.value =
        'Too many verification attempts. Please wait before trying again.'

    } else {

      error.value =
        err?.message ||
        'The authentication code could not be verified.'

    }

  } finally {

    code.value = ''

    submitting.value = false

  }

}

/*
|--------------------------------------------------------------------------
| Restart Authentication
|--------------------------------------------------------------------------
*/

async function restart() {

  if (busy.value) return

  if (employeeAuth.token) {

    await employeeAuth.logout()

  } else {

    employeeAuth.clearAuthentication()

  }

  await router.replace({
    name: 'employee.login',
  })

}

onBeforeUnmount(() => {

  disposed = true

  code.value = ''

  if (!authenticationHandoff) {

    if (employeeAuth.token) {

      void employeeAuth.logout()

    } else {

      employeeAuth.clearAuthentication()

    }

  }

})

</script>

<template>

  <section class="employee-security-container">

    <div class="employee-security-card">

      <div class="security-heading">

        <div class="security-heading-icon">

          <ShieldCheck :size="38" />

        </div>

        <span class="security-eyebrow">

          Employee Identity Verification

        </span>

        <h1>Verify Your Identity</h1>

        <p>

          Complete multi-factor authentication
          to access your employee workspace.

        </p>

      </div>

      <div class="security-progress">

        <span class="security-progress-step completed">

          <CheckCircle2 :size="15" />

          Password

        </span>

        <span class="security-progress-line"></span>

        <span class="security-progress-step active">

          2. Verification

        </span>

        <span class="security-progress-line"></span>

        <span class="security-progress-step">

          3. Access

        </span>

      </div>

      <div
        v-if="error"
        class="security-message error"
        role="alert"
      >

        <AlertCircle :size="20" />

        <div>

          <strong>Verification notification</strong>

          <p>{{ error }}</p>

        </div>

      </div>

      <div
        v-if="expired && !submitting"
        class="security-message warning"
        role="alert"
      >

        <Clock3 :size="20" />

        <div>

          <strong>Authentication challenge expired</strong>

          <p>

            Please return to the employee login page.

          </p>

        </div>

      </div>

      <template v-if="!expired && !uncertainOutcome">

        <div
          class="security-method-selector"
          aria-label="Verification method"
        >

          <button
            type="button"
            class="security-method-button"
            :class="{ active: method === 'totp' }"
            :aria-pressed="method === 'totp'"
            :disabled="busy"
            @click="selectMethod('totp')"
          >

            <Smartphone :size="16" />

            Authenticator

          </button>

          <button
            type="button"
            class="security-method-button"
            :class="{ active: method === 'recovery' }"
            :aria-pressed="method === 'recovery'"
            :disabled="busy"
            @click="selectMethod('recovery')"
          >

            <KeyRound :size="16" />

            Recovery Code

          </button>

        </div>

        <div class="security-message">

          <Info :size="19" />

          <div v-if="recoveryMethod">

            <strong>Emergency Recovery</strong>

            <p>

              Enter one of the unused recovery codes
              provided when you configured your
              authenticator. Each code can only
              be used once.

            </p>

          </div>

          <div v-else>

            <strong>Authenticator Verification</strong>

            <p>

              Open your authenticator application
              and enter the current six-digit code
              for your IVISION employee account.

            </p>

          </div>

        </div>

        <form @submit.prevent="verify">

          <div class="security-field">

            <label for="employee-verification-code">

              {{
                recoveryMethod
                  ? 'Emergency Recovery Code'
                  : 'Authentication Code'
              }}

            </label>

            <input
              id="employee-verification-code"
              :value="code"
              type="text"
              :inputmode="
                recoveryMethod ? 'text' : 'numeric'
              "
              :autocomplete="
                recoveryMethod ? 'off' : 'one-time-code'
              "
              :maxlength="recoveryMethod ? 23 : 6"
              :placeholder="
                recoveryMethod
                  ? 'XXXXX-XXXXX-XXXXX-XXXXX'
                  : '000000'
              "
              class="security-input"
              :class="
                recoveryMethod
                  ? 'security-recovery-input'
                  : 'security-code-input'
              "
              :disabled="busy"
              spellcheck="false"
              required
              @input="normalizeCode"
            />

          </div>

          <div
            class="security-expiration"
            :class="{ expiring }"
          >

            <Clock3 :size="15" />

            Challenge expires in {{ formattedTime }}

          </div>

          <button
            type="submit"
            class="security-primary-button"
            :disabled="!canSubmit"
          >

            <LoaderCircle
              v-if="submitting"
              :size="18"
              class="security-spinner"
            />

            {{
              submitting
                ? 'Verifying identity...'
                : 'Verify and Sign In'
            }}

            <ArrowRight
              v-if="!submitting"
              :size="18"
            />

          </button>

        </form>

      </template>

      <div class="security-button-group">

        <button
          type="button"
          class="security-secondary-button"
          :disabled="busy"
          @click="restart"
        >

          <ArrowLeft :size="17" />

          Return to Employee Login

        </button>

      </div>

      <div class="security-footer-note">

        <LockKeyhole :size="15" />

        Multi-factor authentication required

      </div>

    </div>

  </section>

</template>