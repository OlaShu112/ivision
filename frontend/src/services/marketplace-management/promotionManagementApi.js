import { api } from '@/api/http'

const BASE = '/admin/marketplace/commerce/promotions'

export const promotionManagementApi = {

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

export default promotionManagementApi
