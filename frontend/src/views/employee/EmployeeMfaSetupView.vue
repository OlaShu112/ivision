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
  CheckCircle2,
  AlertCircle,
  Clock3,
  LockKeyhole,
  ArrowLeft,
  ArrowRight,
  LoaderCircle,
  KeyRound,
} from 'lucide-vue-next'

import '@/assets/css/employee-security.css'

/*
|--------------------------------------------------------------------------
| IVISION Employee MFA Enrolment
|--------------------------------------------------------------------------
*/

const router = useRouter()

const employeeAuth = useEmployeeAuthStore()

const {
  expired,
  expiring,
  formattedTime,
} = useEmployeeChallenge()

const code = ref('')
const error = ref('')
const initializing = ref(false)
const submitting = ref(false)
const showManualKey = ref(false)
const uncertainOutcome = ref(false)

let disposed = false

let authenticationHandoff = false

const setup = computed(() =>
  employeeAuth.mfaSetup
)

const busy = computed(() =>
  initializing.value ||
  submitting.value ||
  employeeAuth.loading
)

const canSubmit = computed(() =>

  Boolean(setup.value) &&

  !expired.value &&

  !busy.value &&

  !uncertainOutcome.value &&

  /^\d{6}$/.test(code.value)

)

/*
|--------------------------------------------------------------------------
| Initialise Authenticator Setup
|--------------------------------------------------------------------------
*/

async function initialize() {

  if (busy.value || expired.value) return

  initializing.value = true

  error.value = ''

  try {

    await employeeAuth.setupMfa()

  } catch (err) {

    if (disposed) return

    error.value =
      err?.message ||
      'Unable to initialise your authenticator.'

  } finally {

    initializing.value = false

  }

}

onMounted(async () => {

  if (!employeeAuth.requiresMfaSetup) {

    await router.replace({
      name: 'employee.login',
    })

    return

  }

  if (!setup.value) {

    await initialize()

  }

})

/*
|--------------------------------------------------------------------------
| Authentication Code Input
|--------------------------------------------------------------------------
*/

function normalizeCode(event) {

  code.value = event.target.value

    .replace(/\D/g, '')

    .slice(0, 6)

  event.target.value = code.value

}

/*
|--------------------------------------------------------------------------
| Confirm MFA Enrolment
|--------------------------------------------------------------------------
*/

async function confirmSetup() {

  if (!canSubmit.value) return

  submitting.value = true

  error.value = ''

  try {

    const result = await employeeAuth.confirmMfa(
      code.value
    )

    if (disposed || !result) return

    if (
      result.confirmed &&
      employeeAuth.hasRecoveryCodes
    ) {

      authenticationHandoff = true

      await router.replace({
        name: 'employee.recovery',
      })

      return

    }

    uncertainOutcome.value = true

    error.value =
      'The enrolment outcome could not be confirmed. Please restart authentication.'

  } catch (err) {

    if (disposed) return

    if (
      err?.status === 0 ||
      err?.status >= 500 ||
      typeof err?.status !== 'number'
    ) {

      uncertainOutcome.value = true

      error.value =
        'MFA enrolment may have completed, but the response could not be confirmed. Restart authentication and contact your administrator if recovery codes are unavailable.'

    } else {

      error.value =
        err?.message ||
        'Unable to verify your authentication code.'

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

  employeeAuth.clearAuthentication()

  await router.replace({
    name: 'employee.login',
  })

}

onBeforeUnmount(() => {

  disposed = true

  code.value = ''

  showManualKey.value = false

  if (
    !authenticationHandoff &&
    !employeeAuth.hasRecoveryCodes
  ) {

    employeeAuth.clearAuthentication()

  }

})

</script>

<template>

  <section class="employee-security-container">

    <div class="employee-security-card">

      <div class="security-heading">

        <div class="security-heading-icon">

          <Smartphone :size="36" />

        </div>

        <span class="security-eyebrow">

          Employee Security Enrolment

        </span>

        <h1>Set Up Your Authenticator</h1>

        <p>

          Protect your employee account with
          multi-factor authentication.

        </p>

      </div>

      <div class="security-progress">

        <span class="security-progress-step completed">

          <CheckCircle2 :size="15" />

          Password

        </span>

        <span class="security-progress-line"></span>

        <span class="security-progress-step active">

          2. MFA Setup

        </span>

        <span class="security-progress-line"></span>

        <span class="security-progress-step">

          3. Recovery

        </span>

      </div>

      <div
        v-if="error"
        class="security-message error"
        role="alert"
      >

        <AlertCircle :size="20" />

        <div>

          <strong>Security enrolment notification</strong>

          <p>{{ error }}</p>

        </div>

      </div>

      <div
        v-if="expired && !employeeAuth.hasRecoveryCodes"
        class="security-message warning"
        role="alert"
      >

        <Clock3 :size="20" />

        <div>

          <strong>Authentication challenge expired</strong>

          <p>

            Return to the login page to begin
            a new authentication challenge.

          </p>

        </div>

      </div>

      <div
        v-if="initializing"
        class="security-loading"
        role="status"
      >

        <LoaderCircle
          :size="30"
          class="security-spinner"
        />

        Preparing your secure authenticator...

      </div>

      <template
        v-else-if="
          setup &&
          !expired &&
          !uncertainOutcome
        "
      >

        <ol class="security-instructions">

          <li>

            Open an authenticator application,
            such as Microsoft Authenticator
            or Google Authenticator.

          </li>

          <li>

            Add a new account and scan the
            QR code below.

          </li>

          <li>

            Enter the six-digit verification code
            generated by your authenticator.

          </li>

        </ol>

        <div class="security-qr-panel">

          <img
            :src="setup.qrCode"
            alt="Employee authenticator enrolment QR code"
            class="security-qr-image"
            referrerpolicy="no-referrer"
          />

          <p>

            Scan this code using your
            authenticator application.

          </p>

          <button
            type="button"
            class="security-text-button"
            :disabled="busy"
            :aria-expanded="showManualKey"
            @click="showManualKey = !showManualKey"
          >

            <KeyRound :size="15" />

            {{
              showManualKey
                ? 'Hide manual setup key'
                : 'Unable to scan? Enter key manually'
            }}

          </button>

        </div>

        <div
          v-if="showManualKey"
          class="security-manual-key"
        >

          <label>Manual setup key</label>

          <code>{{ setup.manualSetupKey }}</code>

          <p class="security-field-hint">

            Account: {{ setup.account }}

          </p>

          <p class="security-field-hint">

            Time-based authentication,
            {{ setup.digits }} digits,
            {{ setup.periodSeconds }} seconds.

          </p>

          <p class="security-field-hint">

            Keep this key private.
            Never share it with another person.

          </p>

        </div>

        <form @submit.prevent="confirmSetup">

          <div class="security-field">

            <label for="mfa-setup-code">

              Authentication Code

            </label>

            <input
              id="mfa-setup-code"
              :value="code"
              type="text"
              inputmode="numeric"
              autocomplete="one-time-code"
              maxlength="6"
              placeholder="000000"
              class="security-input security-code-input"
              :disabled="busy"
              required
              @input="normalizeCode"
            />

            <span class="security-field-hint">

              Enter the current six-digit code
              from your authenticator.

            </span>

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
                ? 'Confirming authenticator...'
                : 'Confirm Authenticator'
            }}

            <ArrowRight
              v-if="!submitting"
              :size="18"
            />

          </button>

        </form>

      </template>

      <button
        v-else-if="
          !expired &&
          !uncertainOutcome &&
          !setup
        "
        type="button"
        class="security-primary-button"
        :disabled="busy"
        @click="initialize"
      >

        Retry Authenticator Setup

      </button>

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

        Protected employee security enrolment

      </div>

    </div>

  </section>

</template>