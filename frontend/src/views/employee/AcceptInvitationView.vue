<script setup>
import {
  ref,
  reactive,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import {
  ShieldCheck,
  LockKeyhole,
  Eye,
  EyeOff,
  CheckCircle,
  AlertTriangle,
  LoaderCircle,
  Mail,
  UserRound,
} from 'lucide-vue-next'

import {
  employeeOnboardingApi,
} from '@/api/employeeOnboarding'

/*
|--------------------------------------------------------------------------
| IVISION Employee Onboarding
|--------------------------------------------------------------------------
*/

let invitationToken = ''

let disposed = false

const employee = ref(null)

const invitation = ref(null)

const loading = ref(true)

const saving = ref(false)

const completed = ref(false)

const uncertain = ref(false)

const error = ref('')

const validationErrors = ref({})

const showPassword = ref(false)

const showConfirmation = ref(false)

const result = ref(null)

const form = reactive({

  password: '',

  password_confirmation: '',

  confirmed: false,

})

/*
|--------------------------------------------------------------------------
| Password Requirements
|--------------------------------------------------------------------------
*/

const requirements = computed(() => [

  {

    label: 'At least 12 characters',

    passed:
      Array.from(form.password).length >= 12,

  },

  {

    label: 'At least one uppercase letter',

    passed:
      /\p{Lu}/u.test(form.password),

  },

  {

    label: 'At least one lowercase letter',

    passed:
      /\p{Ll}/u.test(form.password),

  },

  {

    label: 'At least one number',

    passed:
      /\p{N}/u.test(form.password),

  },

  {

    label: 'At least one special character',

    passed:
      /[\p{P}\p{S}]/u.test(form.password),

  },

  {

    label: 'No more than 72 bytes',

    passed:
      new TextEncoder()
        .encode(form.password).length <= 72,

  },

])

const passwordsMatch = computed(() =>

  form.password.length > 0

  && form.password ===
    form.password_confirmation

)

const canSubmit = computed(() =>

  !loading.value

  && !saving.value

  && !completed.value

  && !uncertain.value

  && Boolean(invitationToken)

  && Boolean(employee.value)

  && requirements.value.every(
    requirement => requirement.passed
  )

  && passwordsMatch.value

  && form.confirmed

)

/*
|--------------------------------------------------------------------------
| Read Invitation Token
|--------------------------------------------------------------------------
*/

function readToken() {

  const parameters = new URLSearchParams(

    window.location.hash.slice(1)

  )

  const token = parameters.get('token') || ''

  /*
   * Remove the invitation token from the visible
   * URL and current browser history entry.
   */

  window.history.replaceState(

    window.history.state,

    '',

    window.location.pathname
      + window.location.search

  )

  if (!/^[a-f0-9]{64}$/.test(token)) {

    return ''

  }

  return token

}

/*
|--------------------------------------------------------------------------
| Inspect Invitation
|--------------------------------------------------------------------------
*/

async function inspectInvitation() {

  loading.value = true

  error.value = ''

  try {

    if (!invitationToken) {

      throw new Error(

        'The invitation link is missing or invalid. Please reopen the original invitation email.'

      )

    }

    const response =
      await employeeOnboardingApi.inspect(
        invitationToken
      )

    if (disposed) return

    if (

      response?.data?.valid !== true

      || !response?.data?.employee

    ) {

      throw new Error(

        'This invitation could not be validated.'

      )

    }

    invitation.value = response.data

    employee.value =
      response.data.employee

  } catch (exception) {

    if (disposed) return

    error.value =

      exception?.message

      || 'Unable to validate your invitation.'

    employee.value = null

  } finally {

    if (!disposed) {

      loading.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Accept Invitation
|--------------------------------------------------------------------------
*/

async function acceptInvitation() {

  if (!canSubmit.value) return

  saving.value = true

  error.value = ''

  validationErrors.value = {}

  try {

    const response =
      await employeeOnboardingApi.accept({

        token: invitationToken,

        password: form.password,

        password_confirmation:
          form.password_confirmation,

        confirmed: true,

      })

    if (disposed) return

    if (response?.data?.accepted !== true) {

      throw {

        status: 0,

        message:
          'Invitation acceptance could not be confirmed.',

      }

    }

    result.value = response.data

    completed.value = true

    invitationToken = ''

    form.password = ''

    form.password_confirmation = ''

    form.confirmed = false

  } catch (exception) {

    if (disposed) return

    error.value =

      exception?.message

      || 'Unable to accept your invitation.'

    validationErrors.value =
      exception?.errors || {}

    if (

      !exception?.status

      || exception.status >= 500

    ) {

      uncertain.value = true

      form.password = ''

      form.password_confirmation = ''

      form.confirmed = false

    }

  } finally {

    if (!disposed) {

      saving.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Date Formatting
|--------------------------------------------------------------------------
*/

function formatDate(value) {

  if (!value) return '—'

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {

    return '—'

  }

  return new Intl.DateTimeFormat('en-GB', {

    dateStyle: 'medium',

    timeStyle: 'short',

    timeZone: 'Europe/London',

  }).format(date)

}

/*
|--------------------------------------------------------------------------
| Lifecycle
|--------------------------------------------------------------------------
*/

onMounted(() => {

  invitationToken = readToken()

  inspectInvitation()

})

onBeforeUnmount(() => {

  disposed = true

  invitationToken = ''

  form.password = ''

  form.password_confirmation = ''

})
</script>

<template>

  <main class="onboarding-page">

    <div class="onboarding-container">

      <!-- IVISION Branding -->

      <header class="brand">

        <div class="brand-symbol">

          <ShieldCheck :size="28" />

        </div>

        <div>

          <strong>IVISION</strong>

          <span>
            Intelligent Digital Technology
          </span>

        </div>

      </header>

      <section class="onboarding-card">

        <!-- Loading -->

        <div
          v-if="loading"
          class="state-panel"
          role="status"
        >

          <LoaderCircle
            :size="40"
            class="spinning"
          />

          <h1>Validating Invitation</h1>

          <p>
            Please wait while we securely
            verify your employee invitation.
          </p>

        </div>

        <!-- Successful Acceptance -->

        <div
          v-else-if="completed"
          class="state-panel"
          role="status"
        >

          <div class="success-icon">

            <CheckCircle :size="38" />

          </div>

          <div class="eyebrow">

            IVISION EMPLOYEE ONBOARDING

          </div>

          <h1>Invitation Accepted</h1>

          <p>

            Your email address has been verified
            and your account password has been
            established successfully.

          </p>

          <div class="completion-list">

            <div>

              <CheckCircle :size="18" />

              Invitation accepted

            </div>

            <div>

              <CheckCircle :size="18" />

              Email address verified

            </div>

            <div>

              <CheckCircle :size="18" />

              Password established

            </div>

          </div>

          <div class="next-step">

            <ShieldCheck :size="23" />

            <div>

              <strong>

                Security Onboarding

              </strong>

              <p v-if="result?.mfa_required">

                Multi-factor authentication and
                account activation must be completed
                before administrative access is available.

              </p>

              <p v-else>

                Your account is awaiting the remaining
                activation checks.

              </p>

            </div>

          </div>

          <p>

            Please contact your IVISION administrator
            for the next onboarding step.

          </p>

        </div>

        <!-- Invalid Invitation -->

        <div
          v-else-if="!employee"
          class="state-panel"
        >

          <div class="error-icon">

            <AlertTriangle :size="35" />

          </div>

          <h1>Invitation Unavailable</h1>

          <p role="alert">

            {{ error }}

          </p>

          <p>

            Contact your IVISION administrator
            if you require a replacement invitation.

          </p>

          <button
            v-if="invitationToken"
            type="button"
            class="button"
            @click="inspectInvitation"
          >

            Try Again

          </button>

        </div>

        <!-- Employee Onboarding Form -->

        <template v-else>

          <div class="eyebrow">

            <ShieldCheck :size="15" />

            IVISION EMPLOYEE ONBOARDING

          </div>

          <h1>Welcome to IVISION</h1>

          <p class="intro">

            Establish your employee account
            credentials to begin your secure
            onboarding experience.

          </p>

          <!-- Employee Information -->

          <div class="employee-information">

            <div class="employee-icon">

              <UserRound :size="26" />

            </div>

            <div>

              <strong>

                {{ employee.first_name }}

                {{ employee.last_name }}

              </strong>

              <span>

                {{
                  employee.job_title
                  || 'IVISION Employee'
                }}

              </span>

              <span class="employee-email">

                <Mail :size="13" />

                {{ employee.email }}

              </span>

            </div>

          </div>

          <div class="expiry">

            Invitation expires:

            {{ formatDate(invitation.expires_at) }}

          </div>

          <!-- Error Message -->

          <div
            v-if="error"
            class="error-message"
            role="alert"
          >

            <AlertTriangle :size="20" />

            <span>{{ error }}</span>

          </div>

          <div
            v-if="uncertain"
            class="error-message"
          >

            The invitation may already have been
            accepted. Contact your administrator
            before attempting to submit again.

          </div>

          <!-- Password Form -->

          <form
            class="onboarding-form"
            @submit.prevent="acceptInvitation"
          >

            <div class="field">

              <label for="employee-password">

                Create Password

              </label>

              <div class="password-input">

                <LockKeyhole :size="17" />

                <input
                  id="employee-password"
                  v-model="form.password"
                  :type="
                    showPassword
                      ? 'text'
                      : 'password'
                  "
                  autocomplete="new-password"
                  placeholder="Enter your password"
                  :disabled="saving || uncertain"
                  required
                />

                <button
                  type="button"
                  class="visibility-button"
                  :aria-label="
                    showPassword
                      ? 'Hide password'
                      : 'Show password'
                  "
                  @click="
                    showPassword = !showPassword
                  "
                >

                  <EyeOff
                    v-if="showPassword"
                    :size="18"
                  />

                  <Eye
                    v-else
                    :size="18"
                  />

                </button>

              </div>

              <span
                v-if="validationErrors.password"
                class="field-error"
              >

                {{ validationErrors.password[0] }}

              </span>

            </div>

            <!-- Password Requirements -->

            <div class="password-requirements">

              <strong>Password Requirements</strong>

              <div
                v-for="requirement in requirements"
                :key="requirement.label"
                class="requirement"
                :class="{
                  passed: requirement.passed
                }"
              >

                <CheckCircle :size="15" />

                {{ requirement.label }}

              </div>

            </div>

            <!-- Confirm Password -->

            <div class="field">

              <label for="confirm-password">

                Confirm Password

              </label>

              <div class="password-input">

                <LockKeyhole :size="17" />

                <input
                  id="confirm-password"
                  v-model="form.password_confirmation"
                  :type="
                    showConfirmation
                      ? 'text'
                      : 'password'
                  "
                  autocomplete="new-password"
                  placeholder="Confirm your password"
                  :disabled="saving || uncertain"
                  required
                />

                <button
                  type="button"
                  class="visibility-button"
                  :aria-label="
                    showConfirmation
                      ? 'Hide confirmation'
                      : 'Show confirmation'
                  "
                  @click="
                    showConfirmation =
                      !showConfirmation
                  "
                >

                  <EyeOff
                    v-if="showConfirmation"
                    :size="18"
                  />

                  <Eye
                    v-else
                    :size="18"
                  />

                </button>

              </div>

              <span
                v-if="
                  form.password_confirmation
                  && !passwordsMatch
                "
                class="field-error"
              >

                Passwords do not match.

              </span>

              <span
                v-if="passwordsMatch"
                class="match-message"
              >

                <CheckCircle :size="14" />

                Passwords match

              </span>

            </div>

            <!-- Confirmation -->

            <label class="confirmation">

              <input
                v-model="form.confirmed"
                type="checkbox"
                :disabled="saving || uncertain"
              />

              <span>

                I confirm that I wish to accept
                this invitation and establish my
                IVISION employee account credentials.

              </span>

            </label>

            <!-- Submit -->

            <button
              type="submit"
              class="button"
              :disabled="!canSubmit"
            >

              <LoaderCircle
                v-if="saving"
                :size="18"
                class="spinning"
              />

              <ShieldCheck
                v-else
                :size="18"
              />

              {{
                saving

                  ? 'Establishing Account...'

                  : 'Accept Invitation'

              }}

            </button>

          </form>

          <div class="security-footer">

            <LockKeyhole :size="15" />

            Your credentials are securely processed
            and stored using password hashing.

          </div>

        </template>

      </section>

      <footer class="footer">

        <p>

          © {{ new Date().getFullYear() }}

          IVISION. All rights reserved.

        </p>

        <span>

          Intelligent Digital Technology

        </span>

      </footer>

    </div>

  </main>

</template>

<style scoped>
.onboarding-page {
  min-height: 100vh;
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 45px 20px;
  background: #f4f6f9;
  color: #172033;
  box-sizing: border-box;
}

.onboarding-container {
  width: 100%;
  max-width: 510px;
}

.brand {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 12px;
  margin-bottom: 30px;
}

.brand-symbol {
  width: 48px;
  height: 48px;
  display: grid;
  place-items: center;
  background: #111827;
  color: #ffffff;
  border-radius: 10px;
}

.brand strong {
  display: block;
  font-size: 25px;
  font-weight: 750;
  letter-spacing: 3px;
}

.brand span {
  display: block;
  font-size: 10px;
  color: #64748b;
  letter-spacing: 0.4px;
}

.onboarding-card {
  background: #ffffff;
  padding: 34px;
  border: 1px solid #e2e8f0;
  border-radius: 15px;
  box-shadow: 0 12px 35px rgba(15, 23, 42, 0.05);
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 7px;
  color: #64748b;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.2px;
}

h1 {
  margin: 15px 0 10px;
  font-size: 28px;
  font-weight: 700;
  letter-spacing: -0.7px;
}

p {
  color: #64748b;
  font-size: 13px;
  line-height: 1.7;
}

.intro {
  margin-bottom: 24px;
}

.employee-information {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 17px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
}

.employee-icon {
  width: 47px;
  height: 47px;
  display: grid;
  place-items: center;
  background: #e2e8f0;
  border-radius: 9px;
  color: #334155;
  flex-shrink: 0;
}

.employee-information strong {
  display: block;
  font-size: 15px;
}

.employee-information span {
  display: block;
  font-size: 12px;
  color: #64748b;
  margin-top: 5px;
  overflow-wrap: anywhere;
}

.employee-information .employee-email {
  display: flex;
  align-items: center;
  gap: 6px;
}

.expiry {
  font-size: 11px;
  color: #64748b;
  margin: 12px 0 22px;
}

.onboarding-form {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.field label {
  font-size: 12px;
  font-weight: 650;
  color: #334155;
}

.password-input {
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 0 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  color: #64748b;
}

.password-input:focus-within {
  border-color: #334155;
  outline: 2px solid #e2e8f0;
}

.password-input input {
  width: 100%;
  min-width: 0;
  padding: 13px 0;
  border: 0;
  outline: none;
  background: transparent;
  font: inherit;
  font-size: 13px;
  color: #172033;
}

.password-input svg {
  flex-shrink: 0;
}

.visibility-button {
  display: grid;
  place-items: center;
  background: transparent;
  border: none;
  color: #64748b;
  cursor: pointer;
  padding: 4px;
}

.password-requirements {
  display: flex;
  flex-direction: column;
  gap: 9px;
  background: #f8fafc;
  padding: 15px;
  border-radius: 8px;
}

.password-requirements strong {
  font-size: 12px;
  margin-bottom: 4px;
}

.requirement {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 11px;
  color: #64748b;
}

.requirement.passed {
  color: #15803d;
}

.confirmation {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  font-size: 12px;
  line-height: 1.6;
  color: #475569;
}

.confirmation input {
  margin-top: 3px;
  accent-color: #111827;
}

.button {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 9px;
  width: 100%;
  padding: 14px;
  background: #111827;
  color: #ffffff;
  border: 1px solid #111827;
  border-radius: 7px;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.field-error {
  font-size: 11px;
  color: #b91c1c;
}

.match-message {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 11px;
  color: #15803d;
}

.error-message {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 13px;
  margin-bottom: 16px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 7px;
  color: #991b1b;
  font-size: 12px;
  line-height: 1.6;
}

.error-message svg {
  flex-shrink: 0;
}

.security-footer {
  display: flex;
  justify-content: center;
  align-items: flex-start;
  gap: 8px;
  margin-top: 24px;
  padding-top: 18px;
  border-top: 1px solid #e2e8f0;
  color: #64748b;
  font-size: 11px;
  line-height: 1.6;
}

.security-footer svg {
  flex-shrink: 0;
}

.state-panel {
  text-align: center;
  padding: 15px 0;
}

.state-panel .eyebrow {
  justify-content: center;
}

.success-icon,
.error-icon {
  width: 76px;
  height: 76px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  margin: 0 auto 22px;
}

.success-icon {
  background: #dcfce7;
  color: #15803d;
}

.error-icon {
  background: #fef2f2;
  color: #b91c1c;
}

.completion-list {
  display: flex;
  flex-direction: column;
  gap: 14px;
  text-align: left;
  padding: 20px;
  margin: 20px 0;
  background: #f8fafc;
  border-radius: 9px;
}

.completion-list div {
  display: flex;
  align-items: center;
  gap: 9px;
  font-size: 13px;
  color: #334155;
}

.completion-list svg {
  color: #15803d;
}

.next-step {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  text-align: left;
  padding: 17px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
}

.next-step svg {
  flex-shrink: 0;
  color: #475569;
}

.next-step strong {
  font-size: 13px;
}

.next-step p {
  margin: 6px 0 0;
  font-size: 12px;
}

.footer {
  text-align: center;
  margin-top: 24px;
}

.footer p,
.footer span {
  font-size: 11px;
  color: #64748b;
}

.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 550px) {

  .onboarding-card {
    padding: 23px;
  }

  .onboarding-page {
    padding: 25px 14px;
  }

  h1 {
    font-size: 24px;
  }

}
</style>