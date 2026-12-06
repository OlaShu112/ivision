import { api } from '@/api/http'

const BASE = '/admin/marketplace/commerce-operations'

export const stripeCommerceApi = {
  cancelOrder(id) {
    return api(`${BASE}/orders/${id}/cancel`, {
      method: 'POST',
    })
  },

  executeRefund(id) {
    return api(`${BASE}/refunds/${id}/execute`, {
      method: 'POST',
    })
  },

  reconcileRefund(id) {
    return api(`${BASE}/refunds/${id}/reconcile`, {
      method: 'POST',
    })
  },
}

export default stripeCommerceApi
