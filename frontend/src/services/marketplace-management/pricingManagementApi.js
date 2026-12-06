import { api } from '@/api/http'

const BASE = '/admin/marketplace/commerce/pricing'

export const pricingManagementApi = {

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

export default pricingManagementApi
