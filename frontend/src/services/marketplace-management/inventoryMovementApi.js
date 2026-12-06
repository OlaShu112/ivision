import { api } from '@/api/http'

const BASE = '/admin/marketplace/inventory/movements'

export const inventoryMovementApi = {
  index(params = {}) {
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

    return api(
      `${BASE}${query.size ? `?${query.toString()}` : ''}`
    )
  },
}

export default inventoryMovementApi
