<script setup>

import {
  ref,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import {
  useRouter,
  onBeforeRouteLeave,
} from 'vue-router'

import {
  useEmployeeAuthStore,
} from '@/stores/employeeAuth'

import {
  KeyRound,
  ShieldCheck,
  CheckCircle2,
  AlertTriangle,
  ArrowRight,
  LockKeyhole,
  Eye,
  EyeOff,
} from 'lucide-vue-next'

import '@/assets/css/employee-security.css'

/*
|--------------------------------------------------------------------------
| IVISION Employee Recovery Codes
|--------------------------------------------------------------------------
*/

const router = useRouter()

const employeeAuth = useEmployeeAuthStore()

const acknowledged = ref(false)

const visible = ref(true)

const continuing = ref(false)

const recoveryCodes = computed(() =>
  employeeAuth.recoveryCodes
)

const hasCodes = computed(() =>
  recoveryCodes.value.length > 0
)

const canContinue = computed(() =>

  hasCodes.value &&

  acknowledged.value &&

  !continuing.value

)

/*
|--------------------------------------------------------------------------
| Protect One-Time Recovery Codes
|--------------------------------------------------------------------------
*/

function beforeUnload(event) {

  if (
    employeeAuth.hasRecoveryCodes &&
    !continuing.value
  ) {

    event.preventDefault()

    event.returnValue = ''

  }

}

onMounted(async () => {

  if (!hasCodes.value) {

    await router.replace({
      name: 'employee.login',
    })

    return

  }

  window.addEventListener(
    'beforeunload',
    beforeUnload
  )

})

onBeforeRouteLeave(() => {

  if (
    employeeAuth.hasRecoveryCodes &&
    !continuing.value
  ) {

    return window.confirm(

      'Your recovery codes will no longer be available if you leave this page. Have you stored them securely?'

    )

  }

  return true

})

/*
|--------------------------------------------------------------------------
| Acknowledge Recovery Codes
|--------------------------------------------------------------------------
*/

async function continueToLogin() {

  if (!canContinue.value) return

  continuing.value = true

  try {

    const confirmed =
      employeeAuth.acknowledgeRecoveryCodes()

    if (!confirmed) return

    visible.value = false

    await router.replace({

      name: 'employee.login',

      query: {
        security: 'configured',
      },

    })

  } finally {

    continuing.value = false

  }

}

onBeforeUnmount(() => {

  window.removeEventListener(
    'beforeunload',
    beforeUnload
  )

  visible.value = false

  if (employeeAuth.hasRecoveryCodes) {

    employeeAuth.clearAuthentication()

  }

})

</script>

<template>

  <section class="employee-security-container">

    <div class="employee-security-card">

      <div class="security-heading">

        <div class="security-heading-icon">

          <KeyRound :size="36" />

        </div>

        <span class="security-eyebrow">

          Employee Account Recovery

        </span>

        <h1>Save Your Recovery Codes</h1>

        <p>

          Store these emergency codes securely
          before continuing to your employee login.

        </p>

      </div>

      <div class="security-progress">

        <span class="security-progress-step completed">

          <CheckCircle2 :size="15" />

          Password

        </span>

        <span class="security-progress-line"></span>

        <span class="security-progress-step completed">

          <CheckCircle2 :size="15" />

          MFA Setup

        </span>

        <span class="security-progress-line"></span>

        <span class="security-progress-step active">

          3. Recovery

        </span>

      </div>

      <div class="security-message success">

        <ShieldCheck :size="20" />

        <div>

          <strong>Authenticator configured successfully</strong>

          <p>

            Your authenticator has been enrolled.
            Complete the recovery code acknowledgement
            and sign in again to establish your
            employee session.

          </p>

        </div>

      </div>

      <div class="security-message warning">

        <AlertTriangle :size="20" />

        <div>

          <strong>Important security information</strong>

          <p>

            These recovery codes are displayed only once.
            Each code can be used once if you lose
            access to your authenticator.

            Store them in a trusted password manager
            or another secure offline location.

            Never share them with another person.

          </p>

        </div>

      </div>

      <template v-if="hasCodes">

        <div class="recovery-toolbar">

          <strong>

            {{ recoveryCodes.length }} Recovery Codes

          </strong>

          <button
            type="button"
            class="security-text-button"
            :aria-pressed="visible"
            @click="visible = !visible"
          >

            <EyeOff
              v-if="visible"
              :size="17"
            />

            <Eye
              v-else
              :size="17"
            />

            {{ visible ? 'Hide' : 'Show' }}

          </button>

        </div>

        <div
          v-if="visible"
          class="security-recovery-grid"
        >

          <div
            v-for="(code, index) in recoveryCodes"
            :key="index"
            class="security-recovery-code"
          >

            <span>

              {{
                String(index + 1).padStart(2, '0')
              }}

            </span>

            <code>{{ code }}</code>

          </div>

        </div>

        <div
          v-else
          class="recovery-hidden"
        >

          <LockKeyhole :size="25" />

          Recovery codes are hidden.

        </div>

        <label class="security-confirmation">

          <input
            v-model="acknowledged"
            type="checkbox"
            :disabled="continuing"
          />

          <span>

            I confirm that I have securely stored
            my recovery codes and understand that
            they will not be displayed again.

          </span>

        </label>

        <div class="security-button-group">

          <button
            type="button"
            class="security-primary-button"
            :disabled="!canContinue"
            @click="continueToLogin"
          >

            Continue to Employee Login

            <ArrowRight :size="18" />

          </button>

        </div>

      </template>

      <div class="security-footer-note">

        <LockKeyhole :size="15" />

        Confidential employee recovery information

      </div>

    </div>

  </section>

</template>

<style scoped>

.recovery-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-top: 8px;
}

.recovery-toolbar strong {
  font-size: 13px;
  color: #334155;
}

.recovery-hidden {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  padding: 35px 20px;
  margin-top: 15px;
  background: #f8fafc;
  border: 1px dashed #cbd5e1;
  border-radius: 8px;
  color: #64748b;
  font-size: 13px;
}

</style>