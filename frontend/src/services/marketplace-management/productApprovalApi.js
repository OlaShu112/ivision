import { api } from '@/api/http'

const BASE = '/admin/marketplace'

const operations = [
  'submit',
  'approve',
  'reject',
  'suspend',
  'reactivate',
  'archive',
]

function validId(value) {
  const id = Number(value)

  if (!Number.isSafeInteger(id) || id < 1) {
    throw new Error('Invalid product identifier.')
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

  return query.toString()
}

export const productApprovalApi = {

  index(params = {}) {
    const query = queryString(params)

    return api(
      `${BASE}/product-approvals${query ? `?${query}` : ''}`
    )
  },

  statistics() {
    return api(`${BASE}/product-approvals/statistics`)
  },

  history(id, page = 1) {
    return api(
      `${BASE}/products/${validId(id)}/approval-history?page=${page}`
    )
  },

  transition(id, operation, data) {
    if (!operations.includes(operation)) {
      throw new Error('Invalid approval operation.')
    }

    return api(
      `${BASE}/products/${validId(id)}/approval/${operation}`,
      {
        method: 'POST',
        body: data,
      }
    )
  },
}

export default productApprovalApi
