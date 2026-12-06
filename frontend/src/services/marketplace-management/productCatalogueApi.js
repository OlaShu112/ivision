import { api } from '@/api/http'

const BASE = '/admin/marketplace/products'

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

export const productCatalogueApi = {

  create(data) {
    return api(BASE, {
      method: 'POST',
      body: data,
    })
  },

  update(id, data) {
    return api(`${BASE}/${validId(id)}`, {
      method: 'PATCH',
      body: data,
    })
  },



  index(params = {}) {
    const query = queryString(params)

    return api(
      `${BASE}${query ? `?${query}` : ''}`
    )
  },

  statistics() {
    return api(`${BASE}/statistics`)
  },

  options() {
    return api(`${BASE}/options`)
  },

  capabilities() {
    return api(`${BASE}/capabilities`)
  },

  details(id) {
    return api(`${BASE}/${validId(id)}`)
  },
}

export default productCatalogueApi
