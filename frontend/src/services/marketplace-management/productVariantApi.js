import { api } from '@/api/http'

const BASE = '/admin/marketplace/product-variants'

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

  return query.size ? `?${query.toString()}` : ''
}

function validId(value) {
  const id = Number(value)

  if (!Number.isSafeInteger(id) || id < 1) {
    throw new Error('Invalid variant identifier.')
  }

  return id
}

export const productVariantApi = {
  index(params = {}) {
    return api(`${BASE}${queryString(params)}`)
  },

  statistics() {
    return api(`${BASE}/statistics`)
  },

  capabilities() {
    return api(`${BASE}/capabilities`)
  },

  details(id) {
    return api(`${BASE}/${validId(id)}`)
  },

  create(payload) {
    return api(BASE, {
      method: 'POST',
      body: payload,
    })
  },

  update(id, payload) {
    return api(`${BASE}/${validId(id)}`, {
      method: 'PATCH',
      body: payload,
    })
  },
}

export default productVariantApi
