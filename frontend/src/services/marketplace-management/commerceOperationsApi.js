import { api } from '@/api/http'

const BASE = '/admin/marketplace/commerce-operations'

export const commerceOperationsApi = {
  capabilities() {
    return api(`${BASE}/capabilities`)
  },

  updatePrice(id, payload) {
    return api(`${BASE}/pricing/${id}`, {
      method: 'PATCH',
      body: payload,
    })
  },

  priceHistory(id, params = {}) {
    return api(`${BASE}/pricing/${id}/history`, {
      params,
    })
  },

  createPromotion(payload) {
    return api(`${BASE}/promotions`, {
      method: 'POST',
      body: payload,
    })
  },

  updatePromotion(id, payload) {
    return api(`${BASE}/promotions/${id}`, {
      method: 'PATCH',
      body: payload,
    })
  },

  promotionStatus(id, payload) {
    return api(`${BASE}/promotions/${id}/status`, {
      method: 'POST',
      body: payload,
    })
  },

  updateOrder(id, payload) {
    return api(`${BASE}/orders/${id}`, {
      method: 'PATCH',
      body: payload,
    })
  },

  returnDecision(id, payload) {
    return api(`${BASE}/returns/${id}/decision`, {
      method: 'POST',
      body: payload,
    })
  },

  requestRefund(orderId, payload) {
    return api(`${BASE}/orders/${orderId}/refund-request`, {
      method: 'POST',
      body: payload,
    })
  },
}

export default commerceOperationsApi
