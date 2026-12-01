/*
|--------------------------------------------------------------------------
| IVISION Employee Onboarding API
|--------------------------------------------------------------------------
*/

const BASE = (
  import.meta.env.VITE_API_URL || '/api'
).replace(/\/+$/, '')

/*
|--------------------------------------------------------------------------
| Public Onboarding Request
|--------------------------------------------------------------------------
|
| Do not attach existing administrator, seller
| or customer authentication tokens.
|
*/

async function request(path, data) {

  const controller = new AbortController()

  const timeout = setTimeout(

    () => controller.abort(),

    30000

  )

  try {

    const response = await fetch(

      `${BASE}/employee/onboarding${path}`,

      {

        method: 'POST',

        credentials: 'omit',

        cache: 'no-store',

        referrerPolicy: 'no-referrer',

        signal: controller.signal,

        headers: {

          Accept: 'application/json',

          'Content-Type': 'application/json',

        },

        body: JSON.stringify(data),

      }

    )

    const result = await response.json()
      .catch(() => null)

    if (!response.ok) {

      throw {

        status: response.status,

        message:

          result?.message

          || 'Unable to complete employee onboarding.',

        errors:

          result?.errors || {},

      }

    }

    if (!result?.data) {

      throw {

        status: 0,

        message:
          'The onboarding response could not be confirmed.',

      }

    }

    return result

  } catch (exception) {

    if (exception?.status) {

      throw exception

    }

    throw {

      status: 0,

      message:
        'The request outcome could not be confirmed. Please check your connection or contact your administrator.',

    }

  } finally {

    clearTimeout(timeout)

  }

}

/*
|--------------------------------------------------------------------------
| Employee Invitation API
|--------------------------------------------------------------------------
*/

export const employeeOnboardingApi = {

  inspect(token) {

    return request('/inspect', {

      token,

    })

  },

  accept(data) {

    return request('/accept', data)

  },

}

export default employeeOnboardingApi