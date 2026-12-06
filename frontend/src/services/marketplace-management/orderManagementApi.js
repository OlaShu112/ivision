import { api } from '@/api/http'

const BASE = '/admin/marketplace/commerce/orders'

export const orderManagementApi = {

  index(params = {}) {
    return api(BASE, { params })
  },

  statistics() {
    return api(`${BASE}/statistics`)
  },

  details(id) {
    return api(`${BASE}/${id}`)
  },

}

export default orderManagementApi
