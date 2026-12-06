import { defineStore } from 'pinia'

import {
  employeeAuthApi,
} from '@/api/employeeAuth'

/*
|--------------------------------------------------------------------------
| IVISION Employee Authentication Store
|--------------------------------------------------------------------------
*/

export const useEmployeeAuthStore = defineStore(
  'employeeAuth',
  {

    state: () => ({

      employee: null,

      session: null,

      token: null,

      expiresAt: null,

      challengeToken: null,

      challengePurpose: null,

      challengeExpiresAt: null,

      mfaSetup: null,

      recoveryCodes: [],

      recoveryAcknowledged: false,

      mfaVerified: false,

      loading: false,

      error: null,

      requestVersion: 0,

    }),

    /*
    |--------------------------------------------------------------------------
    | Employee Authentication Getters
    |--------------------------------------------------------------------------
    */

    getters: {

      isAuthenticated: (state) => {

        return Boolean(

          state.employee?.id &&

          state.employee?.role === 'staff' &&

          state.session?.id &&

          state.token &&

          state.mfaVerified &&

          state.expiresAt &&

          Date.parse(state.expiresAt) > Date.now()

        )

      },

      hasChallenge: (state) => {

        return Boolean(

          state.challengeToken &&

          state.challengeExpiresAt &&

          Date.parse(state.challengeExpiresAt) > Date.now()

        )

      },

      requiresMfaSetup() {

        return (

          this.hasChallenge &&

          this.challengePurpose === 'mfa_setup'

        )

      },

      requiresMfaVerification() {

        return (

          this.hasChallenge &&

          this.challengePurpose === 'mfa_verify'

        )

      },

      hasRecoveryCodes: (state) => {

        return state.recoveryCodes.length > 0

      },

      employeeName: (state) => {

        return state.employee?.name || 'Employee'

      },

      employeeReference: (state) => {

        return state.employee?.employee_reference || null

      },

      employeeDepartment: (state) => {

        return state.employee?.department || null

      },

    },

    /*
    |--------------------------------------------------------------------------
    | Employee Authentication Actions
    |--------------------------------------------------------------------------
    */

    actions: {

      /*
      |--------------------------------------------------------------------------
      | Clear Authentication Challenge
      |--------------------------------------------------------------------------
      */

      clearChallenge() {

        this.challengeToken = null

        this.challengePurpose = null

        this.challengeExpiresAt = null

        this.mfaSetup = null

      },

      /*
      |--------------------------------------------------------------------------
      | Clear Sensitive Authentication State
      |--------------------------------------------------------------------------
      */

      clearAuthentication() {

        this.requestVersion += 1

        this.employee = null

        this.session = null

        this.token = null

        this.expiresAt = null

        this.mfaVerified = false

        this.recoveryCodes = []

        this.recoveryAcknowledged = false

        this.error = null

        this.loading = false

        this.clearChallenge()

      },

      /*
      |--------------------------------------------------------------------------
      | Employee Password Authentication
      |--------------------------------------------------------------------------
      */

      async login(email, password) {

        if (this.loading) return

        if (this.token) {

          throw new Error(
            'Sign out before starting another employee session.'
          )

        }

        if (this.hasRecoveryCodes) {

          throw new Error(
            'Acknowledge your recovery codes before continuing.'
          )

        }

        this.clearAuthentication()

        const version = this.requestVersion

        this.loading = true

        try {

          const data = await employeeAuthApi.login(
            email,
            password
          )

          if (version !== this.requestVersion) {

            return

          }

          const allowedPurposes = [

            'mfa_setup',

            'mfa_verify',

          ]

          if (

            data.authenticated !== false ||

            data.credentials_verified !== true ||

            data.mfa_required !== true ||

            !data.challenge_token ||

            !allowedPurposes.includes(
              data.challenge_purpose
            ) ||

            !(Date.parse(data.expires_at) > Date.now())

          ) {

            throw new Error(
              'Invalid employee authentication challenge.'
            )

          }

          this.challengeToken = data.challenge_token

          this.challengePurpose = data.challenge_purpose

          this.challengeExpiresAt = data.expires_at

          return {

            nextStep: data.next_step,

            purpose: data.challenge_purpose,

          }

        } catch (error) {

          if (version === this.requestVersion) {

            this.clearChallenge()

            this.error =
              error?.message ||
              'Unable to authenticate employee.'

          }

          throw error

        } finally {

          if (version === this.requestVersion) {

            this.loading = false

          }

        }

      },

      /*
      |--------------------------------------------------------------------------
      | Initialise Employee MFA Setup
      |--------------------------------------------------------------------------
      */

      async setupMfa() {

        if (this.loading) return

        if (!this.requiresMfaSetup) {

          throw new Error(
            'A valid MFA setup challenge is required.'
          )

        }

        const version = this.requestVersion

        this.loading = true

        this.error = null

        try {

          const data = await employeeAuthApi.setupMfa(
            this.challengeToken
          )

          if (version !== this.requestVersion) {

            return

          }

          if (

            data.authenticated !== false ||

            data.mfa_confirmed !== false ||

            !data.manual_setup_key ||

            typeof data.qr_code !== 'string' ||

            !data.qr_code.startsWith(
              'data:image/svg+xml;base64,'
            )

          ) {

            throw new Error(
              'Invalid MFA setup response.'
            )

          }

          this.mfaSetup = {

            issuer: data.issuer,

            account: data.account,

            manualSetupKey: data.manual_setup_key,

            qrCode: data.qr_code,

            digits: data.digits,

            periodSeconds: data.period_seconds,

            algorithm: data.algorithm,

            expiresAt: data.expires_at,

          }

          return this.mfaSetup

        } catch (error) {

          if (version === this.requestVersion) {

            this.error =
              error?.message ||
              'Unable to initialise MFA setup.'

          }

          throw error

        } finally {

          if (version === this.requestVersion) {

            this.loading = false

          }

        }

      },

      /*
      |--------------------------------------------------------------------------
      | Confirm Employee MFA Enrolment
      |--------------------------------------------------------------------------
      */

      async confirmMfa(code) {

        if (this.loading) return

        if (!this.requiresMfaSetup) {

          throw new Error(
            'Your MFA setup challenge is unavailable or expired.'
          )

        }

        if (!/^\d{6}$/.test(code)) {

          throw new Error(
            'Enter a valid six-digit authentication code.'
          )

        }

        const version = this.requestVersion

        this.loading = true

        this.error = null

        try {

          const data = await employeeAuthApi.confirmMfa(

            this.challengeToken,

            code

          )

          if (version !== this.requestVersion) {

            return

          }

          if (

            data.verified !== true ||

            data.authenticated !== false ||

            data.mfa_confirmed !== true ||

            !Array.isArray(data.recovery_codes) ||

            data.recovery_codes.length === 0 ||

            !data.recovery_codes.every(
              code => typeof code === 'string'
            )

          ) {

            throw new Error(
              'Invalid MFA confirmation response.'
            )

          }

          this.recoveryCodes = [

            ...data.recovery_codes,

          ]

          this.recoveryAcknowledged = false

          this.clearChallenge()

          return {

            confirmed: true,

            requiresLogin: true,

          }

        } catch (error) {

          if (version === this.requestVersion) {

            this.error =
              error?.message ||
              'Unable to confirm MFA setup.'

          }

          throw error

        } finally {

          if (version === this.requestVersion) {

            this.loading = false

          }

        }

      },

      /*
      |--------------------------------------------------------------------------
      | Acknowledge Employee Recovery Codes
      |--------------------------------------------------------------------------
      */

      acknowledgeRecoveryCodes() {

        if (!this.hasRecoveryCodes) {

          return false

        }

        this.recoveryCodes = []

        this.recoveryAcknowledged = true

        return true

      },

      /*
      |--------------------------------------------------------------------------
      | Verify Employee MFA and Establish Session
      |--------------------------------------------------------------------------
      */

      async verifyMfa(code, method = 'totp') {

        if (this.loading) return

        if (!this.requiresMfaVerification) {

          throw new Error(
            'Your authentication challenge has expired.'
          )

        }

        if (!['totp', 'recovery'].includes(method)) {

          throw new Error(
            'Invalid authentication method.'
          )

        }

        let verificationCode = String(code).trim()

        if (method === 'totp') {

          if (!/^\d{6}$/.test(verificationCode)) {

            throw new Error(
              'Enter a valid six-digit authentication code.'
            )

          }

        } else {

          verificationCode = verificationCode

            .toUpperCase()

            .replace(/-/g, '')

          if (!/^[A-F0-9]{20}$/.test(verificationCode)) {

            throw new Error(
              'Enter a valid recovery code.'
            )

          }

          verificationCode = verificationCode

            .match(/.{5}/g)

            .join('-')

        }

        const version = this.requestVersion

        this.loading = true

        this.error = null

        try {

          const data = await employeeAuthApi.verifyMfa(

            this.challengeToken,

            verificationCode,

            method

          )

          if (version !== this.requestVersion) {

            if (data.token) {

              await employeeAuthApi
                .logout(data.token)
                .catch(() => {})

            }

            return

          }

          if (

            data.authenticated !== true ||

            data.mfa_verified !== true ||

            !data.token ||

            data.token_type !== 'Bearer' ||

            !data.employee?.id ||

            data.employee.role !== 'staff' ||

            data.employee.status !== 'active' ||

            !data.session?.id ||

            !(Date.parse(data.expires_at) > Date.now())

          ) {

            if (data.token) {

              await employeeAuthApi
                .logout(data.token)
                .catch(() => {})

            }

            throw new Error(
              'Invalid employee session response.'
            )

          }

          this.employee = data.employee

          this.session = data.session

          this.token = data.token

          this.expiresAt = data.expires_at

          this.mfaVerified = true

          this.clearChallenge()

          this.recoveryCodes = []

          return {

            authenticated: true,

            remainingRecoveryCodes:
              data.remaining_recovery_codes,

          }

        } catch (error) {

          if (version === this.requestVersion) {

            this.error =
              error?.message ||
              'Employee verification failed.'

          }

          throw error

        } finally {

          if (version === this.requestVersion) {

            this.loading = false

          }

        }

      },

      /*
      |--------------------------------------------------------------------------
      | Validate Current Employee Session
      |--------------------------------------------------------------------------
      */

      async validateSession() {

        if (!this.token || !this.isAuthenticated) {

          await this.logout()

          return false

        }

        const token = this.token

        const version = this.requestVersion

        try {

          const data = await employeeAuthApi.me(token)

          if (

            version !== this.requestVersion ||

            token !== this.token

          ) {

            return false

          }

          if (

            data.authenticated !== true ||

            data.mfa_verified !== true ||

            data.employee?.role !== 'staff' ||

            data.employee?.status !== 'active' ||

            data.employee?.id !== this.employee?.id ||

            data.session?.id !== this.session?.id ||

            !(Date.parse(data.session?.expires_at) > Date.now())

          ) {

            await this.logout()

            return false

          }

          this.employee = data.employee

          this.session = data.session

          this.expiresAt = data.session.expires_at

          return true

        } catch (error) {

          if (version !== this.requestVersion) {

            return false

          }

          if ([401, 403].includes(error?.status)) {

            this.clearAuthentication()

            return false

          }

          this.error =
            'Unable to verify your employee session.'

          return false

        }

      },

      /*
      |--------------------------------------------------------------------------
      | Employee Logout
      |--------------------------------------------------------------------------
      */

      async logout() {

        const token = this.token

        this.clearAuthentication()

        const version = this.requestVersion

        if (!token) {

          return true

        }

        this.loading = true

        try {

          await employeeAuthApi.logout(token)

          return true

        } catch (error) {

          if (error?.status === 401) {

            return true

          }

          if (version === this.requestVersion) {

            this.error =
              'Signed out locally. Server-side session revocation could not be confirmed.'

          }

          return false

        } finally {

          if (version === this.requestVersion) {

            this.loading = false

          }

        }

      },

    },

  }
)