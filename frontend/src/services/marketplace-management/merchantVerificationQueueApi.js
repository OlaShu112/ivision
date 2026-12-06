import { api } from '@/api/http'

const BASE = '/admin/marketplace/merchant-verification'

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

  return query.toString()
}

export const merchantVerificationQueueApi = {

  statistics() {
    return api(`${BASE}/statistics`)
  },

  index(params = {}) {
    const query = queryString(params)

    return api(
      `${BASE}/queue${query ? `?${query}` : ''}`
    )
  },
}

export default merchantVerificationQueueApi
