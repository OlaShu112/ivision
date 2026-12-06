<script setup>

import {
  ref,
  computed,
  onBeforeUnmount,
} from 'vue'

import {
  useRoute,
  useRouter,
} from 'vue-router'

import {
  useEmployeeAuthStore,
} from '@/stores/employeeAuth'

import {
  usePlatformStore,
} from '@/stores/platform'

import {
  ShieldCheck,
  LockKeyhole,
  Mail,
  Eye,
  EyeOff,
  ArrowRight,
  AlertCircle,
  LoaderCircle,
  Fingerprint,
  UserRound,
  Building2,
  Info,
} from 'lucide-vue-next'

/*
|--------------------------------------------------------------------------
| IVISION Employee Login
|--------------------------------------------------------------------------
*/

const route = useRoute()
const router = useRouter()

const employeeAuth = useEmployeeAuthStore()
const platform = usePlatformStore()

/*
|--------------------------------------------------------------------------
| Login Form State
|--------------------------------------------------------------------------
*/

const email = ref('')
const password = ref('')
const showPassword = ref(false)

const submitting = ref(false)
const error = ref('')

let disposed = false

let authenticationHandoff = false

const platformName = computed(() =>
  platform.branding.platform_name || 'IVISION'
)

const loading = computed(() =>
  submitting.value || employeeAuth.loading
)

const canSubmit = computed(() =>
  email.value.trim() !== '' &&
  password.value !== '' &&
  !loading.value
)

const logoutWarning = computed(() =>
  route.query.logout === 'unconfirmed'
)

/*
|--------------------------------------------------------------------------
| Validate Login Form
|--------------------------------------------------------------------------
*/

function validateForm() {

  const normalizedEmail = email.value.trim()

  if (
    !normalizedEmail ||
    normalizedEmail.length > 255 ||
    !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(
      normalizedEmail
    )
  ) {

    error.value =
      'Please enter a valid employee email address.'

    return false

  }

  if (!password.value) {

    error.value =
      'Please enter your password.'

    return false

  }

  const passwordBytes =
    new TextEncoder().encode(password.value).length

  if (
    passwordBytes > 72 ||
    password.value.includes('\0')
  ) {

    error.value =
      'The password provided is invalid.'

    return false

  }

  return true

}

/*
|--------------------------------------------------------------------------
| Employee Authentication
|--------------------------------------------------------------------------
*/

async function login() {

  if (loading.value) return

  error.value = ''

  authenticationHandoff = false

  if (!validateForm()) return

  submitting.value = true

  try {

    const result = await employeeAuth.login(

      email.value.trim(),

      password.value

    )

    password.value = ''

    showPassword.value = false

    if (disposed || !result) return

    /*
    |--------------------------------------------------------------------------
    | First-Time MFA Enrolment
    |--------------------------------------------------------------------------
    */

    if (
      result.purpose === 'mfa_setup' &&
      employeeAuth.requiresMfaSetup
    ) {

      authenticationHandoff = true

      await router.replace({
        name: 'employee.mfa.setup',
      })

      return

    }

    /*
    |--------------------------------------------------------------------------
    | Existing Employee MFA Verification
    |--------------------------------------------------------------------------
    */

    if (
      result.purpose === 'mfa_verify' &&
      employeeAuth.requiresMfaVerification
    ) {

      authenticationHandoff = true

      await router.replace({
        name: 'employee.mfa.verify',
      })

      return

    }

    employeeAuth.clearChallenge()

    error.value =
      'Unable to continue authentication. Please try again.'

  } catch (err) {

    if (disposed) return

    authenticationHandoff = false

    if (err?.status === 429) {

      error.value =
        'Too many authentication attempts. Please wait before trying again.'

    } else if (err?.status === 403) {

      error.value =
        'Employee access is currently unavailable. Please contact your administrator.'

    } else if (err?.status === 0) {

      error.value =
        'Unable to connect to the authentication service. Please check your connection.'

    } else {

      error.value =
        err?.message ||
        'Unable to sign in. Please check your credentials.'

    }

  } finally {

    password.value = ''

    showPassword.value = false

    submitting.value = false

  }

}

/*
|--------------------------------------------------------------------------
| Clear Sensitive Form Data
|--------------------------------------------------------------------------
*/

onBeforeUnmount(() => {

  disposed = true

  password.value = ''

  showPassword.value = false

  if (
    submitting.value &&
    !authenticationHandoff
  ) {

    employeeAuth.clearAuthentication()

  }

})

</script>

<template>

  <section class="employee-login-container">

    <!-- Employee Login Card -->

    <div class="employee-login-card">

      <div class="login-heading">

        <div class="login-icon">

          <ShieldCheck :size="38" />

        </div>

        <div class="portal-label">

          <span class="portal-indicator"></span>

          INTERNAL EMPLOYEE ACCESS

        </div>

        <h1>Employee Sign In</h1>

        <p>

          Sign in to your {{ platformName }}
          employee workspace.

        </p>

      </div>

      <!-- Logout Warning -->

      <div
        v-if="logoutWarning"
        class="warning-message"
        role="alert"
      >

        <Info :size="20" />

        <div>

          <strong>Session notification</strong>

          <p>

            You have been signed out locally,
            but server-side session revocation
            could not be confirmed.

          </p>

        </div>

      </div>

      <!-- Authentication Errors -->

      <div
        v-if="error"
        class="error-message"
        role="alert"
      >

        <AlertCircle :size="20" />

        <div>

          <strong>Authentication unsuccessful</strong>

          <p>{{ error }}</p>

        </div>

      </div>

      <!-- Employee Login Form -->

      <form @submit.prevent="login">

        <div class="form-field">

          <label for="employee-email">

            Employee Email Address

          </label>

          <div class="input-wrapper">

            <Mail
              :size="19"
              class="input-icon"
            />

            <input
              id="employee-email"
              v-model="email"
              type="email"
              autocomplete="username"
              placeholder="Enter your employee email"
              maxlength="255"
              :disabled="loading"
              required
              @input="error = ''"
            />

          </div>

        </div>

        <div class="form-field">

          <label for="employee-password">

            Password

          </label>

          <div class="input-wrapper">

            <LockKeyhole
              :size="19"
              class="input-icon"
            />

            <input
              id="employee-password"
              v-model="password"
              :type="showPassword ? 'text' : 'password'"
              autocomplete="current-password"
              placeholder="Enter your password"
              class="password-input"
              :disabled="loading"
              required
              @input="error = ''"
            />

            <button
              type="button"
              class="password-toggle"
              :aria-label="
                showPassword
                  ? 'Hide password'
                  : 'Show password'
              "
              :aria-pressed="showPassword"
              :disabled="loading"
              @click="showPassword = !showPassword"
            >

              <EyeOff
                v-if="showPassword"
                :size="19"
              />

              <Eye
                v-else
                :size="19"
              />

            </button>

          </div>

        </div>

        <!-- MFA Information -->

        <div class="mfa-notice">

          <Fingerprint :size="22" />

          <div>

            <strong>

              Multi-Factor Authentication

            </strong>

            <p>

              Additional identity verification is
              required to access your employee account.

            </p>

          </div>

        </div>

        <!-- Submit -->

        <button
          type="submit"
          class="login-button"
          :disabled="!canSubmit"
          :aria-busy="loading"
        >

          <LoaderCircle
            v-if="loading"
            :size="19"
            class="loading-spinner"
          />

          <span>

            {{
              loading
                ? 'Verifying credentials...'
                : 'Continue Securely'
            }}

          </span>

          <ArrowRight
            v-if="!loading"
            :size="19"
          />

        </button>

      </form>

      <!-- Employee Support -->

      <div class="support-section">

        <p>Having trouble accessing your account?</p>

        <span>

          Contact your IVISION administrator
          or internal IT support team.

        </span>

      </div>

      <!-- Security Notice -->

      <div class="security-footer">

        <LockKeyhole :size="15" />

        Authorised employees only

      </div>

    </div>

    <!-- Employee Security Information -->

    <div class="security-information">

      <div class="security-information-item">

        <ShieldCheck :size="22" />

        <div>

          <strong>Secure Authentication</strong>

          <span>Multi-factor identity verification</span>

        </div>

      </div>

      <div class="security-information-item">

        <UserRound :size="22" />

        <div>

          <strong>Controlled Access</strong>

          <span>Role-based employee permissions</span>

        </div>

      </div>

      <div class="security-information-item">

        <Building2 :size="22" />

        <div>

          <strong>Internal Workspace</strong>

          <span>Dedicated employee environment</span>

        </div>

      </div>

    </div>

  </section>

</template>

<style scoped>

.employee-login-container {
  width: 100%;
  max-width: 480px;
}

.employee-login-card {
  background: #ffffff;
  color: #111827;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 38px;
  box-shadow: 0 8px 35px rgba(15, 23, 42, .05);
}

/* Login Heading */

.login-heading {
  text-align: center;
  margin-bottom: 30px;
}

.login-icon {
  width: 76px;
  height: 76px;
  display: grid;
  place-items: center;
  margin: 0 auto 22px;
  border-radius: 18px;
  background: var(--platform-primary, #142033);
  color: var(--platform-button-text, #ffffff);
}

.portal-label {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  margin-bottom: 12px;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.3px;
  color: #64748b;
}

.portal-indicator {
  width: 7px;
  height: 7px;
  background: #16a34a;
  border-radius: 50%;
}

.login-heading h1 {
  margin: 0 0 12px;
  font-size: 28px;
  font-weight: 750;
  letter-spacing: -.6px;
}

.login-heading p {
  margin: 0;
  font-size: 14px;
  color: #64748b;
  line-height: 1.7;
}

/* Form Fields */

.form-field {
  margin-bottom: 22px;
}

.form-field label {
  display: block;
  margin-bottom: 9px;
  font-size: 13px;
  font-weight: 650;
  color: #334155;
}

.input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}

.input-wrapper input {
  width: 100%;
  box-sizing: border-box;
  padding: 14px 14px 14px 44px;
  background: #ffffff;
  border: 1px solid #d9dee5;
  border-radius: 7px;
  color: #111827;
  font-size: 14px;
  font-family: inherit;
}

.input-wrapper input::placeholder {
  color: #94a3b8;
}

.input-wrapper input:focus {
  outline: 2px solid
    var(--platform-primary, #142033);
  outline-offset: 1px;
}

.input-wrapper input:disabled {
  background: #f8fafc;
  cursor: not-allowed;
}

.input-icon {
  position: absolute;
  left: 14px;
  color: #94a3b8;
  pointer-events: none;
}

.input-wrapper .password-input {
  padding-right: 46px;
}

.password-toggle {
  position: absolute;
  right: 12px;
  display: grid;
  place-items: center;
  border: 0;
  padding: 4px;
  background: transparent;
  color: #64748b;
  cursor: pointer;
}

/* Authentication Messages */

.error-message,
.warning-message {
  display: flex;
  align-items: flex-start;
  gap: 11px;
  padding: 14px;
  margin-bottom: 22px;
  border-radius: 7px;
}

.error-message {
  background: #fff1f2;
  border: 1px solid #fecdd3;
  color: #9f1239;
}

.warning-message {
  background: #fffbeb;
  border: 1px solid #fde68a;
  color: #92400e;
}

.error-message svg,
.warning-message svg {
  flex-shrink: 0;
}

.error-message strong,
.warning-message strong {
  font-size: 13px;
}

.error-message p,
.warning-message p {
  margin: 5px 0 0;
  font-size: 12px;
  line-height: 1.6;
}

/* MFA Notice */

.mfa-notice {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 15px;
  margin: 4px 0 24px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  color: #475569;
}

.mfa-notice svg {
  flex-shrink: 0;
  color: #334155;
}

.mfa-notice strong {
  display: block;
  font-size: 12px;
  font-weight: 650;
  color: #334155;
}

.mfa-notice p {
  margin: 6px 0 0;
  font-size: 12px;
  line-height: 1.6;
}

/* Login Button */

.login-button {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  width: 100%;
  min-height: 49px;
  padding: 14px;
  border: 0;
  border-radius: 7px;
  background: var(--platform-button, #142033);
  color: var(--platform-button-text, #ffffff);
  font-family: inherit;
  font-size: 14px;
  font-weight: 650;
  cursor: pointer;
  transition: opacity .2s;
}

.login-button:hover:not(:disabled) {
  opacity: .9;
}

.login-button:disabled {
  opacity: .55;
  cursor: not-allowed;
}

.loading-spinner {
  animation: spin .8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

/* Support */

.support-section {
  margin-top: 25px;
  text-align: center;
}

.support-section p {
  margin: 0 0 7px;
  color: #334155;
  font-size: 13px;
  font-weight: 600;
}

.support-section span {
  display: block;
  color: #64748b;
  font-size: 12px;
  line-height: 1.7;
}

.security-footer {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  padding-top: 22px;
  margin-top: 25px;
  border-top: 1px solid #e5e7eb;
  color: #64748b;
  font-size: 12px;
}

/* Security Information */

.security-information {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 15px;
  margin-top: 25px;
}

.security-information-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  text-align: center;
  color: #64748b;
}

.security-information-item strong {
  display: block;
  margin-bottom: 5px;
  font-size: 11px;
  color: #334155;
}

.security-information-item span {
  display: block;
  font-size: 10px;
  line-height: 1.5;
}

button:focus-visible {
  outline: 2px solid #2563eb;
  outline-offset: 3px;
}

@media (max-width: 480px) {

  .employee-login-card {
    padding: 25px 20px;
  }

  .login-heading h1 {
    font-size: 25px;
  }

  .security-information {
    gap: 8px;
  }

}

@media (prefers-reduced-motion: reduce) {

  .loading-spinner {
    animation: none;
  }

  .login-button {
    transition: none;
  }

}

</style>