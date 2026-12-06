import { api } from '@/api/http'

const BASE = '/admin/marketplace/commerce/reviews'

export const reviewManagementApi = {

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

export default reviewManagementApi
