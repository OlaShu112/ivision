import { api } from '@/api/http'

const BASE = '/admin/marketplace/merchants'

function endpoint(merchantId) {
  const id = Number(merchantId)

  if (!Number.isSafeInteger(id) || id < 1) {
    throw new Error('Invalid merchant identifier.')
  }

  return `${BASE}/${id}/lifecycle`
}

export const merchantLifecycleApi = {

  details(merchantId) {
    return api(endpoint(merchantId))
  },

  history(merchantId, page = 1) {
    const number = Number(page)

    if (!Number.isSafeInteger(number) || number < 1) {
      throw new Error('Invalid page number.')
    }

    return api(
      `${endpoint(merchantId)}/history?page=${number}`
    )
  },

  transition(merchantId, operation, payload) {
    if (!['suspend', 'reactivate'].includes(operation)) {
      throw new Error('Invalid lifecycle operation.')
    }

    return api(
      `${endpoint(merchantId)}/${operation}`,
      {
        method: 'POST',
        body: payload,
      }
    )
  },
}

export default merchantLifecycleApi
