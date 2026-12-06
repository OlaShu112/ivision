/*
|--------------------------------------------------------------------------
| IVISION Employee Authentication API
|--------------------------------------------------------------------------
|
| Independent authentication client for IVISION employees.
|
| This client must not use customer, seller or administrator
| authentication tokens.
|
*/

const BASE = (
  import.meta.env.VITE_API_URL || '/api'
).replace(/\/+$/, '')

const PREFIX = '/employee/authentication'

/*
|--------------------------------------------------------------------------
| Employee Authentication Request Handler
|--------------------------------------------------------------------------
*/

async function employeeRequest(
  path,
  {
    method = 'GET',
    body,
    token,
    timeout = 30000,
  } = {}
) {

  const url = new URL(
    BASE + PREFIX + path,
    window.location.origin
  )

  const headers = {
    Accept: 'application/json',
  }

  if (body !== undefined) {

    headers['Content-Type'] = 'application/json'

  }

  if (token) {

    headers.Authorization = `Bearer ${token}`

  }

  const controller = new AbortController()

  const timeoutId = setTimeout(() => {

    controller.abort()

  }, timeout)

  try {

    const response = await fetch(url, {

      method,

      headers,

      credentials: 'omit',

      cache: 'no-store',

      referrerPolicy: 'no-referrer',

      signal: controller.signal,

      body: body !== undefined
        ? JSON.stringify(body)
        : undefined,

    })

    const payload = response.status === 204
      ? null
      : await response.json().catch(() => null)

    /*
    |--------------------------------------------------------------------------
    | Handle Authentication Errors
    |--------------------------------------------------------------------------
    */

    if (!response.ok) {

      const errors = payload?.errors || {}

      const firstError =
        Object.values(errors)[0]?.[0]

      const messages = {

        401: 'Your employee session has expired.',

        403: 'Employee access is currently unavailable.',

        404: 'The requested authentication service was not found.',

        419: 'The authentication request has expired.',

        422: 'Please check the information provided.',

        429: 'Too many attempts. Please try again shortly.',

        500: 'An authentication service error occurred.',

        503: 'Employee authentication is temporarily unavailable.',

      }

      throw {

        status: response.status,

        message:
          firstError ||
          messages[response.status] ||
          'Unable to complete authentication.',

        errors,

      }

    }

    if (response.status === 204) {

      return null

    }

    if (
      !payload?.data ||
      typeof payload.data !== 'object' ||
      Array.isArray(payload.data)
    ) {

      throw {

        status: 502,

        message: 'Invalid employee authentication response.',

        errors: {},

      }

    }

    return payload.data

  } catch (error) {

    if (typeof error?.status === 'number') {

      throw error

    }

    throw {

      status: 0,

      message: error?.name === 'AbortError'
        ? 'The authentication request timed out.'
        : 'Unable to connect to the employee authentication service.',

      errors: {},

    }

  } finally {

    clearTimeout(timeoutId)

  }

}

/*
|--------------------------------------------------------------------------
| IVISION Employee Authentication Endpoints
|--------------------------------------------------------------------------
*/

export const employeeAuthApi = {

  /*
  |--------------------------------------------------------------------------
  | Employee Password Authentication
  |--------------------------------------------------------------------------
  */

  login(email, password) {

    return employeeRequest('/login', {

      method: 'POST',

      body: {

        email: email.trim(),

        password,

      },

    })

  },

  /*
  |--------------------------------------------------------------------------
  | Initialise Multi-Factor Authentication
  |--------------------------------------------------------------------------
  */

  setupMfa(challengeToken) {

    return employeeRequest('/mfa/setup', {

      method: 'POST',

      body: {

        challenge_token: challengeToken,

      },

    })

  },

  /*
  |--------------------------------------------------------------------------
  | Confirm Multi-Factor Authentication Setup
  |--------------------------------------------------------------------------
  */

  confirmMfa(challengeToken, code) {

    return employeeRequest('/mfa/confirm', {

      method: 'POST',

      body: {

        challenge_token: challengeToken,

        code,

      },

    })

  },

  /*
  |--------------------------------------------------------------------------
  | Verify Employee Multi-Factor Authentication
  |--------------------------------------------------------------------------
  */

  verifyMfa(
    challengeToken,
    code,
    method = 'totp'
  ) {

    return employeeRequest('/mfa/verify', {

      method: 'POST',

      body: {

        challenge_token: challengeToken,

        code,

        method,

      },

    })

  },

  /*
  |--------------------------------------------------------------------------
  | Retrieve Authenticated Employee
  |--------------------------------------------------------------------------
  */

  me(token) {

    return employeeRequest('/me', {

      token,

    })

  },

  /*
  |--------------------------------------------------------------------------
  | Terminate Employee Session
  |--------------------------------------------------------------------------
  */

  logout(token) {

    return employeeRequest('/logout', {

      method: 'POST',

      token,

    })

  },

}

export default employeeAuthApi