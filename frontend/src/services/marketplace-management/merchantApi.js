import { api } from '@/api/http'

const BASE = '/admin/marketplace/merchants'

function validId(value) {
  const id = Number(value)

  if (!Number.isSafeInteger(id) || id < 1) {
    throw new Error('Invalid merchant identifier.')
  }

  return id
}

function queryString(params = {}) {
  const query = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (
      value !== null &&
      value !== undefined &&
      value !== ''
    ) {
      query.set(key, String(value))
    }
  })

  const result = query.toString()

  return result ? `?${result}` : ''
}

export const merchantApi = {

  /*
  |--------------------------------------------------------------------------
  | Merchant Directory
  |--------------------------------------------------------------------------
  */

  index(params = {}) {
    return api(
      `${BASE}${queryString(params)}`
    )
  },

  statistics() {
    return api(
      `${BASE}/statistics`
    )
  },

  categories() {
    return api(
      `${BASE}/categories`
    )
  },

  /*
  |--------------------------------------------------------------------------
  | Merchant Details
  |--------------------------------------------------------------------------
  */

  details(merchantId) {
    return api(
      `${BASE}/${validId(merchantId)}`
    )
  },

  /*
  |--------------------------------------------------------------------------
  | Merchant Governance Profile
  |--------------------------------------------------------------------------
  */

  profile(merchantId) {
    return api(
      `${BASE}/${validId(merchantId)}/profile`
    )
  },

  updateProfile(merchantId, data) {
    return api(
      `${BASE}/${validId(merchantId)}/profile`,
      {
        method: 'PATCH',
        body: data,
      }
    )
  },

  /*
  |--------------------------------------------------------------------------
  | Administrative Capabilities
  |--------------------------------------------------------------------------
  */

  capabilities() {
    return api(
      `${BASE}/capabilities`
    )
  },

  /*
  |--------------------------------------------------------------------------
  | Merchant Activity
  |--------------------------------------------------------------------------
  */

  activity(storeId, params = {}) {
    return api(
      '/admin/marketplace/activity' +
      queryString({
        ...params,
        store_id: validId(storeId),
      })
    )
  },

}

export default merchantApi
