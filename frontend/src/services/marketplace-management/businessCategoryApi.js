import { api } from '@/api/http'

const BASE = '/admin/marketplace/business-categories'

function validId(value) {
  const id = Number(value)

  if (!Number.isSafeInteger(id) || id < 1) {
    throw new Error('Invalid business category identifier.')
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

export const businessCategoryApi = {

  index(params = {}) {
    const query = queryString(params)

    return api(
      `${BASE}${query ? `?${query}` : ''}`
    )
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

  activate(id) {
    return api(`${BASE}/${validId(id)}/activate`, {
      method: 'POST',
    })
  },

  deactivate(id) {
    return api(`${BASE}/${validId(id)}/deactivate`, {
      method: 'POST',
    })
  },
}

export default businessCategoryApi
