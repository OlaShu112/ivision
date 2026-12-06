import { api } from '@/api/http'

const BASE = '/admin/marketplace/commerce-operations'

export const commerceCompletionApi = {
  archivePromotion(id, payload) {
    return api(`${BASE}/promotions/${id}/archive`, {
      method: 'POST',
      body: payload,
    })
  },

  completeReturn(id, payload) {
    return api(`${BASE}/returns/${id}/complete`, {
      method: 'POST',
      body: payload,
    })
  },

  cancelOrder(id, payload) {
    return api(`${BASE}/orders/${id}/cancellation-request`, {
      method: 'POST',
      body: payload,
    })
  },

  createReturn(id, payload) {
    return api(`${BASE}/orders/${id}/returns`, {
      method: 'POST',
      body: payload,
    })
  },

  receiveReturn(id, payload) {
    return api(`${BASE}/returns/${id}/receive`, {
      method: 'POST',
      body: payload,
    })
  },

  moderateReview(id, payload) {
    return api(`${BASE}/reviews/${id}/moderation`, {
      method: 'PATCH',
      body: payload,
    })
  },
}

export default commerceCompletionApi
