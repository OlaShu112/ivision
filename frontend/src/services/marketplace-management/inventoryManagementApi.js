import { api } from '@/api/http'

const BASE = '/admin/marketplace/inventory'

function validId(value) {
  const id = Number(value)

  if (!Number.isSafeInteger(id) || id < 1) {
    throw new Error('Invalid inventory identifier.')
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

export const inventoryManagementApi = {

  index(params = {}) {
    return api(`${BASE}${queryString(params)}`)
  },

  statistics() {
    return api(`${BASE}/statistics`)
  },

  options() {
    return api(`${BASE}/options`)
  },

  details(id) {
    return api(`${BASE}/${validId(id)}`)
  },

  lowStock(params = {}) {
    return api(`${BASE}${queryString({
      ...params,
      stock_status: 'low_stock'
    })}`)
  },

  outOfStock(params = {}) {
    return api(`${BASE}${queryString({
      ...params,
      stock_status: 'out_of_stock'
    })}`)
  },

  movements(params = {}) {
    return api(
      `${BASE}/movements${queryString(params)}`
    )
  }
}

export default inventoryManagementApi
