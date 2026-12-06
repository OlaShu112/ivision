import { api } from '@/api/http'

const BASE = '/admin/marketplace/inventory'

export const inventoryAdjustmentApi = {
  capabilities() {
    return api(`${BASE}/capabilities`)
  },

  adjust(payload) {
    return api(`${BASE}/adjustments`, {
      method: 'POST',
      body: payload,
    })
  },
}

export default inventoryAdjustmentApi
