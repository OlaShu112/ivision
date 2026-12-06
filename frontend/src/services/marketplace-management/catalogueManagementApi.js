import { api } from '@/api/http'

const ROOT = '/admin/marketplace'

function validId(value) {
  const id = Number(value)

  if (!Number.isSafeInteger(id) || id < 1) {
    throw new Error('Invalid catalogue identifier.')
  }

  return id
}

function queryString(params = {}) {
  const query = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (
      value !== undefined &&
      value !== null &&
      value !== ''
    ) {
      query.set(key, String(value))
    }
  })

  const result = query.toString()

  return result ? `?${result}` : ''
}

export function createCatalogueApi(resource) {
  if (!['product-categories', 'brands'].includes(resource)) {
    throw new Error('Invalid catalogue resource.')
  }

  const base = `${ROOT}/${resource}`

  return {
    index(params = {}) {
      return api(`${base}${queryString(params)}`)
    },

    statistics() {
      return api(`${base}/statistics`)
    },

    options() {
      return api(`${base}/options`)
    },

    capabilities() {
      return api(`${base}/capabilities`)
    },

    details(id) {
      return api(`${base}/${validId(id)}`)
    },

    create(payload) {
      return api(base, {
        method: 'POST',
        body: payload,
      })
    },

    update(id, payload) {
      return api(`${base}/${validId(id)}`, {
        method: 'PATCH',
        body: payload,
      })
    },

    archive(id, version) {
      return api(`${base}/${validId(id)}/archive`, {
        method: 'POST',
        body: {
          status_version: version,
        },
      })
    },

    reactivate(id, version) {
      return api(`${base}/${validId(id)}/reactivate`, {
        method: 'POST',
        body: {
          status_version: version,
        },
      })
    },
  }
}
