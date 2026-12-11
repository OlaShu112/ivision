import { api } from '@/api/http'

export const domainCommerceApi = {
  promotionalPricing(params = {}) {
    return api('/domains/promotional-pricing', {
      params,
      timeout: 30000,
    })
  },

  quote(body) {
    return api('/domains/quote', {
      method: 'POST',
      body,
      timeout: 45000,
    })
  },

  basket() {
    return api('/domains/basket')
  },

  addItem(body) {
    return api('/domains/basket/items', {
      method: 'POST',
      body,
      timeout: 45000,
    })
  },

  removeItem(id) {
    return api(`/domains/basket/items/${id}`, {
      method: 'DELETE',
    })
  },
}
